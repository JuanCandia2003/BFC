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
        $email = trim((string)($_POST['email'] ?? ''));
        $telefono = trim((string)($_POST['telefono'] ?? ''));
        $genero = (string)($_POST['genero'] ?? 'Otro');
        $password = (string)($_POST['password'] ?? '');

        if (!in_array($genero, ['M', 'F', 'Otro'], true)) $genero = 'Otro';

        if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flash::set('error', 'Ingresa un nombre válido y un correo electrónico correcto.');
        } else {
            try {
                if ($action === 'crear') {
                    if (mb_strlen($password) < 6) {
                        Flash::set('error', 'La contraseña inicial debe tener al menos 6 caracteres.');
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare(
                            "INSERT INTO bailarines (nombre, email, telefono, genero, password, activo)
                             VALUES (?, ?, ?, ?, ?, 1)"
                        );
                        $stmt->execute([$nombre, $email, $telefono, $genero, $hash]);
                        Flash::set('success', "Bailarín \"{$nombre}\" registrado correctamente.");
                    }
                } else {
                    $stmt = $pdo->prepare(
                        "UPDATE bailarines SET nombre = ?, email = ?, telefono = ?, genero = ? WHERE id = ?"
                    );
                    $stmt->execute([$nombre, $email, $telefono, $genero, $id]);
                    Flash::set('success', "Datos de \"{$nombre}\" actualizados.");
                }
            } catch (Throwable $ex) {
                Flash::set('error', 'No se pudo guardar (verifica que el correo no esté duplicado).');
            }
        }
        header('Location: admin.php?view=bailarines');
        exit;
    }

    if ($action === 'reset_password') {
        $id = (int)($_POST['id'] ?? 0);
        $newPass = trim((string)($_POST['new_password'] ?? ''));
        if ($newPass === '') {
            $newPass = 'BFC' . bin2hex(random_bytes(3));
        }
        if (mb_strlen($newPass) < 6) {
            Flash::set('error', 'La contraseña debe tener al menos 6 caracteres.');
        } else {
            try {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE bailarines SET password = ? WHERE id = ?")->execute([$hash, $id]);
                Flash::set('success', "Contraseña restablecida. Nueva clave temporal: {$newPass}");
            } catch (Throwable $ex) {
                Flash::set('error', 'No se pudo restablecer la contraseña.');
            }
        }
        header('Location: admin.php?view=bailarines');
        exit;
    }

    if ($action === 'eliminar') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare("UPDATE bailarines SET activo = 0 WHERE id = ?")->execute([$id]);
            Flash::set('success', 'Bailarín desactivado correctamente.');
        } catch (Throwable $ex) {
            Flash::set('error', 'No se pudo desactivar el bailarín.');
        }
        header('Location: admin.php?view=bailarines');
        exit;
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT b.id, b.nombre, b.email, b.telefono, b.genero, b.activo, b.creado_en,
        (SELECT COUNT(*) FROM prestamos p WHERE p.bailarin_id = b.id AND p.estado = 'aprobado') AS prestamos_activos,
        (SELECT COUNT(*) FROM prestamo_lotes l WHERE l.bailarin_id = b.id AND l.estado IN ('pendiente','parcial')) AS lotes_pendientes
        FROM bailarines b
        WHERE b.activo = 1";
