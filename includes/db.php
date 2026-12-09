<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/Helpers/Auth.php';
require_once __DIR__ . '/../src/Helpers/Database.php';
require_once __DIR__ . '/../src/Helpers/Uploader.php';
Auth::startSession(SESSION_NAME);
try { $pdo = Database::getInstance()->getConnection(); $conexion = null; }
catch (Throwable $e) { error_log($e->getMessage()); http_response_code(503); exit('No se pudo conectar con la base de datos.'); }
