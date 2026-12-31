<?php
declare(strict_types=1);

use Src\Core\Csrf;
use Src\Core\Flash;

$e = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'crear' || $action === 'editar') {
        $id = (int)($_POST['id'] ?? 0);
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $region = trim((string)($_POST['region'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));

        if ($nombre === '') {
            Flash::set('error', 'El nombre de la danza es obligatorio.');
        } else {
            try {
                if ($action === 'crear') {
                    $stmt = $pdo->prepare("INSERT INTO danzas (nombre, region, descripcion, activo) VALUES (?, ?, ?, 1)");
                    $stmt->execute([$nombre, $region, $descripcion]);
                    Flash::set('success', "Danza \"{$nombre}\" creada. Ahora puedes asignarle sus prendas.");
                } else {
                    $stmt = $pdo->prepare("UPDATE danzas SET nombre = ?, region = ?, descripcion = ? WHERE id = ?");
                    $stmt->execute([$nombre, $region, $descripcion, $id]);
                    Flash::set('success', "Danza \"{$nombre}\" actualizada.");
                }
            } catch (Throwable $ex) {
                Flash::set('error', 'No se pudo guardar la danza (verifica que el nombre no esté repetido).');
            }
        }
        header('Location: admin.php?view=danzas');
        exit;
    }

    if ($action === 'asignar_vestuarios') {
        $danzaId = (int)($_POST['danza_id'] ?? 0);
        $selected = $_POST['selected'] ?? [];
        $generos = $_POST['genero'] ?? [];
        $cantidades = $_POST['cantidad'] ?? [];

        if ($danzaId > 0) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM danza_vestuarios WHERE danza_id = ?")->execute([$danzaId]);

                $ins = $pdo->prepare(
                    "INSERT INTO danza_vestuarios (danza_id, vestuario_id, genero, cantidad_por_bailarin)
                     VALUES (?, ?, ?, ?)"
                );
                $count = 0;
                if (is_array($selected)) {
                    foreach ($selected as $vidRaw) {
                        $vid = (int)$vidRaw;
                        if ($vid <= 0) continue;
                        $g = (string)($generos[$vid] ?? 'Unisex');
                        if (!in_array($g, ['Hombre', 'Mujer', 'Unisex'], true)) $g = 'Unisex';
                        $c = max(1, (int)($cantidades[$vid] ?? 1));
                        $ins->execute([$danzaId, $vid, $g, $c]);
                        $count++;
                    }
                }
                $pdo->commit();
                Flash::set('success', "Traje actualizado con {$count} prenda(s) vinculada(s).");
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                Flash::set('error', 'No se pudieron actualizar las prendas de la danza.');
            }
        }
        header('Location: admin.php?view=danzas');
        exit;
    }

    if ($action === 'eliminar') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare("UPDATE danzas SET activo = 0 WHERE id = ?")->execute([$id]);
            Flash::set('success', 'Danza desactivada correctamente.');
        } catch (Throwable $ex) {
            Flash::set('error', 'No se pudo desactivar la danza.');
        }
        header('Location: admin.php?view=danzas');
        exit;
    }
}

$danzas = $pdo->query("SELECT * FROM danzas WHERE activo = 1 ORDER BY nombre ASC")->fetchAll();
$vestuarios = $pdo->query("SELECT * FROM vestuarios WHERE activo = 1 ORDER BY nombre ASC")->fetchAll();

$linksRaw = $pdo->query(
    "SELECT dv.*, v.nombre AS vestuario_nombre, v.cantidad_disponible, v.cantidad_total, v.talla, v.color
     FROM danza_vestuarios dv
     JOIN vestuarios v ON v.id = dv.vestuario_id
     WHERE v.activo = 1
     ORDER BY v.nombre ASC"
)->fetchAll();

$linksByDanza = [];
foreach ($linksRaw as $lnk) {
    $linksByDanza[(int)$lnk['danza_id']][] = $lnk;
}
?>
<div class="page-header">
    <div>
        <h1>Constructor de Danzas y Trajes</h1>
        <p>Asigna prendas existentes a cada danza. Una misma prenda (ej. camisa de tocuyo) puede compartirse entre varias danzas sin duplicar stock.</p>
    </div>
    <button type="button" class="btn btn-primary" onclick="openDanzaModal()">+ Nueva Danza</button>
</div>

