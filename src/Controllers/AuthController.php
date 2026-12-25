<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Core\Throttle;
use App\Core\Validator;
use App\Models\EmailVerification;
use App\Models\User;
use App\Security\Hash;
use App\Security\Sanitizer;
use App\Support\Flash;
use App\Support\Mailer;

final class AuthController extends Controller
{
    public function showLogin(Request $request): void
    {
        $this->view('auth/login', ['title' => 'Sign in']);
    }

    public function login(Request $request): void
    {
        $email = Sanitizer::email($request->input('email'));
        $password = (string) $request->input('password');
        $ip = $request->ip();

        if (Throttle::isLocked($email, $ip)) {
            $retry = Throttle::retryAfterSeconds($email, $ip);
            $minutes = (int) ceil($retry / 60);
            Flash::set('danger', "Too many failed attempts. Try again in {$minutes} minute(s).");
            $this->redirect('/login');
        }

        $validator = (new Validator(['email' => $email, 'password' => $password]))
            ->required('email')
            ->email('email')
            ->required('password');

        if ($validator->fails()) {
            Throttle::recordFailure($email, $ip);
            Flash::set('danger', 'Please provide valid credentials.');
            $this->redirect('/login');
        }

        $user = User::findByEmail($email);
        if (!$user || !Hash::check($password, $user['password'])) {
            Throttle::recordFailure($email, $ip);
            $remaining = Throttle::remainingAttempts($email, $ip);
            $msg = 'Invalid email or password.';
            if ($remaining <= 2 && $remaining > 0) {
                $msg .= " {$remaining} attempt(s) remaining.";
            }
            Flash::set('danger', $msg);
            $this->redirect('/login');
        }

        Throttle::recordSuccess($email, $ip);

        if (empty($user['email_verified_at'])) {
            session_regenerate_id(true);
            Session::set('user_id', (int) $user['id']);
            Session::set('user_name', (string) $user['name']);
            Session::set('user_role', (string) ($user['role'] ?? Role::STUDENT));
            Session::set('user_status', (string) ($user['status'] ?? Role::STATUS_PENDING));
            $this->redirect('/verify-notice');
        }

        $status = (string) ($user['status'] ?? Role::STATUS_PENDING);

        if ($status === Role::STATUS_SUSPENDED) {
            Flash::set('danger', 'Your account is suspended. Please contact an administrator.');
            $this->redirect('/login');
        }

        session_regenerate_id(true);
        Session::set('user_id', (int) $user['id']);
        Session::set('user_name', (string) $user['name']);
        Session::set('user_role', (string) ($user['role'] ?? Role::STUDENT));
        Session::set('user_status', $status);

        if ($status !== Role::STATUS_ACTIVE) {
            $this->redirect('/pending');
        }
        $this->redirect('/dashboard');
    }

    public function showRegister(Request $request): void
    {
        $this->view('auth/register', ['title' => 'Create account']);
    }

    public function register(Request $request): void
    {
        $ip = $request->ip();

        if (Throttle::isRegistrationLocked($ip)) {
            Flash::set('danger', 'Too many registrations from your network. Please try again later.');
            $this->redirect('/register');
        }

        $data = [
            'name' => Sanitizer::string($request->input('name')),
            'email' => Sanitizer::email($request->input('email')),
            'password' => (string) $request->input('password'),
        ];

        $validator = (new Validator($data))
            ->required('name')->max('name', 120)
            ->required('email')->email('email')
            ->required('password')->min('password', 8);

        if ($validator->fails()) {
            Throttle::recordRegistration($data['email'], $ip);
            Flash::set('danger', 'Please check your input.');
            $this->redirect('/register');
        }

        if (User::findByEmail($data['email'])) {
            Throttle::recordRegistration($data['email'], $ip);
            Flash::set('danger', 'Email is already registered.');
            $this->redirect('/register');
        }

        $userId = User::create($data);
        Throttle::recordRegistration($data['email'], $ip);

        $token = EmailVerification::createFor($userId, (int) \App\Core\App::config('app.mail_verification_ttl_hours', 24));
        Mailer::sendVerificationLink($data['email'], $data['name'], $token);

        session_regenerate_id(true);
        Session::set('user_id', $userId);
        Session::set('user_name', $data['name']);
        Session::set('user_role', Role::STUDENT);
        Session::set('user_status', Role::STATUS_PENDING);

        Flash::set('info', 'Check your inbox to verify your email address.');
        $this->redirect('/verify-notice');
    }

