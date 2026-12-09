<?php
require 'includes/db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') verify_csrf_or_fail();

Auth::requireBailarin();

$bailarin_id = (int)$_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_perfil'])) {
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $telefono = trim((string)($_POST['telefono'] ?? ''));
    $genero = (string)($_POST['genero'] ?? 'Otro');
    if ($nombre === '' || strlen($nombre) > 100 || strlen($email) > 100 || strlen($telefono) > 20 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($genero, ['M','F','Otro'], true)) {
        mutation_response('bailarin.php', 'Revisa los datos del perfil e inténtalo otra vez.', 'error');
    }
    $stmt = $pdo->prepare('SELECT id FROM bailarines WHERE email = ? AND id <> ?'); $stmt->execute([$email, $bailarin_id]);
    if ($stmt->fetch()) mutation_response('bailarin.php', 'Ese email ya está registrado.', 'error');
    $stmt = $pdo->prepare('UPDATE bailarines SET nombre = ?, email = ?, telefono = ?, genero = ? WHERE id = ?');
    $stmt->execute([$nombre, $email, $telefono, $genero, $bailarin_id]);
    $_SESSION['name'] = $nombre;
    mutation_response('bailarin.php', 'Perfil actualizado correctamente.');
}

$mensaje = '';
$flashMessage = []; foreach (['success','error'] as $flashType) { $notice=flash($flashType); if ($notice !== null) $flashMessage[$flashType]=$notice; }

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['solicitar_prestamo'])) {
    $vestuario_id = filter_var($_POST['vestuario_id'] ?? null, FILTER_VALIDATE_INT);
    $funcion_id = filter_var($_POST['funcion_id'] ?? null, FILTER_VALIDATE_INT);
    $observaciones = trim((string)($_POST['observaciones'] ?? ''));
    if (!$vestuario_id || !$funcion_id || strlen($observaciones) > 60000) {
        mutation_response('bailarin.php', 'Revisa los datos de la solicitud e inténtalo nuevamente.', 'error');
    }

    $stmt = $pdo->prepare("SELECT cantidad_disponible FROM vestuarios WHERE id = ?");
    $stmt->execute([$vestuario_id]);
    $vestuario = $stmt->fetch();

    if ($vestuario && $vestuario['cantidad_disponible'] > 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO prestamos (bailarin_id, vestuario_id, funcion_id, estado, observaciones) VALUES (?, ?, ?, 'pendiente', ?)");
            $stmt->execute([$bailarin_id, $vestuario_id, $funcion_id, $observaciones]);
            mutation_response('bailarin.php', 'Solicitud enviada con éxito. Pendiente de aprobación.');
        } catch (Exception $e) {
            mutation_response('bailarin.php', 'Error al solicitar préstamo.', 'error');
        }
    } else {
        mutation_response('bailarin.php', 'Este vestuario no está disponible.', 'error');
    }
}

// Fetch Data
$query = "SELECT * FROM vestuarios WHERE cantidad_disponible > 0";
$params = [];

if (isset($_GET['q']) && !empty($_GET['q'])) {
    $query .= " AND nombre LIKE ?";
    $params[] = "%" . $_GET['q'] . "%";
}

if (isset($_GET['genero']) && !empty($_GET['genero']) && $_GET['genero'] != 'all') {
    $query .= " AND genero = ?";
    $params[] = $_GET['genero'];
}

