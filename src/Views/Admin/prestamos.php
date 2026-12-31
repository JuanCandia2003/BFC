<?php
declare(strict_types=1);

use Src\Core\Csrf;
use Src\Core\Flash;

$e = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

// Helper: recalculate parent lote status
$syncLoteEstado = static function (PDO $pdo, int $loteId): void {
    if ($loteId <= 0) return;
    $stmt = $pdo->prepare("SELECT estado FROM prestamos WHERE lote_id = ?");
    $stmt->execute([$loteId]);
    $states = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (empty($states)) return;

    $unique = array_unique($states);
    if (count($unique) === 1) {
        $newState = (string)$unique[0];
    } elseif (in_array('pendiente', $states, true)) {
        $newState = 'parcial';
    } elseif (in_array('aprobado', $states, true)) {
        $newState = 'parcial';
    } elseif (in_array('devuelto', $states, true)) {
        $newState = 'devuelto';
    } else {
        $newState = 'rechazado';
    }

    $upd = $pdo->prepare("UPDATE prestamo_lotes SET estado = ? WHERE id = ?");
    $upd->execute([$newState, $loteId]);
};

// Helper: single item transition (ACID)
$transitionItem = static function (PDO $pdo, int $id, string $target) use ($syncLoteEstado): array {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM prestamos WHERE id = ? FOR UPDATE");
        $stmt->execute([$id]);
        $loan = $stmt->fetch();
        if (!$loan) {
            $pdo->rollBack();
            return [false, 'Préstamo no encontrado.'];
        }
        $current = (string)$loan['estado'];
        $qty = max(1, (int)$loan['cantidad']);
        $vid = (int)$loan['vestuario_id'];
        $lid = (int)($loan['lote_id'] ?? 0);

        if ($target === 'aprobado') {
            if ($current !== 'pendiente') {
                $pdo->rollBack();
                return [false, 'Solo se pueden aprobar préstamos pendientes.'];
            }
            $vStmt = $pdo->prepare("SELECT cantidad_disponible FROM vestuarios WHERE id = ? FOR UPDATE");
            $vStmt->execute([$vid]);
            $disp = (int)$vStmt->fetchColumn();
            if ($disp < $qty) {
                $pdo->rollBack();
                return [false, 'Stock insuficiente para aprobar esta prenda.'];
            }
            $pdo->prepare("UPDATE vestuarios SET cantidad_disponible = cantidad_disponible - ? WHERE id = ?")
                ->execute([$qty, $vid]);
            $pdo->prepare("UPDATE prestamos SET estado = 'aprobado' WHERE id = ?")->execute([$id]);
        } elseif ($target === 'rechazado') {
            if ($current !== 'pendiente') {
                $pdo->rollBack();
                return [false, 'Solo se pueden rechazar préstamos pendientes.'];
            }
            $pdo->prepare("UPDATE prestamos SET estado = 'rechazado' WHERE id = ?")->execute([$id]);
        } elseif ($target === 'devuelto') {
            if ($current !== 'aprobado') {
                $pdo->rollBack();
                return [false, 'Solo se pueden devolver préstamos aprobados.'];
            }
            $pdo->prepare(
                "UPDATE vestuarios SET cantidad_disponible = LEAST(cantidad_total, cantidad_disponible + ?) WHERE id = ?"
            )->execute([$qty, $vid]);
            $pdo->prepare("UPDATE prestamos SET estado = 'devuelto', fecha_devolucion = NOW() WHERE id = ?")->execute([$id]);
        }

        if ($lid > 0) {
            $syncLoteEstado($pdo, $lid);
        }
        $pdo->commit();
        return [true, 'OK'];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return [false, 'Error interno al procesar el préstamo.'];
    }
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'item_aprobar' || $action === 'item_rechazar' || $action === 'item_devolver') {
        $id = (int)($_POST['id'] ?? 0);
        $map = [
            'item_aprobar' => 'aprobado',
            'item_rechazar' => 'rechazado',
            'item_devolver' => 'devuelto',
        ];
        [$ok, $msg] = $transitionItem($pdo, $id, $map[$action]);
        Flash::set($ok ? 'success' : 'error', $ok ? 'Préstamo actualizado correctamente.' : $msg);
    } elseif ($action === 'lote_aprobar' || $action === 'lote_devolver') {
        $loteId = (int)($_POST['lote_id'] ?? 0);
        $fromState = $action === 'lote_aprobar' ? 'pendiente' : 'aprobado';
        $toState = $action === 'lote_aprobar' ? 'aprobado' : 'devuelto';

        $stmt = $pdo->prepare("SELECT id FROM prestamos WHERE lote_id = ? AND estado = ?");
        $stmt->execute([$loteId, $fromState]);
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $okCount = 0;
        $errCount = 0;
        foreach ($ids as $iid) {
            [$ok] = $transitionItem($pdo, (int)$iid, $toState);
            if ($ok) $okCount++; else $errCount++;
        }
        if ($okCount > 0) {
            $verb = $toState === 'aprobado' ? 'aprobada(s)' : 'devuelta(s)';
            $msg = "Lote #{$loteId}: {$okCount} prenda(s) {$verb}.";
            if ($errCount > 0) $msg .= " {$errCount} no pudieron procesarse por stock.";
            Flash::set($errCount > 0 ? 'warning' : 'success', $msg);
        } else {
            Flash::set('warning', "No hubo prendas pendientes de esa acción en el lote #{$loteId}.");
        }
    }

    $redir = 'admin.php?view=prestamos';
    if (!empty($_POST['return_estado'])) {
        $redir .= '&estado=' . urlencode((string)$_POST['return_estado']);
    }
    if (!empty($_POST['return_funcion'])) {
        $redir .= '&funcion_id=' . (int)$_POST['return_funcion'];
    }
    header('Location: ' . $redir);
    exit;
}

