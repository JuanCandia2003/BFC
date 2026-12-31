<?php
declare(strict_types=1);

use Src\Core\Csrf;
use Src\Core\Flash;
use Src\Services\LoanService;

$e = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$loanService = new LoanService($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string)($_POST['action'] ?? '');
    $returnEstado = (string)($_POST['return_estado'] ?? '');
    $returnFuncion = (int)($_POST['return_funcion'] ?? 0);

    if ($action === 'item_aprobar' || $action === 'item_rechazar' || $action === 'item_devolver') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            if ($action === 'item_aprobar') {
                $ok = $loanService->approveLoan($id);
                Flash::set($ok ? 'success' : 'error', $ok ? 'Préstamo aprobado y stock descontado.' : 'No se pudo aprobar (verifica que esté pendiente y haya stock suficiente).');
            } elseif ($action === 'item_rechazar') {
                $ok = $loanService->rejectLoan($id);
                Flash::set($ok ? 'success' : 'error', $ok ? 'Préstamo rechazado.' : 'Solo se pueden rechazar préstamos pendientes.');
            } else {
                $ok = $loanService->returnLoan($id);
                Flash::set($ok ? 'success' : 'error', $ok ? 'Devolución registrada y stock restaurado.' : 'Solo se pueden devolver préstamos aprobados.');
            }
        } catch (Throwable $ex) {
            Flash::set('error', 'Error interno al procesar el préstamo.');
        }
    } elseif ($action === 'lote_aprobar' || $action === 'lote_devolver') {
        $loteId = (int)($_POST['lote_id'] ?? 0);
        try {
            if ($action === 'lote_aprobar') {
                $res = $loanService->approveBatch($loteId);
                if ($res['approved'] > 0) {
                    $msg = "Lote #{$loteId}: {$res['approved']} prenda(s) aprobada(s).";
                    if ($res['skipped'] > 0) {
                        $msg .= " {$res['skipped']} no pudieron procesarse por stock.";
                    }
                    Flash::set($res['skipped'] > 0 ? 'warning' : 'success', $msg);
                } else {
                    Flash::set('warning', !empty($res['errors']) ? implode(' · ', $res['errors']) : "No hubo prendas pendientes de aprobación en el lote #{$loteId}.");
                }
            } else {
                $res = $loanService->returnBatch($loteId);
                if ($res['returned'] > 0) {
                    Flash::set('success', "Lote #{$loteId}: {$res['returned']} prenda(s) devuelta(s).");
                } else {
                    Flash::set('warning', "No hubo prendas aprobadas pendientes de devolución en el lote #{$loteId}.");
                }
            }
        } catch (Throwable $ex) {
            Flash::set('error', $ex->getMessage());
        }
    } elseif ($action === 'grupo_devolver') {
        $bailarinId = (int)($_POST['bailarin_id'] ?? 0);
        $funcionId = (int)($_POST['funcion_id'] ?? 0);
        try {
            $res = $loanService->returnOrphanGroup($bailarinId, $funcionId);
            if ($res['returned'] > 0) {
                Flash::set('success', "Devolución completada: {$res['returned']} préstamo(s) ({$res['total_piezas']} pieza(s)) devuelto(s) y stock restaurado.");
            } else {
                Flash::set('warning', 'No hubo préstamos aprobados sin lote para devolver en ese grupo.');
            }
        } catch (Throwable $ex) {
            Flash::set('error', $ex->getMessage());
        }
    } elseif ($action === 'devolver_funcion') {
        $funcionId = (int)($_POST['funcion_id'] ?? 0);
        try {
            $res = $loanService->returnAllByFunction($funcionId);
            if ($res['returned'] > 0) {
                $msg = "Función cerrada: {$res['returned']} préstamo(s) ({$res['total_piezas']} pieza(s)) devuelto(s).";
                if ($res['lotes_actualizados'] > 0) {
                    $msg .= " Lotes actualizados: {$res['lotes_actualizados']}.";
                }
                Flash::set('success', $msg);
            } else {
                Flash::set('warning', 'No hay préstamos aprobados pendientes de devolución para esta función.');
            }
        } catch (Throwable $ex) {
            Flash::set('error', $ex->getMessage());
        }
    } elseif ($action === 'admin_asignar') {
        $bailarinId = (int)($_POST['bailarin_id'] ?? 0);
        $funcionId = (int)($_POST['funcion_id'] ?? 0);
        $danzaId = (int)($_POST['danza_id'] ?? 0);
        $observaciones = trim((string)($_POST['observaciones'] ?? ''));
        $rawIds = $_POST['vestuario_ids'] ?? [];
        $rawCantidades = $_POST['cantidades'] ?? [];

        $items = [];
        if (is_array($rawIds)) {
            foreach ($rawIds as $rawVid) {
                $vid = (int)$rawVid;
                if ($vid <= 0) {
                    continue;
                }
                $qty = 1;
                if (is_array($rawCantidades) && isset($rawCantidades[$vid])) {
                    $qty = max(1, (int)$rawCantidades[$vid]);
                }
                $items[] = [
                    'vestuario_id' => $vid,
                    'cantidad' => $qty,
                ];
            }
        }

        try {
            $res = $loanService->assignBatchByAdmin(
                $bailarinId,
                $funcionId,
                $danzaId > 0 ? $danzaId : null,
                $items,
                $observaciones
            );
            $msg = "Lote #{$res['lote_id']} asignado y entregado: {$res['items_count']} prenda(s) ({$res['total_piezas']} pieza(s)).";
            $notes = [];
            if (!empty($res['skipped_duplicates'])) {
                $notes[] = 'Omitidas por duplicado activo: ' . implode(', ', $res['skipped_duplicates']);
            }
            if (!empty($res['out_of_stock'])) {
                $notes[] = 'Sin stock suficiente: ' . implode(', ', $res['out_of_stock']);
            }
            if (!empty($notes)) {
                Flash::set('warning', $msg . ' ' . implode(' · ', $notes));
            } else {
                Flash::set('success', $msg);
            }
            $returnFuncion = $funcionId;
            if ($returnEstado === 'pendiente' || $returnEstado === 'rechazado' || $returnEstado === 'devuelto') {
                $returnEstado = 'all';
            }
        } catch (Throwable $ex) {
            Flash::set('error', $ex->getMessage());
        }
    }

    $redir = 'admin.php?view=prestamos';
    if ($returnEstado !== '' && $returnEstado !== 'all') {
        $redir .= '&estado=' . urlencode($returnEstado);
    }
    if ($returnFuncion > 0) {
        $redir .= '&funcion_id=' . $returnFuncion;
    }
    header('Location: ' . $redir);
    exit;
}

