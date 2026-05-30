<?php
class Auth {
    public const ROLE_ADMIN  = 'admin';
    public const ROLE_EDITOR = 'editor';
    public const ROLE_USER   = 'user';

    public static array $allRoles = [
        self::ROLE_ADMIN,
        self::ROLE_EDITOR,
        self::ROLE_USER,
    ];

    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function login(array $user): void {
        self::start();
        $_SESSION['user'] = [
            'id'    => (int)$user['id'],
            'email' => (string)$user['email'],
            'name'  => (string)$user['name'],
            'role'  => (string)$user['role'],
        ];
        
        if (function_exists('session_regenerate_id')) {
            session_regenerate_id(true);
        }
    }

    public static function refresh(array $user): void {
        self::start();
        $_SESSION['user'] = [
            'id'    => (int)$user['id'],
            'email' => (string)$user['email'],
            'name'  => (string)$user['name'],
            'role'  => (string)$user['role'],
        ];
    }

    public static function logout(): void {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']
            );
        }
        session_destroy();
    }

    public static function isLoggedIn(): bool {
        self::start();
        return !empty($_SESSION['user']);
    }

    public static function user(): ?array {
        self::start();
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int {
        return self::user()['id'] ?? null;
    }

    public static function role(): ?string {
        return self::user()['role'] ?? null;
    }

    public static function hasRole(string ...$roles): bool {
        $r = self::role();
        return $r !== null && in_array($r, $roles, true);
    }

   
    public static function canWrite(): bool {
        return self::hasRole(self::ROLE_ADMIN, self::ROLE_EDITOR);
    }

    
    public static function canManageUsers(): bool {
        return self::hasRole(self::ROLE_ADMIN);
    }

    public static function requireLogin(): void {
        if (!self::isLoggedIn()) {
            header('Location: index.php?page=auth&action=login&err=login_required');
            exit;
        }
    }

    public static function requireRole(string ...$roles): void {
        self::requireLogin();
        if (!self::hasRole(...$roles)) {
            header('Location: index.php?msg=forbidden');
            exit;
        }
    }

    public static function requireWrite(): void {
        self::requireRole(self::ROLE_ADMIN, self::ROLE_EDITOR);
    }

    public static function requireAdmin(): void {
        self::requireRole(self::ROLE_ADMIN);
    }
}
