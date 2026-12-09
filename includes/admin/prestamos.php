<?php
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') verify_csrf_or_fail();
// includes/admin/prestamos.php

// Handle state changes transactionally to prevent duplicate inventory adjustments.
if (isset($_POST['loan_action'], $_POST['loan_id'])) {
    $id = filter_var($_POST['loan_id'], FILTER_VALIDATE_INT);
    $action = (string)$_POST['loan_action'];
    if (!$id || !in_array($action, ['approve', 'return'], true)) { http_response_code(400); exit('Acción inválida'); }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT * FROM prestamos WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $prestamo = $stmt->fetch();
        $expected = $action === 'approve' ? 'pendiente' : 'aprobado';
        if (!$prestamo || $prestamo['estado'] !== $expected) {
            $pdo->rollBack();
            mutation_response('admin.php?view=prestamos', 'El préstamo ya cambió de estado. Actualiza la lista.', 'error');
        }

        if ($action === 'approve') {
            $stock = $pdo->prepare('UPDATE vestuarios SET cantidad_disponible = cantidad_disponible - 1 WHERE id = ? AND cantidad_disponible > 0');
            $stock->execute([$prestamo['vestuario_id']]);
            if ($stock->rowCount() !== 1) { $pdo->rollBack(); mutation_response('admin.php?view=prestamos', 'No hay unidades disponibles para aprobar esta solicitud.', 'error'); }
            $change = $pdo->prepare("UPDATE prestamos SET estado = 'aprobado' WHERE id = ? AND estado = 'pendiente'");
            $change->execute([$id]);
        } else {
            $change = $pdo->prepare("UPDATE prestamos SET estado = 'devuelto', fecha_devolucion = NOW() WHERE id = ? AND estado = 'aprobado'");
            $change->execute([$id]);
            if ($change->rowCount() === 1) {
                $stock = $pdo->prepare('UPDATE vestuarios SET cantidad_disponible = cantidad_disponible + 1 WHERE id = ?');
                $stock->execute([$prestamo['vestuario_id']]);
            }
        }
        if ($change->rowCount() !== 1) { $pdo->rollBack(); mutation_response('admin.php?view=prestamos', 'No se pudo actualizar el estado del préstamo.', 'error'); }
        $pdo->commit();
        mutation_response('admin.php?view=prestamos', $action === 'approve' ? 'Préstamo aprobado.' : 'Vestuario marcado como devuelto.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($e->getMessage());
        mutation_response('admin.php?view=prestamos', 'No se pudo completar la acción.', 'error');
    }
}

// Filter
$filter_estado = isset($_GET['estado']) ? $_GET['estado'] : 'all';

$sql = "SELECT p.*, b.nombre as bailarin, v.nombre as vestuario, f.nombre as funcion, v.imagen as v_imagen
        FROM prestamos p
        JOIN bailarines b ON p.bailarin_id = b.id
        JOIN vestuarios v ON p.vestuario_id = v.id
        JOIN funciones f ON p.funcion_id = f.id";

if (!in_array($filter_estado, ['all','pendiente','aprobado','devuelto','rechazado'], true)) $filter_estado = 'all';
if ($filter_estado !== 'all') { $sql .= ' WHERE p.estado = ? ORDER BY p.fecha_solicitud DESC'; $stmt = $pdo->prepare($sql); $stmt->execute([$filter_estado]); $prestamos = $stmt->fetchAll(); } else { $sql .= ' ORDER BY p.fecha_solicitud DESC'; $prestamos = $pdo->query($sql)->fetchAll(); }
?>

<div class="section-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <h2 style="margin: 0;">Gestión de Préstamos</h2>
</div>