$estadoFilter = (string)($_GET['estado'] ?? 'all');
$funcionFilter = (int)($_GET['funcion_id'] ?? 0);
$asignarBailarinParam = (int)($_GET['asignar_bailarin'] ?? 0);
$printMode = isset($_GET['print']) && $_GET['print'] === '1';

$funciones = $pdo->query("SELECT id, nombre, fecha FROM funciones WHERE activo = 1 ORDER BY fecha DESC")->fetchAll();

// Printable Hoja de Control por Función
if ($printMode && $funcionFilter > 0) {
    $sheet = $loanService->getControlSheetByFunction($funcionFilter);
    $funcionObj = $sheet['funcion'];
    $sheetBailarines = $sheet['bailarines'];
    $sheetTotales = $sheet['totales'];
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
            · Bailarines: <?= (int)$sheetTotales['total_bailarines'] ?>
            · Piezas: <?= (int)$sheetTotales['total_piezas'] ?> (Aprobadas: <?= (int)$sheetTotales['aprobadas'] ?>, Pendientes: <?= (int)$sheetTotales['pendientes'] ?>, Devueltas: <?= (int)$sheetTotales['devueltas'] ?>)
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
                <?php if (empty($sheetBailarines)): ?>
                    <tr><td colspan="8" style="text-align:center;">No hay préstamos para esta función.</td></tr>
                <?php else: ?>
                    <?php foreach ($sheetBailarines as $sb): ?>
                        <?php foreach ($sb['items'] as $r): ?>
                            <tr>
                                <td><strong><?= $e($sb['nombre']) ?></strong></td>
                                <td><?= $e($r['danza_nombre'] ?? 'Sin lote / Suelta') ?></td>
                                <td><?= $e($r['vestuario_nombre']) ?></td>
                                <td><?= $e(trim(($r['vestuario_talla'] ?? '') . ' ' . ($r['vestuario_color'] ?? ''))) ?: '—' ?></td>
                                <td><?= max(1, (int)$r['cantidad']) ?></td>
                                <td><span class="badge badge-<?= $e($r['estado']) ?>"><?= $e($r['estado']) ?></span></td>
                                <td style="min-width:95px;">____________</td>
                                <td style="min-width:95px;">____________</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
    return;
}

// Helper: compute consolidated status for a set of loan states
$computeConsolidatedEstado = static function (array $states): string {
    if (empty($states)) {
        return 'pendiente';
    }
    $counts = array_count_values($states);
    $total = count($states);
    $pend = $counts['pendiente'] ?? 0;
    $apro = $counts['aprobado'] ?? 0;
    $rech = $counts['rechazado'] ?? 0;
    $dev  = $counts['devuelto'] ?? 0;

    if ($pend === $total) {
        return 'pendiente';
    }
    if ($rech === $total) {
        return 'rechazado';
    }
    if ($pend === 0 && $apro === 0 && $dev > 0) {
        return 'devuelto';
    }
    if ($pend === 0 && $dev === 0 && $apro > 0) {
        return 'aprobado';
    }
    return 'parcial';
};