if (isset($_GET['talla']) && !empty($_GET['talla'])) {
    $query .= " AND talla LIKE ?";
    $params[] = "%" . $_GET['talla'] . "%";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$vestuarios = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM funciones WHERE fecha >= CURDATE() ORDER BY fecha ASC");
$funciones = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT p.*, v.nombre as vestuario, v.imagen as v_imagen, f.nombre as funcion, f.fecha as f_fecha
                       FROM prestamos p
                       JOIN vestuarios v ON p.vestuario_id = v.id
                       JOIN funciones f ON p.funcion_id = f.id
                       WHERE p.bailarin_id = ?
                       ORDER BY p.fecha_solicitud DESC");
$stmt->execute([$bailarin_id]);
$mis_prestamos = $stmt->fetchAll();

$nombre_bailarin = $_SESSION['name'];
$perfilStmt = $pdo->prepare('SELECT nombre, email, telefono, genero FROM bailarines WHERE id = ?'); $perfilStmt->execute([$bailarin_id]); $perfil = $perfilStmt->fetch() ?: ['nombre'=>$nombre_bailarin,'email'=>'','telefono'=>'','genero'=>'Otro'];
$activeLoans = array_values(array_filter($mis_prestamos, fn($loan) => $loan['estado'] === 'aprobado'));
$historyLoans = array_values(array_filter($mis_prestamos, fn($loan) => $loan['estado'] !== 'aprobado'));
$inicial = strtoupper(substr($nombre_bailarin, 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Bailarín - BFC</title>
    <link rel="stylesheet" href="css/style.css?v=3">
    <link rel="stylesheet" href="css/dashboard.css?v=3">
</head>
<body class="dancer-page">
    <header class="main-header">
        <h1 class="logo">BFC <span>Panel</span></h1>
        <div class="user-menu">
            <div class="user-info" onclick="toggleDropdown()">
                <div class="user-avatar"><?php echo e($inicial); ?></div>
                <span class="user-name"><?php echo htmlspecialchars($nombre_bailarin); ?></span>
                <svg style="width:16px;height:16px;color:white;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </div>
            <div class="dropdown-menu" id="userDropdown">
                <a href="#" onclick="confirmLogout()">Cerrar Sesión</a>
            </div>
        </div>
    </header>

    <?php foreach ($flashMessage as $kind => $notice): ?><script>document.addEventListener('DOMContentLoaded',()=>showToast(<?php echo json_encode($notice, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>, <?php echo json_encode($kind === 'error' ? 'error' : 'success'); ?>));</script><?php endforeach; ?>

    <section class="profile-summary card" aria-labelledby="profileTitle">
        <div class="profile-avatar" aria-hidden="true"><?= e($inicial) ?></div>
        <div><h2 id="profileTitle"><?= e($perfil['nombre']) ?></h2><p><?= e($perfil['email']) ?><?= $perfil['telefono'] ? ' · '.e($perfil['telefono']) : '' ?></p></div>
        <button type="button" class="btn-submit" data-modal-open="profileModal">Actualizar datos</button>
    </section>
    <section class="active-loans" aria-labelledby="activeLoansTitle">
        <h2 id="activeLoansTitle">Préstamos activos</h2>
        <?php if (!$activeLoans): ?><?php $title='No tienes préstamos activos'; $description='Las solicitudes aprobadas aparecerán aquí.'; require 'includes/components/empty_state.php'; ?>
        <?php else: ?><div class="active-loan-grid">
        <?php foreach ($activeLoans as $loan): $pastFunction = strtotime($loan['f_fecha']) < strtotime('today'); ?>
            <article class="active-loan-card <?= $pastFunction ? 'needs-review' : 'on-time' ?>">
                <?php $status=$loan['estado']; require 'includes/components/badge.php'; ?>
                <h3><?= e($loan['vestuario']) ?></h3><p><?= e($loan['funcion']) ?> · <?= e(date('d/m/Y H:i', strtotime($loan['f_fecha']))) ?></p>
                <p class="loan-signal"><?= $pastFunction ? 'Función pasada · verificar devolución' : 'Préstamo activo para una función próxima' ?></p>
            </article>
        <?php endforeach; ?></div><?php endif; ?>
    </section>
    <div class="dashboard-grid">
        <!-- Main Content - Catalog -->
        <div class="main-content">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Catálogo de Vestuario</h2>
                </div>

                <!-- Filters -->
                <form method="GET" class="filter-bar">
                    <input type="text" name="q" placeholder="Buscar vestuario..." value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>" style="flex: 1; min-width: 150px;">
                    <select name="genero">
                        <option value="all">Todos los géneros</option>
                        <option value="Hombre" <?php echo isset($_GET['genero']) && $_GET['genero'] == 'Hombre' ? 'selected' : ''; ?>>Hombre</option>
                        <option value="Mujer" <?php echo isset($_GET['genero']) && $_GET['genero'] == 'Mujer' ? 'selected' : ''; ?>>Mujer</option>
                        <option value="Unisex" <?php echo isset($_GET['genero']) && $_GET['genero'] == 'Unisex' ? 'selected' : ''; ?>>Unisex</option>
                    </select>
                    <button type="submit" class="btn-request" style="width: auto; padding: 0.5rem 1.5rem;">Buscar</button>
                    <?php if(isset($_GET['q']) || (isset($_GET['genero']) && $_GET['genero'] != 'all')): ?>
                    <a href="bailarin.php" class="btn-request" style="width: auto; padding: 0.5rem 1.5rem; background: #6b7280; text-decoration: none;">Limpiar</a>
                    <?php endif; ?>
                </form>

                <!-- Costume Grid -->
                <?php if (empty($vestuarios)): ?>
                    <div class="empty-state">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                        <p>No hay vestuarios disponibles</p>
                    </div>
                <?php else: ?>
                    <div class="costume-grid">
                        <?php foreach ($vestuarios as $v): ?>
                            <div class="costume-card">
                                <div class="costume-img">
                                    <?php $filename=$v['imagen'] ?? null; $alt=$v['nombre']; $size=220; require 'includes/components/media_thumb.php'; ?>
                                </div>
                                <div class="costume-info">
                                    <h3 class="costume-name"><?php echo htmlspecialchars($v['nombre']); ?></h3>
                                    <div class="costume-details">
                                        <span class="costume-badge"><?php echo htmlspecialchars($v['talla']); ?></span>
                                        <span class="costume-badge"><?php echo e($v['genero']); ?></span>
                                    </div>
                                    <div class="costume-stock">
                                        Disponibles: <span><?php echo (int)$v['cantidad_disponible']; ?></span> / <?php echo (int)$v['cantidad_total']; ?>
                                    </div>

                                    <button type="button" class="btn-request" data-request-vestuario data-id="<?= (int)$v['id'] ?>" data-nombre="<?= e($v['nombre']) ?>" data-stock="<?= (int)$v['cantidad_disponible'] ?>">
                                        Solicitar Préstamo
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar - My Requests -->
        <div class="sidebar">
            <div class="card">
                <h2 class="card-title" style="margin-bottom: 1.5rem;">Historial y solicitudes</h2>

                <?php if (empty($historyLoans)): ?>
                    <?php $title='Aún no tienes solicitudes'; $description='Tus solicitudes de vestuario aparecerán aquí.'; require 'includes/components/empty_state.php'; ?>
                <?php else: ?>
                    <div class="requests-list">
                        <?php foreach ($historyLoans as $p): ?>
                            <div class="request-item">
                                <div class="request-item-header">
                                    <div>
                                        <div class="request-vestuario"><?php echo htmlspecialchars($p['vestuario']); ?></div>
                                        <div class="request-funcion"><?php echo htmlspecialchars($p['funcion']); ?></div>
                                    </div>
                                    <?php $status=$p['estado']; require 'includes/components/badge.php'; ?>
                                </div>
                                <?php if($p['observaciones']): ?>
                                <div class="request-details">
                                    <strong>Obs:</strong> <?php echo htmlspecialchars($p['observaciones']); ?>
                                </div>
                                <?php endif; ?>
                                <div class="request-date">
                                    Solicitado: <?php echo date('d/m/Y H:i', strtotime($p['fecha_solicitud'])); ?>
                                    <?php if($p['fecha_devolucion']): ?>
                                    <br>Devuelto: <?php echo date('d/m/Y', strtotime($p['fecha_devolucion'])); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php ob_start(); ?>
    <form method="POST" class="profile-form"><?= csrf_field() ?>
      <label>Nombre<input name="nombre" value="<?= e($perfil['nombre']) ?>" maxlength="100" required></label>
      <label>Email<input type="email" name="email" value="<?= e($perfil['email']) ?>" maxlength="100" required></label>
      <label>Teléfono<input name="telefono" value="<?= e($perfil['telefono']) ?>" maxlength="20"></label>
      <label>Género<select name="genero"><option value="M" <?= $perfil['genero']==='M'?'selected':'' ?>>Masculino</option><option value="F" <?= $perfil['genero']==='F'?'selected':'' ?>>Femenino</option><option value="Otro" <?= $perfil['genero']==='Otro'?'selected':'' ?>>Otro</option></select></label>
      <button class="btn-submit" type="submit" name="actualizar_perfil">Guardar cambios</button>
      <button class="btn-cancel" type="button" data-modal-close>Cancelar</button>
    </form>
    <?php $content=ob_get_clean(); $modalId='profileModal'; $title='Actualizar datos personales'; $modalClass=''; require 'includes/components/modal.php'; ?>

    <!-- Request Modal -->
    <div id="requestModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="requestTitle" tabindex="-1">
        <div class="modal-content">
            <h3 class="modal-title" id="requestTitle">Confirmar Solicitud</h3>
            <div class="modal-summary">
                <div class="modal-summary-row">
                    <span class="modal-summary-label">Vestuario</span>
                    <span class="modal-summary-value" id="modalVestuario"></span>
                </div>
                <div class="modal-summary-row">
                    <span class="modal-summary-label">Disponibles</span>
                    <span class="modal-summary-value" id="modalStock"></span>
                </div>
                <div class="modal-summary-row">
                    <span class="modal-summary-label">Función</span>
                    <span class="modal-summary-value" id="modalFuncion"></span>
                </div>
                <div class="modal-summary-row">
                    <span class="modal-summary-label">Observaciones</span>
                    <span class="modal-summary-value" id="modalObservaciones">-</span>
                </div>
            </div>
            <form method="POST" id="modalForm">
                <?= csrf_field() ?>
                <input type="hidden" name="vestuario_id" id="modalVestuarioId">
                <div class="request-form" style="margin-bottom: 1rem;">
                    <select name="funcion_id" id="modalFuncionSelect" required>
                        <option value="">Seleccionar Función *</option>
                        <?php foreach ($funciones as $f): ?>
                            <option value="<?php echo (int)$f['id']; ?>"><?php echo e($f['nombre']); ?> (<?php echo date('d/m/Y', strtotime($f['fecha'])); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <textarea name="observaciones" id="modalObservacionesInput" placeholder="Observaciones (opcional)" rows="2"></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancelar</button>
                    <button type="submit" name="solicitar_prestamo" class="btn-confirm">Confirmar Solicitud</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Logout Modal -->
    <div id="logoutModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="logoutTitle" tabindex="-1">
        <div class="modal-content" style="max-width: 350px; text-align: center;">
            <h3 class="modal-title" id="logoutTitle">¿Cerrar Sesión?</h3>
            <p style="color: var(--text-muted); margin-bottom: 1.5rem;">¿Estás seguro de que deseas cerrar tu sesión?</p>
            <div class="modal-actions">
                <button class="btn-cancel" onclick="closeLogoutModal()">Cancelar</button>
                <form method="POST" action="logout.php"><?= csrf_field() ?><button type="submit" class="btn-confirm">Sí, Cerrar</button></form>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <script>
        // Dropdown
        function toggleDropdown() {
            document.getElementById('userDropdown').classList.toggle('show');
        }
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.user-info')) {
                document.getElementById('userDropdown').classList.remove('show');
            }
        });

        // Request Modal
        function openRequestModal(id, nombre, stock) {
            document.getElementById('modalVestuario').textContent = nombre;
            document.getElementById('modalStock').textContent = stock;
            document.getElementById('modalVestuarioId').value = id;
            document.getElementById('modalObservaciones').textContent = document.getElementById('modalObservacionesInput').value || '-';
            document.getElementById('requestModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('requestModal').classList.remove('active');
        }

        document.getElementById('modalObservacionesInput').addEventListener('input', function() {
            document.getElementById('modalObservaciones').textContent = this.value || '-';
        });

        // Logout Modal
        function confirmLogout() {
            document.getElementById('logoutModal').classList.add('active');
            document.getElementById('userDropdown').classList.remove('show');
        }
        function closeLogoutModal() {
            document.getElementById('logoutModal').classList.remove('active');
        }

        // Close modals on backdrop click
        document.getElementById('requestModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
        document.getElementById('logoutModal').addEventListener('click', function(e) {
            if (e.target === this) closeLogoutModal();
        });

        // Toast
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
