<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Middleware\CsrfMiddleware;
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
        (new CsrfMiddleware())->handle($request);

        $email = Sanitizer::email($request->input('email'));
        $password = (string) $request->input('password');

        $validator = (new Validator(['email' => $email, 'password' => $password]))
            ->required('email')
            ->email('email')
            ->required('password');

        if ($validator->fails()) {
            Flash::set('danger', 'Please provide valid credentials.');
            $this->redirect('/login');
        }

        $user = User::findByEmail($email);
        if (!$user || !Hash::check($password, $user['password'])) {
            Flash::set('danger', 'Invalid email or password.');
            $this->redirect('/login');
        }

        session_regenerate_id(true);
        Session::set('user_id', (int) $user['id']);
        Session::set('user_name', $user['name']);
        Session::set('user_role', $user['role']);

        $this->redirect('/dashboard');
    }

    public function showRegister(Request $request): void
    {
        $this->view('auth/register', ['title' => 'Create account']);
    }

    public function register(Request $request): void
    {
        (new CsrfMiddleware())->handle($request);

        $data = [
            'name' => Sanitizer::string($request->input('name')),
            'email' => Sanitizer::email($request->input('email')),
            'password' => (string) $request->input('password'),
        ];

        $validator = (new Validator($data))
            ->required('name')
            ->max('name', 120)
            ->required('email')
            ->email('email')
            ->required('password')
            ->min('password', 8);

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
        Session::set('user_role', 'student');

        $this->redirect('/dashboard');
    }

    public function logout(Request $request): void
    {
        Session::destroy();
        $this->redirect('/login');
    }
}