<div class="filter-bar">
    <form method="GET" style="display: flex; gap: 0.5rem; align-items: center;">
        <input type="hidden" name="view" value="prestamos">
        <label for="loanStateFilter" style="font-size: 0.875rem; font-weight: 500;">Filtrar por estado:</label>
        <select id="loanStateFilter" name="estado" onchange="this.form.submit()" style="min-width: 140px;">
            <option value="all" <?php echo $filter_estado == 'all' ? 'selected' : ''; ?>>Todos</option>
            <option value="pendiente" <?php echo $filter_estado == 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
            <option value="aprobado" <?php echo $filter_estado == 'aprobado' ? 'selected' : ''; ?>>Aprobado</option>
            <option value="devuelto" <?php echo $filter_estado == 'devuelto' ? 'selected' : ''; ?>>Devuelto</option>
            <option value="rechazado" <?php echo $filter_estado == 'rechazado' ? 'selected' : ''; ?>>Rechazado</option>
        </select>
        <?php if($filter_estado != 'all'): ?>
        <a href="admin.php?view=prestamos" class="btn-submit" style="padding: 0.5rem 1rem; background: #6b7280; text-decoration: none;">Limpiar</a>
        <?php endif; ?>
    </form>
</div>

<?php $tableSelector='#adminTable'; $searchLabel='Buscar préstamo'; $filters=['Estado'=>['column'=>4,'values'=>['pendiente'=>'Pendiente','aprobado'=>'Aprobado','devuelto'=>'Devuelto','rechazado'=>'Rechazado']]]; require 'includes/components/table_toolbar.php'; ?>
<table id="adminTable" data-table-enhanced="true">
    <thead>
        <tr>
            <th>Bailarín</th>
            <th>Vestuario</th>
            <th>Función</th>
            <th>Observaciones</th>
            <th>Estado</th>
            <th>Fecha</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($prestamos as $p): ?>
            <tr>
                <td>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <div style="width: 32px; height: 32px; background: var(--accent-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 0.75rem; font-weight: 600;">
                            <?php echo strtoupper(substr($p['bailarin'], 0, 1)); ?>
                        </div>
                        <span><?php echo htmlspecialchars($p['bailarin']); ?></span>
                    </div>
                </td>
                <td>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
<?php $filename=$p['v_imagen'] ?? null; $alt=$p['vestuario']; $size=36; require 'includes/components/media_thumb.php'; ?>
                        <?php echo htmlspecialchars($p['vestuario']); ?>
                    </div>
                </td>
                <td><?php echo htmlspecialchars($p['funcion']); ?></td>
                <td style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($p['observaciones']); ?>">
                    <?php echo htmlspecialchars($p['observaciones'] ?: '-'); ?>
                </td>
                <td>
                    <?php
                    $badge_class = '';
                    switch($p['estado']) {
                        case 'pendiente': $badge_class = 'badge-pending'; break;
                        case 'aprobado': $badge_class = 'badge-approved'; break;
                        case 'devuelto': $badge_class = 'badge-returned'; break;
                        case 'rechazado': $badge_class = 'badge-rejected'; break;
                    }
                    ?>
                    <span class="badge <?php echo e($badge_class); ?>"><?php echo e(LOAN_STATUS[$p['estado']] ?? ucfirst($p['estado'])); ?></span>
                </td>
                <td>
                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                        <?php echo date('d/m/Y', strtotime($p['fecha_solicitud'])); ?>
                    </div>
                </td>
                <td>
                    <?php if ($p['estado'] == 'pendiente'): ?>
                        <form method="POST" data-confirm="¿Aprobar este préstamo?" style="display:inline"><?= csrf_field() ?><input type="hidden" name="loan_id" value="<?= (int)$p['id'] ?>"><button type="submit" name="loan_action" value="approve" class="action-btn" style="background: var(--success-color);" title="Aprobar">
                            <svg style="width:14px;height:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            Aprobar
                        </button></form>
                    <?php elseif ($p['estado'] == 'aprobado'): ?>
                        <form method="POST" data-confirm="¿Marcar este préstamo como devuelto?" style="display:inline"><?= csrf_field() ?><input type="hidden" name="loan_id" value="<?= (int)$p['id'] ?>"><button type="submit" name="loan_action" value="return" class="action-btn" style="background: var(--info-color);" title="Marcar devuelto">
                            <svg style="width:14px;height:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            Devolver
                        </button></form>
                    <?php else: ?>
                        <span style="color: var(--text-muted); font-size: 0.75rem;">Completado</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
