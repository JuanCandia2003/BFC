<?php
declare(strict_types=1);

use Src\Core\Csrf;
use Src\Core\Flash;

$e = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string)($_POST['action'] ?? '');
    $ordenId = (int)($_POST['orden_id'] ?? 0);

    if ($ordenId > 0 && in_array($action, ['confirmar', 'cancelar'], true)) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT * FROM ordenes_taquilla WHERE id = ? FOR UPDATE");
            $stmt->execute([$ordenId]);
            $orden = $stmt->fetch();

            if (!$orden) {
                $pdo->rollBack();
                Flash::set('error', 'Orden no encontrada.');
            } elseif ($action === 'confirmar') {
                if ($orden['estado'] !== 'pendiente') {
                    $pdo->rollBack();
                    Flash::set('warning', 'Solo se pueden confirmar órdenes pendientes.');
                } else {
                    $pdo->prepare("UPDATE ordenes_taquilla SET estado = 'confirmada' WHERE id = ?")->execute([$ordenId]);
                    $pdo->prepare("UPDATE boletos SET estado = 'vendido' WHERE orden_id = ? AND estado = 'reservado'")->execute([$ordenId]);
                    $pdo->prepare("UPDATE pagos SET estado = 'aprobado' WHERE orden_id = ?")->execute([$ordenId]);
                    $pdo->commit();
                    Flash::set('success', "Venta confirmada para la reserva {$orden['codigo_reserva']}.");
                }
            } elseif ($action === 'cancelar') {
                $pdo->prepare("UPDATE ordenes_taquilla SET estado = 'cancelada' WHERE id = ?")->execute([$ordenId]);
                // Mark boletos as cancelado and clear butaca_id to free UNIQUE(funcion_id, butaca_id) while preserving audit history
                $pdo->prepare("UPDATE boletos SET estado = 'cancelado', butaca_id = NULL WHERE orden_id = ?")->execute([$ordenId]);
                $pdo->prepare("UPDATE pagos SET estado = 'rechazado' WHERE orden_id = ?")->execute([$ordenId]);
                $pdo->commit();
                Flash::set('success', "Reserva {$orden['codigo_reserva']} cancelada y butacas liberadas.");
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            Flash::set('error', 'Error al procesar la orden de taquilla.');
        }
        header('Location: admin.php?view=taquilla');
        exit;
    }
}

$estadoFilter = (string)($_GET['estado'] ?? 'all');
$funcionFilter = (int)($_GET['funcion_id'] ?? 0);

// Seat map summary per active ticketing function
$resumenFunciones = $pdo->query(
    "SELECT f.id, f.nombre, f.fecha, esc.nombre AS escenario_nombre,
            (SELECT COUNT(*) FROM escenario_butacas eb WHERE eb.escenario_id = f.escenario_id AND eb.activa = 1) AS total_butacas,
            (SELECT COUNT(*) FROM boletos b WHERE b.funcion_id = f.id AND b.estado = 'vendido') AS vendidas,
            (SELECT COUNT(*) FROM boletos b WHERE b.funcion_id = f.id AND b.estado = 'reservado') AS reservadas,
            (SELECT COUNT(*) FROM bloqueos_butacas bl WHERE bl.funcion_id = f.id) AS bloqueadas
     FROM funciones f
     LEFT JOIN escenarios esc ON esc.id = f.escenario_id
     WHERE f.activo = 1 AND f.taquilla_activa = 1
     ORDER BY f.fecha ASC"
)->fetchAll();

$funcionesList = $pdo->query("SELECT id, nombre, fecha FROM funciones WHERE activo = 1 ORDER BY fecha DESC")->fetchAll();

$sql = "SELECT o.*, f.nombre AS funcion_nombre, f.fecha AS funcion_fecha,
        (SELECT COUNT(*) FROM boletos b WHERE b.orden_id = o.id) AS total_boletos
        FROM ordenes_taquilla o
        JOIN funciones f ON f.id = o.funcion_id
        WHERE 1=1";
