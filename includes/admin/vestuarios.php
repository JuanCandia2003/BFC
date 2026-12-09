<?php
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') verify_csrf_or_fail();
// includes/admin/vestuarios.php

// Handle Delete
if (isset($_POST['delete_id'])) {
    $id = filter_var($_POST['delete_id'], FILTER_VALIDATE_INT);
    if (!$id) { http_response_code(400); exit('ID inválido'); }
    $imageStmt = $pdo->prepare('SELECT imagen FROM vestuarios WHERE id = ?'); $imageStmt->execute([$id]); $oldImage = $imageStmt->fetchColumn();
    $stmt = $pdo->prepare("DELETE FROM vestuarios WHERE id = ?");
    $stmt->execute([$id]);
    if ($oldImage) (new Uploader())->delete($oldImage);
    mutation_response('admin.php?view=vestuarios', 'Vestuario eliminado correctamente');
}

// Handle Add/Edit
$edit_mode = false;
$v_data = ['nombre' => '', 'descripcion' => '', 'talla' => '', 'genero' => 'Unisex', 'cantidad_total' => 1, 'id' => '', 'imagen' => ''];

if (isset($_GET['edit'])) {
    $edit_mode = true;
    $stmt = $pdo->prepare("SELECT * FROM vestuarios WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $v_data = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_vestuario'])) {
    $nombre = $_POST['nombre'];
    $descripcion = $_POST['descripcion'];
    $talla = $_POST['talla'];
    $genero = $_POST['genero'];
    $cantidad = $_POST['cantidad_total'];
    $imagen = $v_data['imagen'] ?? '';
    $uploadError = false;

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
        $uploadedImage = uploadImage($_FILES['imagen']);
        if ($uploadedImage !== false) { $imagen = $uploadedImage; }
        else { $uploadError = true; }
    }

    if ($uploadError) mutation_response('admin.php?view=vestuarios', 'La imagen no pasó la validación de seguridad.', 'error');
    if ($edit_mode) {
        $oldImage = $v_data['imagen'] ?? '';
        $stmt = $pdo->prepare("UPDATE vestuarios SET nombre=?, descripcion=?, talla=?, genero=?, cantidad_total=?, imagen=? WHERE id=?");
        $stmt->execute([$nombre, $descripcion, $talla, $genero, $cantidad, $imagen, $_POST['id']]);
        if ($oldImage && $imagen && $oldImage !== $imagen) { (new Uploader())->delete($oldImage); }
    } else {
        $stmt = $pdo->prepare("INSERT INTO vestuarios (nombre, descripcion, talla, genero, cantidad_total, cantidad_disponible, imagen) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nombre, $descripcion, $talla, $genero, $cantidad, $cantidad, $imagen]);
    }
    mutation_response('admin.php?view=vestuarios', 'Vestuario guardado correctamente');
}

// Fetch Data with Search and Filter
$query = "SELECT * FROM vestuarios WHERE 1=1";
$params = [];

if (isset($_GET['q']) && !empty($_GET['q'])) {
    $query .= " AND nombre LIKE ?";
    $params[] = "%" . $_GET['q'] . "%";
}

if (isset($_GET['genero']) && !empty($_GET['genero']) && $_GET['genero'] != 'all') {
    $query .= " AND genero = ?";
    $params[] = $_GET['genero'];
}

$query .= " ORDER BY nombre ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$vestuarios = $stmt->fetchAll();

$search = isset($_GET['q']) ? $_GET['q'] : '';
$filter_genero = isset($_GET['genero']) ? $_GET['genero'] : 'all';
?>

<div class="section-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <h2 style="margin: 0;">Gestión de Vestuario</h2>
    <div class="view-switch" role="group" aria-label="Modo de visualización">
        <button type="button" data-costume-view="gallery" aria-pressed="false">Galería</button>
        <button type="button" data-costume-view="table" aria-pressed="true">Tabla</button>
    </div>
    <button id="addBtn" class="btn-submit">
        <svg style="width:18px;height:18px;margin-right:6px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
        Agregar Vestuario
    </button>
</div>

<div class="filter-bar">
    <form method="GET" style="display: flex; gap: 0.5rem; flex-wrap: wrap; width: 100%;">
        <input type="hidden" name="view" value="vestuarios">
        <div class="search-box" style="flex: 1; min-width: 200px; margin-bottom: 0;">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            <input type="text" name="q" placeholder="Buscar vestuario..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <select name="genero" style="min-width: 120px;">
            <option value="all" <?php echo $filter_genero == 'all' ? 'selected' : ''; ?>>Todos</option>
            <option value="Hombre" <?php echo $filter_genero == 'Hombre' ? 'selected' : ''; ?>>Hombre</option>
            <option value="Mujer" <?php echo $filter_genero == 'Mujer' ? 'selected' : ''; ?>>Mujer</option>
            <option value="Unisex" <?php echo $filter_genero == 'Unisex' ? 'selected' : ''; ?>>Unisex</option>
        </select>
        <button type="submit" class="btn-submit" style="padding: 0.5rem 1rem;">Filtrar</button>
        <?php if($search || $filter_genero != 'all'): ?>
        <a href="admin.php?view=vestuarios" class="btn-submit" style="padding: 0.5rem 1rem; background: #6b7280; text-decoration: none;">Limpiar</a>
        <?php endif; ?>
    </form>
</div>

<!-- Modal -->
<div id="vestuarioModal" role="dialog" aria-modal="true" aria-labelledby="vestuarioModalTitle" tabindex="-1" class="modal <?php echo $edit_mode ? 'active' : ''; ?>">
    <div class="modal-content">
        <span class="close-btn">&times;</span>
        <h3 id="vestuarioModalTitle"><?php echo $edit_mode ? 'Editar' : 'Agregar'; ?> Vestuario</h3>
        <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$v_data['id'] ?>">
            <div class="form-group">
                <label>Nombre del Vestuario</label>
                <input type="text" name="nombre" placeholder="Ej: Traje de Caperucita" value="<?php echo htmlspecialchars($v_data['nombre']); ?>" required>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label>Talla</label>
                    <input type="text" name="talla" placeholder="Ej: S, M, L" value="<?php echo htmlspecialchars($v_data['talla']); ?>">
                </div>
                <div class="form-group">
                    <label>Género</label>
                    <select name="genero">
                        <option value="Hombre" <?php if($v_data['genero'] == 'Hombre') echo 'selected'; ?>>Hombre</option>
                        <option value="Mujer" <?php if($v_data['genero'] == 'Mujer') echo 'selected'; ?>>Mujer</option>
                        <option value="Unisex" <?php if($v_data['genero'] == 'Unisex') echo 'selected'; ?>>Unisex</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Cantidad Total</label>
                <input type="number" name="cantidad_total" value="<?= (int)$v_data['cantidad_total'] ?>" required min="1">
            </div>
            <div class="form-group">
                <label>Imagen</label>
                <input type="file" name="imagen" accept="image/jpeg,image/png,image/gif,image/webp" data-allowed-types="image/jpeg,image/png,image/gif,image/webp" data-max-size="5242880" style="padding: 0.5rem;">
                <?php if($v_data['imagen']): ?>
                <small style="color: var(--text-muted);">Imagen actual: <?php echo htmlspecialchars($v_data['imagen']); ?></small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>Descripción</label>
                <textarea name="descripcion" placeholder="Descripción del vestuario..." rows="3"><?php echo htmlspecialchars($v_data['descripcion']); ?></textarea>
            </div>
            <button type="submit" name="save_vestuario" class="btn-submit" style="width: 100%; margin-top: 0.5rem;">Guardar</button>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('vestuarioModal');
    const btn = document.getElementById('addBtn');
    const span = document.getElementsByClassName('close-btn')[0];

    btn.onclick = function() {
        <?php if($edit_mode): ?>
            window.location.href = 'admin.php?view=vestuarios';
        <?php else: ?>
            modal.classList.add('active');
        <?php endif; ?>
    }

    span.onclick = function() {
        modal.classList.remove('active');
        <?php if($edit_mode): ?>
            window.location.href = 'admin.php?view=vestuarios';
        <?php endif; ?>
    }

    window.onclick = function(event) {
        if (event.target == modal) {
            modal.classList.remove('active');
            <?php if($edit_mode): ?>
                window.location.href = 'admin.php?view=vestuarios';
            <?php endif; ?>
        }
    }
</script>

<?php $tableSelector='#adminTable'; $searchLabel='Buscar vestuario'; $filters=['Género'=>['column'=>2,'values'=>['Hombre'=>'Hombre','Mujer'=>'Mujer','Unisex'=>'Unisex']]]; require 'includes/components/table_toolbar.php'; ?>
<div class="costume-gallery" data-view-panel="gallery" hidden>
<?php foreach ($vestuarios as $v): ?>
  <article class="costume-gallery-card" data-search-text="<?= e($v['nombre'].' '.$v['talla'].' '.$v['genero']) ?>">
    <?php $filename=$v['imagen'] ?? null; $alt=$v['nombre']; $size=220; require 'includes/components/media_thumb.php'; ?>
    <div class="costume-gallery-card__body"><h3><?= e($v['nombre']) ?></h3>
      <p><?= e($v['talla'] ?: 'Talla única') ?> · <?= e($v['genero']) ?></p>
      <p><strong><?= (int)$v['cantidad_disponible'] ?></strong> disponibles de <?= (int)$v['cantidad_total'] ?></p>
      <a class="action-btn btn-edit" href="admin.php?view=vestuarios&amp;edit=<?= (int)$v['id'] ?>">Editar</a>
    </div>
  </article>
<?php endforeach; ?>
<?php if (!$vestuarios): ?><?php $title='No hay vestuarios'; $description='Agrega prendas al inventario para comenzar.'; require 'includes/components/empty_state.php'; ?><?php endif; ?>
</div>
<div data-view-panel="table">
<table id="adminTable" data-table-enhanced="true">
    <thead>
        <tr>
            <th style="width: 70px;">Imagen</th>
            <th>Nombre</th>
            <th>Detalles</th>
            <th>Stock</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($vestuarios as $v): ?>
            <tr>
                <td>
<?php $filename=$v['imagen'] ?? null; $alt=$v['nombre']; $size=50; require 'includes/components/media_thumb.php'; ?>
                </td>
                <td><strong><?php echo htmlspecialchars($v['nombre']); ?></strong></td>
                <td>
                    <span style="font-size: 0.875rem; color: var(--text-muted);">
                        <?php echo htmlspecialchars($v['talla']); ?> •
                        <span class="badge <?php echo $v['genero'] == 'Hombre' ? 'badge-male' : ($v['genero'] == 'Mujer' ? 'badge-female' : 'badge-other'); ?>">
                            <?php echo e($v['genero']); ?>
                        </span>
                    </span>
                </td>
                <td>
                    <?php if ($v['cantidad_disponible'] < 2): ?>
                        <span class="badge badge-low-stock">
                            <svg style="width:12px;height:12px;margin-right:4px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <?php echo (int)$v['cantidad_disponible']; ?>/<?php echo (int)$v['cantidad_total']; ?>
                        </span>
                    <?php else: ?>
                        <span style="font-weight: 600; color: <?php echo $v['cantidad_disponible'] > 0 ? 'var(--success-color)' : 'var(--danger-color)'; ?>">
                            <?php echo (int)$v['cantidad_disponible']; ?>/<?php echo (int)$v['cantidad_total']; ?>
                        </span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="admin.php?view=vestuarios&amp;edit=<?= (int)$v['id'] ?>" class="action-btn btn-edit" title="Editar">
                        <svg style="width:14px;height:14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        Editar
                    </a>
                    <form method="POST" data-confirm="¿Eliminar este registro?" style="display:inline"><?= csrf_field() ?><input type="hidden" name="delete_id" value="<?= (int)$v['id'] ?>"><button class="action-btn btn-delete" type="submit">Eliminar</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
