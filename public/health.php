<?php

declare(strict_types=1);

/**
 * Healthcheck endpoint ligero para monitoreo y Docker HEALTHCHECK.
 * No inicia sesión ni expone detalles sensibles de infraestructura.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once dirname(__DIR__) . '/src/Core/Env.php';

use Src\Core\Env;

Env::load(dirname(__DIR__) . '/.env');

$host = (string) Env::get('DB_HOST', 'db');
$portRaw = (int) Env::get('DB_PORT', 3306);
$port = $portRaw > 0 ? $portRaw : 3306;
$dbname = (string) Env::get('DB_NAME', Env::get('MYSQL_DATABASE', 'BFC'));
$username = (string) Env::get('DB_USER', Env::get('MYSQL_USER', 'usuario'));
$password = (string) Env::get('DB_PASS', Env::get('MYSQL_PASSWORD', ''));
$charset = (string) Env::get('DB_CHARSET', 'utf8mb4');

$dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbname, $charset);

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 3,
    ]);
    $pdo->query('SELECT 1');

    http_response_code(200);
    echo json_encode(['status' => 'ok', 'db' => 'ok'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $e) {
    error_log('BFC healthcheck DB failure: ' . $e->getMessage());

    http_response_code(503);
    echo json_encode(['status' => 'error'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
