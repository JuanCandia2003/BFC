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
        $tipo = (string)($_POST['tipo'] ?? 'prenda');
        $genero = (string)($_POST['genero'] ?? 'Unisex');
        $talla = trim((string)($_POST['talla'] ?? ''));
        $color = trim((string)($_POST['color'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $cantidadTotal = max(0, (int)($_POST['cantidad_total'] ?? 1));

        if (!in_array($tipo, ['prenda', 'calzado', 'accesorio'], true)) $tipo = 'prenda';
        if (!in_array($genero, ['Hombre', 'Mujer', 'Unisex'], true)) $genero = 'Unisex';

        if ($nombre === '') {
            Flash::set('error', 'El nombre del vestuario es obligatorio.');
        } else {
            try {
                if ($action === 'crear') {
                    $stmt = $pdo->prepare(
                        "INSERT INTO vestuarios (nombre, tipo, genero, talla, color, descripcion, cantidad_total, cantidad_disponible, activo)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)"
                    );
                    $stmt->execute([$nombre, $tipo, $genero, $talla, $color, $descripcion, $cantidadTotal, $cantidadTotal]);
                    Flash::set('success', "Vestuario \"{$nombre}\" creado correctamente.");
                } else {
                    $loanedStmt = $pdo->prepare(
                        "SELECT COALESCE(SUM(cantidad), 0) FROM prestamos WHERE vestuario_id = ? AND estado = 'aprobado'"
                    );
                    $loanedStmt->execute([$id]);
                    $activeLoaned = (int)$loanedStmt->fetchColumn();
                    $safeDisponible = max(0, min($cantidadTotal, $cantidadTotal - $activeLoaned));

                    $stmt = $pdo->prepare(
                        "UPDATE vestuarios
                         SET nombre = ?, tipo = ?, genero = ?, talla = ?, color = ?, descripcion = ?,
                             cantidad_total = ?, cantidad_disponible = ?
                         WHERE id = ?"
                    );
                    $stmt->execute([$nombre, $tipo, $genero, $talla, $color, $descripcion, $cantidadTotal, $safeDisponible, $id]);
                    Flash::set('success', "Vestuario \"{$nombre}\" actualizado. Stock disponible ajustado a {$safeDisponible} / {$cantidadTotal}.");
                }
            } catch (Throwable $ex) {
                Flash::set('error', 'No se pudo guardar el vestuario.');
            }
        }
        header('Location: admin.php?view=vestuarios');
        exit;
    }

    if ($action === 'eliminar') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $activeStmt = $pdo->prepare("SELECT COUNT(*) FROM prestamos WHERE vestuario_id = ? AND estado = 'aprobado'");
            $activeStmt->execute([$id]);
            if ((int)$activeStmt->fetchColumn() > 0) {
                Flash::set('error', 'No puedes desactivar un vestuario con préstamos aprobados activos.');
            } else {
                $stmt = $pdo->prepare("UPDATE vestuarios SET activo = 0 WHERE id = ?");
                $stmt->execute([$id]);
                Flash::set('success', 'Vestuario desactivado correctamente.');
            }
        } catch (Throwable $ex) {
            Flash::set('error', 'No se pudo desactivar el vestuario.');
        }
        header('Location: admin.php?view=vestuarios');
        exit;
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$fTipo = (string)($_GET['tipo'] ?? '');
$fGenero = (string)($_GET['genero'] ?? '');
$fStock = (string)($_GET['stock'] ?? '');

$sql = "SELECT v.*,
        (SELECT COUNT(*) FROM danza_vestuarios dv WHERE dv.vestuario_id = v.id) AS total_danzas
        FROM vestuarios v
        WHERE v.activo = 1";
$params = [];

if ($q !== '') {
    $sql .= " AND (v.nombre LIKE ? OR v.talla LIKE ? OR v.color LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if (in_array($fTipo, ['prenda', 'calzado', 'accesorio'], true)) {
    $sql .= " AND v.tipo = ?";
    $params[] = $fTipo;
}
if (in_array($fGenero, ['Hombre', 'Mujer', 'Unisex'], true)) {
    $sql .= " AND v.genero = ?";
    $params[] = $fGenero;
}
if ($fStock === 'bajo') {
    $sql .= " AND v.cantidad_disponible <= 2";
} elseif ($fStock === 'agotado') {
    $sql .= " AND v.cantidad_disponible = 0";
} elseif ($fStock === 'disponible') {
    $sql .= " AND v.cantidad_disponible > 0";
}
$sql .= " ORDER BY v.nombre ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$vestuarios = $stmt->fetchAll();
?>
<div class="page-header">
    <div>
        <h1>Catálogo de Vestuarios</h1>
        <p><?= count($vestuarios) ?> registro(s) activo(s). Talla y color separados para facilitar el armado de trajes.</p>
    </div>
    <button type="button" class="btn btn-primary" onclick="openVestuarioModal()">+ Nuevo Vestuario</button>
</div>

<form method="GET" action="admin.php" class="filter-bar">
    <input type="hidden" name="view" value="vestuarios">
    <input type="text" name="q" value="<?= $e($q) ?>" placeholder="Buscar por nombre, talla o color..." class="form-control search-input">
    <select name="tipo" class="form-control">
        <option value="">Todos los tipos</option>
        <option value="prenda" <?= $fTipo === 'prenda' ? 'selected' : '' ?>>Prenda</option>
        <option value="calzado" <?= $fTipo === 'calzado' ? 'selected' : '' ?>>Calzado</option>
        <option value="accesorio" <?= $fTipo === 'accesorio' ? 'selected' : '' ?>>Accesorio</option>
    </select>
    <select name="genero" class="form-control">
        <option value="">Todos los géneros</option>
        <option value="Hombre" <?= $fGenero === 'Hombre' ? 'selected' : '' ?>>Hombre</option>
        <option value="Mujer" <?= $fGenero === 'Mujer' ? 'selected' : '' ?>>Mujer</option>
        <option value="Unisex" <?= $fGenero === 'Unisex' ? 'selected' : '' ?>>Unisex</option>
    </select>
    <select name="stock" class="form-control">
        <option value="">Todo el stock</option>
        <option value="disponible" <?= $fStock === 'disponible' ? 'selected' : '' ?>>Con stock</option>
        <option value="bajo" <?= $fStock === 'bajo' ? 'selected' : '' ?>>Stock bajo (&le; 2)</option>
        <option value="agotado" <?= $fStock === 'agotado' ? 'selected' : '' ?>>Agotado</option>
    </select>
    <button type="submit" class="btn btn-dark">Filtrar</button>
    <?php if ($q !== '' || $fTipo !== '' || $fGenero !== '' || $fStock !== ''): ?>
        <a href="admin.php?view=vestuarios" class="btn btn-outline">Limpiar</a>
    <?php endif; ?>
</form>

<?php if (empty($vestuarios)): ?>
    <div class="empty-state">
        <strong>No se encontraron vestuarios.</strong>
        <p>Ajusta los filtros o crea una nueva prenda.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Prenda</th>
                    <th>Tipo</th>
                    <th>Género</th>
                    <th>Talla</th>
                    <th>Color</th>
                    <th>Stock (Disp / Total)</th>
                    <th>En Danzas</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vestuarios as $v): ?>
                    <?php
                        $disp = (int)$v['cantidad_disponible'];
                        $tot = (int)$v['cantidad_total'];
                        $payload = [
                            'id' => (int)$v['id'],
                            'nombre' => (string)$v['nombre'],
                            'tipo' => (string)$v['tipo'],
                            'genero' => (string)$v['genero'],
                            'talla' => (string)($v['talla'] ?? ''),
                            'color' => (string)($v['color'] ?? ''),
                            'descripcion' => (string)($v['descripcion'] ?? ''),
                            'cantidad_total' => $tot,
                        ];
                    ?>
                    <tr>
                        <td>
                            <strong><?= $e($v['nombre']) ?></strong>
                            <?php if (!empty($v['descripcion'])): ?>
                                <div class="text-xs text-muted"><?= $e(mb_strimwidth((string)$v['descripcion'], 0, 58, '…', 'UTF-8')) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-neutral"><?= $e($v['tipo']) ?></span></td>
                        <td><span class="badge badge-<?= strtolower($e($v['genero'])) ?>"><?= $e($v['genero']) ?></span></td>
                        <td><?= $e($v['talla'] !== '' ? $v['talla'] : '—') ?></td>
                        <td><?= $e($v['color'] !== '' ? $v['color'] : '—') ?></td>
                        <td>
                            <span class="badge <?= $disp === 0 ? 'badge-rechazado' : ($disp <= 2 ? 'badge-pendiente' : 'badge-aprobado') ?>">
                                <?= $disp ?> / <?= $tot ?>
                            </span>
                        </td>
                        <td class="text-xs text-muted"><?= (int)$v['total_danzas'] ?> danza(s)</td>
                        <td>
                            <div class="actions-cell">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm"
                                    onclick='openVestuarioModal(<?= $e(json_encode($payload, JSON_UNESCAPED_UNICODE)) ?>)'
                                >Editar</button>
                                <form method="POST" action="admin.php?view=vestuarios" class="inline-form" data-confirm="¿Desactivar este vestuario?">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="eliminar">
                                    <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Desactivar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<!-- Create/Edit Vestuario Modal -->
