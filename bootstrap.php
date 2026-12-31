<?php

declare(strict_types=1);

/**
 * Bootstrap - Inicialización de la aplicación BFC v2.0
 */

if (!defined('APP_START')) {
    define('APP_START', microtime(true));
}

$basePath = __DIR__;
if (!defined('BOOTSTRAP_BASE_PATH')) {
    define('BOOTSTRAP_BASE_PATH', $basePath);
}

// Autoloader PSR-4 para el namespace Src\ -> src/
spl_autoload_register(static function (string $class): void {
    $prefix = 'Src\\';
    $baseDir = __DIR__ . '/src/';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

// Cargar variables de entorno desde .env
\Src\Core\Env::load($basePath . '/.env');

// Cargar configuración global
require_once $basePath . '/config/config.php';

// Configurar e iniciar sesión de forma segura (compatible con reverse proxy y CLI)
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE && !headers_sent()) {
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

    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Helpers globales heredados (retrocompatibilidad)
$legacyHelpers = $basePath . '/src/Helpers/functions.php';
if (is_file($legacyHelpers)) {
    require_once $legacyHelpers;
}

// Inicializar conexión PDO global ($pdo)
try {
    $pdo = \Src\Core\Database::getInstance()->getConnection();
} catch (\Throwable $e) {
    error_log('Error de conexión BFC: ' . $e->getMessage());
    if (PHP_SAPI === 'cli') {
        throw $e;
    }
    \Src\Core\Response::error(500, 'Error de conexión a la base de datos. Por favor, contacte al administrador.');
}
