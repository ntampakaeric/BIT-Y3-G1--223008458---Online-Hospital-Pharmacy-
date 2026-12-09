<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Models\User;
use App\Services\Validator;
use App\Support\{Auth, Flash, View};

final class AuthController
{
    private User $users;

    public function __construct()
    {
        $this->users = new User();
    }

    public function loginForm(): void
    {
        if (Auth::check()) {
            redirect('prescriptions');
        }
        View::render('auth/login', ['title' => 'Login', 'old' => [], 'errors' => []]);
    }

    public function login(): void
    {
        $old = ['email' => strtolower(trim((string)($_POST['email'] ?? '')))];
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $errors = [];
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($password === '') {
            $errors['password'] = 'Password is required.';
        }
        if (!$errors) {
            $user = $this->users->findByEmail($old['email']);
            if ($user && password_verify($password, $user['password_hash'])) {
                Auth::login($user);
                Flash::add('success', 'Welcome back, ' . $user['username'] . '.');
                redirect('prescriptions');
            }
            $errors['form'] = 'Invalid email or password.'; // generic: do not reveal which part failed
            View::render('auth/login', ['title' => 'Login', 'old' => $old, 'errors' => $errors], 401);
            return;
        }
        View::render('auth/login', ['title' => 'Login', 'old' => $old, 'errors' => $errors], 422);
    }

    public function registerForm(): void
    {
        if (Auth::check()) {
            redirect('prescriptions');
        }
        View::render('auth/register', ['title' => 'Register', 'old' => [], 'errors' => []]);
    }

    public function register(): void
    {
        $errors = Validator::register($_POST, $this->users);
        $old = [
            'username' => is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '',
            'email'    => is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '',
            'role'     => is_string($_POST['role'] ?? null) ? $_POST['role'] : '',
        ];
        if (!$errors) {
            try {
                $this->users->create(
                    $old['username'],
                    strtolower($old['email']),
                    password_hash((string)$_POST['password'], PASSWORD_DEFAULT),
                    $old['role']
                );
                Flash::add('success', 'Account created. You can now log in.');
                redirect('login');
            } catch (\PDOException $e) {
                if ($e->getCode() !== '23000') { // duplicate created between check and insert
                    throw $e;
                }
                $errors['email'] = 'This username or email is already registered.';
            }
        }
        View::render('auth/register', ['title' => 'Register', 'old' => $old, 'errors' => $errors], 422);
    }

    public function logout(): void
    {
        Auth::logout();
        Auth::start();
        Flash::add('success', 'You have been logged out.');
        redirect('login');
    }
}
