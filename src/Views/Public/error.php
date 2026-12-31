<?php
declare(strict_types=1);

$code = isset($code) ? (int) $code : (int) http_response_code();
if ($code < 400 || $code > 599) {
    $code = 404;
}

$titles = [
    403 => 'Acceso denegado',
    404 => 'Página no encontrada',
    500 => 'Error interno del servidor',
    503 => 'Servicio temporalmente no disponible',
];

$defaults = [
    403 => 'No cuentas con los permisos necesarios para acceder a este recurso.',
    404 => 'La dirección que buscas no existe o fue movida dentro del portal del Ballet Folclórico de Cochabamba.',
    500 => 'Ocurrió un inconveniente inesperado. Por favor intenta nuevamente en unos momentos.',
    503 => 'Estamos realizando labores de mantenimiento para brindarte una mejor experiencia.',
];

$errorTitle = $titles[$code] ?? 'Ha ocurrido un error';
$errorMessage = isset($message) && is_string($message) && trim($message) !== ''
    ? trim($message)
    : ($defaults[$code] ?? 'No pudimos completar tu solicitud.');

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $code ?> · <?= $escape($errorTitle) ?> | Ballet Folclórico de Cochabamba</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/tokens.css">
    <link rel="stylesheet" href="css/public.css">
</head>
<body class="error-page-body">
    <main class="error-card" role="main">
        <div class="footer-monogram" style="margin: 0 auto 24px;">BFC</div>
        <div class="error-code"><?= $code ?></div>
        <h1 class="error-title"><?= $escape($errorTitle) ?></h1>
        <p class="error-message"><?= $escape($errorMessage) ?></p>
        <div style="display:flex; flex-wrap:wrap; gap:12px; justify-content:center;">
            <a href="index.php" class="btn btn-primary">Volver al inicio</a>
            <a href="taquilla.php" class="btn btn-outline-light">Ir a Taquilla</a>
        </div>
    </main>
</body>
</html>
