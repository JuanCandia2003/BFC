<?php
declare(strict_types=1);

use Src\Core\Csrf;
use Src\Core\Flash;

$e = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'marcar_atendida' && $id > 0) {
        try {
            $pdo->prepare("UPDATE consultas_whatsapp SET estado = 'atendida' WHERE id = ?")->execute([$id]);
            Flash::set('success', 'Consulta marcada como atendida.');
        } catch (Throwable $ex) {
            Flash::set('error', 'No se pudo actualizar la consulta.');
        }
        header('Location: admin.php?view=consultas');
        exit;
    }
}

$estadoFilter = (string)($_GET['estado'] ?? 'all');
$sql = "SELECT * FROM consultas_whatsapp WHERE 1=1";
$params = [];
if (in_array($estadoFilter, ['nueva', 'atendida'], true)) {
    $sql .= " AND estado = ?";
    $params[] = $estadoFilter;
}
$sql .= " ORDER BY creado_en DESC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$consultas = $stmt->fetchAll();
?>
<div class="page-header">
    <div>
        <h1>Consultas WhatsApp</h1>
        <p>Solicitudes de contratación, audiciones y consultas enviadas desde el portal público.</p>
    </div>
</div>

<form method="GET" action="admin.php" class="filter-bar">
    <input type="hidden" name="view" value="consultas">
    <select name="estado" class="form-control">
        <option value="all" <?= $estadoFilter === 'all' ? 'selected' : '' ?>>Todas</option>
        <option value="nueva" <?= $estadoFilter === 'nueva' ? 'selected' : '' ?>>Nuevas</option>
        <option value="atendida" <?= $estadoFilter === 'atendida' ? 'selected' : '' ?>>Atendidas</option>
    </select>
    <button type="submit" class="btn btn-dark">Filtrar</button>
</form>

<?php if (empty($consultas)): ?>
    <div class="empty-state">
        <strong>No hay consultas registradas todavía.</strong>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tipo</th>
                    <th>Contacto</th>
                    <th>Detalle</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($consultas as $c): ?>
                    <tr>
                        <td><span class="badge badge-gold"><?= $e($c['tipo']) ?></span></td>
                        <td>
                            <strong><?= $e($c['nombre']) ?></strong>
                            <?php if (!empty($c['telefono'])): ?>
                                <div class="text-xs text-muted"><?= $e($c['telefono']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($c['email'])): ?>
                                <div class="text-xs text-muted"><?= $e($c['email']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="max-width:340px;">
                            <div class="text-sm"><?= $e($c['detalle']) ?></div>
                        </td>
                        <td><span class="badge badge-<?= $e($c['estado']) ?>"><?= $e($c['estado']) ?></span></td>
                        <td class="text-xs text-muted"><?= date('d/m/Y H:i', strtotime((string)$c['creado_en'])) ?></td>
                        <td>
                            <?php if ($c['estado'] === 'nueva'): ?>
                                <form method="POST" action="admin.php?view=consultas" class="inline-form">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="marcar_atendida">
                                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                    <button type="submit" class="btn btn-success btn-sm">Marcar Atendida</button>
                                </form>
                            <?php else: ?>
                                <span class="text-xs text-muted">Atendida</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
