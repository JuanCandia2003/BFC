<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use Src\Core\Auth;
use Src\Core\Csrf;
use Src\Core\Database;
use Src\Core\Flash;

Auth::requireBailarin('login.php');

$pdo = Database::getInstance()->getConnection();
$e = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$currentUser = Auth::user() ?? [];
$bailarinId = (int)($currentUser['id'] ?? $_SESSION['user_id'] ?? 0);
$bailarinNombre = (string)($currentUser['nombre'] ?? $_SESSION['name'] ?? 'Bailarín');

// Query authoritative dancer profile and gender directly from MySQL
$bailarinStmt = $pdo->prepare(
    "SELECT id, nombre, genero FROM bailarines WHERE id = ? AND activo = 1"
);
$bailarinStmt->execute([$bailarinId]);
$bailarinRow = $bailarinStmt->fetch();
if (!$bailarinRow) {
    Auth::logout();
    header('Location: login.php');
    exit;
}

$bailarinNombre = (string)($bailarinRow['nombre'] ?? $bailarinNombre);
$bailarinGenero = (string)($bailarinRow['genero'] ?? 'Otro');
$inicial = mb_strtoupper(mb_substr($bailarinNombre, 0, 1, 'UTF-8'), 'UTF-8');

$allowedGeneros = match ($bailarinGenero) {
    'M' => ['Hombre', 'Unisex'],
    'F' => ['Mujer', 'Unisex'],
    default => ['Hombre', 'Mujer', 'Unisex'],
};
$isGenderFiltered = count($allowedGeneros) < 3;
$perfilGenerosLabel = implode(' + ', $allowedGeneros);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'crear_lote') {
        $funcionId = (int)($_POST['funcion_id'] ?? 0);
        $danzaId = (int)($_POST['danza_id'] ?? 0);
        $observaciones = trim((string)($_POST['observaciones'] ?? ''));
        $rawIds = $_POST['vestuario_ids'] ?? [];
        $vestuarioIds = [];
        if (is_array($rawIds)) {
            foreach ($rawIds as $rid) {
                $idInt = (int)$rid;
                if ($idInt > 0) {
                    $vestuarioIds[$idInt] = $idInt;
                }
            }
        }
        $vestuarioIds = array_values($vestuarioIds);

        if ($funcionId <= 0) {
            Flash::set('error', 'Debes seleccionar una función para tu solicitud.');
        } elseif (empty($vestuarioIds)) {
            Flash::set('error', 'Agrega al menos una prenda a tu bandeja antes de enviar.');
        } else {
            try {
                // Prevent duplicate spam within 60 seconds
                $dupStmt = $pdo->prepare(
                    "SELECT COUNT(*) FROM prestamo_lotes
                     WHERE bailarin_id = ? AND funcion_id = ?
                       AND fecha_solicitud >= (NOW() - INTERVAL 30 SECOND)"
                );
                $dupStmt->execute([$bailarinId, $funcionId]);
                if ((int)$dupStmt->fetchColumn() > 0) {
                    Flash::set('warning', 'Ya enviaste una solicitud para esta función hace unos segundos. Espera un momento.');
                } else {
                    $pdo->beginTransaction();

                    $loteStmt = $pdo->prepare(
                        "INSERT INTO prestamo_lotes (bailarin_id, funcion_id, danza_id, observaciones, estado)
                         VALUES (?, ?, ?, ?, 'pendiente')"
                    );
                    $loteStmt->execute([
                        $bailarinId,
                        $funcionId,
                        $danzaId > 0 ? $danzaId : null,
                        $observaciones,
                    ]);
                    $loteId = (int)$pdo->lastInsertId();

                    $checkStmt = $pdo->prepare(
                        "SELECT id, nombre, genero, cantidad_disponible FROM vestuarios WHERE id = ? AND activo = 1 FOR UPDATE"
                    );
                    $insItem = $pdo->prepare(
                        "INSERT INTO prestamos (lote_id, bailarin_id, vestuario_id, funcion_id, cantidad, estado, observaciones)
                         VALUES (?, ?, ?, ?, 1, 'pendiente', ?)"
                    );

                    $added = 0;
                    $skipped = [];
                    $disallowed = [];
                    foreach ($vestuarioIds as $vid) {
                        $checkStmt->execute([$vid]);
                        $row = $checkStmt->fetch();
                        if (!$row) {
                            $skipped[] = '#' . $vid;
                            continue;
                        }
                        $rowGenero = (string)($row['genero'] ?? '');
                        if (!in_array($rowGenero, $allowedGeneros, true)) {
                            $disallowed[] = (string)$row['nombre'];
                            continue;
                        }
                        if ((int)$row['cantidad_disponible'] > 0) {
                            $insItem->execute([$loteId, $bailarinId, $vid, $funcionId, $observaciones]);
                            $added++;
                        } else {
                            $skipped[] = (string)$row['nombre'];
                        }
                    }

                    if ($added === 0) {
                        $pdo->rollBack();
                        if (!empty($disallowed) && empty($skipped)) {
                            Flash::set('warning', 'No permitido para tu perfil: ' . implode(', ', $disallowed) . '.');
                        } else {
                            $errParts = ['Ninguna de las prendas seleccionadas tiene stock disponible.'];
                            if (!empty($disallowed)) {
                                $errParts = ['Ninguna de las prendas seleccionadas pudo agregarse.'];
                                $errParts[] = 'No permitido para tu perfil: ' . implode(', ', $disallowed) . '.';
                            }
                            if (!empty($skipped)) {
                                $errParts[] = 'Sin stock: ' . implode(', ', $skipped) . '.';
                            }
                            Flash::set('error', implode(' ', $errParts));
                        }
                    } else {
                        $pdo->commit();
                        $msg = "Solicitud de lote #{$loteId} enviada con {$added} prenda(s). Queda pendiente de aprobación.";
                        if (!empty($skipped)) {
                            $msg .= ' Sin stock: ' . implode(', ', $skipped) . '.';
                        }
                        Flash::set('success', $msg);
                        if (!empty($disallowed)) {
                            Flash::set('warning', 'No permitido para tu perfil: ' . implode(', ', $disallowed) . '.');
                        }
                    }
                }
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                Flash::set('error', 'No se pudo registrar la solicitud. Intenta nuevamente.');
            }
        }
        header('Location: bailarin.php');
        exit;
    }

    if ($action === 'cambiar_password') {
        $actual = (string)($_POST['password_actual'] ?? '');
        $nueva = (string)($_POST['password_nueva'] ?? '');
        $confirmar = (string)($_POST['password_confirmar'] ?? '');

        if (mb_strlen($nueva) < 6) {
            Flash::set('error', 'La nueva contraseña debe tener al menos 6 caracteres.');
        } elseif ($nueva !== $confirmar) {
            Flash::set('error', 'Las contraseñas nuevas no coinciden.');
        } else {
            try {
                $stmt = $pdo->prepare("SELECT password FROM bailarines WHERE id = ? AND activo = 1");
                $stmt->execute([$bailarinId]);
                $hash = (string)$stmt->fetchColumn();
                if ($hash === '' || !password_verify($actual, $hash)) {
                    Flash::set('error', 'Tu contraseña actual es incorrecta.');
                } else {
                    $newHash = password_hash($nueva, PASSWORD_DEFAULT);
                    $upd = $pdo->prepare("UPDATE bailarines SET password = ? WHERE id = ?");
                    $upd->execute([$newHash, $bailarinId]);
                    Flash::set('success', 'Tu contraseña se actualizó correctamente.');
                }
            } catch (Throwable $ex) {
                Flash::set('error', 'Error al actualizar tu contraseña.');
            }
        }
        header('Location: bailarin.php');
        exit;
    }
}

