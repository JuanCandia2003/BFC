<?php
declare(strict_types=1);

use Src\Core\Database;

if (!isset($pdo)) {
    $pdo = Database::getInstance()->getConnection();
}
$e = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

// KPIs
$kpiBailarines = (int)$pdo->query("SELECT COUNT(*) FROM bailarines WHERE activo = 1")->fetchColumn();
$kpiVestuarios = (int)$pdo->query("SELECT COUNT(*) FROM vestuarios WHERE activo = 1")->fetchColumn();
$kpiEnPrestamo = (int)$pdo->query("SELECT COALESCE(SUM(cantidad), 0) FROM prestamos WHERE estado = 'aprobado'")->fetchColumn();
$kpiLotesPend  = (int)$pdo->query("SELECT COUNT(*) FROM prestamo_lotes WHERE estado IN ('pendiente','parcial')")->fetchColumn();
$kpiConsultas  = 0;
$kpiOrdenes    = 0;
try {
    $kpiConsultas = (int)$pdo->query("SELECT COUNT(*) FROM consultas_whatsapp WHERE estado = 'nueva'")->fetchColumn();
} catch (Throwable $ignored) {}
try {
    $kpiOrdenes = (int)$pdo->query("SELECT COUNT(*) FROM ordenes_taquilla WHERE estado = 'pendiente'")->fetchColumn();
} catch (Throwable $ignored) {}

// Próximas funciones
$proximasFunciones = $pdo->query(
    "SELECT f.*, esc.nombre AS escenario_nombre
     FROM funciones f
     LEFT JOIN escenarios esc ON esc.id = f.escenario_id
     WHERE f.activo = 1 AND f.fecha >= CURDATE()
     ORDER BY f.fecha ASC
     LIMIT 4"
)->fetchAll();

// Local AI-style Vestuario Alerts: low stock & pending conflicts for upcoming functions
$stockAlerts = $pdo->query(
    "SELECT v.id, v.nombre, v.genero, v.talla, v.cantidad_disponible, v.cantidad_total,
            COALESCE(SUM(CASE WHEN p.estado = 'pendiente' THEN p.cantidad ELSE 0 END), 0) AS solicitadas_pendientes
     FROM vestuarios v
     LEFT JOIN prestamos p ON p.vestuario_id = v.id
     WHERE v.activo = 1
     GROUP BY v.id, v.nombre, v.genero, v.talla, v.cantidad_disponible, v.cantidad_total
     HAVING v.cantidad_disponible <= 2 OR solicitadas_pendientes > v.cantidad_disponible
     ORDER BY (solicitadas_pendientes > v.cantidad_disponible) DESC, v.cantidad_disponible ASC
     LIMIT 8"
)->fetchAll();

// Recent batch loans
$recentLotes = $pdo->query(
    "SELECT l.id, l.estado, l.fecha_solicitud, b.nombre AS bailarin_nombre,
            f.nombre AS funcion_nombre, d.nombre AS danza_nombre,
            (SELECT COUNT(*) FROM prestamos p WHERE p.lote_id = l.id) AS total_items
     FROM prestamo_lotes l
     JOIN bailarines b ON b.id = l.bailarin_id
     JOIN funciones f ON f.id = l.funcion_id
     LEFT JOIN danzas d ON d.id = l.danza_id
     ORDER BY l.fecha_solicitud DESC
     LIMIT 6"
)->fetchAll();