// 1) Fetch batches from prestamo_lotes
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
$sql .= " ORDER BY l.fecha_solicitud DESC, l.id DESC LIMIT 100";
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

// 2) Fetch legacy/orphan loans (p.lote_id IS NULL) grouped visually by (bailarin_id, funcion_id)
$orphanSql = "SELECT p.*, b.nombre AS bailarin_nombre, b.genero AS bailarin_genero,
                     f.nombre AS funcion_nombre, f.fecha AS funcion_fecha,
                     v.nombre AS vestuario_nombre, v.talla, v.color, v.cantidad_disponible
              FROM prestamos p
              JOIN bailarines b ON b.id = p.bailarin_id
              JOIN funciones f ON f.id = p.funcion_id
              JOIN vestuarios v ON v.id = p.vestuario_id
              WHERE p.lote_id IS NULL";
$orphanParams = [];
if (in_array($estadoFilter, ['pendiente', 'aprobado', 'rechazado', 'devuelto'], true)) {
    $orphanSql .= " AND p.estado = ?";
    $orphanParams[] = $estadoFilter;
}
if ($funcionFilter > 0) {
    $orphanSql .= " AND p.funcion_id = ?";
    $orphanParams[] = $funcionFilter;
}
$orphanSql .= " ORDER BY f.fecha DESC, b.nombre ASC, v.nombre ASC";
$orphanStmt = $pdo->prepare($orphanSql);
$orphanStmt->execute($orphanParams);
$orphanRows = $orphanStmt->fetchAll();

$orphanGroupsMap = [];
foreach ($orphanRows as $row) {
    $bid = (int)$row['bailarin_id'];
    $fid = (int)$row['funcion_id'];
    $key = $bid . '_' . $fid;
    if (!isset($orphanGroupsMap[$key])) {
        $orphanGroupsMap[$key] = [
            'bailarin_id' => $bid,
            'funcion_id' => $fid,
            'bailarin_nombre' => (string)$row['bailarin_nombre'],
            'bailarin_genero' => (string)($row['bailarin_genero'] ?? 'Otro'),
            'funcion_nombre' => (string)$row['funcion_nombre'],
            'funcion_fecha' => (string)$row['funcion_fecha'],
            'fecha_solicitud' => (string)$row['fecha_solicitud'],
            'items' => [],
            'estados' => [],
            'resumen' => ['pendiente' => 0, 'aprobado' => 0, 'rechazado' => 0, 'devuelto' => 0],
            'total_piezas' => 0,
            'piezas_aprobadas' => 0,
        ];
    }
    $qty = max(1, (int)$row['cantidad']);
    $est = (string)$row['estado'];
    $orphanGroupsMap[$key]['items'][] = $row;
    $orphanGroupsMap[$key]['estados'][] = $est;
    if (isset($orphanGroupsMap[$key]['resumen'][$est])) {
        $orphanGroupsMap[$key]['resumen'][$est]++;
    }
    $orphanGroupsMap[$key]['total_piezas'] += $qty;
    if ($est === 'aprobado') {
        $orphanGroupsMap[$key]['piezas_aprobadas'] += $qty;
    }
    if ((string)$row['fecha_solicitud'] > $orphanGroupsMap[$key]['fecha_solicitud']) {
        $orphanGroupsMap[$key]['fecha_solicitud'] = (string)$row['fecha_solicitud'];
    }
}

$orphanGroups = [];
foreach ($orphanGroupsMap as $grp) {
    $grp['estado'] = $computeConsolidatedEstado($grp['estados']);
    unset($grp['estados']);
    if ($estadoFilter === 'parcial' && $grp['estado'] !== 'parcial') {
        continue;
    }
    $orphanGroups[] = $grp;
}

// Totals for filtered function (for 1-click return all approved in function)
$selectedFuncionNombre = '';
$funcionApprovedCount = 0;
if ($funcionFilter > 0) {
    foreach ($funciones as $fn) {
        if ((int)$fn['id'] === $funcionFilter) {
            $selectedFuncionNombre = (string)$fn['nombre'];
            break;
        }
    }
    $faStmt = $pdo->prepare("SELECT COALESCE(SUM(cantidad), 0) FROM prestamos WHERE funcion_id = ? AND estado = 'aprobado'");
    $faStmt->execute([$funcionFilter]);
    $funcionApprovedCount = (int)$faStmt->fetchColumn();
}

// Summary counts shown on page
$totalPiezasAprobadasVista = 0;
foreach ($lotes as $l) {
    foreach ($itemsByLote[(int)$l['id']] ?? [] as $it) {
        if ($it['estado'] === 'aprobado') {
            $totalPiezasAprobadasVista += max(1, (int)$it['cantidad']);
        }
    }
}
foreach ($orphanGroups as $og) {
    $totalPiezasAprobadasVista += (int)$og['piezas_aprobadas'];
}