<div id="vestuarioModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="vestuarioModalTitle">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="vestuarioModalTitle">Nuevo Vestuario</h3>
            <button type="button" class="modal-close" onclick="closeModal('vestuarioModal')" aria-label="Cerrar">&times;</button>
        </div>
        <form method="POST" action="admin.php?view=vestuarios">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" id="vAction" value="crear">
            <input type="hidden" name="id" id="vId" value="">

            <div class="form-grid">
                <div class="form-group span-2">
                    <label for="vNombre">Nombre de la prenda *</label>
                    <input type="text" id="vNombre" name="nombre" required placeholder="Ej. Camisa de tocuyo">
                </div>
                <div class="form-group">
                    <label for="vTipo">Tipo</label>
                    <select id="vTipo" name="tipo">
                        <option value="prenda">Prenda</option>
                        <option value="calzado">Calzado</option>
                        <option value="accesorio">Accesorio</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="vGenero">Género</label>
                    <select id="vGenero" name="genero">
                        <option value="Unisex">Unisex</option>
                        <option value="Hombre">Hombre</option>
                        <option value="Mujer">Mujer</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="vTalla">Talla</label>
                    <input type="text" id="vTalla" name="talla" placeholder="Ej. M, L, 38, Única">
                </div>
                <div class="form-group">
                    <label for="vColor">Color</label>
                    <input type="text" id="vColor" name="color" placeholder="Ej. Blanco, Rojo, Negro">
                </div>
                <div class="form-group span-2">
                    <label for="vTotal">Cantidad Total en Inventario *</label>
                    <input type="number" id="vTotal" name="cantidad_total" min="0" value="1" required>
                    <small class="text-xs text-muted">Al editar, el stock disponible se recalcula automáticamente respetando los préstamos activos.</small>
                </div>
                <div class="form-group span-2">
                    <label for="vDesc">Descripción (opcional)</label>
                    <textarea id="vDesc" name="descripcion" rows="2" placeholder="Detalles de tela, bordado o cuidado..."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('vestuarioModal')">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="vSubmitBtn">Guardar Vestuario</button>
            </div>
        </form>
    </div>
</div>

<script>
function openVestuarioModal(data) {
    const isEdit = Boolean(data && data.id);
    document.getElementById('vestuarioModalTitle').textContent = isEdit ? 'Editar Vestuario' : 'Nuevo Vestuario';
    document.getElementById('vAction').value = isEdit ? 'editar' : 'crear';
    document.getElementById('vId').value = isEdit ? data.id : '';
    document.getElementById('vNombre').value = isEdit ? data.nombre : '';
    document.getElementById('vTipo').value = isEdit ? data.tipo : 'prenda';
    document.getElementById('vGenero').value = isEdit ? data.genero : 'Unisex';
    document.getElementById('vTalla').value = isEdit ? data.talla : '';
    document.getElementById('vColor').value = isEdit ? data.color : '';
    document.getElementById('vTotal').value = isEdit ? data.cantidad_total : 1;
    document.getElementById('vDesc').value = isEdit ? data.descripcion : '';
    document.getElementById('vSubmitBtn').textContent = isEdit ? 'Actualizar Vestuario' : 'Guardar Vestuario';
    window.openModal('vestuarioModal');
}
</script>
