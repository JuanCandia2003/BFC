<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use Src\Core\Csrf;
use Src\Core\Database;
use Src\Core\Response;
use Src\Services\WhatsAppService;

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    Response::json(['ok' => false, 'error' => 'Método no permitido.'], 405);
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $payload = json_decode(is_string($raw) ? $raw : '', true);
    $input = is_array($payload) ? $payload : [];
} else {
    $input = $_POST;
}

$token = (string) ($input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if (!Csrf::verify($token)) {
    Response::json([
        'ok' => false,
        'error' => 'Tu sesión de seguridad expiró. Recarga la página e inténtalo nuevamente.',
    ], 403);
}

try {
    $pdo = Database::getInstance()->getConnection();
    $service = new WhatsAppService();
    $result = $service->createLead($pdo, $input);

    Response::json([
        'ok' => true,
        'data' => $result,
    ], 201);
} catch (InvalidArgumentException $e) {
    Response::json([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 422);
} catch (Throwable $e) {
    error_log('whatsapp_lead API error: ' . $e->getMessage());
    Response::json([
        'ok' => false,
        'error' => 'No pudimos registrar tu solicitud en este momento. Intenta nuevamente.',
    ], 500);
}