// Catalog data for the + Asignar Vestuario modal
$bailarinesList = $pdo->query(
    "SELECT id, nombre, genero FROM bailarines WHERE activo = 1 ORDER BY nombre ASC"
)->fetchAll();

$danzasList = $pdo->query(
    "SELECT id, nombre FROM danzas WHERE activo = 1 ORDER BY nombre ASC"
)->fetchAll();

$danzaVestuariosRows = $pdo->query(
    "SELECT dv.danza_id, dv.vestuario_id, dv.genero, dv.cantidad_por_bailarin
     FROM danza_vestuarios dv
     JOIN danzas d ON d.id = dv.danza_id AND d.activo = 1
     JOIN vestuarios v ON v.id = dv.vestuario_id AND v.activo = 1"
)->fetchAll();
$danzaMap = [];
foreach ($danzaVestuariosRows as $dv) {
    $danzaMap[(int)$dv['danza_id']][] = [
        'vestuario_id' => (int)$dv['vestuario_id'],
        'genero' => (string)$dv['genero'],
        'cantidad' => max(1, (int)$dv['cantidad_por_bailarin']),
    ];
}

$vestuariosList = $pdo->query(
    "SELECT id, nombre, tipo, genero, talla, color, cantidad_disponible, cantidad_total
     FROM vestuarios
     WHERE activo = 1
     ORDER BY nombre ASC"
)->fetchAll();

$preselectedBailarinId = 0;
if ($asignarBailarinParam > 0) {
    foreach ($bailarinesList as $bl) {
        if ((int)$bl['id'] === $asignarBailarinParam) {
            $preselectedBailarinId = $asignarBailarinParam;
            break;
        }
    }
}
?>
<div class="page-header no-print">
    <div>
        <h1>Préstamos y Lotes</h1>
        <p>Gestiona lotes y préstamos históricos agrupados por bailarín, aprueba o devuelve en 1 clic, o asigna vestuario directamente.</p>
    </div>
    <div class="actions-cell">
        <button type="button" class="btn btn-primary" onclick="openAsignarModal()">+ Asignar Vestuario</button>
        <?php if ($funcionFilter > 0): ?>
            <a href="admin.php?view=prestamos&funcion_id=<?= $funcionFilter ?>&print=1" class="btn btn-dark">
                Hoja de Control Imprimible
            </a>
            <?php if ($funcionApprovedCount > 0): ?>
                <form
                    method="POST"
                    action="admin.php?view=prestamos"
                    class="inline-form"
                    data-confirm="¿Confirmar devolución de TODAS las <?= $funcionApprovedCount ?> pieza(s) aprobada(s) de la función &quot;<?= $e($selectedFuncionNombre) ?>&quot;?"
                >
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="devolver_funcion">
                    <input type="hidden" name="funcion_id" value="<?= $funcionFilter ?>">
                    <input type="hidden" name="return_estado" value="<?= $e($estadoFilter) ?>">
                    <input type="hidden" name="return_funcion" value="<?= $funcionFilter ?>">
                    <button type="submit" class="btn btn-info">Devolver Todo (<?= $funcionApprovedCount ?>)</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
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
    <?php if ($funcionFilter === 0 && !empty($funciones)): ?>
        <span class="text-xs text-muted" style="margin-left:auto;">
            Hoja imprimible: selecciona una función y filtra para imprimir o devolver en bloque.
        </span>
    <?php endif; ?>
</form>

