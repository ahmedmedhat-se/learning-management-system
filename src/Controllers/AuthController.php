<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Core\Throttle;
use App\Core\Validator;
use App\Models\User;
use App\Security\Hash;
use App\Security\Sanitizer;
use App\Support\Flash;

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
            Flash::set('danger', 'Please check your input.');
            $this->redirect('/register');
        }

        if (User::findByEmail($data['email'])) {
            Flash::set('danger', 'Email is already registered.');
            $this->redirect('/register');
        }

        $userId = User::create($data);

        session_regenerate_id(true);
        Session::set('user_id', $userId);
        Session::set('user_name', $data['name']);
        Session::set('user_role', Role::STUDENT);
        Session::set('user_status', Role::STATUS_PENDING);

        Flash::set('info', 'Your account is pending admin approval.');
        $this->redirect('/pending');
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