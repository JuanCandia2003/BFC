<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use Src\Core\Csrf;
use Src\Core\Env;
use Src\Services\TicketingService;

$service = new TicketingService();
$activeFunctions = [];
$loadError = null;

try {
    $activeFunctions = $service->getActiveFunctions();
} catch (\Throwable $e) {
    error_log('Error cargando funciones de taquilla: ' . $e->getMessage());
    $loadError = 'En este momento no podemos cargar la cartelera. Intenta nuevamente en unos minutos.';
}

$requestedId = (int) ($_GET['funcion'] ?? 0);
$selectedFunction = null;

if (!empty($activeFunctions)) {
    foreach ($activeFunctions as $fn) {
        if ((int) $fn['id'] === $requestedId) {
            $selectedFunction = $fn;
            break;
        }
    }
    if ($selectedFunction === null) {
        $selectedFunction = $activeFunctions[0];
    }
}

$selectedId = $selectedFunction ? (int) $selectedFunction['id'] : 0;
$waNumber = preg_replace('/\D+/', '', (string) Env::get('WHATSAPP_NUMBER', '59172706455')) ?: '59172706455';

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatFechaCorta(string $fecha): string
{
    $ts = strtotime($fecha);
    if ($ts === false) {
        return $fecha;
    }
    $meses = [
        1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr',
        5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'ago',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic',
    ];
    $m = (int) date('n', $ts);
    return date('d', $ts) . ' ' . ($meses[$m] ?? date('m', $ts)) . ' ' . date('Y', $ts) . ' · ' . date('H:i', $ts);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= h(Csrf::token()) ?>">
    <title>Taquilla Oficial | Ballet Folclórico de Cochabamba</title>
    <meta name="description" content="Reserva tus entradas numeradas para las funciones del Ballet Folclórico de Cochabamba en el Teatro José María Achá.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/tokens.css">
    <link rel="stylesheet" href="css/taquilla.css?v=2.6">
</head>
<body class="taquilla-body">

    <!-- Navbar -->
    <header class="tq-navbar">
        <div class="container tq-navbar-inner">
            <a href="index.php" class="tq-brand" aria-label="Inicio Ballet Folclórico de Cochabamba">
                <span class="tq-brand-mark" aria-hidden="true">BFC</span>
                <span class="tq-brand-text">
                    <span class="tq-brand-title">Ballet Folclórico</span>
                    <span class="tq-brand-sub">de Cochabamba</span>
                </span>
            </a>

            <nav aria-label="Navegación principal">
                <ul class="tq-nav-links">
                    <li><a href="index.php">Inicio</a></li>
                    <li><a href="taquilla.php" class="active" aria-current="page">Taquilla</a></li>
                    <li><a href="login.php" class="nav-portal">Bailarines</a></li>
                </ul>
            </nav>

            <button
                type="button"
                id="btn-drawer-open"
                class="tq-hamburger"
                aria-label="Abrir menú de navegación"
                aria-controls="mobile-drawer"
                aria-expanded="false"
            >
                &#9776;
            </button>
        </div>
    </header>

    <!-- Mobile Drawer -->
    <div id="drawer-backdrop" class="tq-drawer-backdrop" aria-hidden="true"></div>
    <aside id="mobile-drawer" class="tq-drawer" aria-hidden="true" aria-label="Menú móvil">
        <div class="tq-drawer-head">
            <span class="tq-drawer-title">Ballet Folclórico</span>
            <button type="button" id="btn-drawer-close" class="tq-drawer-close" aria-label="Cerrar menú">&times;</button>
        </div>
        <nav class="tq-drawer-nav">
            <a href="index.php">Inicio</a>
            <a href="taquilla.php" class="active" aria-current="page">Taquilla</a>
            <a href="login.php">Bailarines</a>
        </nav>
        <div class="tq-drawer-footer">
            ¿Necesitas ayuda con tu reserva?<br>
            <a href="https://api.whatsapp.com/send?phone=<?= h($waNumber) ?>&amp;text=<?= rawurlencode('Hola, necesito ayuda con una reserva de entradas.') ?>" target="_blank" rel="noopener" style="color:#E5CFA0;font-weight:600;">
                Escribir por WhatsApp
            </a>
        </div>
    </aside>

    <!-- Hero Editorial Compacto -->
    <section class="tq-hero">
        <div class="container tq-hero-grid">
            <div>
                <span class="tq-eyebrow">Taquilla Oficial en Línea</span>
                <h1>Elige tus butacas en el teatro</h1>
                <p class="tq-hero-sub">
                    Selecciona la función, escoge tus localidades en el mapa interactivo y recibe tu código de reserva al instante para confirmar por WhatsApp.
                </p>
            </div>
            <div class="tq-hero-meta">
                <span class="tq-hero-pill">Reserva sin registro</span>
                <span class="tq-hero-pill">Confirmación inmediata</span>
            </div>
        </div>
    </section>

    <!-- Contenido Principal -->
    <main class="tq-main">
        <div class="container">
            <?php if ($loadError !== null): ?>
                <div class="tq-map-panel">
                    <div class="tq-empty-state">
                        <h2>Taquilla temporalmente no disponible</h2>
                        <p><?= h($loadError) ?></p>
                        <a href="index.php" class="tq-btn tq-btn-primary" style="max-width:220px;margin:1rem auto 0;">Volver al inicio</a>
                    </div>
                </div>
            <?php elseif (empty($activeFunctions)): ?>
                <div class="tq-map-panel">
                    <div class="tq-empty-state">
                        <h2>Próximamente nuevas funciones</h2>
                        <p>En este momento no hay funciones con venta de entradas habilitada. Escríbenos por WhatsApp para información sobre nuestra próxima temporada.</p>
                        <div style="display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap;margin-top:1.25rem;">
                            <a href="https://api.whatsapp.com/send?phone=<?= h($waNumber) ?>&amp;text=<?= rawurlencode('Hola, quisiera consultar sobre las próximas funciones y entradas.') ?>" target="_blank" rel="noopener" class="tq-btn tq-btn-whatsapp" style="width:auto;">
                                Consultar por WhatsApp
                            </a>
                            <a href="index.php" class="tq-btn tq-btn-outline" style="width:auto;">Volver al inicio</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Selector de Función -->
                <section class="tq-selector-bar" aria-label="Selector de funciones">
                    <span class="tq-selector-label">1. Elige la función</span>
                    <div class="tq-fn-list">
                        <?php foreach ($activeFunctions as $fn): ?>
                            <?php $isActive = ((int) $fn['id'] === $selectedId); ?>
                            <a
                                href="taquilla.php?funcion=<?= (int) $fn['id'] ?>"
                                class="tq-fn-card <?= $isActive ? 'active' : '' ?>"
                                <?= $isActive ? 'aria-current="true"' : '' ?>
                            >
                                <span class="tq-fn-card-title"><?= h((string) $fn['nombre']) ?></span>
                                <span class="tq-fn-card-date"><?= h(formatFechaCorta((string) $fn['fecha'])) ?></span>
                                <span class="tq-fn-card-venue"><?= h((string) $fn['escenario_nombre']) ?></span>
                                <span class="tq-fn-card-bottom">
                                    <span class="tq-fn-price">
                                        Desde Bs. <?= number_format((float) $fn['precio_desde'], 2) ?>
                                    </span>
                                    <span class="tq-fn-avail">
                                        <?= (int) $fn['disponibles'] ?> disponibles
                                    </span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Workspace: Mapa + Resumen Sticky -->
                <div id="taquilla-app" class="tq-workspace" data-funcion-id="<?= $selectedId ?>">
                    <!-- Panel del Mapa -->
                    <section class="tq-map-panel" aria-label="Mapa de asientos">
                        <div class="tq-map-toolbar">
                            <div class="tq-map-title-group">
                                <h2 id="map-title"><?= h((string) $selectedFunction['escenario_nombre']) ?></h2>
                                <p id="map-subtitle"><?= h((string) $selectedFunction['nombre']) ?> · <?= h(formatFechaCorta((string) $selectedFunction['fecha'])) ?></p>
                            </div>
                            <div class="tq-map-controls" aria-label="Controles del mapa">
                                <button type="button" id="btn-zoom-out" class="tq-ctrl-btn" title="Alejar" aria-label="Alejar mapa">−</button>
                                <span id="zoom-readout" class="tq-zoom-readout">100%</span>
                                <button type="button" id="btn-zoom-in" class="tq-ctrl-btn" title="Acercar" aria-label="Acercar mapa">+</button>
                                <button type="button" id="btn-zoom-reset" class="tq-ctrl-btn" title="Restablecer zoom">100%</button>
                                <button type="button" id="btn-refresh-map" class="tq-ctrl-btn" title="Actualizar disponibilidad">↻</button>
                            </div>
                        </div>

                        <!-- Leyenda -->
                        <div class="tq-legend" aria-label="Leyenda de estados de butaca">
                            <span class="tq-legend-item"><span class="tq-swatch disponible"></span> Disponible</span>
                            <span class="tq-legend-item"><span class="tq-swatch seleccionada"></span> Seleccionada</span>
                            <span class="tq-legend-item"><span class="tq-swatch reservada"></span> Reservada</span>
                            <span class="tq-legend-item"><span class="tq-swatch vendida"></span> Vendida</span>
                            <span class="tq-legend-item"><span class="tq-swatch bloqueada"></span> No disponible</span>
                        </div>

                        <!-- Chips de precio por sector -->
                        <div id="sector-strip" class="tq-sector-strip"></div>

                        <!-- Viewport interactivo -->
                        <div id="map-viewport" class="tq-map-viewport">
                            <div id="map-canvas" class="tq-map-canvas">
                                <div class="tq-loading">
                                    <div class="tq-spinner"></div>
                                    <p>Cargando mapa de butacas en tiempo real…</p>
                                </div>
                            </div>
                        </div>

                        <div id="map-stats" class="tq-map-footer-stats"></div>
                    </section>

                    <!-- Sidebar Sticky: Resumen y Formulario -->
                    <aside id="reservation-sidebar" class="tq-sidebar" aria-label="Resumen de tu reserva">
                        <div class="tq-sidebar-head">
                            <h3>Tu reserva</h3>
                            <p><span id="selected-count">0</span> localidad(es) seleccionada(s)</p>
                        </div>

                        <div class="tq-sidebar-body">
                            <div id="selected-empty" class="tq-selected-empty">
                                Toca una o más butacas disponibles en el mapa para agregarlas a tu reserva.
                            </div>

                            <ul id="selected-list" class="tq-selected-list" hidden></ul>

                            <div class="tq-subtotal-box">
                                <span class="tq-subtotal-label">Total estimado</span>
                                <span id="subtotal-amount" class="tq-subtotal-amount">Bs. 0.00</span>
                            </div>

                            <div id="form-alert" class="tq-alert tq-alert-error" hidden role="alert"></div>

                            <form id="reservation-form" novalidate>
                                <?= Csrf::field() ?>

                                <div class="tq-form-group">
                                    <label for="cli-nombre">Nombre completo <span class="req">*</span></label>
                                    <input
                                        type="text"
                                        id="cli-nombre"
                                        name="nombre"
                                        class="tq-input"
                                        maxlength="120"
                                        placeholder="Ej. María Fernanda López"
                                        required
                                    >
                                </div>

                                <div class="tq-form-group">
                                    <label for="cli-telefono">Teléfono / WhatsApp <span class="req">*</span></label>
                                    <input
                                        type="tel"
                                        id="cli-telefono"
                                        name="telefono"
                                        class="tq-input"
                                        maxlength="30"
                                        placeholder="Ej. 72706455"
                                        required
                                    >
                                </div>

                                <div class="tq-form-group">
                                    <label for="cli-email">Correo electrónico <small style="color:#64748B;font-weight:400;">(opcional)</small></label>
                                    <input
                                        type="email"
                                        id="cli-email"
                                        name="email"
                                        class="tq-input"
                                        maxlength="120"
                                        placeholder="correo@ejemplo.com"
                                    >
                                </div>

                                <div class="tq-form-group">
                                    <label for="cli-notas">Notas <small style="color:#64748B;font-weight:400;">(opcional)</small></label>
                                    <textarea
                                        id="cli-notas"
                                        name="notas"
                                        class="tq-textarea"
                                        maxlength="500"
                                        placeholder="Ej. Horario preferido para recojo o consulta."
                                    ></textarea>
                                </div>

                                <button type="submit" id="btn-submit-reservation" class="tq-btn tq-btn-primary" disabled>
                                    Confirmar reserva
                                </button>

                                <p class="tq-form-note">
                                    Tus butacas quedan reservadas temporalmente. Al finalizar recibirás tu código y un botón directo para confirmar por WhatsApp.
                                </p>
                            </form>
                        </div>
                    </aside>
                </div>

                <!-- Barra flotante inferior en móvil -->
                <div id="mobile-bar" class="tq-mobile-bar" aria-live="polite">
                    <div class="tq-mobile-bar-info">
                        <strong id="mobile-bar-total">Bs. 0.00</strong>
                        <span id="mobile-bar-count">0 localidades seleccionadas</span>
                    </div>
                    <button type="button" id="mobile-bar-btn" class="tq-btn tq-btn-primary">Continuar</button>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Tooltip de butaca -->
    <div id="seat-tooltip" class="tq-tooltip" role="tooltip" aria-hidden="true"></div>

    <!-- Modal Imprimible de Confirmación -->
    <div id="confirmation-modal" class="tq-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="tq-modal-card">
            <div class="tq-modal-head">
                <button type="button" id="modal-close" class="tq-modal-close" aria-label="Cerrar">&times;</button>
                <div class="tq-check-badge" aria-hidden="true">&#10003;</div>
                <h3 id="modal-title">¡Reserva registrada!</h3>
                <p>Envía tu comprobante por WhatsApp para completar el pago y la confirmación.</p>
            </div>
            <div class="tq-ticket-body">
                <div class="tq-code-box">
                    <small>Código de reserva</small>
                    <strong id="ticket-code">BFC-2026-XXXX</strong>
                </div>

                <dl class="tq-ticket-meta">
                    <div>
                        <dt>Función</dt>
                        <dd id="ticket-fn">—</dd>
                    </div>
                    <div>
                        <dt>Fecha y hora</dt>
                        <dd id="ticket-date">—</dd>
                    </div>
                    <div>
                        <dt>Escenario</dt>
                        <dd id="ticket-venue">—</dd>
                    </div>
                    <div>
                        <dt>Titular</dt>
                        <dd><span id="ticket-customer">—</span> (<span id="ticket-phone">—</span>)</dd>
                    </div>
                </dl>

                <ul id="ticket-seats" class="tq-ticket-seats"></ul>

                <div class="tq-ticket-total">
                    <span>Total a pagar</span>
                    <span id="ticket-total">Bs. 0.00</span>
                </div>

                <div class="tq-modal-actions">
                    <a id="modal-wa-btn" href="#" target="_blank" rel="noopener" class="tq-btn tq-btn-whatsapp">
                        Enviar reserva por WhatsApp
                    </a>
                    <div class="tq-modal-actions-row">
                        <button type="button" id="modal-print-btn" class="tq-btn tq-btn-outline">Imprimir comprobante</button>
                        <button type="button" id="modal-done-btn" class="tq-btn tq-btn-outline">Listo</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="tq-footer">
        <div class="container">
            <div class="tq-footer-links">
                <a href="index.php">Inicio</a>
                <a href="taquilla.php" class="active">Taquilla</a>
                <a href="login.php">Bailarines</a>
            </div>
            <p>&copy; <?= date('Y') ?> Ballet Folclórico de Cochabamba · Taquilla Oficial</p>
        </div>
    </footer>

    <script src="js/seating-map.js?v=2.6" defer></script>
</body>
</html>