$estadoFilter = (string)($_GET['estado'] ?? 'all');
$funcionFilter = (int)($_GET['funcion_id'] ?? 0);
$printMode = isset($_GET['print']) && $_GET['print'] === '1';

$funciones = $pdo->query("SELECT id, nombre, fecha FROM funciones WHERE activo = 1 ORDER BY fecha DESC")->fetchAll();

// Printable Hoja de Control por Función
if ($printMode && $funcionFilter > 0) {
    $fStmt = $pdo->prepare("SELECT f.*, esc.nombre AS escenario_nombre FROM funciones f LEFT JOIN escenarios esc ON esc.id = f.escenario_id WHERE f.id = ?");
    $fStmt->execute([$funcionFilter]);
    $funcionObj = $fStmt->fetch();

    $csStmt = $pdo->prepare(
        "SELECT p.*, b.nombre AS bailarin_nombre, v.nombre AS vestuario_nombre, v.talla, v.color, d.nombre AS danza_nombre
         FROM prestamos p
         JOIN bailarines b ON b.id = p.bailarin_id
         JOIN vestuarios v ON v.id = p.vestuario_id
         LEFT JOIN prestamo_lotes l ON l.id = p.lote_id
         LEFT JOIN danzas d ON d.id = l.danza_id
         WHERE p.funcion_id = ? AND p.estado IN ('pendiente','aprobado','devuelto')
         ORDER BY b.nombre ASC, v.nombre ASC"
    );
    $csStmt->execute([$funcionFilter]);
    $rows = $csStmt->fetchAll();
    ?>
    <div class="no-print flex-between mb-4">
        <a href="admin.php?view=prestamos&funcion_id=<?= $funcionFilter ?>" class="btn btn-outline">&larr; Volver a Préstamos</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir Hoja de Control</button>
    </div>
    <div class="print-header" style="display:block;">
        <h2 style="margin-bottom:0.25rem;">Hoja de Control de Vestuario — BFC</h2>
        <p class="text-sm text-muted">
            Función: <strong><?= $e($funcionObj['nombre'] ?? 'Desconocida') ?></strong>
            <?php if (!empty($funcionObj['fecha'])): ?>
                · Fecha: <?= date('d/m/Y H:i', strtotime((string)$funcionObj['fecha'])) ?>
            <?php endif; ?>
            · Emitido: <?= date('d/m/Y H:i') ?>
        </p>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Bailarín</th>
                    <th>Danza</th>
                    <th>Prenda</th>
                    <th>Talla / Color</th>
                    <th>Cant.</th>
                    <th>Estado</th>
                    <th>Firma Entrega</th>
                    <th>Firma Devolución</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="8" style="text-align:center;">No hay préstamos para esta función.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><strong><?= $e($r['bailarin_nombre']) ?></strong></td>
                            <td><?= $e($r['danza_nombre'] ?? 'Suelta') ?></td>
                            <td><?= $e($r['vestuario_nombre']) ?></td>
                            <td><?= $e(trim(($r['talla'] ?? '') . ' ' . ($r['color'] ?? ''))) ?: '—' ?></td>
                            <td><?= (int)$r['cantidad'] ?></td>
                            <td><span class="badge badge-<?= $e($r['estado']) ?>"><?= $e($r['estado']) ?></span></td>
                            <td style="min-width:95px;">____________</td>
                            <td style="min-width:95px;">____________</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
    return;
}

