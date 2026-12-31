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
        $fecha = trim((string)($_POST['fecha'] ?? ''));
        $lugar = trim((string)($_POST['lugar'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $escenarioId = (int)($_POST['escenario_id'] ?? 0);
        $taquillaActiva = !empty($_POST['taquilla_activa']) ? 1 : 0;

        if ($nombre === '' || $fecha === '') {
            Flash::set('error', 'El nombre y la fecha de la función son obligatorios.');
        } else {
            $fechaDb = str_replace('T', ' ', $fecha);
            if (strlen($fechaDb) === 16) $fechaDb .= ':00';

            try {
                if ($action === 'crear') {
                    $stmt = $pdo->prepare(
                        "INSERT INTO funciones (nombre, fecha, lugar, descripcion, escenario_id, taquilla_activa, activo)
                         VALUES (?, ?, ?, ?, ?, ?, 1)"
                    );
                    $stmt->execute([
                        $nombre,
                        $fechaDb,
                        $lugar,
                        $descripcion,
                        $escenarioId > 0 ? $escenarioId : null,
                        $taquillaActiva,
                    ]);
                    Flash::set('success', "Función \"{$nombre}\" creada correctamente.");
                } else {
                    $stmt = $pdo->prepare(
                        "UPDATE funciones
                         SET nombre = ?, fecha = ?, lugar = ?, descripcion = ?, escenario_id = ?, taquilla_activa = ?
                         WHERE id = ?"
                    );
                    $stmt->execute([
                        $nombre,
                        $fechaDb,
                        $lugar,
                        $descripcion,
                        $escenarioId > 0 ? $escenarioId : null,
                        $taquillaActiva,
                        $id,
                    ]);
                    Flash::set('success', "Función \"{$nombre}\" actualizada.");
                }
            } catch (Throwable $ex) {
                Flash::set('error', 'No se pudo guardar la función.');
            }
        }
        header('Location: admin.php?view=funciones');
        exit;
    }

    if ($action === 'toggle_taquilla') {
        $id = (int)($_POST['id'] ?? 0);
        $nuevo = (int)($_POST['nuevo_estado'] ?? 0) === 1 ? 1 : 0;
        try {
            $pdo->prepare("UPDATE funciones SET taquilla_activa = ? WHERE id = ?")->execute([$nuevo, $id]);
            Flash::set('success', $nuevo === 1 ? 'Taquilla activada para esta función.' : 'Taquilla desactivada.');
        } catch (Throwable $ex) {
            Flash::set('error', 'No se pudo cambiar el estado de taquilla.');
        }
        header('Location: admin.php?view=funciones');
        exit;
    }

    if ($action === 'guardar_precios') {
        $funcionId = (int)($_POST['funcion_id'] ?? 0);
        $precios = $_POST['precios'] ?? [];
        if ($funcionId > 0 && is_array($precios)) {
            try {
                $pdo->beginTransaction();
                $upsert = $pdo->prepare(
                    "INSERT INTO funcion_precios_sector (funcion_id, sector_id, precio)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE precio = VALUES(precio)"
                );
                foreach ($precios as $sectorId => $precioVal) {
                    $sid = (int)$sectorId;
                    $p = max(0.0, (float)$precioVal);
                    if ($sid > 0) {
                        $upsert->execute([$funcionId, $sid, $p]);
                    }
                }
                $pdo->commit();
                Flash::set('success', 'Precios por sector guardados correctamente.');
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                Flash::set('error', 'No se pudieron guardar los precios por sector.');
            }
        }
        header('Location: admin.php?view=funciones');
        exit;
    }

    if ($action === 'eliminar') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare("UPDATE funciones SET activo = 0 WHERE id = ?")->execute([$id]);
            Flash::set('success', 'Función desactivada.');
        } catch (Throwable $ex) {
            Flash::set('error', 'No se pudo desactivar la función.');
        }
        header('Location: admin.php?view=funciones');
        exit;
    }
}

$escenarios = $pdo->query("SELECT id, nombre, ciudad, modo FROM escenarios WHERE activo = 1 ORDER BY nombre ASC")->fetchAll();
$sectoresRaw = $pdo->query("SELECT id, escenario_id, nombre, codigo, precio_base, orden FROM escenario_sectores ORDER BY orden ASC, id ASC")->fetchAll();
$sectoresByEsc = [];
foreach ($sectoresRaw as $s) {
    $sectoresByEsc[(int)$s['escenario_id']][] = $s;
}

