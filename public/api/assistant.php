<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use Src\Core\Csrf;
use Src\Core\Database;
use Src\Core\Response;
use Src\Services\AiAssistantService;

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
        'error' => 'Token de seguridad inválido. Recarga la página.',
    ], 403);
}

// Límite ligero por sesión para evitar spam al asistente
$now = time();
$window = $_SESSION['assistant_rate'] ?? [];
$window = array_values(array_filter(is_array($window) ? $window : [], static fn($ts): bool => is_int($ts) && ($now - $ts) < 60));
if (count($window) >= 25) {
    Response::json([
        'ok' => false,
        'error' => 'Has enviado muchas consultas seguidas. Espera unos segundos.',
    ], 429);
}
$window[] = $now;
$_SESSION['assistant_rate'] = $window;

$message = trim((string) ($input['message'] ?? ''));
if ($message === '') {
    Response::json(['ok' => false, 'error' => 'Escribe una pregunta para continuar.'], 422);
}
if (mb_strlen($message) > 500) {
    $message = mb_substr($message, 0, 500);
}

try {
    $pdo = Database::getInstance()->getConnection();
    $assistant = new AiAssistantService($pdo);
    $result = $assistant->reply($message);

    Response::json([
        'ok' => true,
        'data' => $result,
    ]);
} catch (Throwable $e) {
    error_log('assistant API error: ' . $e->getMessage());
    Response::json([
        'ok' => true,
        'data' => [
            'reply' => 'Puedo ayudarte con nuestras funciones, entradas en el Teatro José María Achá, repertorio, contrataciones o audiciones. Usa los botones rápidos o escríbenos por WhatsApp.',
            'source' => 'local',
            'intent' => 'fallback',
            'actions' => [
                ['label' => 'Ir a Taquilla', 'type' => 'link', 'href' => 'taquilla.php'],
                ['label' => 'Consulta por WhatsApp', 'type' => 'modal', 'modal' => 'consulta'],
            ],
        ],
    ]);
}