// Normal batch view
$sql = "SELECT l.*, b.nombre AS bailarin_nombre, f.nombre AS funcion_nombre, f.fecha AS funcion_fecha, d.nombre AS danza_nombre
        FROM prestamo_lotes l
        JOIN bailarines b ON b.id = l.bailarin_id
        JOIN funciones f ON f.id = l.funcion_id
        LEFT JOIN danzas d ON d.id = l.danza_id
        WHERE 1=1";
$params = [];
if (in_array($estadoFilter, ['pendiente', 'parcial', 'aprobado', 'rechazado', 'devuelto'], true)) {
    $sql .= " AND l.estado = ?";
    $params[] = $estadoFilter;
}
if ($funcionFilter > 0) {
    $sql .= " AND l.funcion_id = ?";
    $params[] = $funcionFilter;
}
$sql .= " ORDER BY l.fecha_solicitud DESC LIMIT 60";
$lotesStmt = $pdo->prepare($sql);
$lotesStmt->execute($params);
$lotes = $lotesStmt->fetchAll();

$itemsByLote = [];
if (!empty($lotes)) {
    $loteIds = array_map(static fn($l) => (int)$l['id'], $lotes);
    $placeholders = implode(',', array_fill(0, count($loteIds), '?'));
    $itStmt = $pdo->prepare(
        "SELECT p.*, v.nombre AS vestuario_nombre, v.talla, v.color, v.cantidad_disponible
         FROM prestamos p
         JOIN vestuarios v ON v.id = p.vestuario_id
         WHERE p.lote_id IN ({$placeholders})
         ORDER BY v.nombre ASC"
    );
    $itStmt->execute($loteIds);
    foreach ($itStmt->fetchAll() as $it) {
        $itemsByLote[(int)$it['lote_id']][] = $it;
    }
}
?>
<div class="page-header no-print">
    <div>
        <h1>Préstamos y Lotes</h1>
        <p>Aprueba o devuelve lotes completos en 1 clic, o controla prenda por prenda con stock seguro.</p>
    </div>
    <?php if ($funcionFilter > 0): ?>
        <a href="admin.php?view=prestamos&funcion_id=<?= $funcionFilter ?>&print=1" class="btn btn-dark">
            Hoja de Control Imprimible
        </a>
    <?php endif; ?>
</div>

<form method="GET" action="admin.php" class="filter-bar no-print">
    <input type="hidden" name="view" value="prestamos">
    <select name="estado" class="form-control">
        <option value="all" <?= $estadoFilter === 'all' ? 'selected' : '' ?>>Todos los estados</option>
        <option value="pendiente" <?= $estadoFilter === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
        <option value="parcial" <?= $estadoFilter === 'parcial' ? 'selected' : '' ?>>Parcial</option>
        <option value="aprobado" <?= $estadoFilter === 'aprobado' ? 'selected' : '' ?>>Aprobado</option>
        <option value="devuelto" <?= $estadoFilter === 'devuelto' ? 'selected' : '' ?>>Devuelto</option>
        <option value="rechazado" <?= $estadoFilter === 'rechazado' ? 'selected' : '' ?>>Rechazado</option>
    </select>
    <select name="funcion_id" class="form-control">
        <option value="0">Todas las funciones</option>
        <?php foreach ($funciones as $fn): ?>
            <option value="<?= (int)$fn['id'] ?>" <?= $funcionFilter === (int)$fn['id'] ? 'selected' : '' ?>>
                <?= $e($fn['nombre']) ?> (<?= date('d/m/Y', strtotime((string)$fn['fecha'])) ?>)
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-dark">Filtrar</button>
    <?php if ($estadoFilter !== 'all' || $funcionFilter > 0): ?>
        <a href="admin.php?view=prestamos" class="btn btn-outline">Limpiar</a>
    <?php endif; ?>
</form>

<?php if (empty($lotes)): ?>
    <div class="empty-state">
        <strong>No hay lotes de préstamo para estos filtros.</strong>
    </div>
