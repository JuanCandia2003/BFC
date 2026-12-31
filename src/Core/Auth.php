<?php

declare(strict_types=1);

namespace Src\Core;

use PDO;

class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 600; // 10 minutos
    private const RATE_LIMIT_SESSION_KEY = '_auth_rate_limit';

    public static function login(PDO $pdo, string $identifier, string $password): bool
    {
        self::ensureSession();

        $identifier = trim($identifier);
        $ip = self::clientIp();

        if (self::isLockedOut($ip)) {
            return false;
        }

        if ($identifier === '' || $password === '') {
            self::recordFailedAttempt($ip);
            return false;
        }

        // 1. Intentar autenticar como administrador
        $stmt = $pdo->prepare('SELECT id, usuario, password, nombre, activo FROM admin WHERE usuario = :usuario LIMIT 1');
        $stmt->execute(['usuario' => $identifier]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && (int) ($admin['activo'] ?? 1) === 1 && password_verify($password, (string) $admin['password'])) {
            self::clearAttempts($ip);
            self::createSession($admin, 'admin');
            return true;
        }

        // 2. Intentar autenticar como bailarín
        $stmt = $pdo->prepare('SELECT id, email, password, nombre, genero, activo FROM bailarines WHERE email = :email AND activo = 1 LIMIT 1');
        $stmt->execute(['email' => $identifier]);
        $bailarin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($bailarin && password_verify($password, (string) $bailarin['password'])) {
            self::clearAttempts($ip);
            self::createSession($bailarin, 'bailarin');
            return true;
        }

        self::recordFailedAttempt($ip);
        return false;
    }

    public static function logout(): void
    {
        self::ensureSession();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'] ?: '/',
                    'domain' => $params['domain'] ?: '',
                    'secure' => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
        }

        session_destroy();
    }

    public static function check(): bool
    {
        self::ensureSession();

        if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
            return false;
        }

        $lifetime = defined('SESSION_LIFETIME') ? (int) SESSION_LIFETIME : 3600;
        if (isset($_SESSION['login_time']) && (time() - (int) $_SESSION['login_time']) > $lifetime) {
            self::logout();
            return false;
        }

        $_SESSION['login_time'] = time();
        return true;
    }

    public static function isAdmin(): bool
    {
        return self::check() && ($_SESSION['role'] ?? '') === 'admin';
    }

    public static function isBailarin(): bool
    {
        return self::check() && ($_SESSION['role'] ?? '') === 'bailarin';
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        return [
            'id' => (int) $_SESSION['user_id'],
            'role' => (string) $_SESSION['role'],
            'name' => (string) ($_SESSION['name'] ?? ''),
            'genero' => $_SESSION['genero'] ?? null,
        ];
    }

    public static function requireAdmin(string $redirect = 'login.php'): void
    {
        if (!self::isAdmin()) {
            Flash::set('error', 'Debes iniciar sesión como administrador para acceder.');
            Response::redirect($redirect);
        }
    }

    public static function requireBailarin(string $redirect = 'login.php'): void
    {
        if (!self::isBailarin()) {
            Flash::set('error', 'Debes iniciar sesión como bailarín para acceder.');
            Response::redirect($redirect);
        }
    }

    public static function isLockedOut(?string $ip = null): bool
    {
        $ip ??= self::clientIp();
        $state = self::getRateState($ip);

        if ($state['locked_until'] > time()) {
            return true;
        }

        if ($state['locked_until'] > 0 && $state['locked_until'] <= time()) {
            self::clearAttempts($ip);
        }

        return false;
    }

    public static function remainingLockSeconds(?string $ip = null): int
    {
        $ip ??= self::clientIp();
        $state = self::getRateState($ip);
        return max(0, $state['locked_until'] - time());
    }

    public static function remainingAttempts(?string $ip = null): int
    {
        $ip ??= self::clientIp();
        $state = self::getRateState($ip);
        return max(0, self::MAX_ATTEMPTS - $state['attempts']);
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    /**
     * @param array<string, mixed> $user
     */
    private static function createSession(array $user, string $role): void
    {
        self::ensureSession();
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['role'] = $role;
        $_SESSION['name'] = (string) ($user['nombre'] ?? '');
        $_SESSION['genero'] = $user['genero'] ?? null;
        $_SESSION['login_time'] = time();
        $_SESSION['ip_address'] = self::clientIp();
    }

    private static function recordFailedAttempt(string $ip): void
    {
        $state = self::getRateState($ip);
        $state['attempts']++;

        if ($state['attempts'] >= self::MAX_ATTEMPTS) {
            $state['locked_until'] = time() + self::LOCK_SECONDS;
        }

        self::saveRateState($ip, $state);
    }

    private static function clearAttempts(string $ip): void
    {
        self::ensureSession();
        unset($_SESSION[self::RATE_LIMIT_SESSION_KEY][$ip]);

        $file = self::rateLimitFile($ip);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    /**
     * @return array{attempts: int, locked_until: int}
     */
    private static function getRateState(string $ip): array
    {
        self::ensureSession();
        $sessionState = $_SESSION[self::RATE_LIMIT_SESSION_KEY][$ip] ?? ['attempts' => 0, 'locked_until' => 0];
        $fileState = ['attempts' => 0, 'locked_until' => 0];

        $file = self::rateLimitFile($ip);
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $fileState = [
                        'attempts' => (int) ($decoded['attempts'] ?? 0),
                        'locked_until' => (int) ($decoded['locked_until'] ?? 0),
                    ];
                }
            }
        }

        return [
            'attempts' => max((int) $sessionState['attempts'], $fileState['attempts']),
            'locked_until' => max((int) $sessionState['locked_until'], $fileState['locked_until']),
        ];
    }

    /**
     * @param array{attempts: int, locked_until: int} $state
     */
    private static function saveRateState(string $ip, array $state): void
    {
        self::ensureSession();
        $_SESSION[self::RATE_LIMIT_SESSION_KEY][$ip] = $state;

        $file = self::rateLimitFile($ip);
        @file_put_contents($file, json_encode($state), LOCK_EX);
    }

    private static function rateLimitFile(string $ip): string
    {
        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'bfc_auth_rl_' . hash('sha256', $ip) . '.json';
    }

    private static function clientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    private static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }
}