// Active legacy/orphan approved loans grouped by function
$legacyOrphanByFuncion = $pdo->query(
    "SELECT f.id AS funcion_id,
            f.nombre AS funcion_nombre,
            f.fecha AS funcion_fecha,
            COUNT(DISTINCT p.bailarin_id) AS bailarines_count,
            COALESCE(SUM(p.cantidad), 0) AS piezas_aprobadas
     FROM prestamos p
     JOIN funciones f ON f.id = p.funcion_id
     WHERE p.lote_id IS NULL AND p.estado = 'aprobado'
     GROUP BY f.id, f.nombre, f.fecha
     ORDER BY piezas_aprobadas DESC, f.fecha DESC"
)->fetchAll();
$kpiOrphanAprobadas = 0;
foreach ($legacyOrphanByFuncion as $lo) {
    $kpiOrphanAprobadas += (int)$lo['piezas_aprobadas'];
}
?>
<div class="page-header">
    <div>
        <h1>Resumen General</h1>
        <p>Panorama en tiempo real de vestuario, préstamos, funciones y taquilla del Ballet Folclórico de Cochabamba.</p>
    </div>
    <div class="quick-actions-bar" style="margin-bottom:0;">
        <a href="admin.php?view=vestuarios" class="btn btn-primary">+ Vestuario</a>
        <a href="admin.php?view=danzas" class="btn btn-gold">+ Armar Traje</a>
        <a href="admin.php?view=prestamos" class="btn btn-dark">Gestionar Préstamos</a>
        <a href="admin.php?view=taquilla" class="btn btn-outline">Ver Taquilla</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card accent-crimson">
        <span class="stat-label">Lotes Pendientes</span>
        <span class="stat-value"><?= $kpiLotesPend ?></span>
        <span class="stat-sub"><a href="admin.php?view=prestamos">Revisar solicitudes &rarr;</a></span>
    </div>
    <div class="stat-card accent-gold">
        <span class="stat-label">Piezas en Préstamo</span>
        <span class="stat-value"><?= $kpiEnPrestamo ?></span>
        <span class="stat-sub">
            <?php if ($kpiOrphanAprobadas > 0): ?>
                Incluye <?= $kpiOrphanAprobadas ?> sin lote · <a href="admin.php?view=prestamos&estado=aprobado">Ver &rarr;</a>
            <?php else: ?>
                Entregadas actualmente
            <?php endif; ?>
        </span>
    </div>
    <div class="stat-card accent-success">
        <span class="stat-label">Vestuarios Activos</span>
        <span class="stat-value"><?= $kpiVestuarios ?></span>
        <span class="stat-sub"><a href="admin.php?view=vestuarios">Ver catálogo &rarr;</a></span>
    </div>
    <div class="stat-card accent-info">
        <span class="stat-label">Bailarines Activos</span>
        <span class="stat-value"><?= $kpiBailarines ?></span>
        <span class="stat-sub"><a href="admin.php?view=bailarines">Gestionar elenco &rarr;</a></span>
    </div>
    <div class="stat-card accent-warning">
        <span class="stat-label">Taquilla Pendiente</span>
        <span class="stat-value"><?= $kpiOrdenes ?></span>
        <span class="stat-sub"><a href="admin.php?view=taquilla">Confirmar ventas &rarr;</a></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Consultas Nuevas</span>
        <span class="stat-value"><?= $kpiConsultas ?></span>
        <span class="stat-sub"><a href="admin.php?view=consultas">Ver leads WhatsApp &rarr;</a></span>
    </div>
</div>