$preciosRaw = $pdo->query("SELECT funcion_id, sector_id, precio FROM funcion_precios_sector")->fetchAll();
$preciosMap = [];
foreach ($preciosRaw as $pr) {
    $preciosMap[(int)$pr['funcion_id']][(int)$pr['sector_id']] = (float)$pr['precio'];
}

$funciones = $pdo->query(
    "SELECT f.*, esc.nombre AS escenario_nombre
     FROM funciones f
     LEFT JOIN escenarios esc ON esc.id = f.escenario_id
     WHERE f.activo = 1
     ORDER BY f.fecha DESC"
)->fetchAll();
?>
<div class="page-header">
    <div>
        <h1>Funciones y Escenarios</h1>
        <p>Programa presentaciones, asigna el escenario (ej. Teatro José María Achá), activa la taquilla y define precios por sector.</p>
    </div>
    <div class="actions-cell">
        <a href="admin.php?view=escenarios" class="btn btn-outline">+ Crear Teatro / Escenario</a>
        <button type="button" class="btn btn-primary" onclick="openFuncionModal()">+ Nueva Función</button>
    </div>
</div>

<?php if (empty($funciones)): ?>
    <div class="empty-state">
        <strong>No hay funciones activas.</strong>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Función</th>
                    <th>Fecha y Hora</th>
                    <th>Escenario / Lugar</th>
                    <th>Taquilla</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($funciones as $f): ?>
                    <?php
                        $fid = (int)$f['id'];
                        $eid = (int)($f['escenario_id'] ?? 0);
                        $escSectors = $sectoresByEsc[$eid] ?? [];
                        $fPrices = $preciosMap[$fid] ?? [];
                        $fechaInput = date('Y-m-d\TH:i', strtotime((string)$f['fecha']));
                        $editPayload = [
                            'id' => $fid,
                            'nombre' => (string)$f['nombre'],
                            'fecha' => $fechaInput,
                            'lugar' => (string)($f['lugar'] ?? ''),
                            'descripcion' => (string)($f['descripcion'] ?? ''),
                            'escenario_id' => $eid,
                            'taquilla_activa' => (int)($f['taquilla_activa'] ?? 0),
                        ];
                    ?>
                    <tr>
                        <td>
                            <strong><?= $e($f['nombre']) ?></strong>
                            <?php if (!empty($f['descripcion'])): ?>
                                <div class="text-xs text-muted"><?= $e(mb_strimwidth((string)$f['descripcion'], 0, 62, '…', 'UTF-8')) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime((string)$f['fecha'])) ?></td>
                        <td>
                            <?= $e($f['escenario_nombre'] ?: $f['lugar'] ?: 'Por definir') ?>
                        </td>
                        <td>
                            <form method="POST" action="admin.php?view=funciones" class="inline-form">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="action" value="toggle_taquilla">
                                <input type="hidden" name="id" value="<?= $fid ?>">
                                <input type="hidden" name="nuevo_estado" value="<?= !empty($f['taquilla_activa']) ? 0 : 1 ?>">
                                <button type="submit" class="btn btn-sm <?= !empty($f['taquilla_activa']) ? 'btn-success' : 'btn-outline' ?>">
                                    <?= !empty($f['taquilla_activa']) ? 'Activa' : 'Inactiva' ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <div class="actions-cell">
                                <?php if (!empty($escSectors)): ?>
                                    <button
                                        type="button"
                                        class="btn btn-gold btn-sm"
                                        onclick='openPreciosModal(<?= $fid ?>, <?= $e(json_encode((string)$f['nombre'], JSON_UNESCAPED_UNICODE)) ?>, <?= $e(json_encode($escSectors, JSON_UNESCAPED_UNICODE)) ?>, <?= $e(json_encode($fPrices, JSON_FORCE_OBJECT)) ?>)'
                                    >Precios</button>
                                <?php endif; ?>
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm"
                                    onclick='openFuncionModal(<?= $e(json_encode($editPayload, JSON_UNESCAPED_UNICODE)) ?>)'
                                >Editar</button>
                                <form method="POST" action="admin.php?view=funciones" class="inline-form" data-confirm="¿Desactivar esta función?">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="eliminar">
                                    <input type="hidden" name="id" value="<?= $fid ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Quitar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<!-- Create/Edit Funcion Modal -->