// Fetch upcoming functions
$funciones = $pdo->query(
    "SELECT id, nombre, fecha, lugar FROM funciones WHERE activo = 1 AND fecha >= CURDATE() ORDER BY fecha ASC"
)->fetchAll();

// Fetch dances with their linked vestuarios for "Pedir por Baile"
$danzas = $pdo->query(
    "SELECT id, nombre, region, descripcion FROM danzas WHERE activo = 1 ORDER BY nombre ASC"
)->fetchAll();

$danzaItemsRaw = $pdo->query(
    "SELECT dv.danza_id, dv.genero AS dv_genero, dv.cantidad_por_bailarin,
            v.id AS vestuario_id, v.nombre, v.tipo, v.genero, v.talla, v.color, v.cantidad_disponible, v.cantidad_total
     FROM danza_vestuarios dv
     JOIN vestuarios v ON v.id = dv.vestuario_id
     WHERE v.activo = 1
     ORDER BY v.nombre ASC"
)->fetchAll();

$danzaItemsMap = [];
foreach ($danzaItemsRaw as $di) {
    $vGenero = (string)($di['genero'] ?? '');
    $dvGenero = trim((string)($di['dv_genero'] ?? ''));

    // Layer 1: enforce strict gender filtering on both garment and dance-garment link
    if (!in_array($vGenero, $allowedGeneros, true)) {
        continue;
    }
    if ($dvGenero !== '' && !in_array($dvGenero, $allowedGeneros, true)) {
        continue;
    }

    $did = (int)$di['danza_id'];
    $danzaItemsMap[$did][] = [
        'id'         => (int)$di['vestuario_id'],
        'nombre'     => (string)$di['nombre'],
        'tipo'       => (string)$di['tipo'],
        'genero'     => $vGenero,
        'talla'      => (string)($di['talla'] ?? ''),
        'color'      => (string)($di['color'] ?? ''),
        'disponible' => (int)$di['cantidad_disponible'],
        'total'      => (int)$di['cantidad_total'],
    ];
}