<?php if (empty($danzas)): ?>
    <div class="empty-state">
        <strong>Aún no hay danzas registradas.</strong>
        <p>Crea la primera danza para comenzar a armar su traje.</p>
    </div>
<?php else: ?>
    <div class="danzas-grid">
        <?php foreach ($danzas as $d): ?>
            <?php
                $did = (int)$d['id'];
                $items = $linksByDanza[$did] ?? [];
                $maxBailarines = null;
                $bottleneckName = '';
                foreach ($items as $it) {
                    $req = max(1, (int)$it['cantidad_por_bailarin']);
                    $cap = intdiv((int)$it['cantidad_disponible'], $req);
                    if ($maxBailarines === null || $cap < $maxBailarines) {
                        $maxBailarines = $cap;
                        $bottleneckName = (string)$it['vestuario_nombre'];
                    }
                }
                $assignedMap = [];
                foreach ($items as $it) {
                    $assignedMap[(int)$it['vestuario_id']] = [
                        'genero' => (string)$it['genero'],
                        'cantidad' => (int)$it['cantidad_por_bailarin'],
                    ];
                }
                $editData = [
                    'id' => $did,
                    'nombre' => (string)$d['nombre'],
                    'region' => (string)($d['region'] ?? ''),
                    'descripcion' => (string)($d['descripcion'] ?? ''),
                ];
            ?>
            <article class="danza-card">
                <div class="danza-card-top">
                    <div>
                        <h3><?= $e($d['nombre']) ?></h3>
                        <?php if (!empty($d['region'])): ?>
                            <span class="badge badge-gold mt-1"><?= $e($d['region']) ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="badge badge-neutral"><?= count($items) ?> prenda(s)</span>
                </div>

                <?php if (!empty($d['descripcion'])): ?>
                    <p class="text-sm text-muted"><?= $e($d['descripcion']) ?></p>
                <?php endif; ?>

                <div class="readiness-box">
                    <?php if (empty($items)): ?>
                        <span class="readiness-value text-muted">Sin prendas asignadas todavía</span>
                    <?php else: ?>
                        <span class="readiness-value">Alcanza para <?= (int)$maxBailarines ?> bailarín(es)</span>
                        <?php if ($bottleneckName !== ''): ?>
                            <span class="readiness-bottleneck">Cuello de botella: <?= $e($bottleneckName) ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if (!empty($items)): ?>
                    <div class="chip-list">
                        <?php foreach ($items as $it): ?>
                            <span class="badge badge-neutral" title="Disp: <?= (int)$it['cantidad_disponible'] ?>/<?= (int)$it['cantidad_total'] ?>">
                                <?= $e($it['vestuario_nombre']) ?> (<?= (int)$it['cantidad_disponible'] ?>)
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="flex-between mt-2">
                    <button
                        type="button"
                        class="btn btn-gold btn-sm"
                        onclick='openAssignModal(<?= $did ?>, <?= $e(json_encode((string)$d['nombre'], JSON_UNESCAPED_UNICODE)) ?>, <?= $e(json_encode($assignedMap, JSON_FORCE_OBJECT)) ?>)'
                    >Asignar Prendas</button>
                    <div class="actions-cell">
                        <button
                            type="button"
                            class="btn btn-outline btn-sm"
                            onclick='openDanzaModal(<?= $e(json_encode($editData, JSON_UNESCAPED_UNICODE)) ?>)'
                        >Editar</button>
                        <form method="POST" action="admin.php?view=danzas" class="inline-form" data-confirm="¿Desactivar esta danza?">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="action" value="eliminar">
                            <input type="hidden" name="id" value="<?= $did ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Quitar</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Create/Edit Danza Modal -->
<div id="danzaModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="danzaModalTitle">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="danzaModalTitle">Nueva Danza</h3>
            <button type="button" class="modal-close" onclick="closeModal('danzaModal')" aria-label="Cerrar">&times;</button>
        </div>
        <form method="POST" action="admin.php?view=danzas">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" id="dAction" value="crear">
            <input type="hidden" name="id" id="dId" value="">

            <div class="form-group">
                <label for="dNombre">Nombre de la danza *</label>
                <input type="text" id="dNombre" name="nombre" required placeholder="Ej. Tinku, Cueca Cochabambina">
            </div>
            <div class="form-group">
                <label for="dRegion">Región</label>
                <input type="text" id="dRegion" name="region" placeholder="Ej. Potosí, Cochabamba, Altiplano">
            </div>
            <div class="form-group">
                <label for="dDesc">Descripción</label>
                <textarea id="dDesc" name="descripcion" rows="3" placeholder="Breve reseña o notas del traje..."></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('danzaModal')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Danza</button>
            </div>
        </form>
    </div>