<div class="dashboard-split">
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Lotes de Préstamo Recientes</h2>
            <a href="admin.php?view=prestamos" class="btn btn-outline btn-sm">Ver todos</a>
        </div>

        <?php if (empty($recentLotes)): ?>
            <div class="empty-state">
                <p>No hay lotes de préstamo registrados todavía.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Lote</th>
                            <th>Bailarín</th>
                            <th>Función / Danza</th>
                            <th>Prendas</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentLotes as $l): ?>
                            <tr>
                                <td><strong>#<?= (int)$l['id'] ?></strong></td>
                                <td><?= $e($l['bailarin_nombre']) ?></td>
                                <td>
                                    <div><?= $e($l['funcion_nombre']) ?></div>
                                    <?php if (!empty($l['danza_nombre'])): ?>
                                        <span class="text-xs text-muted"><?= $e($l['danza_nombre']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int)$l['total_items'] ?></td>
                                <td><span class="badge badge-<?= $e($l['estado']) ?>"><?= $e($l['estado']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if (!empty($legacyOrphanByFuncion)): ?>
            <div class="card-header mt-4">
                <h2 class="card-title">Préstamos Activos Sin Lote (Históricos)</h2>
                <a href="admin.php?view=prestamos&estado=aprobado" class="btn btn-outline btn-sm">Revisar</a>
            </div>
            <div style="display:flex; flex-direction:column; gap:0.55rem;">
                <?php foreach ($legacyOrphanByFuncion as $lo): ?>
                    <div class="tray-item">
                        <div class="tray-item-meta">
                            <strong><?= $e($lo['funcion_nombre']) ?></strong>
                            <small>
                                <?= (int)$lo['piezas_aprobadas'] ?> pieza(s) aprobada(s) sin lote
                                · <?= (int)$lo['bailarines_count'] ?> bailarín(es)
                                <?php if (!empty($lo['funcion_fecha'])): ?>
                                    · <?= date('d/m/Y', strtotime((string)$lo['funcion_fecha'])) ?>
                                <?php endif; ?>
                            </small>
                        </div>
                        <a
                            href="admin.php?view=prestamos&estado=aprobado&funcion_id=<?= (int)$lo['funcion_id'] ?>"
                            class="btn btn-outline btn-sm"
                        >Gestionar &rarr;</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Alertas de Stock y Conflictos</h2>
            <span class="badge badge-gold">Analizador Local</span>
        </div>

        <?php if (empty($stockAlerts)): ?>
            <div class="empty-state">
                <strong>Todo el vestuario está en niveles saludables.</strong>
                <p>No se detectaron faltantes ni conflictos con solicitudes pendientes.</p>
            </div>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:0.65rem;">
                <?php foreach ($stockAlerts as $a): ?>
                    <?php
                        $disp = (int)$a['cantidad_disponible'];
                        $pend = (int)$a['solicitadas_pendientes'];
                        $isConflict = $pend > $disp;
                    ?>
                    <div class="tray-item" style="align-items:flex-start;">
                        <div class="tray-item-meta">
                            <strong><?= $e($a['nombre']) ?></strong>
                            <small>
                                <?= $e($a['genero']) ?>
                                <?= !empty($a['talla']) ? ' · Talla ' . $e($a['talla']) : '' ?> ·
                                Disponible: <?= $disp ?> / <?= (int)$a['cantidad_total'] ?>
                                <?php if ($pend > 0): ?> · Solicitadas: <?= $pend ?><?php endif; ?>
                            </small>
                        </div>
                        <span class="badge <?= $isConflict ? 'badge-rechazado' : 'badge-pendiente' ?>">
                            <?= $isConflict ? 'Conflicto' : ($disp === 0 ? 'Agotado' : 'Stock bajo') ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="card-header mt-4">
            <h2 class="card-title">Próximas Funciones</h2>
            <a href="admin.php?view=funciones" class="btn btn-outline btn-sm">Gestionar</a>
        </div>
        <?php if (empty($proximasFunciones)): ?>
            <p class="text-sm text-muted">No hay funciones futuras programadas.</p>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:0.55rem;">
                <?php foreach ($proximasFunciones as $pf): ?>
                    <div class="tray-item">
                        <div class="tray-item-meta">
                            <strong><?= $e($pf['nombre']) ?></strong>
                            <small><?= date('d/m/Y H:i', strtotime((string)$pf['fecha'])) ?> · <?= $e($pf['escenario_nombre'] ?: $pf['lugar']) ?></small>
                        </div>
                        <span class="badge <?= !empty($pf['taquilla_activa']) ? 'badge-confirmada' : 'badge-neutral' ?>">
                            <?= !empty($pf['taquilla_activa']) ? 'Taquilla activa' : 'Sin taquilla' ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