// Layer 2: fetch available loose garments filtered strictly by allowed genders
$generoPlaceholders = implode(', ', array_fill(0, count($allowedGeneros), '?'));
$vestuariosStmt = $pdo->prepare(
    "SELECT id, nombre, tipo, genero, talla, color, cantidad_disponible, cantidad_total
     FROM vestuarios
     WHERE activo = 1
       AND genero IN ({$generoPlaceholders})
     ORDER BY nombre ASC"
);
$vestuariosStmt->execute($allowedGeneros);
$vestuarios = $vestuariosStmt->fetchAll();

// Fetch dancer's batch loans & items
$lotesStmt = $pdo->prepare(
    "SELECT l.*, f.nombre AS funcion_nombre, f.fecha AS funcion_fecha, d.nombre AS danza_nombre
     FROM prestamo_lotes l
     JOIN funciones f ON f.id = l.funcion_id
     LEFT JOIN danzas d ON d.id = l.danza_id
     WHERE l.bailarin_id = ?
     ORDER BY l.fecha_solicitud DESC
     LIMIT 30"
);
$lotesStmt->execute([$bailarinId]);
$misLotes = $lotesStmt->fetchAll();

$itemsStmt = $pdo->prepare(
    "SELECT p.*, v.nombre AS vestuario_nombre, v.talla, v.color, f.nombre AS funcion_nombre
     FROM prestamos p
     JOIN vestuarios v ON v.id = p.vestuario_id
     JOIN funciones f ON f.id = p.funcion_id
     WHERE p.bailarin_id = ?
     ORDER BY p.fecha_solicitud DESC"
);
$itemsStmt->execute([$bailarinId]);
$misItemsRaw = $itemsStmt->fetchAll();

$itemsByLote = [];
$looseItems = [];
foreach ($misItemsRaw as $it) {
    if (!empty($it['lote_id'])) {
        $itemsByLote[(int)$it['lote_id']][] = $it;
    } else {
        $looseItems[] = $it;
    }
}

