<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use Src\Core\Auth;
use Src\Core\Csrf;
use Src\Core\Database;
use Src\Core\Flash;
use Src\Services\AdminService;

Auth::requireAdmin('login.php');

$pdo = Database::getInstance()->getConnection();
$e = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$allowedViews = [
    'dashboard'  => 'Panel General',
    'vestuarios' => 'Inventario de Vestuarios',
    'danzas'     => 'Danzas y Trajes',
    'prestamos'  => 'Préstamos y Lotes',
    'bailarines' => 'Elenco / Bailarines',
    'funciones'  => 'Funciones y Escenarios',
    'escenarios' => 'Teatros y Escenarios',
    'taquilla'   => 'Taquilla y Órdenes',
    'consultas'  => 'Consultas WhatsApp',
];

// Global admin password change handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'cambiar_password') {
    Csrf::requireValid();
    $currentAdmin = Auth::user() ?? [];
    $adminId = (int)($currentAdmin['id'] ?? $_SESSION['user_id'] ?? 0);
    $actual = (string)($_POST['password_actual'] ?? '');
    $nueva = (string)($_POST['password_nueva'] ?? '');
    $confirmar = (string)($_POST['password_confirmar'] ?? '');
    $returnView = (string)($_POST['return_view'] ?? 'dashboard');
    if (!array_key_exists($returnView, $allowedViews)) {
        $returnView = 'dashboard';
    }

    if ($adminId <= 0) {
        Flash::set('error', 'No se pudo identificar la sesión del administrador.');
    } elseif ($actual === '' || $nueva === '' || $confirmar === '') {
        Flash::set('error', 'Completa todos los campos de contraseña.');
    } elseif (mb_strlen($nueva, 'UTF-8') < 8) {
        Flash::set('error', 'La nueva contraseña debe tener al menos 8 caracteres.');
    } elseif ($nueva !== $confirmar) {
        Flash::set('error', 'La confirmación no coincide con la nueva contraseña.');
    } else {
        try {
            $adminService = new AdminService($pdo);
            $result = $adminService->updateAdminOwnPassword($adminId, $actual, $nueva);
            if (!empty($result['ok'])) {
                session_regenerate_id(true);
                Flash::set('success', (string)($result['message'] ?? 'Contraseña actualizada correctamente.'));
            } else {
                Flash::set('error', (string)($result['message'] ?? 'No se pudo actualizar la contraseña.'));
            }
        } catch (Throwable $ex) {
            Flash::set('error', 'Error interno al actualizar la contraseña.');
        }
    }

    header('Location: admin.php?view=' . urlencode($returnView));
    exit;
}

$view = (string)($_GET['view'] ?? 'dashboard');
if (!array_key_exists($view, $allowedViews)) {
    $view = 'dashboard';
}

// Execute view (views handle their own POST+CSRF actions and PRG redirects)
ob_start();
require SRC_PATH . '/Views/Admin/' . $view . '.php';
$content = ob_get_clean();

// Sidebar notification badges
$pendingLotes = 0;
$newConsultas = 0;
$pendingOrdenes = 0;
try {
    $pendingBatchCount = (int)$pdo->query("SELECT COUNT(*) FROM prestamo_lotes WHERE estado IN ('pendiente','parcial')")->fetchColumn();
    $pendingOrphanGroups = (int)$pdo->query(
        "SELECT COUNT(*) FROM (
            SELECT 1 FROM prestamos WHERE lote_id IS NULL AND estado = 'pendiente' GROUP BY bailarin_id, funcion_id
         ) t"
    )->fetchColumn();
    $pendingLotes = $pendingBatchCount + $pendingOrphanGroups;
} catch (Throwable $ignored) {}
try {
    $newConsultas = (int)$pdo->query("SELECT COUNT(*) FROM consultas_whatsapp WHERE estado = 'nueva'")->fetchColumn();
} catch (Throwable $ignored) {}
try {
    $pendingOrdenes = (int)$pdo->query("SELECT COUNT(*) FROM ordenes_taquilla WHERE estado = 'pendiente'")->fetchColumn();
} catch (Throwable $ignored) {}

