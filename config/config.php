<?php

declare(strict_types=1);

use Src\Core\Env;

/**
 * Configuración General del Proyecto BFC v2.0
 */

// ============================================
// CONFIGURACIÓN DE LA APLICACIÓN
// ============================================

if (!defined('APP_NAME')) {
    define('APP_NAME', (string) Env::get('APP_NAME', 'Ballet Folclórico de Cochabamba'));
}
if (!defined('APP_SHORT_NAME')) {
    define('APP_SHORT_NAME', (string) Env::get('APP_SHORT_NAME', 'BFC'));
}
if (!defined('APP_VERSION')) {
    define('APP_VERSION', (string) Env::get('APP_VERSION', '2.0.0'));
}
if (!defined('APP_ENV')) {
    define('APP_ENV', (string) Env::get('APP_ENV', 'development'));
}
if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', (bool) Env::get('APP_DEBUG', APP_ENV === 'development'));
}
if (!defined('APP_URL')) {
    define('APP_URL', rtrim(trim((string) Env::get('APP_URL', '')), '/'));
}

// ============================================
// CONFIGURACIÓN DE LA BASE DE DATOS
// ============================================

if (!defined('DB_HOST')) {
    define('DB_HOST', (string) Env::get('DB_HOST', 'db'));
}
if (!defined('DB_PORT')) {
    $dbPortRaw = (int) Env::get('DB_PORT', 3306);
    define('DB_PORT', $dbPortRaw > 0 ? $dbPortRaw : 3306);
}
if (!defined('DB_NAME')) {
    define('DB_NAME', (string) Env::get('DB_NAME', Env::get('MYSQL_DATABASE', 'BFC')));
}
if (!defined('DB_USER')) {
    define('DB_USER', (string) Env::get('DB_USER', Env::get('MYSQL_USER', 'usuario')));
}
if (!defined('DB_PASS')) {
    define('DB_PASS', (string) Env::get('DB_PASS', Env::get('MYSQL_PASSWORD', 'password')));
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', (string) Env::get('DB_CHARSET', 'utf8mb4'));
}

// ============================================
// CONTACTO / WHATSAPP
// ============================================

if (!defined('WHATSAPP_NUMBER')) {
    define('WHATSAPP_NUMBER', (string) Env::get('WHATSAPP_NUMBER', '59172706455'));
}

// ============================================
// CONFIGURACIÓN DE RUTAS
// ============================================

if (!defined('BASE_PATH')) {
    define('BASE_PATH', defined('BOOTSTRAP_BASE_PATH') ? BOOTSTRAP_BASE_PATH : dirname(__DIR__));
}
if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', BASE_PATH . '/public');
}
if (!defined('SRC_PATH')) {
    define('SRC_PATH', BASE_PATH . '/src');
}
if (!defined('UPLOAD_PATH')) {
    define('UPLOAD_PATH', PUBLIC_PATH . '/uploads/');
}

// ============================================
// CONFIGURACIÓN DE SEGURIDAD
// ============================================

if (!defined('SESSION_NAME')) {
    $sessionName = trim((string) Env::get('SESSION_NAME', 'BFC_SESSION'));
    define('SESSION_NAME', $sessionName !== '' ? $sessionName : 'BFC_SESSION');
}
if (!defined('SESSION_LIFETIME')) {
    $sessionLifetimeRaw = (int) Env::get('SESSION_LIFETIME', 3600);
    define('SESSION_LIFETIME', $sessionLifetimeRaw > 0 ? $sessionLifetimeRaw : 3600);
}
if (!defined('CSRF_TOKEN_NAME')) {
    define('CSRF_TOKEN_NAME', 'csrf_token');
}

// ============================================
// CONFIGURACIÓN DE SUBIDAS
// ============================================

if (!defined('UPLOAD_MAX_SIZE')) {
    define('UPLOAD_MAX_SIZE', 5242880); // 5MB
}
if (!defined('UPLOAD_ALLOWED_TYPES')) {
    define('UPLOAD_ALLOWED_TYPES', [
        'image/jpeg',
        'image/png',
        'image/webp',
    ]);
}

// ============================================
// PAGINACIÓN, ROLES Y ESTADOS
// ============================================

if (!defined('ITEMS_PER_PAGE')) {
    define('ITEMS_PER_PAGE', 20);
}
if (!defined('ROLE_ADMIN')) {
    define('ROLE_ADMIN', 'admin');
}
if (!defined('ROLE_BAILARIN')) {
    define('ROLE_BAILARIN', 'bailarin');
}
if (!defined('LOAN_STATUS')) {
    define('LOAN_STATUS', [
        'pendiente' => 'Pendiente',
        'aprobado' => 'Aprobado',
        'devuelto' => 'Devuelto',
        'rechazado' => 'Rechazado',
    ]);
}

// ============================================
// FECHA, HORA Y ERRORES
// ============================================

if (!defined('DATE_FORMAT')) {
    define('DATE_FORMAT', 'd/m/Y');
}
if (!defined('DATETIME_FORMAT')) {
    define('DATETIME_FORMAT', 'd/m/Y H:i');
}
if (!defined('TIMEZONE')) {
    define('TIMEZONE', (string) Env::get('APP_TIMEZONE', 'America/La_Paz'));
}
date_default_timezone_set(TIMEZONE);

if (APP_ENV === 'production' || !APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
}

// ============================================
// URL BASE
// ============================================

if (!defined('BASE_URL')) {
    if (APP_URL !== '') {
        define('BASE_URL', APP_URL);
    } else {
        $forwardedProto = '';
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $protoParts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO']);
            $forwardedProto = strtolower(trim($protoParts[0]));
        }
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ||
            $forwardedProto === 'https' ||
            ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443)
        );
        $protocol = $isHttps ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost:8080');
        define('BASE_URL', $protocol . '://' . $host);
    }
}

// ============================================
// HELPERS GLOBALES
// ============================================

if (!function_exists('redirect')) {
    function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        return BASE_URL . '/' . ltrim($path, '/');
    }
}

if (!function_exists('flash')) {
    function flash(string $key, ?string $message = null): ?string
    {
        if ($message === null) {
            return $_SESSION['flash'][$key] ?? null;
        }
        $_SESSION['flash'][$key] = $message;
        return $message;
    }
}

if (!function_exists('e')) {
    function e(mixed $string): string
    {
        return htmlspecialchars((string) ($string ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, string $format = DATE_FORMAT): string
    {
        if (empty($date)) {
            return '-';
        }
        $ts = strtotime($date);
        return $ts === false ? '-' : date($format, $ts);
    }
}