</div>

<!-- Assign Garments Modal -->
<div id="assignModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="assignModalTitle">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h3 id="assignModalTitle">Asignar Prendas al Traje</h3>
            <button type="button" class="modal-close" onclick="closeModal('assignModal')" aria-label="Cerrar">&times;</button>
        </div>
        <form method="POST" action="admin.php?view=danzas">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="asignar_vestuarios">
            <input type="hidden" name="danza_id" id="assignDanzaId" value="">

            <div class="form-group">
                <input type="text" class="form-control" placeholder="Buscar prenda por nombre, talla o color..." oninput="filterPicker(this, 'vestuarioPickerList')">
            </div>

            <div class="picker-list" id="vestuarioPickerList">
                <?php foreach ($vestuarios as $v): ?>
                    <?php
                        $vid = (int)$v['id'];
                        $searchStr = mb_strtolower($v['nombre'] . ' ' . $v['talla'] . ' ' . $v['color'] . ' ' . $v['genero'], 'UTF-8');
                    ?>
                    <div class="picker-row" data-search="<?= $e($searchStr) ?>">
                        <input type="checkbox" class="assign-check" name="selected[]" value="<?= $vid ?>" id="chk_v_<?= $vid ?>">
                        <label for="chk_v_<?= $vid ?>" style="margin:0; cursor:pointer;">
                            <strong><?= $e($v['nombre']) ?></strong>
                            <span class="text-muted">
                                <?= $e($v['talla'] ? ' · ' . $v['talla'] : '') ?>
                                <?= $e($v['color'] ? ' · ' . $v['color'] : '') ?>
                                (Disp: <?= (int)$v['cantidad_disponible'] ?>/<?= (int)$v['cantidad_total'] ?>)
                            </span>
                        </label>
                        <select name="genero[<?= $vid ?>]" id="gen_v_<?= $vid ?>" class="form-control" style="padding:0.25rem 0.4rem; font-size:0.75rem;">
                            <option value="Unisex" <?= $v['genero'] === 'Unisex' ? 'selected' : '' ?>>Unisex</option>
                            <option value="Hombre" <?= $v['genero'] === 'Hombre' ? 'selected' : '' ?>>Hombre</option>
                            <option value="Mujer" <?= $v['genero'] === 'Mujer' ? 'selected' : '' ?>>Mujer</option>
                        </select>
                        <input type="number" name="cantidad[<?= $vid ?>]" id="qty_v_<?= $vid ?>" min="1" value="1" class="form-control" style="padding:0.25rem 0.4rem; font-size:0.75rem;" title="Cantidad por bailarín">
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('assignModal')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Traje</button>
            </div>
        </form>
    </div>
</div>

<script>
function openDanzaModal(data) {
    const isEdit = Boolean(data && data.id);
    document.getElementById('danzaModalTitle').textContent = isEdit ? 'Editar Danza' : 'Nueva Danza';
    document.getElementById('dAction').value = isEdit ? 'editar' : 'crear';
    document.getElementById('dId').value = isEdit ? data.id : '';
    document.getElementById('dNombre').value = isEdit ? data.nombre : '';
    document.getElementById('dRegion').value = isEdit ? data.region : '';
    document.getElementById('dDesc').value = isEdit ? data.descripcion : '';
    window.openModal('danzaModal');
}

function openAssignModal(danzaId, danzaNombre, assignedMap) {
    document.getElementById('assignModalTitle').textContent = 'Prendas de: ' + danzaNombre;
    document.getElementById('assignDanzaId').value = String(danzaId);

    document.querySelectorAll('.assign-check').forEach(function (chk) {
        const vid = chk.value;
        const info = assignedMap && assignedMap[vid];
        chk.checked = Boolean(info);
        if (info) {
            const gEl = document.getElementById('gen_v_' + vid);
            const qEl = document.getElementById('qty_v_' + vid);
            if (gEl) gEl.value = info.genero || 'Unisex';
            if (qEl) qEl.value = info.cantidad || 1;
        }
    });

    window.openModal('assignModal');
}
</script>