$params = [];
if (in_array($estadoFilter, ['pendiente', 'confirmada', 'cancelada', 'expirada'], true)) {
    $sql .= " AND o.estado = ?";
    $params[] = $estadoFilter;
}
if ($funcionFilter > 0) {
    $sql .= " AND o.funcion_id = ?";
    $params[] = $funcionFilter;
}
$sql .= " ORDER BY o.creado_en DESC LIMIT 80";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ordenes = $stmt->fetchAll();
?>
<div class="page-header">
    <div>
        <h1>Taquilla y Reservas</h1>
        <p>Resumen de ocupación por función y control de órdenes pendientes o confirmadas.</p>
    </div>
    <a href="taquilla.php" class="btn btn-dark">Abrir Mapa Público</a>
</div>

<?php if (!empty($resumenFunciones)): ?>
    <div class="stats-grid">
        <?php foreach ($resumenFunciones as $rf): ?>
            <?php
                $tot = (int)$rf['total_butacas'];
                $vend = (int)$rf['vendidas'];
                $res = (int)$rf['reservadas'];
                $bloq = (int)$rf['bloqueadas'];
                $disp = max(0, $tot - $vend - $res - $bloq);
            ?>
            <div class="stat-card accent-gold">
                <span class="stat-label"><?= $e($rf['nombre']) ?></span>
                <span class="stat-value"><?= $vend ?> / <?= $tot ?></span>
                <span class="stat-sub">
                    Disp: <?= $disp ?> · Res: <?= $res ?> · Bloq: <?= $bloq ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="GET" action="admin.php" class="filter-bar">
    <input type="hidden" name="view" value="taquilla">
    <select name="estado" class="form-control">
        <option value="all" <?= $estadoFilter === 'all' ? 'selected' : '' ?>>Todos los estados</option>
        <option value="pendiente" <?= $estadoFilter === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
        <option value="confirmada" <?= $estadoFilter === 'confirmada' ? 'selected' : '' ?>>Confirmada</option>
        <option value="cancelada" <?= $estadoFilter === 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
        <option value="expirada" <?= $estadoFilter === 'expirada' ? 'selected' : '' ?>>Expirada</option>
    </select>
    <select name="funcion_id" class="form-control">
        <option value="0">Todas las funciones</option>
        <?php foreach ($funcionesList as $fn): ?>
            <option value="<?= (int)$fn['id'] ?>" <?= $funcionFilter === (int)$fn['id'] ? 'selected' : '' ?>>
                <?= $e($fn['nombre']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-dark">Filtrar</button>
    <?php if ($estadoFilter !== 'all' || $funcionFilter > 0): ?>
        <a href="admin.php?view=taquilla" class="btn btn-outline">Limpiar</a>
    <?php endif; ?>
</form>

<?php if (empty($ordenes)): ?>
    <div class="empty-state">
        <strong>No hay órdenes de taquilla registradas.</strong>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Cliente</th>
                    <th>Función</th>
                    <th>Boletos</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ordenes as $o): ?>
                    <tr>
                        <td><strong><?= $e($o['codigo_reserva']) ?></strong></td>
                        <td>
                            <div><?= $e($o['cliente_nombre']) ?></div>
                            <div class="text-xs text-muted"><?= $e($o['cliente_telefono']) ?></div>
                        </td>
                        <td><?= $e($o['funcion_nombre']) ?></td>
                        <td><?= (int)$o['total_boletos'] ?></td>
                        <td><strong>Bs. <?= number_format((float)$o['total'], 2) ?></strong></td>
                        <td><span class="badge badge-<?= $e($o['estado']) ?>"><?= $e($o['estado']) ?></span></td>
                        <td class="text-xs text-muted"><?= date('d/m/Y H:i', strtotime((string)$o['creado_en'])) ?></td>
                        <td>
                            <div class="actions-cell">
                                <?php if ($o['estado'] === 'pendiente'): ?>
                                    <form method="POST" action="admin.php?view=taquilla" class="inline-form">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="confirmar">
                                        <input type="hidden" name="orden_id" value="<?= (int)$o['id'] ?>">
                                        <button type="submit" class="btn btn-success btn-sm">Confirmar Venta</button>
                                    </form>
                                    <form method="POST" action="admin.php?view=taquilla" class="inline-form" data-confirm="¿Cancelar esta reserva y liberar las butacas?">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="cancelar">
                                        <input type="hidden" name="orden_id" value="<?= (int)$o['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Liberar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-xs text-muted">Sin acciones</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
