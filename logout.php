<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/src/Helpers/Auth.php';
Auth::startSession(SESSION_NAME);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::verifyCsrf($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Solicitud inválida'); }
Auth::logout();
if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => true]); exit; }
header('Location: index.php', true, 303);
exit;