<?php else: ?>
    <?php foreach ($lotes as $lote): ?>
        <?php
            $lid = (int)$lote['id'];
            $items = $itemsByLote[$lid] ?? [];
            $hasPending = false;
            $hasApproved = false;
            foreach ($items as $it) {
                if ($it['estado'] === 'pendiente') $hasPending = true;
                if ($it['estado'] === 'aprobado') $hasApproved = true;
            }
        ?>
        <div class="lote-card <?= $hasPending ? 'open' : '' ?>" id="lote-<?= $lid ?>">
            <div class="lote-header" onclick="toggleLote(<?= $lid ?>)">
                <div class="lote-info">
                    <div class="lote-title">
                        <span>Lote #<?= $lid ?> · <?= $e($lote['bailarin_nombre']) ?></span>
                        <span class="badge badge-<?= $e($lote['estado']) ?>"><?= $e($lote['estado']) ?></span>
                        <?php if (!empty($lote['danza_nombre'])): ?>
                            <span class="badge badge-gold"><?= $e($lote['danza_nombre']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="lote-meta">
                        Función: <strong><?= $e($lote['funcion_nombre']) ?></strong> (<?= date('d/m/Y', strtotime((string)$lote['funcion_fecha'])) ?>) ·
                        Solicitado: <?= date('d/m/Y H:i', strtotime((string)$lote['fecha_solicitud'])) ?> ·
                        <?= count($items) ?> prenda(s)
                    </div>
                </div>
                <div class="lote-actions" onclick="event.stopPropagation();">
                    <?php if ($hasPending): ?>
                        <form method="POST" action="admin.php?view=prestamos" class="inline-form">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="action" value="lote_aprobar">
                            <input type="hidden" name="lote_id" value="<?= $lid ?>">
                            <input type="hidden" name="return_estado" value="<?= $e($estadoFilter) ?>">
                            <input type="hidden" name="return_funcion" value="<?= $funcionFilter ?>">
                            <button type="submit" class="btn btn-success btn-sm">Aprobar Lote</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($hasApproved): ?>
                        <form method="POST" action="admin.php?view=prestamos" class="inline-form">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="action" value="lote_devolver">
                            <input type="hidden" name="lote_id" value="<?= $lid ?>">
                            <input type="hidden" name="return_estado" value="<?= $e($estadoFilter) ?>">
                            <input type="hidden" name="return_funcion" value="<?= $funcionFilter ?>">
                            <button type="submit" class="btn btn-info btn-sm">Devolver Lote</button>
                        </form>
                    <?php endif; ?>
                    <button type="button" class="btn btn-outline btn-sm" onclick="toggleLote(<?= $lid ?>)">Detalle</button>
                </div>
            </div>

            <div class="lote-body">
                <?php if (!empty($lote['observaciones'])): ?>
                    <p class="text-sm text-muted mb-2"><strong>Observaciones:</strong> <?= $e($lote['observaciones']) ?></p>
                <?php endif; ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Prenda</th>
                                <th>Talla / Color</th>
                                <th>Stock Disp.</th>
                                <th>Estado</th>
                                <th>Control Individual</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td><strong><?= $e($it['vestuario_nombre']) ?></strong></td>
                                    <td class="text-xs text-muted"><?= $e(trim(($it['talla'] ?? '') . ' ' . ($it['color'] ?? ''))) ?: '—' ?></td>
                                    <td><?= (int)$it['cantidad_disponible'] ?></td>
                                    <td><span class="badge badge-<?= $e($it['estado']) ?>"><?= $e($it['estado']) ?></span></td>
                                    <td>
                                        <div class="actions-cell">
                                            <?php if ($it['estado'] === 'pendiente'): ?>
                                                <form method="POST" action="admin.php?view=prestamos" class="inline-form">
                                                    <?= Csrf::field() ?>
                                                    <input type="hidden" name="action" value="item_aprobar">
                                                    <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                                    <button type="submit" class="btn btn-success btn-sm">Aprobar</button>
                                                </form>
                                                <form method="POST" action="admin.php?view=prestamos" class="inline-form">
                                                    <?= Csrf::field() ?>
                                                    <input type="hidden" name="action" value="item_rechazar">
                                                    <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">Rechazar</button>
                                                </form>
                                            <?php elseif ($it['estado'] === 'aprobado'): ?>
                                                <form method="POST" action="admin.php?view=prestamos" class="inline-form">
                                                    <?= Csrf::field() ?>
                                                    <input type="hidden" name="action" value="item_devolver">
                                                    <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                                    <button type="submit" class="btn btn-info btn-sm">Devolver</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-xs text-muted">
                                                    <?= !empty($it['fecha_devolucion']) ? 'Devuelto ' . date('d/m/Y', strtotime((string)$it['fecha_devolucion'])) : 'Finalizado' ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
