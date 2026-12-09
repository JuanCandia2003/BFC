<?php
require 'includes/db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') verify_csrf_or_fail();

// Auth Check
Auth::requireAdmin();

$allowedViews = ['dashboard', 'bailarines', 'vestuarios', 'funciones', 'prestamos'];
$view = isset($_GET['view']) && in_array($_GET['view'], $allowedViews, true) ? $_GET['view'] : 'dashboard';

// Get pending loans count (used in header badge)
$stmt = $pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado = 'pendiente'");
$pending_loans = (int)$stmt->fetchColumn();

// Get stats for dashboard
$stmt = $pdo->query("SELECT COUNT(*) FROM bailarines");
$total_bailarines = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COALESCE(SUM(cantidad_total),0) AS total, COALESCE(SUM(cantidad_disponible),0) AS disponible FROM vestuarios");
$inventory = $stmt->fetch();
$total_vestuarios = (int)$inventory['total'];
$available_costumes = (int)$inventory['disponible'];
$active_loans = (int)$pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado = 'aprobado'")->fetchColumn();
$past_function_loans = (int)$pdo->query("SELECT COUNT(*) FROM prestamos p JOIN funciones f ON f.id=p.funcion_id WHERE p.estado='aprobado' AND f.fecha < NOW()")->fetchColumn();

// Get recent loans for dashboard
$recent_loans = $pdo->query("SELECT p.*, b.nombre as bailarin, v.nombre as vestuario
    FROM prestamos p
    JOIN bailarines b ON p.bailarin_id = b.id
    JOIN vestuarios v ON p.vestuario_id = v.id
    ORDER BY p.fecha_solicitud DESC LIMIT 5")->fetchAll();

// Capture content from includes using output buffering
ob_start();

switch($view) {
    case 'bailarines':
        require 'includes/admin/bailarines.php';
        break;
    case 'vestuarios':
        require 'includes/admin/vestuarios.php';
        break;
    case 'funciones':
        require 'includes/admin/funciones.php';
        break;
    case 'prestamos':
        require 'includes/admin/prestamos.php';
        break;
    case 'dashboard':
        ?>
        <h1>Resumen General</h1>

        <div class="stats-grid">
            <?php $label='Bailarines'; $value=$total_bailarines; $trend='Miembros registrados'; $icon='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m18 0v-2a4 4 0 0 0-3-3.87M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-7.87a4 4 0 0 1 0 7.75"/></svg>'; require 'includes/components/kpi_card.php'; ?>
            <?php $label='Inventario total'; $value=$total_vestuarios; $trend='Prendas registradas'; $icon='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m16 3 5 4-3 4-2-1v11H8V10l-2 1-3-4 5-4 4 2 4-2Z"/></svg>'; require 'includes/components/kpi_card.php'; ?>
            <?php $label='Disponibles'; $value=$available_costumes; $trend='Unidades listas para préstamo'; $icon='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m5 12 4 4L19 6"/></svg>'; require 'includes/components/kpi_card.php'; ?>
            <?php $label='Préstamos activos'; $value=$active_loans; $trend='Aprobados pendientes de devolución'; $icon='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 7h16M4 12h16M4 17h10"/></svg>'; require 'includes/components/kpi_card.php'; ?>
            <?php $label='Solicitudes pendientes'; $value=$pending_loans; $trend='Requieren aprobación'; $icon='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>'; require 'includes/components/kpi_card.php'; ?>
            <?php $label='Verificar devolución'; $value=$past_function_loans; $trend='Préstamos de funciones ya realizadas'; $icon='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18.2A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>'; require 'includes/components/kpi_card.php'; ?>
        </div>

        <div class="quick-actions">
            <a href="?view=bailarines" class="quick-action-btn">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                Agregar Bailarín
            </a>
            <a href="?view=vestuarios" class="quick-action-btn">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                Agregar Vestuario
            </a>
            <a href="?view=prestamos" class="quick-action-btn">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                Ver Préstamos
            </a>
        </div>

        <?php if (count($recent_loans) > 0): ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
            <div class="recent-list">
                <h3>Últimos Préstamos</h3>
                <?php foreach ($recent_loans as $loan): ?>
                <div class="recent-item">
                    <div class="recent-item-info">
                        <span class="recent-item-title"><?php echo htmlspecialchars($loan['vestuario']); ?></span>
                        <span class="recent-item-subtitle"><?php echo htmlspecialchars($loan['bailarin']); ?></span>
                    </div>
                    <?php $status=$loan['estado']; require 'includes/components/badge.php'; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
        <?php $title='Aún no hay préstamos'; $description='Las solicitudes recientes aparecerán aquí.'; require 'includes/components/empty_state.php'; ?>
        <?php endif; ?>
        <?php
        break;
    default:
        // Redirect to dashboard if unknown view
        header("Location: admin.php?view=dashboard");
        exit;
}

$content = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - BFC</title>
    <link rel="stylesheet" href="css/style.css?v=3">
    <link rel="stylesheet" href="css/dashboard.css?v=3">
</head>
<body class="admin-page">
    <div class="admin-layout">
        <header class="admin-header">
            <h2>BFC Panel</h2>
            <button class="menu-toggle" id="menuToggle" aria-controls="adminNav" aria-expanded="false" aria-label="Abrir navegación">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <nav id="adminNav" aria-label="Navegación administrativa">
                <a href="?view=dashboard" class="<?php echo $view == 'dashboard' ? 'active' : ''; ?>">
                    <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                    Dashboard
                </a>
                <a href="?view=bailarines" class="<?php echo $view == 'bailarines' ? 'active' : ''; ?>">
                    <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    Bailarines
                </a>
                <a href="?view=vestuarios" class="<?php echo $view == 'vestuarios' ? 'active' : ''; ?>">
                    <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                    Vestuario
                </a>
                <a href="?view=funciones" class="<?php echo $view == 'funciones' ? 'active' : ''; ?>">
                    <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    Funciones
                </a>
                <a href="?view=prestamos" class="nav-badge <?php echo $view == 'prestamos' ? 'active' : ''; ?>" <?php echo $pending_loans > 0 ? 'data-count="'.$pending_loans.'"' : ''; ?>>
                    <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                    Préstamos
                </a>
                <div class="user-section">
                    <div class="user-avatar">A</div>
                    <span class="user-name">Admin</span>
                </div>
                <form method="POST" action="logout.php" class="logout-form"><?= csrf_field() ?><button type="submit" class="logout-link">
                    <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    Cerrar Sesión
                </button></form>
            </nav>
        </header>
        <main class="admin-content">
            <?php foreach (['success','error'] as $flashType): $flashText=flash($flashType); if ($flashText !== null): ?><div class="alert" data-flash data-type="<?= e($flashType) ?>" role="<?= $flashType === 'error' ? 'alert' : 'status' ?>"><?= e($flashText) ?></div><?php endif; endforeach; ?>
            <?php echo $content; ?>
        </main>
    </div>
    <div class="toast-container" id="toastContainer"></div>
    <script>

        function showToast(message, type = 'success') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = 'toast toast-' + type;
            toast.textContent = message;
            container.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }
    </script>
    <script src="js/main.js" defer></script>
</body>
</html>