$flashes = Flash::getAll();
$queuedToasts = [];
foreach ($flashes as $f) {
    $queuedToasts[] = [
        'type'    => (string)($f['type'] ?? 'info'),
        'message' => (string)($f['message'] ?? ''),
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal del Bailarín — BFC</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/tokens.css">
    <link rel="stylesheet" href="css/panel.css">
</head>
<body>
    <header class="portal-header">
        <div class="portal-header-inner">
            <a href="bailarin.php" class="sidebar-brand-link">
                <div class="brand-monogram">BFC</div>
                <div class="brand-text-wrap">
                    <strong>Portal del Bailarín</strong>
                    <span>Vestuario &amp; Préstamos</span>
                </div>
            </a>

            <div class="portal-nav-actions">
                <div class="sidebar-user">
                    <div class="user-avatar"><?= $e($inicial) ?></div>
                    <div class="user-meta">
                        <strong><?= $e($bailarinNombre) ?></strong>
                        <span>Elenco Oficial</span>
                    </div>
                </div>
                <button type="button" class="btn btn-outline btn-sm" onclick="openModal('passwordModal')">
                    Contraseña
                </button>
                <a href="logout.php" class="btn btn-primary btn-sm">Salir</a>
            </div>
        </div>
    </header>

    <main class="portal-container">
        <?php foreach ($flashes as $f): ?>
            <?php
                $fType = (string)($f['type'] ?? 'info');
                $cssType = in_array($fType, ['success', 'error', 'danger', 'warning', 'info'], true) ? $fType : 'info';
            ?>
            <div class="alert alert-<?= $e($cssType) ?>" role="status">
                <span><?= $e($f['message'] ?? '') ?></span>
            </div>
        <?php endforeach; ?>

        <div class="portal-tabs" role="tablist">
            <button type="button" class="portal-tab active" data-tab="solicitar" onclick="switchPortalTab('solicitar', this)">
                Nueva Solicitud (2 en 1)
            </button>
            <button type="button" class="portal-tab" data-tab="historial" onclick="switchPortalTab('historial', this)">
                Mis Solicitudes (<?= count($misLotes) + count($looseItems) ?>)
            </button>
        </div>

        <section id="tab-solicitar">
            <div class="portal-grid">
                <div>
                    <!-- 1. Pedir por Baile -->
                    <div class="dance-selector-card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">1. Pedir por Baile</h2>
                                <p class="text-sm text-muted">Elige una danza y desmarca las prendas que ya tienes propias.</p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="danzaSelect">Seleccionar Danza</label>
                            <select id="danzaSelect" class="form-control" onchange="renderDanceItems(this.value)">
                                <option value="">— Elige una danza para cargar su traje completo —</option>
                                <?php foreach ($danzas as $d): ?>
                                    <option value="<?= (int)$d['id'] ?>">
                                        <?= $e($d['nombre']) ?><?= !empty($d['region']) ? ' (' . $e($d['region']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="danceItemsContainer"></div>
                    </div>

                    <!-- 2. Agregar Prendas Sueltas -->
                    <div class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">2. Agregar Prendas Sueltas</h2>
                                <p class="text-sm text-muted">Busca prendas, calzado o accesorios individuales para sumar al mismo lote.</p>
                            </div>
                            <span class="badge badge-neutral">
                                <?= $isGenderFiltered
                                    ? 'Catálogo filtrado para tu perfil: ' . $e($perfilGenerosLabel)
                                    : 'Catálogo para tu perfil: ' . $e($perfilGenerosLabel) ?>
                            </span>
                        </div>

                        <div class="filter-bar">
                            <input type="text" id="catalogSearch" class="form-control search-input" placeholder="Buscar por nombre, talla o color..." oninput="filterCatalog()">
                            <select id="catalogGenero" class="form-control" onchange="filterCatalog()">
                                <option value=""><?= $isGenderFiltered ? 'Todos (' . $e($perfilGenerosLabel) . ')' : 'Todos los géneros' ?></option>
                                <?php foreach ($allowedGeneros as $ag): ?>
                                    <option value="<?= $e($ag) ?>"><?= $e($ag) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select id="catalogTipo" class="form-control" onchange="filterCatalog()">
                                <option value="">Todos los tipos</option>
                                <option value="prenda">Prenda</option>
                                <option value="calzado">Calzado</option>
                                <option value="accesorio">Accesorio</option>
                            </select>
                        </div>

                        <?php if (empty($vestuarios)): ?>
                            <div class="empty-state">
                                <strong>No hay vestuarios disponibles para tu perfil.</strong>
                            </div>
                        <?php else: ?>
                            <div class="catalog-grid" id="catalogGrid">
                                <?php foreach ($vestuarios as $v): ?>
                                    <?php
                                        $disp = (int)$v['cantidad_disponible'];
                                        $tot = (int)$v['cantidad_total'];
                                        $searchKey = mb_strtolower($v['nombre'] . ' ' . $v['talla'] . ' ' . $v['color'] . ' ' . $v['tipo'] . ' ' . $v['genero'], 'UTF-8');
                                    ?>
                                    <article
                                        class="garment-card"
                                        data-search="<?= $e($searchKey) ?>"
                                        data-genero="<?= $e($v['genero']) ?>"
                                        data-tipo="<?= $e($v['tipo']) ?>"
                                    >
                                        <div>
                                            <h4><?= $e($v['nombre']) ?></h4>
                                            <div class="chip-list mt-2">
                                                <span class="badge badge-<?= strtolower($e($v['genero'])) ?>"><?= $e($v['genero']) ?></span>
                                                <?php if ($v['talla'] !== ''): ?>
                                                    <span class="badge badge-neutral">Talla <?= $e($v['talla']) ?></span>
                                                <?php endif; ?>
                                                <?php if ($v['color'] !== ''): ?>
                                                    <span class="badge badge-neutral"><?= $e($v['color']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="flex-between">
                                            <span class="text-xs <?= $disp > 0 ? 'text-muted' : 'badge badge-low-stock' ?>">
                                                <?php if ($disp > 0): ?>
                                                    Stock: <strong><?= $disp ?></strong> / <?= $tot ?>
                                                <?php else: ?>
                                                    Agotado (0 / <?= $tot ?>)
                                                <?php endif; ?>
                                            </span>
                                            <button
                                                type="button"
                                                class="btn btn-dark btn-sm"
                                                <?= $disp <= 0 ? 'disabled' : '' ?>
                                                onclick="addToTray(<?= (int)$v['id'] ?>, <?= $e(json_encode((string)$v['nombre'], JSON_UNESCAPED_UNICODE)) ?>, <?= $e(json_encode(trim(($v['talla'] !== '' ? 'Talla ' . $v['talla'] : '') . ($v['color'] !== '' ? ' · ' . $v['color'] : '')), JSON_UNESCAPED_UNICODE)) ?>)"
                                            >
                                                + Agregar
                                            </button>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Sticky Batch Tray -->
                <aside class="card tray-card" aria-label="Bandeja de solicitud">
                    <div class="card-header">
                        <h2 class="card-title">Mi Bandeja</h2>
                        <span class="badge badge-gold" id="trayCountBadge">0 prendas</span>
                    </div>

                    <form method="POST" action="bailarin.php" id="batchForm" onsubmit="return validateTraySubmit()">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="crear_lote">
                        <input type="hidden" name="danza_id" id="trayDanzaId" value="">
                        <div id="trayHiddenInputs"></div>

                        <div class="tray-list" id="trayList">
                            <div class="empty-state">
                                <p>Agrega prendas desde "Pedir por Baile" o desde el catálogo.</p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="funcionSelect">Función *</label>
                            <select name="funcion_id" id="funcionSelect" class="form-control" required>
                                <option value="">Selecciona una próxima función</option>
                                <?php foreach ($funciones as $f): ?>
                                    <option value="<?= (int)$f['id'] ?>">
                                        <?= $e($f['nombre']) ?> (<?= date('d/m/Y', strtotime((string)$f['fecha'])) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="trayObs">Observaciones (opcional)</label>
                            <textarea name="observaciones" id="trayObs" rows="2" placeholder="Ej. Ya tengo sombrero propio, necesito talla M..."></textarea>
                        </div>

                        <div class="flex-between gap-2">
                            <button type="button" class="btn btn-outline btn-sm" onclick="clearTray()">Vaciar</button>
                            <button type="submit" class="btn btn-primary" style="flex:1;">Enviar Solicitud de Lote</button>
                        </div>
                    </form>
                </aside>
            </div>
        </section>

        <section id="tab-historial" style="display:none;">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Historial de Solicitudes</h2>
                </div>

                <?php if (empty($misLotes) && empty($looseItems)): ?>
                    <div class="empty-state">
                        <strong>Aún no tienes solicitudes registradas.</strong>
                        <p>Usa la pestaña "Nueva Solicitud" para pedir el traje de tu próxima función.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($misLotes as $lote): ?>
                        <?php
                            $lid = (int)$lote['id'];
                            $estado = (string)$lote['estado'];
                            $loteItems = $itemsByLote[$lid] ?? [];
                        ?>
                        <div class="lote-card" id="lote-<?= $lid ?>">
                            <div class="lote-header" onclick="toggleLote(<?= $lid ?>)">
                                <div class="lote-info">
                                    <div class="lote-title">
                                        <span>Lote #<?= $lid ?> — <?= $e($lote['funcion_nombre']) ?></span>
                                        <span class="badge badge-<?= $e($estado) ?>"><?= $e($estado) ?></span>
                                        <?php if (!empty($lote['danza_nombre'])): ?>
                                            <span class="badge badge-gold"><?= $e($lote['danza_nombre']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="lote-meta">
                                        Solicitado: <?= date('d/m/Y H:i', strtotime((string)$lote['fecha_solicitud'])) ?> ·
                                        Función: <?= date('d/m/Y', strtotime((string)$lote['funcion_fecha'])) ?> ·
                                        <?= count($loteItems) ?> prenda(s)
                                    </div>
                                </div>
                                <span class="btn btn-outline btn-sm">Ver detalle</span>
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
                                                <th>Estado</th>
                                                <th>Devolución</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($loteItems as $it): ?>
                                                <tr>
                                                    <td><strong><?= $e($it['vestuario_nombre']) ?></strong></td>
                                                    <td class="text-xs text-muted">
                                                        <?= $e(trim(($it['talla'] ?? '') . ' ' . ($it['color'] ?? ''))) ?: '—' ?>
                                                    </td>
                                                    <td><span class="badge badge-<?= $e($it['estado']) ?>"><?= $e($it['estado']) ?></span></td>
                                                    <td class="text-xs text-muted">
                                                        <?= !empty($it['fecha_devolucion']) ? date('d/m/Y', strtotime((string)$it['fecha_devolucion'])) : '—' ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if (!empty($looseItems)): ?>
                        <h3 class="mt-4 mb-2">Préstamos Individuales Anteriores</h3>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Prenda</th>
                                        <th>Función</th>
                                        <th>Fecha</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($looseItems as $li): ?>
                                        <tr>
                                            <td><strong><?= $e($li['vestuario_nombre']) ?></strong></td>
                                            <td><?= $e($li['funcion_nombre']) ?></td>
                                            <td class="text-xs text-muted"><?= date('d/m/Y H:i', strtotime((string)$li['fecha_solicitud'])) ?></td>
                                            <td><span class="badge badge-<?= $e($li['estado']) ?>"><?= $e($li['estado']) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- Password Change Modal -->
    <div id="passwordModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="pwModalTitle">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="pwModalTitle">Cambiar Contraseña</h3>
                <button type="button" class="modal-close" onclick="closeModal('passwordModal')" aria-label="Cerrar">&times;</button>
            </div>
            <form method="POST" action="bailarin.php">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="cambiar_password">

                <div class="form-group">
                    <label for="password_actual">Contraseña Actual</label>
                    <input type="password" id="password_actual" name="password_actual" required autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label for="password_nueva">Nueva Contraseña (mínimo 6 caracteres)</label>
                    <input type="password" id="password_nueva" name="password_nueva" minlength="6" required autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="password_confirmar">Confirmar Nueva Contraseña</label>
                    <input type="password" id="password_confirmar" name="password_confirmar" minlength="6" required autocomplete="new-password">
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('passwordModal')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Contraseña</button>
                </div>
            </form>
        </div>
    </div>

    <div class="toast-container" id="toastContainer"></div>
    <script>
        window.BFC_TOASTS = <?= json_encode($queuedToasts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const DANZA_ITEMS = <?= json_encode($danzaItemsMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const PERFIL_GENEROS_LABEL = <?= json_encode($perfilGenerosLabel, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const tray = new Map();

        function switchPortalTab(tabName, btn) {
            document.getElementById('tab-solicitar').style.display = tabName === 'solicitar' ? '' : 'none';
            document.getElementById('tab-historial').style.display = tabName === 'historial' ? '' : 'none';
            document.querySelectorAll('.portal-tab').forEach(function (t) {
                t.classList.toggle('active', t === btn);
            });
        }

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str == null ? '' : String(str);
            return div.innerHTML;
        }

        function renderDanceItems(danzaId) {
            const container = document.getElementById('danceItemsContainer');
            if (!danzaId || !DANZA_ITEMS[danzaId] || DANZA_ITEMS[danzaId].length === 0) {
                container.innerHTML = danzaId
                    ? '<div class="empty-state"><p>Esta danza no tiene prendas disponibles para tu perfil (' + escapeHtml(PERFIL_GENEROS_LABEL) + ').</p></div>'
                    : '';
                return;
            }
            const items = DANZA_ITEMS[danzaId];
            let html = '<div class="dance-items-checklist">';
            items.forEach(function (it) {
                const disabled = it.disponible <= 0;
                const meta = [it.genero, it.talla ? 'Talla ' + it.talla : '', it.color].filter(Boolean).join(' · ');
                html += '<label class="check-card">'
                    + '<input type="checkbox" class="dance-check" value="' + it.id + '" '
                    + 'data-nombre="' + escapeHtml(it.nombre) + '" '
                    + 'data-meta="' + escapeHtml(meta) + '" '
                    + (disabled ? 'disabled' : 'checked') + '>'
                    + '<div><strong>' + escapeHtml(it.nombre) + '</strong>'
                    + '<div class="text-xs text-muted">' + escapeHtml(meta) + '</div>'
                    + '<div class="text-xs ' + (disabled ? 'fw-bold' : 'text-muted') + '">'
                    + (disabled ? 'Sin stock (0/' + it.total + ')' : 'Disponible: ' + it.disponible + '/' + it.total)
                    + '</div></div></label>';
            });
            html += '</div>';
            html += '<div class="mt-4"><button type="button" class="btn btn-gold" onclick="addCheckedDanceItems(' + Number(danzaId) + ')">Agregar seleccionados a la bandeja</button></div>';
            container.innerHTML = html;
        }

        function addCheckedDanceItems(danzaId) {
            const checks = document.querySelectorAll('.dance-check:checked');
            let count = 0;
            checks.forEach(function (chk) {
                const id = Number(chk.value);
                if (!tray.has(id)) {
                    tray.set(id, {
                        id: id,
                        nombre: chk.getAttribute('data-nombre') || '',
                        meta: chk.getAttribute('data-meta') || ''
                    });
                    count++;
                }
            });
            document.getElementById('trayDanzaId').value = String(danzaId);
            renderTray();
            if (count > 0) {
                window.showToast('Se agregaron ' + count + ' prenda(s) del baile a tu bandeja.', 'success');
            } else {
                window.showToast('Las prendas marcadas ya están en tu bandeja.', 'info');
            }
        }

        function addToTray(id, nombre, meta) {
            id = Number(id);
            if (tray.has(id)) {
                window.showToast('Esta prenda ya está en tu bandeja.', 'info');
                return;
            }
            tray.set(id, { id: id, nombre: nombre, meta: meta });
            renderTray();
            window.showToast('Agregado: ' + nombre, 'success');
        }

        function removeFromTray(id) {
            tray.delete(Number(id));
            renderTray();
        }

        function clearTray() {
            tray.clear();
            document.getElementById('trayDanzaId').value = '';
            renderTray();
        }

        function renderTray() {
            const list = document.getElementById('trayList');
            const hidden = document.getElementById('trayHiddenInputs');
            const badge = document.getElementById('trayCountBadge');
            badge.textContent = tray.size + (tray.size === 1 ? ' prenda' : ' prendas');

            if (tray.size === 0) {
                list.innerHTML = '<div class="empty-state"><p>Agrega prendas desde "Pedir por Baile" o desde el catálogo.</p></div>';
                hidden.innerHTML = '';
                return;
            }

            let listHtml = '';
            let hiddenHtml = '';
            tray.forEach(function (item) {
                listHtml += '<div class="tray-item">'
                    + '<div class="tray-item-meta"><strong>' + escapeHtml(item.nombre) + '</strong>'
                    + (item.meta ? '<small>' + escapeHtml(item.meta) + '</small>' : '')
                    + '</div>'
                    + '<button type="button" class="tray-remove" onclick="removeFromTray(' + item.id + ')" aria-label="Quitar">&times;</button>'
                    + '</div>';
                hiddenHtml += '<input type="hidden" name="vestuario_ids[]" value="' + item.id + '">';
            });
            list.innerHTML = listHtml;
            hidden.innerHTML = hiddenHtml;
        }

        function filterCatalog() {
            const q = (document.getElementById('catalogSearch').value || '').trim().toLowerCase();
            const g = document.getElementById('catalogGenero').value;
            const t = document.getElementById('catalogTipo').value;
            document.querySelectorAll('#catalogGrid .garment-card').forEach(function (card) {
                const matchQ = !q || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
                const matchG = !g || card.getAttribute('data-genero') === g;
                const matchT = !t || card.getAttribute('data-tipo') === t;
                card.style.display = (matchQ && matchG && matchT) ? '' : 'none';
            });
        }

        function validateTraySubmit() {
            if (tray.size === 0) {
                window.showToast('Tu bandeja está vacía. Agrega al menos una prenda.', 'warning');
                return false;
            }
            if (!document.getElementById('funcionSelect').value) {
                window.showToast('Selecciona una función antes de enviar.', 'warning');
                return false;
            }
            return true;
        }
    </script>
    <script src="js/wardrobe.js"></script>
</body>
</html>