<div class="flex-between mb-4 no-print" style="padding:0.65rem 1rem; background:var(--color-surface); border:1px solid var(--color-border); border-radius:var(--radius-lg);">
    <div class="text-sm text-muted">
        Mostrando <strong><?= count($lotes) ?></strong> lote(s) ·
        <strong><?= count($orphanGroups) ?></strong> grupo(s) histórico(s) sin lote ·
        <strong><?= $totalPiezasAprobadasVista ?></strong> pieza(s) aprobada(s) en vista
    </div>
    <?php if ($funcionFilter === 0 && !empty($funciones)): ?>
        <div class="actions-cell">
            <select id="quickPrintFuncion" class="form-control" style="padding:0.32rem 0.6rem; font-size:var(--text-xs); min-width:190px;">
                <option value="">Elegir función para imprimir...</option>
                <?php foreach ($funciones as $fn): ?>
                    <option value="<?= (int)$fn['id'] ?>"><?= $e($fn['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-outline btn-sm" onclick="goQuickPrint()">Imprimir</button>
        </div>
    <?php endif; ?>
</div>

<?php if (empty($lotes) && empty($orphanGroups)): ?>
    <div class="empty-state">
        <strong>No hay lotes ni préstamos históricos para estos filtros.</strong>
        <p>Prueba cambiando el filtro de estado o función, o asigna vestuario directamente.</p>
    </div>
<?php else: ?>
    <?php if (!empty($lotes)): ?>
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
                            <form method="POST" action="admin.php?view=prestamos" class="inline-form" data-confirm="¿Devolver todas las prendas aprobadas del lote #<?= $lid ?>?">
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
                                    <th>Cant.</th>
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
                                        <td><?= max(1, (int)$it['cantidad']) ?></td>
                                        <td><?= (int)$it['cantidad_disponible'] ?></td>
                                        <td><span class="badge badge-<?= $e($it['estado']) ?>"><?= $e($it['estado']) ?></span></td>
                                        <td>
                                            <div class="actions-cell">
                                                <?php if ($it['estado'] === 'pendiente'): ?>
                                                    <form method="POST" action="admin.php?view=prestamos" class="inline-form">
                                                        <?= Csrf::field() ?>
                                                        <input type="hidden" name="action" value="item_aprobar">
                                                        <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                                        <input type="hidden" name="return_estado" value="<?= $e($estadoFilter) ?>">
                                                        <input type="hidden" name="return_funcion" value="<?= $funcionFilter ?>">
                                                        <button type="submit" class="btn btn-success btn-sm">Aprobar</button>
                                                    </form>
                                                    <form method="POST" action="admin.php?view=prestamos" class="inline-form">
                                                        <?= Csrf::field() ?>
                                                        <input type="hidden" name="action" value="item_rechazar">
                                                        <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                                        <input type="hidden" name="return_estado" value="<?= $e($estadoFilter) ?>">
                                                        <input type="hidden" name="return_funcion" value="<?= $funcionFilter ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm">Rechazar</button>
                                                    </form>
                                                <?php elseif ($it['estado'] === 'aprobado'): ?>
                                                    <form method="POST" action="admin.php?view=prestamos" class="inline-form">
                                                        <?= Csrf::field() ?>
                                                        <input type="hidden" name="action" value="item_devolver">
                                                        <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                                        <input type="hidden" name="return_estado" value="<?= $e($estadoFilter) ?>">
                                                        <input type="hidden" name="return_funcion" value="<?= $funcionFilter ?>">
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

    <?php if (!empty($orphanGroups)): ?>
        <?php if (!empty($lotes)): ?>
            <h2 class="card-title mt-4 mb-2" style="font-size:1.1rem;">Préstamos Históricos (Sin Lote)</h2>
        <?php endif; ?>
        <?php foreach ($orphanGroups as $grp): ?>
            <?php
                $gBid = (int)$grp['bailarin_id'];
                $gFid = (int)$grp['funcion_id'];
                $gKey = 'orphan-' . $gBid . '-' . $gFid;
                $gItems = $grp['items'];
                $gHasPending = $grp['resumen']['pendiente'] > 0;
                $gHasApproved = $grp['resumen']['aprobado'] > 0;
                $summaryParts = [];
                if ($grp['resumen']['aprobado'] > 0) $summaryParts[] = $grp['resumen']['aprobado'] . ' aprob.';
                if ($grp['resumen']['pendiente'] > 0) $summaryParts[] = $grp['resumen']['pendiente'] . ' pend.';
                if ($grp['resumen']['devuelto'] > 0) $summaryParts[] = $grp['resumen']['devuelto'] . ' dev.';
                if ($grp['resumen']['rechazado'] > 0) $summaryParts[] = $grp['resumen']['rechazado'] . ' rech.';
            ?>
            <div class="lote-card <?= $gHasPending ? 'open' : '' ?>" id="lote-<?= $e($gKey) ?>">
                <div class="lote-header" onclick="toggleLote('<?= $e($gKey) ?>')">
                    <div class="lote-info">
                        <div class="lote-title">
                            <span><?= $e($grp['bailarin_nombre']) ?></span>
                            <span class="badge badge-<?= $e($grp['estado']) ?>"><?= $e($grp['estado']) ?></span>
                            <span class="badge badge-neutral">Sin lote</span>
                        </div>
                        <div class="lote-meta">
                            Función: <strong><?= $e($grp['funcion_nombre']) ?></strong> (<?= date('d/m/Y', strtotime($grp['funcion_fecha'])) ?>) ·
                            <?= count($gItems) ?> prenda(s) (<?= (int)$grp['total_piezas'] ?> pieza(s))
                            <?php if (!empty($summaryParts)): ?>
                                · <?= $e(implode(', ', $summaryParts)) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="lote-actions" onclick="event.stopPropagation();">
                        <?php if ($gHasApproved): ?>
                            <form
                                method="POST"
                                action="admin.php?view=prestamos"
                                class="inline-form"
                                data-confirm="¿Devolver las <?= (int)$grp['piezas_aprobadas'] ?> pieza(s) aprobada(s) de <?= $e($grp['bailarin_nombre']) ?> en <?= $e($grp['funcion_nombre']) ?>?"
                            >
                                <?= Csrf::field() ?>
                                <input type="hidden" name="action" value="grupo_devolver">
                                <input type="hidden" name="bailarin_id" value="<?= $gBid ?>">
                                <input type="hidden" name="funcion_id" value="<?= $gFid ?>">
                                <input type="hidden" name="return_estado" value="<?= $e($estadoFilter) ?>">
                                <input type="hidden" name="return_funcion" value="<?= $funcionFilter ?>">
                                <button type="submit" class="btn btn-info btn-sm">Devolver Todo</button>
                            </form>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline btn-sm" onclick="toggleLote('<?= $e($gKey) ?>')">Detalle</button>
                    </div>
                </div>

                <div class="lote-body">
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Prenda</th>
                                    <th>Talla / Color</th>
                                    <th>Cant.</th>
                                    <th>Stock Disp.</th>
                                    <th>Estado</th>
                                    <th>Control Individual</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($gItems as $it): ?>
                                    <tr>
                                        <td><strong><?= $e($it['vestuario_nombre']) ?></strong></td>
                                        <td class="text-xs text-muted"><?= $e(trim(($it['talla'] ?? '') . ' ' . ($it['color'] ?? ''))) ?: '—' ?></td>
                                        <td><?= max(1, (int)$it['cantidad']) ?></td>
                                        <td><?= (int)$it['cantidad_disponible'] ?></td>
                                        <td><span class="badge badge-<?= $e($it['estado']) ?>"><?= $e($it['estado']) ?></span></td>
                                        <td>
                                            <div class="actions-cell">
                                                <?php if ($it['estado'] === 'pendiente'): ?>
                                                    <form method="POST" action="admin.php?view=prestamos" class="inline-form">
                                                        <?= Csrf::field() ?>
                                                        <input type="hidden" name="action" value="item_aprobar">
                                                        <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                                        <input type="hidden" name="return_estado" value="<?= $e($estadoFilter) ?>">
                                                        <input type="hidden" name="return_funcion" value="<?= $funcionFilter ?>">
                                                        <button type="submit" class="btn btn-success btn-sm">Aprobar</button>
                                                    </form>
                                                    <form method="POST" action="admin.php?view=prestamos" class="inline-form">
                                                        <?= Csrf::field() ?>
                                                        <input type="hidden" name="action" value="item_rechazar">
                                                        <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                                        <input type="hidden" name="return_estado" value="<?= $e($estadoFilter) ?>">
                                                        <input type="hidden" name="return_funcion" value="<?= $funcionFilter ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm">Rechazar</button>
                                                    </form>
                                                <?php elseif ($it['estado'] === 'aprobado'): ?>
                                                    <form method="POST" action="admin.php?view=prestamos" class="inline-form">
                                                        <?= Csrf::field() ?>
                                                        <input type="hidden" name="action" value="item_devolver">
                                                        <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                                        <input type="hidden" name="return_estado" value="<?= $e($estadoFilter) ?>">
                                                        <input type="hidden" name="return_funcion" value="<?= $funcionFilter ?>">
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
<?php endif; ?>

<!-- Modal Asignación Directa por Administrador -->
<div id="asignarVestuarioModal" class="modal no-print" role="dialog" aria-modal="true" aria-labelledby="asignarModalTitle">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h3 id="asignarModalTitle">Asignar Vestuario (Entrega Directa)</h3>
            <button type="button" class="modal-close" onclick="closeModal('asignarVestuarioModal')" aria-label="Cerrar">&times;</button>
        </div>
        <form method="POST" action="admin.php?view=prestamos" id="asignarVestuarioForm">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="admin_asignar">
            <input type="hidden" name="return_estado" value="<?= $e($estadoFilter) ?>">
            <input type="hidden" name="return_funcion" value="<?= $funcionFilter ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label for="asigBailarin">Bailarín *</label>
                    <select id="asigBailarin" name="bailarin_id" required>
                        <option value="">Selecciona un bailarín...</option>
                        <?php foreach ($bailarinesList as $bl): ?>
                            <option
                                value="<?= (int)$bl['id'] ?>"
                                data-genero="<?= $e($bl['genero']) ?>"
                                <?= $preselectedBailarinId === (int)$bl['id'] ? 'selected' : '' ?>
                            >
                                <?= $e($bl['nombre']) ?> (<?= $e($bl['genero']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="asigFuncion">Función *</label>
                    <select id="asigFuncion" name="funcion_id" required>
                        <option value="">Selecciona una función...</option>
                        <?php foreach ($funciones as $fn): ?>
                            <option
                                value="<?= (int)$fn['id'] ?>"
                                <?= $funcionFilter === (int)$fn['id'] ? 'selected' : '' ?>
                            >
                                <?= $e($fn['nombre']) ?> (<?= date('d/m/Y', strtotime((string)$fn['fecha'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group span-2">
                    <label for="asigDanza">Danza (Opcional — autoselecciona el traje según género)</label>
                    <select id="asigDanza" name="danza_id">
                        <option value="0">— Selección manual / Sin danza específica —</option>
                        <?php foreach ($danzasList as $dz): ?>
                            <option value="<?= (int)$dz['id'] ?>"><?= $e($dz['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="flex-between mb-2" style="gap:0.75rem;">
                <input
                    type="text"
                    id="asigSearch"
                    class="form-control"
                    style="flex:1; min-width:200px;"
                    placeholder="Buscar prenda por nombre, tipo, talla o color..."
                    oninput="renderAsignarFilter()"
                >
                <label class="text-xs" style="display:inline-flex; align-items:center; gap:0.4rem; cursor:pointer; white-space:nowrap;">
                    <input type="checkbox" id="asigShowAll" onchange="renderAsignarFilter()">
                    Mostrar todas
                </label>
                <span class="badge badge-gold" id="asigCountBadge">0 seleccionada(s)</span>
            </div>

            <div class="picker-list" id="asigPrendasList">
                <?php foreach ($vestuariosList as $v): ?>
                    <?php
                        $vid = (int)$v['id'];
                        $disp = (int)$v['cantidad_disponible'];
                        $tot = (int)$v['cantidad_total'];
                        $metaParts = array_filter([
                            (string)$v['tipo'],
                            (string)$v['genero'],
                            !empty($v['talla']) ? 'T:' . (string)$v['talla'] : '',
                            (string)($v['color'] ?? ''),
                        ]);
                        $searchBlob = mb_strtolower($v['nombre'] . ' ' . implode(' ', $metaParts), 'UTF-8');
                    ?>
                    <div
                        class="picker-row"
                        data-vid="<?= $vid ?>"
                        data-genero="<?= $e($v['genero']) ?>"
                        data-disp="<?= $disp ?>"
                        data-search="<?= $e($searchBlob) ?>"
                        style="<?= $disp < 1 ? 'opacity:0.55;' : '' ?>"
                    >
                        <input
                            type="checkbox"
                            class="asig-check"
                            name="vestuario_ids[]"
                            value="<?= $vid ?>"
                            id="asigChk<?= $vid ?>"
                            <?= $disp < 1 ? 'disabled' : '' ?>
                            onchange="syncAsignarQty(this)"
                        >
                        <label for="asigChk<?= $vid ?>" style="cursor:pointer; margin:0; text-transform:none; letter-spacing:0; font-size:var(--text-xs);">
                            <strong><?= $e($v['nombre']) ?></strong>
                            <span class="text-muted"> · <?= $e(implode(' · ', $metaParts)) ?></span>
                        </label>
                        <span class="badge <?= $disp > 0 ? 'badge-aprobado' : 'badge-rechazado' ?>" style="justify-self:end;">
                            <?= $disp > 0 ? "Disp: {$disp}/{$tot}" : 'Agotado' ?>
                        </span>
                        <input
                            type="number"
                            class="form-control asig-qty"
                            name="cantidades[<?= $vid ?>]"
                            id="asigQty<?= $vid ?>"
                            value="1"
                            min="1"
                            max="<?= max(1, $disp) ?>"
                            style="padding:0.25rem 0.4rem; font-size:var(--text-xs); width:68px;"
                            disabled
                            aria-label="Cantidad de <?= $e($v['nombre']) ?>"
                        >
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="form-group mt-4" style="margin-bottom:0;">
                <label for="asigObs">Observaciones (Opcional)</label>
                <textarea id="asigObs" name="observaciones" rows="2" placeholder="Ej. Entrega directa en ensayo general..."></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('asignarVestuarioModal')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Asignar y Entregar</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const DANZA_MAP = <?= json_encode($danzaMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const AUTO_OPEN_BAILARIN = <?= $preselectedBailarinId ?>;

    function getSelectedGenero() {
        const sel = document.getElementById('asigBailarin');
        if (!sel || !sel.selectedOptions.length) return 'Otro';
        return sel.selectedOptions[0].getAttribute('data-genero') || 'Otro';
    }

    function matchesDancerGender(itemGenero, dancerGenero) {
        if (!dancerGenero || dancerGenero === 'Otro') return true;
        if (!itemGenero || itemGenero === 'Unisex') return true;
        if (dancerGenero === 'M' && itemGenero === 'Hombre') return true;
        if (dancerGenero === 'F' && itemGenero === 'Mujer') return true;
        return false;
    }

    window.syncAsignarQty = function (chk) {
        if (!chk) return;
        const vid = chk.value;
        const qty = document.getElementById('asigQty' + vid);
        if (qty) {
            qty.disabled = !chk.checked;
            if (!chk.checked) {
                qty.value = '1';
            }
        }
        updateAsignarCount();
    };

    function updateAsignarCount() {
        const badge = document.getElementById('asigCountBadge');
        if (!badge) return;
        const checked = document.querySelectorAll('#asigPrendasList .asig-check:checked').length;
        badge.textContent = checked + ' seleccionada(s)';
    }

    window.renderAsignarFilter = function () {
        const danzaId = parseInt((document.getElementById('asigDanza') || {}).value || '0', 10);
        const showAll = Boolean((document.getElementById('asigShowAll') || {}).checked);
        const query = ((document.getElementById('asigSearch') || {}).value || '').trim().toLowerCase();
        const dancerGenero = getSelectedGenero();
        const danceItems = (danzaId > 0 && DANZA_MAP[danzaId]) ? DANZA_MAP[danzaId] : null;
        const danceVidSet = {};
        if (danceItems) {
            danceItems.forEach(function (it) {
                if (matchesDancerGender(it.genero, dancerGenero)) {
                    danceVidSet[it.vestuario_id] = true;
                }
            });
        }

        const rows = document.querySelectorAll('#asigPrendasList .picker-row');
        rows.forEach(function (row) {
            const vid = parseInt(row.getAttribute('data-vid') || '0', 10);
            const search = row.getAttribute('data-search') || '';
            const matchSearch = query === '' || search.indexOf(query) !== -1;
            const matchDance = !danceItems || showAll || Boolean(danceVidSet[vid]);
            row.style.display = (matchSearch && matchDance) ? '' : 'none';
        });
    };

    function applyDanceAutoSelect() {
        const danzaId = parseInt((document.getElementById('asigDanza') || {}).value || '0', 10);
        const dancerGenero = getSelectedGenero();
        const checks = document.querySelectorAll('#asigPrendasList .asig-check');

        if (danzaId > 0 && DANZA_MAP[danzaId]) {
            const wanted = {};
            DANZA_MAP[danzaId].forEach(function (it) {
                if (matchesDancerGender(it.genero, dancerGenero)) {
                    wanted[it.vestuario_id] = Math.max(1, parseInt(it.cantidad || 1, 10));
                }
            });

            checks.forEach(function (chk) {
                const vid = parseInt(chk.value, 10);
                const qty = document.getElementById('asigQty' + vid);
                if (!chk.disabled && wanted[vid]) {
                    chk.checked = true;
                    if (qty) {
                        const maxQty = parseInt(qty.getAttribute('max') || '1', 10);
                        qty.disabled = false;
                        qty.value = String(Math.min(maxQty, wanted[vid]));
                    }
                } else {
                    chk.checked = false;
                    if (qty) {
                        qty.disabled = true;
                        qty.value = '1';
                    }
                }
            });
        }
        updateAsignarCount();
        window.renderAsignarFilter();
    }

    window.openAsignarModal = function () {
        updateAsignarCount();
        window.renderAsignarFilter();
        window.openModal('asignarVestuarioModal');
    };

    window.goQuickPrint = function () {
        const sel = document.getElementById('quickPrintFuncion');
        if (!sel || !sel.value) {
            if (window.showToast) window.showToast('Selecciona una función para imprimir.', 'warning');
            return;
        }
        window.location.href = 'admin.php?view=prestamos&funcion_id=' + encodeURIComponent(sel.value) + '&print=1';
    };

    document.addEventListener('DOMContentLoaded', function () {
        const danzaSel = document.getElementById('asigDanza');
        const bailarinSel = document.getElementById('asigBailarin');
        const form = document.getElementById('asignarVestuarioForm');

        if (danzaSel) {
            danzaSel.addEventListener('change', applyDanceAutoSelect);
        }
        if (bailarinSel) {
            bailarinSel.addEventListener('change', function () {
                const dId = parseInt((danzaSel || {}).value || '0', 10);
                if (dId > 0) {
                    applyDanceAutoSelect();
                } else {
                    window.renderAsignarFilter();
                }
            });
        }
        if (form) {
            form.addEventListener('submit', function (ev) {
                const checked = form.querySelectorAll('.asig-check:checked').length;
                if (checked < 1) {
                    ev.preventDefault();
                    if (window.showToast) {
                        window.showToast('Selecciona al menos una prenda con stock disponible.', 'error');
                    } else {
                        alert('Selecciona al menos una prenda con stock disponible.');
                    }
                }
            });
        }
        if (AUTO_OPEN_BAILARIN > 0) {
            window.openAsignarModal();
        }
    });
})();
</script>