$params = [];
if ($q !== '') {
    $sql .= " AND (b.nombre LIKE ? OR b.email LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY b.nombre ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bailarines = $stmt->fetchAll();
?>
<div class="page-header">
    <div>
        <h1>Elenco / Bailarines</h1>
        <p><?= count($bailarines) ?> bailarín(es) activo(s). Las contraseñas se restablecen únicamente mediante POST seguro.</p>
    </div>
    <button type="button" class="btn btn-primary" onclick="openBailarinModal()">+ Nuevo Bailarín</button>
</div>

<form method="GET" action="admin.php" class="filter-bar">
    <input type="hidden" name="view" value="bailarines">
    <input type="text" name="q" value="<?= $e($q) ?>" placeholder="Buscar por nombre o correo..." class="form-control search-input">
    <button type="submit" class="btn btn-dark">Buscar</button>
    <?php if ($q !== ''): ?>
        <a href="admin.php?view=bailarines" class="btn btn-outline">Limpiar</a>
    <?php endif; ?>
</form>

<?php if (empty($bailarines)): ?>
    <div class="empty-state">
        <strong>No se encontraron bailarines activos.</strong>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Género</th>
                    <th>Préstamos Activos</th>
                    <th>Registrado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bailarines as $b): ?>
                    <?php
                        $payload = [
                            'id' => (int)$b['id'],
                            'nombre' => (string)$b['nombre'],
                            'email' => (string)$b['email'],
                            'telefono' => (string)($b['telefono'] ?? ''),
                            'genero' => (string)$b['genero'],
                        ];
                        $genLabel = $b['genero'] === 'M' ? 'Hombre' : ($b['genero'] === 'F' ? 'Mujer' : 'Otro');
                        $genBadge = $b['genero'] === 'M' ? 'badge-hombre' : ($b['genero'] === 'F' ? 'badge-mujer' : 'badge-unisex');
                    ?>
                    <tr>
                        <td><strong><?= $e($b['nombre']) ?></strong></td>
                        <td><?= $e($b['email']) ?></td>
                        <td><?= $e($b['telefono'] !== '' && $b['telefono'] !== null ? $b['telefono'] : '—') ?></td>
                        <td><span class="badge <?= $genBadge ?>"><?= $genLabel ?></span></td>
                        <td>
                            <?php if ((int)$b['prestamos_activos'] > 0): ?>
                                <span class="badge badge-aprobado"><?= (int)$b['prestamos_activos'] ?> activa(s)</span>
                            <?php endif; ?>
                            <?php if ((int)$b['lotes_pendientes'] > 0): ?>
                                <span class="badge badge-pendiente"><?= (int)$b['lotes_pendientes'] ?> lote(s) pend.</span>
                            <?php endif; ?>
                            <?php if ((int)$b['prestamos_activos'] === 0 && (int)$b['lotes_pendientes'] === 0): ?>
                                <span class="text-xs text-muted">Sin préstamos</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-xs text-muted">
                            <?= !empty($b['creado_en']) ? date('d/m/Y', strtotime((string)$b['creado_en'])) : '—' ?>
                        </td>
                        <td>
                            <div class="actions-cell">
                                <a
                                    href="admin.php?view=prestamos&asignar_bailarin=<?= (int)$b['id'] ?>"
                                    class="btn btn-primary btn-sm"
                                >Asignar</a>
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm"
                                    onclick='openBailarinModal(<?= $e(json_encode($payload, JSON_UNESCAPED_UNICODE)) ?>)'
                                >Editar</button>
                                <form method="POST" action="admin.php?view=bailarines" class="inline-form" data-confirm="¿Generar una nueva contraseña temporal para este bailarín?">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="reset_password">
                                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                    <button type="submit" class="btn btn-gold btn-sm">Reset Clave</button>
                                </form>
                                <form method="POST" action="admin.php?view=bailarines" class="inline-form" data-confirm="¿Desactivar este bailarín?">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="eliminar">
                                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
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

<!-- Create/Edit Bailarín Modal -->
<div id="bailarinModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="bailarinModalTitle">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="bailarinModalTitle">Nuevo Bailarín</h3>
            <button type="button" class="modal-close" onclick="closeModal('bailarinModal')" aria-label="Cerrar">&times;</button>
        </div>
        <form method="POST" action="admin.php?view=bailarines">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" id="bAction" value="crear">
            <input type="hidden" name="id" id="bId" value="">

            <div class="form-grid">
                <div class="form-group span-2">
                    <label for="bNombre">Nombre Completo *</label>
                    <input type="text" id="bNombre" name="nombre" required>
                </div>
                <div class="form-group span-2">
                    <label for="bEmail">Correo Electrónico *</label>
                    <input type="email" id="bEmail" name="email" required>
                </div>
                <div class="form-group">
                    <label for="bTelefono">Teléfono</label>
                    <input type="text" id="bTelefono" name="telefono" placeholder="Ej. 72706455">
                </div>
                <div class="form-group">
                    <label for="bGenero">Género</label>
                    <select id="bGenero" name="genero">
                        <option value="M">Hombre</option>
                        <option value="F">Mujer</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
                <div class="form-group span-2" id="bPasswordWrap">
                    <label for="bPassword">Contraseña Inicial * (mín. 6 caracteres)</label>
                    <input type="password" id="bPassword" name="password" minlength="6">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('bailarinModal')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>

<script>
function openBailarinModal(data) {
    const isEdit = Boolean(data && data.id);
    document.getElementById('bailarinModalTitle').textContent = isEdit ? 'Editar Bailarín' : 'Nuevo Bailarín';
    document.getElementById('bAction').value = isEdit ? 'editar' : 'crear';
    document.getElementById('bId').value = isEdit ? data.id : '';
    document.getElementById('bNombre').value = isEdit ? data.nombre : '';
    document.getElementById('bEmail').value = isEdit ? data.email : '';
    document.getElementById('bTelefono').value = isEdit ? data.telefono : '';
    document.getElementById('bGenero').value = isEdit ? data.genero : 'M';
    const pwWrap = document.getElementById('bPasswordWrap');
    const pwInput = document.getElementById('bPassword');
    pwWrap.style.display = isEdit ? 'none' : '';
    pwInput.required = !isEdit;
    pwInput.value = '';
    window.openModal('bailarinModal');
}
</script>
