<?php
declare(strict_types=1);

/**
 * API JSON de Taquilla - Ballet Folclórico de Cochabamba
 *
 * GET  ?action=map&funcion_id=X       -> Mapa de asientos y disponibilidad en tiempo real
 * POST action=reserve                 -> Crea reserva (numerada o general), valida CSRF
 * POST action=confirm                 -> Admin only + CSRF: confirma orden y aprueba pago
 * POST action=cancel                  -> Admin only + CSRF: cancela orden y libera butacas
 * POST action=block_seat              -> Admin only + CSRF: bloquea/desbloquea butaca
 */

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use Src\Core\Auth;
use Src\Core\Csrf;
use Src\Core\Response;
use Src\Services\TicketingService;

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$service = new TicketingService();

// Permitir tanto application/json como application/x-www-form-urlencoded / FormData
$input = [];
if ($method === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            $input = $decoded;
        }
    } else {
        $input = $_POST;
    }
}

$action = $method === 'GET'
    ? (string) ($_GET['action'] ?? '')
    : (string) ($input['action'] ?? $_POST['action'] ?? '');

try {
    if ($method === 'GET') {
        switch ($action) {
            case 'functions':
                Response::json([
                    'ok' => true,
                    'functions' => $service->getActiveFunctions(),
                ]);
                break;

            case 'map':
                $funcionId = (int) ($_GET['funcion_id'] ?? 0);
                if ($funcionId <= 0) {
                    Response::json(['ok' => false, 'error' => 'Parámetro funcion_id inválido.'], 400);
                }
                $includeAdmin = Auth::isAdmin();
                $map = $service->getSeatingMap($funcionId, $includeAdmin);
                if ($map === null) {
                    Response::json(['ok' => false, 'error' => 'Función no encontrada o inactiva.'], 404);
                }
                Response::json([
                    'ok' => true,
                    'data' => $map,
                ]);
                break;

            default:
                Response::json(['ok' => false, 'error' => 'Acción GET no válida.'], 400);
        }
        exit;
    }

    if ($method !== 'POST') {
        Response::json(['ok' => false, 'error' => 'Método HTTP no permitido.'], 405);
    }

    // Validar CSRF para todas las mutaciones POST
    $csrfToken = (string) (
        $input['csrf_token']
        ?? $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? ''
    );
    if (!Csrf::verify($csrfToken)) {
        Response::json([
            'ok' => false,
            'error' => 'Tu sesión de seguridad expiró. Recarga la página e inténtalo nuevamente.',
        ], 403);
    }

    switch ($action) {
        case 'reserve':
            $funcionId = (int) ($input['funcion_id'] ?? 0);
            $modo = (string) ($input['modo'] ?? 'numerado');
            $clienteData = [
                'nombre' => $input['nombre'] ?? '',
                'telefono' => $input['telefono'] ?? '',
                'email' => $input['email'] ?? '',
                'notas' => $input['notas'] ?? '',
            ];

            if ($modo === 'general') {
                $sectorId = (int) ($input['sector_id'] ?? 0);
                $cantidad = (int) ($input['cantidad'] ?? 1);
                $result = $service->createGeneralReservation($funcionId, $sectorId, $cantidad, $clienteData);
            } else {
                $butacaIds = $input['butaca_ids'] ?? [];
                if (is_string($butacaIds)) {
                    $butacaIds = array_filter(array_map('intval', explode(',', $butacaIds)));
                }
                if (!is_array($butacaIds)) {
                    $butacaIds = [];
                }
                $result = $service->createReservation($funcionId, $butacaIds, $clienteData);
            }

            Response::json([
                'ok' => true,
                'message' => 'Reserva registrada correctamente.',
                'order' => $result,
            ], 201);
            break;

        case 'confirm':
            if (!Auth::isAdmin()) {
                Response::json(['ok' => false, 'error' => 'No autorizado.'], 403);
            }
            $ordenId = (int) ($input['orden_id'] ?? 0);
            $result = $service->confirmOrder($ordenId);
            Response::json([
                'ok' => true,
                'message' => 'Orden confirmada correctamente.',
                'order' => $result,
            ]);
            break;

        case 'cancel':
            if (!Auth::isAdmin()) {
                Response::json(['ok' => false, 'error' => 'No autorizado.'], 403);
            }
            $ordenId = (int) ($input['orden_id'] ?? 0);
            $result = $service->cancelOrder($ordenId);
            Response::json([
                'ok' => true,
                'message' => 'Orden cancelada y butacas liberadas.',
                'order' => $result,
            ]);
            break;

        case 'block_seat':
            if (!Auth::isAdmin()) {
                Response::json(['ok' => false, 'error' => 'No autorizado.'], 403);
            }
            $funcionId = (int) ($input['funcion_id'] ?? 0);
            $butacaId = (int) ($input['butaca_id'] ?? 0);
            $motivo = (string) ($input['motivo'] ?? 'Cortesía');
            $result = $service->toggleSeatBlock($funcionId, $butacaId, $motivo);
            Response::json([
                'ok' => true,
                'message' => $result['bloqueada']
                    ? 'Butaca bloqueada (' . $result['codigo'] . ').'
                    : 'Butaca desbloqueada (' . $result['codigo'] . ').',
                'seat' => $result,
            ]);
            break;

        default:
            Response::json(['ok' => false, 'error' => 'Acción POST no válida.'], 400);
    }
} catch (\InvalidArgumentException $e) {
    Response::json(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (\RuntimeException $e) {
    Response::json(['ok' => false, 'error' => $e->getMessage()], 409);
} catch (\Throwable $e) {
    error_log('Error en api/taquilla.php: ' . $e->getMessage());
    Response::json(['ok' => false, 'error' => 'Ocurrió un error interno al procesar la solicitud.'], 500);
}