<div id="funcionModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="funcionModalTitle">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="funcionModalTitle">Nueva Función</h3>
            <button type="button" class="modal-close" onclick="closeModal('funcionModal')" aria-label="Cerrar">&times;</button>
        </div>
        <form method="POST" action="admin.php?view=funciones">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" id="fAction" value="crear">
            <input type="hidden" name="id" id="fId" value="">

            <div class="form-grid">
                <div class="form-group span-2">
                    <label for="fNombre">Nombre de la Función *</label>
                    <input type="text" id="fNombre" name="nombre" required placeholder="Ej. Gala Folclórica de Aniversario">
                </div>
                <div class="form-group">
                    <label for="fFecha">Fecha y Hora *</label>
                    <input type="datetime-local" id="fFecha" name="fecha" required>
                </div>
                <div class="form-group">
                    <label for="fEscenario" style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem;">
                        <span>Escenario</span>
                        <a href="admin.php?view=escenarios" class="text-xs" style="color:var(--color-crimson); text-transform:none; letter-spacing:0; font-weight:600;">+ Crear Teatro / Escenario</a>
                    </label>
                    <select id="fEscenario" name="escenario_id">
                        <option value="0">Sin escenario numerado</option>
                        <?php foreach ($escenarios as $esc): ?>
                            <option value="<?= (int)$esc['id'] ?>"><?= $e($esc['nombre']) ?> (<?= $e($esc['ciudad']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group span-2">
                    <label for="fLugar">Lugar (texto visible)</label>
                    <input type="text" id="fLugar" name="lugar" placeholder="Ej. Teatro José María Achá">
                </div>
                <div class="form-group span-2">
                    <label for="fDesc">Descripción</label>
                    <textarea id="fDesc" name="descripcion" rows="2"></textarea>
                </div>
                <div class="form-group span-2">
                    <label style="display:flex; align-items:center; gap:0.5rem; text-transform:none; cursor:pointer;">
                        <input type="checkbox" id="fTaquilla" name="taquilla_activa" value="1" style="width:auto;">
                        <span>Activar venta / reserva de entradas en Taquilla Pública</span>
                    </label>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('funcionModal')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Función</button>
            </div>
        </form>
    </div>
</div>

<!-- Sector Prices Modal -->
<div id="preciosModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="preciosModalTitle">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="preciosModalTitle">Precios por Sector</h3>
            <button type="button" class="modal-close" onclick="closeModal('preciosModal')" aria-label="Cerrar">&times;</button>
        </div>
        <form method="POST" action="admin.php?view=funciones">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="guardar_precios">
            <input type="hidden" name="funcion_id" id="pFuncionId" value="">
            <div id="preciosFieldsContainer"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('preciosModal')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Precios</button>
            </div>
        </form>
    </div>
</div>

<script>
function openFuncionModal(data) {
    const isEdit = Boolean(data && data.id);
    document.getElementById('funcionModalTitle').textContent = isEdit ? 'Editar Función' : 'Nueva Función';
    document.getElementById('fAction').value = isEdit ? 'editar' : 'crear';
    document.getElementById('fId').value = isEdit ? data.id : '';
    document.getElementById('fNombre').value = isEdit ? data.nombre : '';
    document.getElementById('fFecha').value = isEdit ? data.fecha : '';
    document.getElementById('fLugar').value = isEdit ? data.lugar : '';
    document.getElementById('fDesc').value = isEdit ? data.descripcion : '';
    document.getElementById('fEscenario').value = isEdit ? String(data.escenario_id || 0) : '0';
    document.getElementById('fTaquilla').checked = isEdit ? Boolean(Number(data.taquilla_activa)) : false;
    window.openModal('funcionModal');
}

function openPreciosModal(funcionId, funcionNombre, sectors, existingPrices) {
    document.getElementById('preciosModalTitle').textContent = 'Precios — ' + funcionNombre;
    document.getElementById('pFuncionId').value = String(funcionId);
    const container = document.getElementById('preciosFieldsContainer');
    container.innerHTML = '';

    sectors.forEach(function (sec) {
        const val = existingPrices && existingPrices[sec.id] !== undefined
            ? existingPrices[sec.id]
            : (sec.precio_base || 0);
        const group = document.createElement('div');
        group.className = 'form-group';
        const label = document.createElement('label');
        label.textContent = sec.nombre + ' (Bs.)';
        const input = document.createElement('input');
        input.type = 'number';
        input.step = '0.01';
        input.min = '0';
        input.name = 'precios[' + sec.id + ']';
        input.value = String(val);
        input.className = 'form-control';
        group.appendChild(label);
        group.appendChild(input);
        container.appendChild(group);
    });

    window.openModal('preciosModal');
}
</script>