    public function verifyNotice(Request $request): void
    {
        $userId = (int) Session::get('user_id', 0);
        if ($userId === 0) {
            $this->redirect('/login');
        }

        $user = User::find($userId);
        if (!$user) {
            Session::destroy();
            $this->redirect('/login');
        }

        if (!empty($user['email_verified_at'])) {
            if ($user['status'] === Role::STATUS_ACTIVE) {
                $this->redirect('/dashboard');
            }
            $this->redirect('/pending');
        }

        $this->view('auth/verify_notice', [
            'title' => 'Verify your email',
            'email' => $user['email'] ?? '',
        ]);
    }

    public function verifyEmail(Request $request): void
    {
        $token = $request->input('token', '');
        if (!is_string($token) || $token === '') {
            Flash::set('danger', 'Invalid verification link.');
            $this->redirect('/login');
        }

        $verification = EmailVerification::findByToken($token);
        if (!EmailVerification::isUsable($verification)) {
            Flash::set('danger', 'This verification link is invalid or has expired.');
            $this->redirect('/login');
        }

        $userId = (int) $verification['user_id'];
        $user = User::find($userId);
        if (!$user) {
            Flash::set('danger', 'Account not found.');
            $this->redirect('/login');
        }

        \App\Core\Database::connection()
            ->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = :id')
            ->execute(['id' => $userId]);

        EmailVerification::markUsed((int) $verification['id']);

        Session::set('user_status', (string) $user['status']);

        if ($user['status'] === Role::STATUS_ACTIVE) {
            Flash::set('success', 'Email verified. You now have full access.');
            $this->redirect('/dashboard');
        }

        Flash::set('success', 'Email verified. Your account is still awaiting admin approval.');
        $this->redirect('/pending');
    }

    public function resendVerification(Request $request): void
    {
        $userId = (int) Session::get('user_id', 0);
        if ($userId === 0) {
            $this->redirect('/login');
        }

        $user = User::find($userId);
        if (!$user) {
            Session::destroy();
            $this->redirect('/login');
        }

        if (!empty($user['email_verified_at'])) {
            $this->redirect('/pending');
        }

        $token = EmailVerification::createFor($userId, (int) \App\Core\App::config('app.mail_verification_ttl_hours', 24));
        Mailer::sendVerificationLink((string) $user['email'], (string) $user['name'], $token);

        Flash::set('info', 'A new verification link has been sent to your email.');
        $this->redirect('/verify-notice');
    }

    public function pending(Request $request): void
    {
        $userId = (int) Session::get('user_id', 0);
        if ($userId === 0) {
            $this->redirect('/login');
        }

        $user = User::find($userId);
        if (!$user) {
            Session::destroy();
            Flash::set('danger', 'Your session is no longer valid. Please sign in again.');
            $this->redirect('/login');
        }

        if (empty($user['email_verified_at'])) {
            $this->redirect('/verify-notice');
        }

        $status = (string) ($user['status'] ?? Role::STATUS_PENDING);
        Session::set('user_status', $status);
        Session::set('user_role', (string) ($user['role'] ?? Role::STUDENT));

        if ($status === Role::STATUS_ACTIVE) {
            $this->redirect('/dashboard');
        }

        if ($status === Role::STATUS_SUSPENDED) {
            $this->view('auth/suspended', ['title' => 'Account suspended']);
            return;
        }

        $this->view('auth/pending', [
            'title' => 'Awaiting approval',
            'status' => $status,
        ]);
    }

    public function logout(Request $request): void
    {
        Session::destroy();
        $this->redirect('/login');
    }
}