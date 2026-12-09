<?php
declare(strict_types=1);
namespace App\Support;

final class Auth
{
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
        $idle = (int)config('session_idle_seconds', 1800);
        if (isset($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > $idle) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['last_activity'] = time();
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'       => (int)$user['user_id'],
            'username' => (string)$user['username'],
            'role'     => (string)$user['role'],
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function check(): bool   { return isset($_SESSION['user']); }
    public static function user(): ?array  { return $_SESSION['user'] ?? null; }
    public static function id(): ?int      { return $_SESSION['user']['id'] ?? null; }
    public static function role(): ?string { return $_SESSION['user']['role'] ?? null; }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Flash::add('error', 'Please log in to continue.');
            redirect('login');
        }
    }

    /** Authorisation: the action, not merely the user. */
    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();
        if (!in_array(self::role(), $roles, true)) {
            abort(403, 'You are not allowed to perform this action.');
        }
    }
}
