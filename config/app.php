<?php
/** Configuración institucional, de rutas, seguridad y negocio de BFC. */

/**
 * Configuración General del Proyecto BFC
 *
 * Este archivo contiene las constantes y configuraciones
 * globales del sistema.
 */

// ============================================
// CONFIGURACIÓN DE LA APLICACIÓN
// ============================================
// Load the deployment environment file when present; process environment wins.
$envFile = dirname(__DIR__) . '/.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $envLine) {
        if (str_starts_with(ltrim($envLine), '#') || strpos($envLine, '=') === false) continue;
        [$envKey, $envValue] = explode('=', $envLine, 2);
        $envKey = trim($envKey); $envValue = trim(trim($envValue), "\"'");
        if ($envKey !== '' && getenv($envKey) === false) putenv($envKey . '=' . $envValue);
    }
}


define('APP_NAME', 'Ballet Folclórico de Cochabamba');
define('APP_SHORT_NAME', 'BFC');
define('APP_VERSION', '1.0.0');
define('APP_ENV', getenv('APP_ENV') ?: 'production'); // production | development

// ============================================
// CONFIGURACIÓN DE LA BASE DE DATOS
// ============================================

define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_NAME', getenv('DB_NAME') ?: 'BFC');
define('DB_USER', getenv('MYSQL_USER') ?: (getenv('DB_USER') ?: 'usuario'));
define('DB_PASS', getenv('MYSQL_PASSWORD') ?: (getenv('DB_PASS') ?: ''));
define('DB_CHARSET', 'utf8mb4');

// ============================================
// CONFIGURACIÓN DE RUTAS
// ============================================

define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', BASE_PATH);
define('ASSETS_PATH', BASE_PATH . '/assets');
define('CSS_PATH', BASE_PATH . '/css');
define('JS_PATH', BASE_PATH . '/js');
define('IMAGES_PATH', ASSETS_PATH . '/images');

// ============================================
// CONFIGURACIÓN DE SEGURIDAD
// ============================================

define('SESSION_NAME', 'BFC_SESSION');
define('SESSION_LIFETIME', 3600); // 1 hora en segundos
define('CSRF_TOKEN_NAME', 'csrf_token');

// Configuración de cookies
define('COOKIE_OPTIONS', [
    'expires' => time() + (86400 * 30), // 30 días
    'path' => '/',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax'
]);

// ============================================
// CONFIGURACIÓN DE SUBIDAS
// ============================================

define('UPLOAD_MAX_SIZE', 5242880); // 5MB en bytes
define('UPLOAD_ALLOWED_TYPES', [
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp'
]);
define('UPLOAD_PATH', BASE_PATH . '/uploads/');

// ============================================
// CONFIGURACIÓN DE PAGINACIÓN
// ============================================

define('ITEMS_PER_PAGE', 20);
define('MAX_PAGINATION_LINKS', 5);

// ============================================
// ROLES DE USUARIO
// ============================================

define('ROLE_ADMIN', 'admin');
define('ROLE_BAILARIN', 'bailarin');

// ============================================
// ESTADOS DE PRÉSTAMO
// ============================================

define('LOAN_STATUS', [
    'pendiente' => 'Pendiente',
    'aprobado' => 'Aprobado',
    'devuelto' => 'Devuelto',
    'rechazado' => 'Rechazado'
]);

// ============================================
// CONFIGURACIÓN DE FECHA Y HORA
// ============================================

define('DATE_FORMAT', 'd/m/Y');
define('DATETIME_FORMAT', 'd/m/Y H:i');
define('TIMEZONE', 'America/La_Paz');

// Establecer zona horaria
date_default_timezone_set(TIMEZONE);

// ============================================
// CONFIGURACIÓN DE ERRORES
// ============================================

if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ============================================
// RUTAS URL
// ============================================

define('BASE_URL', getenv('BASE_URL') ?: 'http://localhost:8080');

// ============================================
// MENSAJES DEL SISTEMA
// ============================================

define('MESSAGES', [
    'login_success' => 'Bienvenido al sistema',
    'login_error' => 'Credenciales incorrectas',
    'logout_success' => 'Sesión cerrada correctamente',
    'save_success' => 'Datos guardados correctamente',
    'save_error' => 'Error al guardar los datos',
    'delete_success' => 'Eliminado correctamente',
    'delete_error' => 'Error al eliminar',
    'access_denied' => 'Acceso denegado',
    'session_expired' => 'Tu sesión ha expirado'
]);

// ============================================
// UTILIDADES
// ============================================

/**
 * Redirigir a una URL
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

function mutation_response($location, $message, $type = 'success', $payload = []) {
    if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
        http_response_code($type === 'error' ? 422 : 200); header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $type !== 'error', 'message' => $message, 'data' => $payload], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); exit;
    }
    Auth::flash($type, $message);
    header('Location: ' . $location, true, 303); exit;
}

/**
 * Obtener URL base
 */
function base_url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Mostrar mensaje flash
 */
function flash($key, $message = null) {
    if (func_num_args() === 1) return Auth::flash($key);
    return Auth::flash($key, $message);
}

/**
 * Sanitizar salida HTML
 */
function e($string) {
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token() { return Auth::csrfToken(); }
function csrf_field() { return Auth::csrfField(); }
function verify_csrf_or_fail() { if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Solicitud inválida. Recarga la página e inténtalo nuevamente.'); } }
function upload_image_url($filename) {
    $filename = is_string($filename) ? basename($filename) : '';
    if ($filename === '' || !is_file(UPLOAD_PATH . $filename)) return '';
    return 'uploads/' . rawurlencode($filename);
}
function admin_session_verified() { return session_status() === PHP_SESSION_ACTIVE && class_exists('Auth') && Auth::checkSession() && Auth::isAdmin(); }
function require_cli_or_admin() {
    if (PHP_SAPI === 'cli') return;
    if (!admin_session_verified() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
        http_response_code(403); exit('Acceso denegado');
    }
}

/**
 * Format fecha
 */
function format_date($date, $format = DATE_FORMAT) {
    if (empty($date)) return '-';
    return date($format, strtotime($date));
}

// Labels and visual states correspond only to enum values present in mysql/bfc.sql.
define('LOAN_STATUS_LABELS', [
    'pendiente' => ['label' => 'Pendiente', 'class' => 'badge-pending'],
    'aprobado' => ['label' => 'Aprobado', 'class' => 'badge-approved'],
    'rechazado' => ['label' => 'Rechazado', 'class' => 'badge-rejected'],
    'devuelto' => ['label' => 'Devuelto', 'class' => 'badge-returned'],
]);
define('COSTUME_GENDER_LABELS', ['Hombre' => 'Hombre', 'Mujer' => 'Mujer', 'Unisex' => 'Unisex']);