$currentUser = Auth::user() ?? [];
$adminName = (string)($currentUser['nombre'] ?? $currentUser['name'] ?? $_SESSION['name'] ?? 'Administrador');
$adminInitial = mb_strtoupper(mb_substr($adminName, 0, 1, 'UTF-8'), 'UTF-8');

$flashes = Flash::getAll();
$queuedToasts = [];
foreach ($flashes as $f) {
    $type = (string)($f['type'] ?? 'info');
    $msg = (string)($f['message'] ?? '');
    if ($msg !== '') {
        $queuedToasts[] = ['type' => $type, 'message' => $msg];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($allowedViews[$view]) ?> — Admin BFC</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/tokens.css">
    <link rel="stylesheet" href="css/panel.css">
</head>
<body>
    <div class="admin-shell">
        <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar(false)"></div>

        <aside class="admin-sidebar" id="adminSidebar" aria-label="Navegación administrativa">
            <div class="sidebar-brand">
                <a href="admin.php?view=dashboard" class="sidebar-brand-link">
                    <div class="brand-monogram">BFC</div>
                    <div class="brand-text-wrap">
                        <strong>Panel BFC</strong>
                        <span>Gestión v2.0</span>
                    </div>
                </a>
                <button type="button" class="drawer-close-btn" onclick="toggleSidebar(false)" aria-label="Cerrar menú">&times;</button>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section-label">Principal</div>
                <a href="admin.php?view=dashboard" class="sidebar-link <?= $view === 'dashboard' ? 'active' : '' ?>">
                    <span class="sidebar-link-main">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"/></svg>
                        Dashboard
                    </span>
                </a>

                <div class="nav-section-label">Vestuario</div>
                <a href="admin.php?view=vestuarios" class="sidebar-link <?= $view === 'vestuarios' ? 'active' : '' ?>">
                    <span class="sidebar-link-main">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        Vestuarios
                    </span>
                </a>
                <a href="admin.php?view=danzas" class="sidebar-link <?= $view === 'danzas' ? 'active' : '' ?>">
                    <span class="sidebar-link-main">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        Danzas (Trajes)
                    </span>
                </a>
                <a href="admin.php?view=prestamos" class="sidebar-link <?= $view === 'prestamos' ? 'active' : '' ?>">
                    <span class="sidebar-link-main">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        Préstamos
                    </span>
                    <?php if ($pendingLotes > 0): ?>
                        <span class="sidebar-badge"><?= $pendingLotes ?></span>
                    <?php endif; ?>
                </a>

                <div class="nav-section-label">Compañía</div>
                <a href="admin.php?view=bailarines" class="sidebar-link <?= $view === 'bailarines' ? 'active' : '' ?>">
                    <span class="sidebar-link-main">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Bailarines
                    </span>
                </a>
                <a href="admin.php?view=funciones" class="sidebar-link <?= $view === 'funciones' ? 'active' : '' ?>">
                    <span class="sidebar-link-main">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Funciones
                    </span>
                </a>
                <a href="admin.php?view=escenarios" class="sidebar-link <?= $view === 'escenarios' ? 'active' : '' ?>">
                    <span class="sidebar-link-main">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        Teatros y Escenarios
                    </span>
                </a>
                <a href="admin.php?view=taquilla" class="sidebar-link <?= $view === 'taquilla' ? 'active' : '' ?>">
                    <span class="sidebar-link-main">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                        Taquilla
                    </span>
                    <?php if ($pendingOrdenes > 0): ?>
                        <span class="sidebar-badge"><?= $pendingOrdenes ?></span>
                    <?php endif; ?>
                </a>
                <a href="admin.php?view=consultas" class="sidebar-link <?= $view === 'consultas' ? 'active' : '' ?>">
                    <span class="sidebar-link-main">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                        Consultas
                    </span>
                    <?php if ($newConsultas > 0): ?>
                        <span class="sidebar-badge"><?= $newConsultas ?></span>
                    <?php endif; ?>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <div class="user-avatar"><?= $e($adminInitial) ?></div>
                    <div class="user-meta">
                        <strong><?= $e($adminName) ?></strong>
                        <span>Administrador</span>
                    </div>
                </div>
                <a href="index.php" class="sidebar-link">
                    <span class="sidebar-link-main">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        Ver Sitio Público
                    </span>
                </a>
                <button
                    type="button"
                    class="sidebar-link"
                    style="width:100%; background:none; border:none; text-align:left; cursor:pointer; font-family:inherit;"
                    onclick="toggleSidebar(false); openModal('adminPasswordModal');"
                >
                    <span class="sidebar-link-main">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        Contraseña
                    </span>
                </button>
                <a href="logout.php" class="sidebar-link">
                    <span class="sidebar-link-main">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        Cerrar Sesión
                    </span>
                </a>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <div class="topbar-left">
                    <button type="button" class="menu-toggle" onclick="toggleSidebar(true)" aria-label="Abrir menú">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <span class="topbar-title"><?= $e($allowedViews[$view]) ?></span>
                </div>
                <div class="topbar-actions">
                    <a href="taquilla.php" class="btn btn-outline btn-sm">Ver Taquilla</a>
                    <a href="logout.php" class="btn btn-dark btn-sm">Salir</a>
                </div>
            </header>

            <main class="admin-content">
                <?php foreach ($flashes as $f): ?>
                    <?php
                        $fType = (string)($f['type'] ?? 'info');
                        $cssType = in_array($fType, ['success', 'error', 'danger', 'warning', 'info'], true) ? $fType : 'info';
                    ?>
                    <div class="alert alert-<?= $e($cssType) ?>" role="status">
                        <span><?= $e($f['message'] ?? '') ?></span>
                    </div>
                <?php endforeach; ?>

                <?= $content ?>
            </main>
        </div>
    </div>

    <!-- Modal Cambiar Contraseña del Administrador -->
    <div id="adminPasswordModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="adminPasswordModalTitle">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="adminPasswordModalTitle">Cambiar Contraseña</h3>
                <button type="button" class="modal-close" onclick="closeModal('adminPasswordModal')" aria-label="Cerrar">&times;</button>
            </div>
            <form method="POST" action="admin.php" autocomplete="off">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="cambiar_password">
                <input type="hidden" name="return_view" value="<?= $e($view) ?>">

                <div class="form-group">
                    <label for="admPwdActual">Contraseña Actual *</label>
                    <div class="password-wrapper">
                        <input type="password" id="admPwdActual" name="password_actual" required autocomplete="current-password">
                        <button type="button" class="password-toggle" onclick="togglePasswordVisibility('admPwdActual', this)">Mostrar</button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="admPwdNueva">Nueva Contraseña * (mín. 8 caracteres)</label>
                    <div class="password-wrapper">
                        <input type="password" id="admPwdNueva" name="password_nueva" required minlength="8" autocomplete="new-password">
                        <button type="button" class="password-toggle" onclick="togglePasswordVisibility('admPwdNueva', this)">Mostrar</button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="admPwdConfirmar">Confirmar Nueva Contraseña *</label>
                    <div class="password-wrapper">
                        <input type="password" id="admPwdConfirmar" name="password_confirmar" required minlength="8" autocomplete="new-password">
                        <button type="button" class="password-toggle" onclick="togglePasswordVisibility('admPwdConfirmar', this)">Mostrar</button>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('adminPasswordModal')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Actualizar Contraseña</button>
                </div>
            </form>
        </div>
    </div>

    <div class="toast-container" id="toastContainer"></div>
    <script>
        window.BFC_TOASTS = <?= json_encode($queuedToasts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    </script>
    <script src="js/wardrobe.js"></script>
</body>
</html>
