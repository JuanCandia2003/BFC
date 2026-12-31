<?php
declare(strict_types=1);

use Src\Core\Csrf;
use Src\Core\Flash;

if (!isset($e) || !is_callable($e)) {
    $e = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

const OFFICIAL_ACHA_ID = 1;
const MAX_SECTORS_PER_VENUE = 20;
const MAX_ROWS_PER_SECTOR = 40;
const MAX_SEATS_PER_BLOCK = 50;
const MAX_TOTAL_NUMBERED_SEATS = 5000;
const MAX_GENERAL_CAPACITY = 50000;

$sanitizeHex = static function (?string $hex, string $fallback = '#9B1C2E'): string {
    $h = trim((string)$hex);
    return preg_match('/^#[0-9A-Fa-f]{6}$/', $h) ? strtoupper($h) : $fallback;
};

$normalizeCode = static function (string $raw): string {
    $clean = strtoupper(trim($raw));
    $clean = (string)preg_replace('/[^A-Z0-9]/', '', $clean);
    return substr($clean, 0, 6);
};

$indexToRowLabel = static function (int $idx): string {
    $label = '';
    $n = $idx;
    while ($n >= 0) {
        $label = chr(65 + ($n % 26)) . $label;
        $n = intdiv($n, 26) - 1;
    }
    return $label;
};

$parseRowLabels = static function (string $raw) use ($indexToRowLabel): array {
    $trimmed = trim($raw);
    if ($trimmed === '') {
        return [];
    }
    if (preg_match('/^\d+$/', $trimmed)) {
        $count = (int)$trimmed;
        if ($count < 1 || $count > MAX_ROWS_PER_SECTOR) {
            return [];
        }
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = $indexToRowLabel($i);
        }
        return $rows;
    }

    $parts = explode(',', $trimmed);
    $rows = [];
    $seen = [];
    foreach ($parts as $part) {
        $label = strtoupper(trim($part));
        $label = (string)preg_replace('/[^A-Z0-9]/', '', $label);
        if ($label === '') {
            continue;
        }
        $label = substr($label, 0, 10);
        if (isset($seen[$label])) {
            continue;
        }
        $seen[$label] = true;
        $rows[] = $label;
        if (count($rows) > MAX_ROWS_PER_SECTOR) {
            return [];
        }
    }
    return $rows;
};

$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'crear_escenario') {
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $ciudad = trim((string)($_POST['ciudad'] ?? 'Cochabamba'));
        if ($ciudad === '') {
            $ciudad = 'Cochabamba';
        }
        $direccion = trim((string)($_POST['direccion'] ?? ''));
        $modo = (string)($_POST['modo'] ?? 'numerado');
        if (!in_array($modo, ['numerado', 'general'], true)) {
            $modo = 'numerado';
        }
        $sectoresInput = $_POST['sectores'] ?? [];

        $errors = [];
        if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 150) {
            $errors[] = 'El nombre del teatro / escenario es obligatorio (máx. 150 caracteres).';
        }
        if (mb_strlen($ciudad, 'UTF-8') > 80) {
            $errors[] = 'La ciudad no puede superar los 80 caracteres.';
        }
        if (mb_strlen($direccion, 'UTF-8') > 200) {
            $errors[] = 'La dirección no puede superar los 200 caracteres.';
        }
        if (!is_array($sectoresInput) || count($sectoresInput) === 0) {
            $errors[] = 'Debes agregar al menos un sector para crear el escenario.';
        } elseif (count($sectoresInput) > MAX_SECTORS_PER_VENUE) {
            $errors[] = 'Máximo ' . MAX_SECTORS_PER_VENUE . ' sectores por escenario.';
        }

        $parsedSectores = [];
        $usedCodes = [];
        $totalCapacidadCalculada = 0;

        if (empty($errors)) {
            $validNiveles = ['baja', 'palco', 'alta', 'general'];
            $ord = 1;
            foreach ($sectoresInput as $secRaw) {
                if (!is_array($secRaw)) {
                    continue;
                }
                $sNombre = trim((string)($secRaw['nombre'] ?? ''));
                $sCodigo = $normalizeCode((string)($secRaw['codigo'] ?? ''));
                $sNivel = (string)($secRaw['nivel'] ?? ($modo === 'general' ? 'general' : 'baja'));
                if (!in_array($sNivel, $validNiveles, true)) {
                    $sNivel = $modo === 'general' ? 'general' : 'baja';
                }
                $sPrecio = max(0.0, round((float)($secRaw['precio_base'] ?? 0), 2));
                $sColor = $sanitizeHex((string)($secRaw['color_hex'] ?? '#9B1C2E'));

                if ($sNombre === '' || mb_strlen($sNombre, 'UTF-8') > 80) {
                    $errors[] = "Sector #{$ord}: el nombre es obligatorio (máx. 80 caracteres).";
                    break;
                }
                if (strlen($sCodigo) < 2) {
                    $errors[] = "Sector \"{$sNombre}\": el código debe tener entre 2 y 6 caracteres alfanuméricos.";
                    break;
                }
                if (isset($usedCodes[$sCodigo])) {
                    $errors[] = "El código de sector \"{$sCodigo}\" está duplicado.";
                    break;
                }
                $usedCodes[$sCodigo] = true;

                if ($modo === 'numerado') {
                    $rowLabels = $parseRowLabels((string)($secRaw['filas'] ?? ''));
                    if (empty($rowLabels)) {
                        $errors[] = "Sector \"{$sNombre}\": define filas válidas (ej. \"5\" o \"A,B,C,D\", máx. " . MAX_ROWS_PER_SECTOR . ').';
                        break;
                    }
                    $izq = max(0, min(MAX_SEATS_PER_BLOCK, (int)($secRaw['asientos_izq'] ?? 0)));
                    $centro = max(0, min(MAX_SEATS_PER_BLOCK, (int)($secRaw['asientos_centro'] ?? 0)));
                    $der = max(0, min(MAX_SEATS_PER_BLOCK, (int)($secRaw['asientos_der'] ?? 0)));
                    $perRow = $izq + $centro + $der;

                    if ($perRow < 1) {
                        $errors[] = "Sector \"{$sNombre}\": cada fila debe tener al menos 1 asiento entre izquierda, centro o derecha.";
                        break;
                    }

                    // Verificar longitud máxima de código de butaca VARCHAR(20)
                    $maxRowLen = 0;
                    foreach ($rowLabels as $rl) {
                        if (strlen($rl) > $maxRowLen) {
                            $maxRowLen = strlen($rl);
                        }
                    }
                    $maxCodeLen = strlen($sCodigo) + 1 + $maxRowLen + 1 + strlen((string)$perRow);
                    if ($maxCodeLen > 20) {
                        $errors[] = "Sector \"{$sNombre}\": la combinación de código y fila genera códigos de butaca de más de 20 caracteres.";
                        break;
                    }

                    $sectorSeats = count($rowLabels) * $perRow;
                    $totalCapacidadCalculada += $sectorSeats;
                    if ($totalCapacidadCalculada > MAX_TOTAL_NUMBERED_SEATS) {
                        $errors[] = 'El total de butacas numeradas excede el límite permitido (' . MAX_TOTAL_NUMBERED_SEATS . ').';
                        break;
                    }

                    $parsedSectores[] = [
                        'nombre' => $sNombre,
                        'codigo' => $sCodigo,
                        'nivel' => $sNivel,
                        'precio_base' => $sPrecio,
                        'color_hex' => $sColor,
                        'orden' => $ord,
                        'rows' => $rowLabels,
                        'izq' => $izq,
                        'centro' => $centro,
                        'der' => $der,
                        'capacidad' => $sectorSeats,
                    ];
                } else {
                    $cap = (int)($secRaw['capacidad'] ?? 0);
                    if ($cap < 1 || $cap > MAX_GENERAL_CAPACITY) {
                        $errors[] = "Sector \"{$sNombre}\": ingresa una capacidad válida entre 1 y " . MAX_GENERAL_CAPACITY . '.';
                        break;
                    }
                    $totalCapacidadCalculada += $cap;
                    if ($totalCapacidadCalculada > MAX_GENERAL_CAPACITY) {
                        $errors[] = 'La capacidad total general excede el límite permitido (' . MAX_GENERAL_CAPACITY . ').';
                        break;
                    }
                    $parsedSectores[] = [
                        'nombre' => $sNombre,
                        'codigo' => $sCodigo,
                        'nivel' => 'general',
                        'precio_base' => $sPrecio,
                        'color_hex' => $sColor,
                        'orden' => $ord,
                        'capacidad' => $cap,
                    ];
                }
                $ord++;
            }
        }

        if (empty($parsedSectores) && empty($errors)) {
            $errors[] = 'Debes configurar al menos un sector válido.';
        }

        if (!empty($errors)) {
            Flash::set('error', implode(' ', $errors));
        } else {
            try {
                $pdo->beginTransaction();

                $stmtEsc = $pdo->prepare(
                    'INSERT INTO escenarios (nombre, direccion, ciudad, modo, capacidad_total, activo)
                     VALUES (?, ?, ?, ?, 0, 1)'
                );
                $stmtEsc->execute([
                    $nombre,
                    $direccion !== '' ? $direccion : null,
                    $ciudad,
                    $modo,
                ]);
                $escenarioId = (int)$pdo->lastInsertId();

                $stmtSec = $pdo->prepare(
                    'INSERT INTO escenario_sectores (escenario_id, codigo, nombre, nivel, precio_base, color_hex, orden)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );

                $stmtButaca = $modo === 'numerado'
                    ? $pdo->prepare(
                        'INSERT INTO escenario_butacas (escenario_id, sector_id, codigo, fila, numero, bloque, pos_x, pos_y, activa)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
                    )
                    : null;

                $posY = 1;
                $totalInsertadas = 0;

                foreach ($parsedSectores as $sec) {
                    $stmtSec->execute([
                        $escenarioId,
                        $sec['codigo'],
                        $sec['nombre'],
                        $sec['nivel'],
                        $sec['precio_base'],
                        $sec['color_hex'],
                        $sec['orden'],
                    ]);
                    $sectorId = (int)$pdo->lastInsertId();

                    if ($modo === 'numerado' && $stmtButaca !== null) {
                        $blocks = [
                            'izq' => $sec['izq'],
                            'centro' => $sec['centro'],
                            'der' => $sec['der'],
                        ];

                        foreach ($sec['rows'] as $filaLabel) {
                            $seatNum = 1;
                            $posX = 1;
                            $placedAnyBlock = false;

                            foreach ($blocks as $bloqueKey => $count) {
                                if ($count <= 0) {
                                    continue;
                                }
                                if ($placedAnyBlock) {
                                    // Espacio de pasillo entre bloques
                                    $posX++;
                                }
                                for ($k = 0; $k < $count; $k++) {
                                    $butacaCodigo = $sec['codigo'] . '-' . $filaLabel . '-' . $seatNum;
                                    $stmtButaca->execute([
                                        $escenarioId,
                                        $sectorId,
                                        $butacaCodigo,
                                        $filaLabel,
                                        $seatNum,
                                        $bloqueKey,
                                        $posX,
                                        $posY,
                                    ]);
                                    $seatNum++;
                                    $posX++;
                                    $totalInsertadas++;
                                }
                                $placedAnyBlock = true;
                            }
                            $posY++;
                        }
                    } else {
                        $totalInsertadas += $sec['capacidad'];
                    }
                }

                $pdo->prepare('UPDATE escenarios SET capacidad_total = ? WHERE id = ?')
                    ->execute([$totalInsertadas, $escenarioId]);

                $pdo->commit();

                $tipoTxt = $modo === 'numerado' ? "{$totalInsertadas} butacas numeradas" : "{$totalInsertadas} localidades de entrada general";
                Flash::set('success', "Escenario \"{$nombre}\" creado con " . count($parsedSectores) . " sector(es) y {$tipoTxt}.");
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('[BFC escenarios crear] ' . $ex->getMessage());
                Flash::set('error', 'No se pudo crear el escenario. Verifica que los códigos de sector y fila no se repitan.');
            }
        }

        header('Location: admin.php?view=escenarios');
        exit;
    }

    if ($action === 'editar_escenario') {
        $id = (int)($_POST['id'] ?? 0);
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $ciudad = trim((string)($_POST['ciudad'] ?? 'Cochabamba'));
        if ($ciudad === '') {
            $ciudad = 'Cochabamba';
        }
        $direccion = trim((string)($_POST['direccion'] ?? ''));
        $sectoresEdit = $_POST['sectores'] ?? [];

        if ($id <= 0 || $nombre === '') {
            Flash::set('error', 'Datos inválidos para actualizar el escenario.');
            header('Location: admin.php?view=escenarios');
            exit;
        }

        try {
            $stmtCheck = $pdo->prepare('SELECT id, modo, capacidad_total FROM escenarios WHERE id = ? AND activo = 1');
            $stmtCheck->execute([$id]);
            $escRow = $stmtCheck->fetch();
            if (!$escRow) {
                Flash::set('error', 'El escenario no existe o está desactivado.');
                header('Location: admin.php?view=escenarios');
                exit;
            }

            $pdo->beginTransaction();

            // Nota: nunca se modifican ni regeneran escenario_butacas al editar.
            $capacidadNueva = (int)$escRow['capacidad_total'];
            if ($id !== OFFICIAL_ACHA_ID && (string)$escRow['modo'] === 'general' && isset($_POST['capacidad_total'])) {
                $capInput = (int)$_POST['capacidad_total'];
                if ($capInput >= 1 && $capInput <= MAX_GENERAL_CAPACITY) {
                    $capacidadNueva = $capInput;
                }
            }

            $pdo->prepare(
                'UPDATE escenarios SET nombre = ?, ciudad = ?, direccion = ?, capacidad_total = ? WHERE id = ?'
            )->execute([
                mb_substr($nombre, 0, 150, 'UTF-8'),
                mb_substr($ciudad, 0, 80, 'UTF-8'),
                $direccion !== '' ? mb_substr($direccion, 0, 200, 'UTF-8') : null,
                $capacidadNueva,
                $id,
            ]);

            if (is_array($sectoresEdit) && !empty($sectoresEdit)) {
                $stmtUpdSec = $pdo->prepare(
                    'UPDATE escenario_sectores
                     SET precio_base = ?, color_hex = ?
                     WHERE id = ? AND escenario_id = ?'
                );
                foreach ($sectoresEdit as $sectorId => $secData) {
                    $sid = (int)$sectorId;
                    if ($sid <= 0 || !is_array($secData)) {
                        continue;
                    }
                    $precio = max(0.0, round((float)($secData['precio_base'] ?? 0), 2));
                    $color = $sanitizeHex((string)($secData['color_hex'] ?? '#9B1C2E'));
                    $stmtUpdSec->execute([$precio, $color, $sid, $id]);
                }
            }

            $pdo->commit();
            if ($id === OFFICIAL_ACHA_ID) {
                Flash::set('success', "Teatro José María Achá actualizado (plano oficial de 481 localidades intacto).");
            } else {
                Flash::set('success', "Escenario \"{$nombre}\" actualizado correctamente.");
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[BFC escenarios editar] ' . $ex->getMessage());
            Flash::set('error', 'No se pudo actualizar el escenario.');
        }

        header('Location: admin.php?view=escenarios');
        exit;
    }

    if ($action === 'eliminar_escenario') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id === OFFICIAL_ACHA_ID) {
            Flash::set('error', 'El Teatro José María Achá es el plano oficial y no puede eliminarse.');
            header('Location: admin.php?view=escenarios');
            exit;
        }
        if ($id <= 0) {
            Flash::set('error', 'Escenario inválido.');
            header('Location: admin.php?view=escenarios');
            exit;
        }

        try {
            $stmtFn = $pdo->prepare(
                'SELECT COUNT(*) FROM funciones
                 WHERE escenario_id = ? AND activo = 1 AND taquilla_activa = 1 AND fecha >= NOW()'
            );
            $stmtFn->execute([$id]);
            $futureTaquillaCount = (int)$stmtFn->fetchColumn();

            $stmtOrd = $pdo->prepare(
                "SELECT COUNT(*) FROM ordenes_taquilla o
                 INNER JOIN funciones f ON f.id = o.funcion_id
                 WHERE f.escenario_id = ? AND o.estado <> 'cancelada'"
            );
            $stmtOrd->execute([$id]);
            $activeOrdersCount = (int)$stmtOrd->fetchColumn();

            if ($futureTaquillaCount > 0 || $activeOrdersCount > 0) {
                $reasons = [];
                if ($futureTaquillaCount > 0) {
                    $reasons[] = "{$futureTaquillaCount} función(es) futura(s) con taquilla activa";
                }
                if ($activeOrdersCount > 0) {
                    $reasons[] = "{$activeOrdersCount} orden(es) de taquilla no cancelada(s)";
                }
                Flash::set('error', 'No se puede desactivar este escenario porque tiene ' . implode(' y ', $reasons) . '.');
            } else {
                $pdo->prepare('UPDATE escenarios SET activo = 0 WHERE id = ?')->execute([$id]);
                Flash::set('success', 'Escenario desactivado correctamente.');
            }
        } catch (Throwable $ex) {
            error_log('[BFC escenarios eliminar] ' . $ex->getMessage());
            Flash::set('error', 'No se pudo desactivar el escenario.');
        }

        header('Location: admin.php?view=escenarios');
        exit;
    }
}

// Fetch active escenarios with aggregated counts
$escenarios = $pdo->query(
    'SELECT
        e.id,
        e.nombre,
        e.direccion,
        e.ciudad,
        e.modo,
        e.capacidad_total,
        (SELECT COUNT(*) FROM escenario_sectores es WHERE es.escenario_id = e.id) AS sectores_count,
        (SELECT COUNT(*) FROM escenario_butacas eb WHERE eb.escenario_id = e.id AND eb.activa = 1) AS butacas_activas,
        (SELECT COUNT(*) FROM funciones f WHERE f.escenario_id = e.id AND f.activo = 1) AS funciones_count,
        (SELECT COUNT(*) FROM funciones f WHERE f.escenario_id = e.id AND f.activo = 1 AND f.taquilla_activa = 1 AND f.fecha >= NOW()) AS taquilla_futura_count
     FROM escenarios e
     WHERE e.activo = 1
     ORDER BY (e.id = 1) DESC, e.nombre ASC'
)->fetchAll();

$sectoresRaw = $pdo->query(
    'SELECT
        es.id,
        es.escenario_id,
        es.codigo,
        es.nombre,
        es.nivel,
        es.precio_base,
        es.color_hex,
        es.orden,
        (SELECT COUNT(*) FROM escenario_butacas eb WHERE eb.sector_id = es.id AND eb.activa = 1) AS butacas_count
     FROM escenario_sectores es
     ORDER BY es.escenario_id ASC, es.orden ASC, es.id ASC'
)->fetchAll();

$sectoresByEsc = [];
foreach ($sectoresRaw as $s) {
    $sectoresByEsc[(int)$s['escenario_id']][] = $s;
}

$totalCapacidadGlobal = 0;
$totalFuncionesVinculadas = 0;
foreach ($escenarios as $esc) {
    $totalCapacidadGlobal += (string)$esc['modo'] === 'numerado'
        ? (int)$esc['butacas_activas']
        : (int)$esc['capacidad_total'];
    $totalFuncionesVinculadas += (int)$esc['funciones_count'];
}
?>

<style>
    .venue-kpis {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 1rem;
        margin-bottom: var(--space-6);
    }
    .venue-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
        gap: 1.25rem;
    }
    .venue-card {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: var(--radius-xl);
        padding: 1.35rem;
        display: flex;
        flex-direction: column;
        gap: 0.9rem;
        box-shadow: var(--shadow-xs);
        transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
    }
    .venue-card:hover {
        border-color: var(--color-gold);
        box-shadow: var(--shadow-sm);
    }
    .venue-card.is-official {
        border-color: var(--color-gold);
        background: linear-gradient(180deg, #FFFDF8 0%, #FFFFFF 36%);
    }
    .venue-card-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 0.75rem;
    }
    .venue-card-head h2 {
        font-size: var(--text-xl);
        color: var(--color-obsidian);
        margin-bottom: 0.25rem;
    }
    .venue-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        align-items: center;
    }
    .venue-official-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.24rem 0.65rem;
        border-radius: var(--radius-full);
        background: var(--color-obsidian);
        color: var(--color-gold-soft);
        border: 1px solid var(--color-gold);
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.02em;
    }
    .venue-metrics {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.6rem;
        padding: 0.75rem;
        background: var(--color-ivory);
        border: 1px solid var(--color-border);
        border-radius: var(--radius-md);
    }
    .venue-metric strong {
        display: block;
        font-family: var(--font-heading);
        font-size: 1.2rem;
        color: var(--color-obsidian);
        line-height: 1.15;
    }
    .venue-metric span {
        font-size: 0.72rem;
        color: var(--color-text-muted);
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 600;
    }
    .sector-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
    }
    .sector-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.38rem;
        padding: 0.25rem 0.6rem;
        border-radius: var(--radius-full);
        border: 1px solid var(--color-border);
        background: var(--color-surface);
        font-size: 0.74rem;
        color: var(--color-obsidian-soft);
    }
    .sector-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        flex-shrink: 0;
        border: 1px solid rgba(15, 23, 42, 0.16);
    }
    .venue-actions {
        margin-top: auto;
        padding-top: 0.75rem;
        border-top: 1px solid var(--color-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .modal-content.modal-xl {
        max-width: 980px;
    }
    .sector-builder-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        margin-top: 0.75rem;
    }
    .sector-builder-row {
        background: var(--color-ivory);
        border: 1px solid var(--color-border);
        border-radius: var(--radius-lg);
        padding: 0.85rem;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
    }
    .sector-builder-top {
        display: grid;
        grid-template-columns: 1.7fr 0.75fr 0.95fr 0.85fr auto auto;
        gap: 0.55rem;
        align-items: end;
    }
    .sector-builder-bottom {
        display: grid;
        grid-template-columns: 1.3fr repeat(3, 1fr) auto;
        gap: 0.55rem;
        align-items: end;
        padding-top: 0.5rem;
        border-top: 1px dashed var(--color-border-strong);
    }
    .sector-builder-bottom.is-general {
        grid-template-columns: 220px 1fr;
    }
    .sector-field label {
        display: block;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--color-text-muted);
        margin-bottom: 0.25rem;
    }
    .sector-field input,
    .sector-field select {
        width: 100%;
        padding: 0.48rem 0.62rem;
        border: 1px solid var(--color-border-strong);
        border-radius: var(--radius-sm);
        font-size: var(--text-xs);
        background: var(--color-surface);
        color: var(--color-obsidian);
    }
    .sector-field input[type="color"] {
        width: 44px;
        height: 34px;
        padding: 2px;
        cursor: pointer;
    }
    .sector-seat-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.42rem 0.7rem;
        border-radius: var(--radius-sm);
        background: var(--color-obsidian);
        color: var(--color-gold-soft);
        font-size: 0.72rem;
        font-weight: 700;
        white-space: nowrap;
        min-width: 82px;
    }
    .preview-shell {
        margin-top: 1rem;
        border: 1px solid var(--color-border);
        border-radius: var(--radius-xl);
        background: #F6F2EA;
        padding: 1rem;
    }
    .preview-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 0.75rem;
    }
    .preview-stage {
        width: 68%;
        max-width: 440px;
        margin: 0 auto 0.9rem;
        text-align: center;
        padding: 0.4rem 1rem;
        background: var(--color-obsidian);
        color: var(--color-gold-soft);
        border-top: 3px solid var(--color-gold);
        border-radius: 4px 4px 45% 45% / 4px 4px 16px 16px;
        font-family: var(--font-heading);
        font-size: 0.75rem;
        letter-spacing: 0.2em;
        text-transform: uppercase;
    }
    .preview-canvas {
        max-height: 280px;
        overflow: auto;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        padding-bottom: 0.25rem;
    }
    .preview-sector {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: var(--radius-md);
        padding: 0.65rem 0.8rem;
    }
    .preview-sector-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.74rem;
        font-weight: 700;
        color: var(--color-obsidian);
        margin-bottom: 0.45rem;
    }
    .preview-row {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.55rem;
        margin-bottom: 3px;
    }
    .preview-row-lbl {
        width: 24px;
        text-align: center;
        font-size: 0.64rem;
        font-weight: 700;
        color: var(--color-text-muted);
        flex-shrink: 0;
    }
    .preview-blocks {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    .preview-block {
        display: flex;
        align-items: center;
        gap: 2px;
    }
    .preview-dot {
        width: 8px;
        height: 8px;
        border-radius: 2px 2px 3px 3px;
        background: var(--color-success);
        opacity: 0.88;
    }
    .edit-sector-row {
        display: grid;
        grid-template-columns: 1fr 120px 56px auto;
        gap: 0.65rem;
        align-items: center;
        padding: 0.6rem 0.75rem;
        border: 1px solid var(--color-border);
        border-radius: var(--radius-md);
        background: var(--color-ivory);
    }
    .official-lock-note {
        padding: 0.75rem 0.95rem;
        background: var(--color-gold-tint);
        border: 1px solid var(--color-gold-soft);
        border-radius: var(--radius-md);
        color: #7C5B12;
        font-size: var(--text-xs);
        font-weight: 600;
        margin-bottom: 1rem;
    }
    @media (max-width: 860px) {
        .venue-grid {
            grid-template-columns: 1fr;
        }
        .sector-builder-top {
            grid-template-columns: 1fr 1fr;
        }
        .sector-builder-bottom {
            grid-template-columns: 1fr 1fr;
        }
        .edit-sector-row {
            grid-template-columns: 1fr 100px 48px;
        }
    }
</style>

<div class="page-header">
    <div>
        <h1>Teatros y Escenarios</h1>
        <p>Administra el plano oficial del Teatro José María Achá y construye nuevos teatros o salas con sectores, precios base y vista previa en vivo.</p>
    </div>
    <div class="actions-cell">
        <a href="admin.php?view=funciones" class="btn btn-outline">Ir a Funciones</a>
        <button type="button" class="btn btn-primary" onclick="openCrearEscenarioModal()">+ Nuevo Teatro / Escenario</button>
    </div>
</div>

<div class="venue-kpis">
    <div class="stat-card accent-crimson">
        <span class="stat-label">Escenarios Activos</span>
        <strong class="stat-value"><?= count($escenarios) ?></strong>
        <span class="stat-sub">Incluye plano oficial Achá</span>
    </div>
    <div class="stat-card accent-gold">
        <span class="stat-label">Capacidad Combinada</span>
        <strong class="stat-value"><?= number_format($totalCapacidadGlobal) ?></strong>
        <span class="stat-sub">Butacas y localidades activas</span>
    </div>
    <div class="stat-card accent-info">
        <span class="stat-label">Funciones Vinculadas</span>
        <strong class="stat-value"><?= $totalFuncionesVinculadas ?></strong>
        <span class="stat-sub">Asignadas a estos escenarios</span>
    </div>
</div>

<?php if (empty($escenarios)): ?>
    <div class="empty-state">
        <strong>No hay escenarios activos registrados.</strong>
        <p>Crea un nuevo teatro o escenario para asignarlo a tus funciones.</p>
    </div>
<?php else: ?>
    <div class="venue-grid">
        <?php foreach ($escenarios as $esc): ?>
            <?php
                $eid = (int)$esc['id'];
                $isOfficial = $eid === OFFICIAL_ACHA_ID;
                $modo = (string)$esc['modo'];
                $escSectores = $sectoresByEsc[$eid] ?? [];
                $seatDisplayCount = $modo === 'numerado' ? (int)$esc['butacas_activas'] : (int)$esc['capacidad_total'];
                $editPayload = [
                    'id' => $eid,
                    'nombre' => (string)$esc['nombre'],
                    'ciudad' => (string)$esc['ciudad'],
                    'direccion' => (string)($esc['direccion'] ?? ''),
                    'modo' => $modo,
                    'capacidad_total' => (int)$esc['capacidad_total'],
                    'butacas_activas' => (int)$esc['butacas_activas'],
                    'is_official' => $isOfficial,
                    'sectores' => array_map(static fn(array $s): array => [
                        'id' => (int)$s['id'],
                        'codigo' => (string)$s['codigo'],
                        'nombre' => (string)$s['nombre'],
                        'nivel' => (string)$s['nivel'],
                        'precio_base' => (float)$s['precio_base'],
                        'color_hex' => $sanitizeHex((string)$s['color_hex']),
                        'butacas_count' => (int)$s['butacas_count'],
                    ], $escSectores),
                ];
            ?>
            <article class="venue-card <?= $isOfficial ? 'is-official' : '' ?>">
                <div class="venue-card-head">
                    <div>
                        <h2><?= $e($esc['nombre']) ?></h2>
                        <div class="text-xs text-muted">
                            <?= $e($esc['ciudad']) ?><?= !empty($esc['direccion']) ? ' · ' . $e($esc['direccion']) : '' ?>
                        </div>
                    </div>
                    <span class="badge <?= $modo === 'numerado' ? 'badge-aprobado' : 'badge-neutral' ?>">
                        <?= $modo === 'numerado' ? 'Numerado' : 'General' ?>
                    </span>
                </div>

                <?php if ($isOfficial): ?>
                    <div class="venue-badges">
                        <span class="venue-official-badge">★ Plano Oficial (481 localidades)</span>
                    </div>
                <?php endif; ?>

                <div class="venue-metrics">
                    <div class="venue-metric">
                        <strong><?= (int)$esc['sectores_count'] ?></strong>
                        <span>Sectores</span>
                    </div>
                    <div class="venue-metric">
                        <strong><?= number_format($seatDisplayCount) ?></strong>
                        <span><?= $modo === 'numerado' ? 'Butacas' : 'Capacidad' ?></span>
                    </div>
                    <div class="venue-metric">
                        <strong><?= (int)$esc['funciones_count'] ?></strong>
                        <span>Funciones</span>
                    </div>
                </div>

                <?php if (!empty($escSectores)): ?>
                    <div class="sector-pills">
                        <?php foreach ($escSectores as $sec): ?>
                            <span class="sector-pill" title="<?= $e($sec['codigo']) ?> · Nivel: <?= $e($sec['nivel']) ?>">
                                <span class="sector-dot" style="background: <?= $e($sanitizeHex((string)$sec['color_hex'])) ?>"></span>
                                <strong><?= $e($sec['nombre']) ?></strong>
                                <span class="text-muted">Bs. <?= number_format((float)$sec['precio_base'], 0) ?></span>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="venue-actions">
                    <div class="actions-cell">
                        <button
                            type="button"
                            class="btn btn-outline btn-sm"
                            onclick='openEditarEscenarioModal(<?= $e(json_encode($editPayload, $jsonFlags)) ?>)'
                        >Editar</button>
                        <a href="admin.php?view=funciones" class="btn btn-ghost btn-sm">Funciones</a>
                    </div>
                    <?php if ($isOfficial): ?>
                        <span class="text-xs text-muted">Butacas protegidas</span>
                    <?php else: ?>
                        <form method="POST" action="admin.php?view=escenarios" class="inline-form" data-confirm="¿Desactivar este escenario? Esta acción solo procede si no tiene funciones futuras activas ni órdenes vigentes.">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="action" value="eliminar_escenario">
                            <input type="hidden" name="id" value="<?= $eid ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal: Crear Nuevo Teatro / Escenario -->
<div id="crearEscenarioModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="crearEscenarioTitle">
    <div class="modal-content modal-xl">
        <div class="modal-header">
            <h3 id="crearEscenarioTitle">Nuevo Teatro / Escenario</h3>
            <button type="button" class="modal-close" onclick="closeModal('crearEscenarioModal')" aria-label="Cerrar">&times;</button>
        </div>

        <form method="POST" action="admin.php?view=escenarios" id="formCrearEscenario">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="crear_escenario">

            <div class="form-grid">
                <div class="form-group span-2">
                    <label for="escNombre">Nombre del Teatro / Escenario *</label>
                    <input type="text" id="escNombre" name="nombre" required maxlength="150" placeholder="Ej. Teatro Ulises Hermosa / Salón Principal BFC">
                </div>
                <div class="form-group">
                    <label for="escCiudad">Ciudad *</label>
                    <input type="text" id="escCiudad" name="ciudad" required maxlength="80" value="Cochabamba">
                </div>
                <div class="form-group">
                    <label for="escModo">Modo de Aforo *</label>
                    <select id="escModo" name="modo">
                        <option value="numerado">Numerado (mapa de butacas por fila y bloque)</option>
                        <option value="general">Entrada General (por capacidad y sector)</option>
                    </select>
                </div>
                <div class="form-group span-2">
                    <label for="escDireccion">Dirección / Referencia</label>
                    <input type="text" id="escDireccion" name="direccion" maxlength="200" placeholder="Ej. Av. Heroínas esq. Ayacucho">
                </div>
            </div>

            <div class="flex-between mt-2">
                <div>
                    <h4 style="font-size: var(--text-lg); color: var(--color-obsidian);">Sectores y Distribución</h4>
                    <p class="text-xs text-muted" id="builderModeHint">En modo numerado puedes escribir un número de filas (ej. 8 → A–H) o etiquetas separadas por coma (ej. A,B,C).</p>
                </div>
                <button type="button" class="btn btn-gold btn-sm" id="btnAddSector">+ Agregar Sector</button>
            </div>

            <div class="sector-builder-list" id="sectorBuilderList"></div>

            <!-- Live Preview -->
            <div class="preview-shell">
                <div class="preview-header">
                    <strong style="font-family: var(--font-heading); color: var(--color-obsidian);">Vista Previa en Vivo</strong>
                    <div class="actions-cell">
                        <span class="badge badge-neutral" id="previewSectorCount">0 sectores</span>
                        <span class="badge badge-gold" id="previewTotalSeats">0 localidades</span>
                    </div>
                </div>
                <div id="previewStageBar" class="preview-stage">Escenario</div>
                <div class="preview-canvas" id="previewCanvas"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('crearEscenarioModal')">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnSubmitCrearEsc">Crear Escenario</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Editar Escenario / Precios Base de Sector -->
<div id="editarEscenarioModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="editarEscenarioTitle">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h3 id="editarEscenarioTitle">Editar Escenario</h3>
            <button type="button" class="modal-close" onclick="closeModal('editarEscenarioModal')" aria-label="Cerrar">&times;</button>
        </div>

        <form method="POST" action="admin.php?view=escenarios" id="formEditarEscenario">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="editar_escenario">
            <input type="hidden" name="id" id="editEscId" value="">

            <div id="officialLockBanner" class="official-lock-note" style="display: none;">
                ★ Plano Oficial protegido (481 localidades). Puedes actualizar nombre, ciudad, dirección, precios base y colores de sector; las butacas oficiales no se modificarán ni regenerarán.
            </div>

            <div class="form-grid">
                <div class="form-group span-2">
                    <label for="editEscNombre">Nombre del Teatro / Escenario *</label>
                    <input type="text" id="editEscNombre" name="nombre" required maxlength="150">
                </div>
                <div class="form-group">
                    <label for="editEscCiudad">Ciudad *</label>
                    <input type="text" id="editEscCiudad" name="ciudad" required maxlength="80">
                </div>
                <div class="form-group">
                    <label for="editEscDireccion">Dirección</label>
                    <input type="text" id="editEscDireccion" name="direccion" maxlength="200">
                </div>
                <div class="form-group span-2" id="editCapacidadGroup" style="display: none;">
                    <label for="editEscCapacidad">Capacidad Total (Entrada General)</label>
                    <input type="number" id="editEscCapacidad" name="capacidad_total" min="1" max="50000" step="1">
                </div>
            </div>

            <h4 class="mb-2" style="font-size: var(--text-base); color: var(--color-obsidian);">Precios base y colores por sector</h4>
            <div id="editSectorsList" style="display: flex; flex-direction: column; gap: 0.5rem;"></div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editarEscenarioModal')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    'use strict';

    const DEFAULT_COLORS = ['#9B1C2E', '#0F172A', '#C9A24D', '#059669', '#0284C7', '#7C3AED'];
    let sectorSeq = 0;

    const listEl = document.getElementById('sectorBuilderList');
    const modoEl = document.getElementById('escModo');
    const hintEl = document.getElementById('builderModeHint');
    const previewCanvas = document.getElementById('previewCanvas');
    const previewStageBar = document.getElementById('previewStageBar');
    const previewSectorCount = document.getElementById('previewSectorCount');
    const previewTotalSeats = document.getElementById('previewTotalSeats');
    const addBtn = document.getElementById('btnAddSector');
    const formCrear = document.getElementById('formCrearEscenario');

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function autoCodeFromName(name) {
        const cleaned = String(name || '')
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .toUpperCase()
            .replace(/[^A-Z0-9\s]/g, ' ')
            .trim();
        if (!cleaned) return '';
        const words = cleaned.split(/\s+/).filter(Boolean);
        if (words.length >= 2) {
            return words.map(w => w[0]).join('').slice(0, 6);
        }
        return words[0].slice(0, 4);
    }

    function indexToRowLabel(idx) {
        let label = '';
        let n = idx;
        while (n >= 0) {
            label = String.fromCharCode(65 + (n % 26)) + label;
            n = Math.floor(n / 26) - 1;
        }
        return label;
    }

    function parseRows(raw) {
        const trimmed = String(raw || '').trim();
        if (!trimmed) return [];
        if (/^\d+$/.test(trimmed)) {
            const count = Math.min(40, Math.max(0, parseInt(trimmed, 10)));
            const out = [];
            for (let i = 0; i < count; i++) out.push(indexToRowLabel(i));
            return out;
        }
        const seen = new Set();
        const out = [];
        trimmed.split(',').forEach((part) => {
            const lbl = part.trim().toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 10);
            if (lbl && !seen.has(lbl) && out.length < 40) {
                seen.add(lbl);
                out.push(lbl);
            }
        });
        return out;
    }

    function createSectorRow(defaults) {
        const idx = sectorSeq++;
        const modo = modoEl.value;
        const color = (defaults && defaults.color_hex) || DEFAULT_COLORS[idx % DEFAULT_COLORS.length];
        const nombre = (defaults && defaults.nombre) || (modo === 'general' ? 'Entrada General' : 'Sector ' + (idx + 1));
        const codigo = (defaults && defaults.codigo) || autoCodeFromName(nombre) || ('S' + (idx + 1));
        const nivel = (defaults && defaults.nivel) || (modo === 'general' ? 'general' : 'baja');
        const precio = (defaults && defaults.precio_base !== undefined) ? defaults.precio_base : (modo === 'general' ? 50 : 80);
        const filas = (defaults && defaults.filas) || '6';
        const izq = (defaults && defaults.asientos_izq !== undefined) ? defaults.asientos_izq : 4;
        const centro = (defaults && defaults.asientos_centro !== undefined) ? defaults.asientos_centro : 8;
        const der = (defaults && defaults.asientos_der !== undefined) ? defaults.asientos_der : 4;
        const cap = (defaults && defaults.capacidad !== undefined) ? defaults.capacidad : 150;

        const row = document.createElement('div');
        row.className = 'sector-builder-row';
        row.dataset.idx = String(idx);
        row.innerHTML =
            '<div class="sector-builder-top">' +
                '<div class="sector-field"><label>Nombre Sector *</label><input type="text" name="sectores[' + idx + '][nombre]" class="sb-nombre" required maxlength="80" value="' + escapeHtml(nombre) + '" placeholder="Ej. Platea Baja"></div>' +
                '<div class="sector-field"><label>Código (2–6)</label><input type="text" name="sectores[' + idx + '][codigo]" class="sb-codigo" required maxlength="6" data-manual="' + (defaults && defaults.codigo ? '1' : '0') + '" value="' + escapeHtml(codigo) + '" placeholder="PB"></div>' +
                '<div class="sector-field"><label>Nivel</label><select name="sectores[' + idx + '][nivel]" class="sb-nivel">' +
                    '<option value="baja"' + (nivel === 'baja' ? ' selected' : '') + '>Platea Baja</option>' +
                    '<option value="palco"' + (nivel === 'palco' ? ' selected' : '') + '>Palco</option>' +
                    '<option value="alta"' + (nivel === 'alta' ? ' selected' : '') + '>Platea Alta</option>' +
                    '<option value="general"' + (nivel === 'general' ? ' selected' : '') + '>General</option>' +
                '</select></div>' +
                '<div class="sector-field"><label>Precio Base (Bs.)</label><input type="number" name="sectores[' + idx + '][precio_base]" class="sb-precio" min="0" step="0.01" value="' + escapeHtml(precio) + '"></div>' +
                '<div class="sector-field"><label>Color</label><input type="color" name="sectores[' + idx + '][color_hex]" class="sb-color" value="' + escapeHtml(color) + '"></div>' +
                '<button type="button" class="btn btn-danger btn-sm sb-remove" title="Quitar sector" aria-label="Quitar sector">✕</button>' +
            '</div>' +
            '<div class="sector-builder-bottom sb-numbered-fields"' + (modo === 'general' ? ' style="display:none;"' : '') + '>' +
                '<div class="sector-field"><label>Filas (cantidad o lista A,B,C)</label><input type="text" name="sectores[' + idx + '][filas]" class="sb-filas" value="' + escapeHtml(filas) + '" placeholder="Ej. 8 o A,B,C,D"></div>' +
                '<div class="sector-field"><label>Asientos Izq.</label><input type="number" name="sectores[' + idx + '][asientos_izq]" class="sb-izq" min="0" max="50" value="' + escapeHtml(izq) + '"></div>' +
                '<div class="sector-field"><label>Asientos Centro</label><input type="number" name="sectores[' + idx + '][asientos_centro]" class="sb-centro" min="0" max="50" value="' + escapeHtml(centro) + '"></div>' +
                '<div class="sector-field"><label>Asientos Der.</label><input type="number" name="sectores[' + idx + '][asientos_der]" class="sb-der" min="0" max="50" value="' + escapeHtml(der) + '"></div>' +
                '<span class="sector-seat-badge sb-count-badge">0 seats</span>' +
            '</div>' +
            '<div class="sector-builder-bottom is-general sb-general-fields"' + (modo === 'numerado' ? ' style="display:none;"' : '') + '>' +
                '<div class="sector-field"><label>Capacidad del Sector *</label><input type="number" name="sectores[' + idx + '][capacidad]" class="sb-capacidad" min="1" max="50000" value="' + escapeHtml(cap) + '"></div>' +
                '<div class="text-xs text-muted" style="padding-bottom:0.45rem;">La taquilla usará la capacidad total y este sector como opción de entrada general.</div>' +
            '</div>';

        const nombreInput = row.querySelector('.sb-nombre');
        const codigoInput = row.querySelector('.sb-codigo');
        const removeBtn = row.querySelector('.sb-remove');

        nombreInput.addEventListener('input', () => {
            if (codigoInput.dataset.manual !== '1') {
                codigoInput.value = autoCodeFromName(nombreInput.value);
            }
            updatePreview();
        });

        codigoInput.addEventListener('input', () => {
            codigoInput.dataset.manual = '1';
            codigoInput.value = codigoInput.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 6);
            updatePreview();
        });

        row.querySelectorAll('input, select').forEach((ctrl) => {
            ctrl.addEventListener('input', updatePreview);
            ctrl.addEventListener('change', updatePreview);
        });

        removeBtn.addEventListener('click', () => {
            if (listEl.children.length <= 1) {
                if (window.showToast) window.showToast('El escenario debe tener al menos un sector.', 'warning');
                return;
            }
            row.remove();
            updatePreview();
        });

        listEl.appendChild(row);
        updatePreview();
    }

    function syncModoUI() {
        const isGeneral = modoEl.value === 'general';
        hintEl.textContent = isGeneral
            ? 'En modo general define la capacidad de cada sector; los boletos se emiten sin número de butaca.'
            : 'En modo numerado puedes escribir un número de filas (ej. 8 → A–H) o etiquetas separadas por coma (ej. A,B,C).';
        previewStageBar.style.display = isGeneral ? 'none' : 'block';

        listEl.querySelectorAll('.sector-builder-row').forEach((row) => {
            const numFields = row.querySelector('.sb-numbered-fields');
            const genFields = row.querySelector('.sb-general-fields');
            numFields.style.display = isGeneral ? 'none' : '';
            genFields.style.display = isGeneral ? '' : 'none';
            const nivelSel = row.querySelector('.sb-nivel');
            if (isGeneral && nivelSel) nivelSel.value = 'general';
        });

        updatePreview();
    }

    function updatePreview() {
        const isGeneral = modoEl.value === 'general';
        const rows = Array.from(listEl.querySelectorAll('.sector-builder-row'));
        let total = 0;
        previewCanvas.innerHTML = '';

        rows.forEach((row) => {
            const nombre = (row.querySelector('.sb-nombre').value || 'Sector').trim();
            const codigo = (row.querySelector('.sb-codigo').value || 'SC').trim();
            const precio = Number(row.querySelector('.sb-precio').value || 0);
            const color = row.querySelector('.sb-color').value || '#9B1C2E';

            const secEl = document.createElement('div');
            secEl.className = 'preview-sector';
            secEl.style.borderTop = '3px solid ' + color;

            if (isGeneral) {
                const cap = Math.max(0, parseInt(row.querySelector('.sb-capacidad').value || '0', 10));
                total += cap;
                secEl.innerHTML =
                    '<div class="preview-sector-head">' +
                        '<span><span class="sector-dot" style="display:inline-block;margin-right:6px;background:' + escapeHtml(color) + '"></span>' + escapeHtml(nombre) + ' (' + escapeHtml(codigo) + ')</span>' +
                        '<span>' + cap + ' entradas · Bs. ' + precio.toFixed(2) + '</span>' +
                    '</div>' +
                    '<div class="text-xs text-muted">Sector de acceso general sin numeración individual.</div>';
            } else {
                const rowLabels = parseRows(row.querySelector('.sb-filas').value);
                const izq = Math.max(0, Math.min(50, parseInt(row.querySelector('.sb-izq').value || '0', 10)));
                const centro = Math.max(0, Math.min(50, parseInt(row.querySelector('.sb-centro').value || '0', 10)));
                const der = Math.max(0, Math.min(50, parseInt(row.querySelector('.sb-der').value || '0', 10)));
                const perRow = izq + centro + der;
                const count = rowLabels.length * perRow;
                total += count;

                const badge = row.querySelector('.sb-count-badge');
                if (badge) badge.textContent = count + (count === 1 ? ' butaca' : ' butacas');

                const head = document.createElement('div');
                head.className = 'preview-sector-head';
                head.innerHTML =
                    '<span><span class="sector-dot" style="display:inline-block;margin-right:6px;background:' + escapeHtml(color) + '"></span>' + escapeHtml(nombre) + ' (' + escapeHtml(codigo) + ')</span>' +
                    '<span>' + count + ' butacas · Bs. ' + precio.toFixed(2) + '</span>';
                secEl.appendChild(head);

                if (!rowLabels.length || perRow === 0) {
                    const msg = document.createElement('div');
                    msg.className = 'text-xs text-muted';
                    msg.textContent = 'Configura al menos 1 fila y 1 asiento para previsualizar.';
                    secEl.appendChild(msg);
                } else {
                    const maxPreviewRows = 8;
                    const shownRows = rowLabels.slice(0, maxPreviewRows);
                    const dotCap = (n) => Math.min(n, 22);

                    shownRows.forEach((lbl) => {
                        const rEl = document.createElement('div');
                        rEl.className = 'preview-row';

                        const lL = document.createElement('span');
                        lL.className = 'preview-row-lbl';
                        lL.textContent = lbl;
                        rEl.appendChild(lL);

                        const blocks = document.createElement('div');
                        blocks.className = 'preview-blocks';
                        [izq, centro, der].forEach((n) => {
                            if (n <= 0) return;
                            const b = document.createElement('div');
                            b.className = 'preview-block';
                            const capped = dotCap(n);
                            for (let d = 0; d < capped; d++) {
                                const dot = document.createElement('span');
                                dot.className = 'preview-dot';
                                dot.style.background = color;
                                b.appendChild(dot);
                            }
                            blocks.appendChild(b);
                        });
                        rEl.appendChild(blocks);

                        const lR = document.createElement('span');
                        lR.className = 'preview-row-lbl';
                        lR.textContent = lbl;
                        rEl.appendChild(lR);

                        secEl.appendChild(rEl);
                    });

                    if (rowLabels.length > maxPreviewRows) {
                        const more = document.createElement('div');
                        more.className = 'text-xs text-muted';
                        more.style.textAlign = 'center';
                        more.style.marginTop = '4px';
                        more.textContent = '+ ' + (rowLabels.length - maxPreviewRows) + ' fila(s) adicional(es) (' + rowLabels[maxPreviewRows] + ' – ' + rowLabels[rowLabels.length - 1] + ')';
                        secEl.appendChild(more);
                    }
                }
            }

            previewCanvas.appendChild(secEl);
        });

        previewSectorCount.textContent = rows.length + (rows.length === 1 ? ' sector' : ' sectores');
        previewTotalSeats.textContent = total.toLocaleString('es-BO') + (isGeneral ? ' entradas' : ' butacas');
    }

    if (addBtn) {
        addBtn.addEventListener('click', () => createSectorRow());
    }
    if (modoEl) {
        modoEl.addEventListener('change', syncModoUI);
    }

    if (formCrear) {
        formCrear.addEventListener('submit', (ev) => {
            const isGeneral = modoEl.value === 'general';
            const rows = Array.from(listEl.querySelectorAll('.sector-builder-row'));
            const codes = new Set();
            let errMsg = '';

            for (const row of rows) {
                const cod = (row.querySelector('.sb-codigo').value || '').trim().toUpperCase();
                const nom = (row.querySelector('.sb-nombre').value || '').trim();
                if (!nom) {
                    errMsg = 'Todos los sectores deben tener un nombre.';
                    break;
                }
                if (cod.length < 2) {
                    errMsg = 'El código del sector "' + nom + '" debe tener al menos 2 caracteres.';
                    break;
                }
                if (codes.has(cod)) {
                    errMsg = 'El código de sector "' + cod + '" está duplicado.';
                    break;
                }
                codes.add(cod);

                if (isGeneral) {
                    const cap = parseInt(row.querySelector('.sb-capacidad').value || '0', 10);
                    if (cap < 1) {
                        errMsg = 'El sector "' + nom + '" debe tener una capacidad mayor a 0.';
                        break;
                    }
                } else {
                    const rCount = parseRows(row.querySelector('.sb-filas').value).length;
                    const izq = parseInt(row.querySelector('.sb-izq').value || '0', 10);
                    const cen = parseInt(row.querySelector('.sb-centro').value || '0', 10);
                    const der = parseInt(row.querySelector('.sb-der').value || '0', 10);
                    if (rCount === 0 || (izq + cen + der) < 1) {
                        errMsg = 'El sector "' + nom + '" necesita al menos 1 fila y 1 asiento por fila.';
                        break;
                    }
                }
            }

            if (errMsg) {
                ev.preventDefault();
                if (window.showToast) window.showToast(errMsg, 'error');
                else alert(errMsg);
            }
        });
    }

    window.openCrearEscenarioModal = function () {
        sectorSeq = 0;
        listEl.innerHTML = '';
        document.getElementById('escNombre').value = '';
        document.getElementById('escCiudad').value = 'Cochabamba';
        document.getElementById('escDireccion').value = '';
        modoEl.value = 'numerado';
        createSectorRow({
            nombre: 'Platea Baja',
            codigo: 'PB',
            nivel: 'baja',
            precio_base: 80,
            color_hex: '#9B1C2E',
            filas: '6',
            asientos_izq: 4,
            asientos_centro: 8,
            asientos_der: 4
        });
        syncModoUI();
        window.openModal('crearEscenarioModal');
    };

    window.openEditarEscenarioModal = function (data) {
        if (!data || !data.id) return;
        document.getElementById('editarEscenarioTitle').textContent = 'Editar — ' + data.nombre;
        document.getElementById('editEscId').value = String(data.id);
        document.getElementById('editEscNombre').value = data.nombre || '';
        document.getElementById('editEscCiudad').value = data.ciudad || 'Cochabamba';
        document.getElementById('editEscDireccion').value = data.direccion || '';

        const lockBanner = document.getElementById('officialLockBanner');
        lockBanner.style.display = data.is_official ? 'block' : 'none';

        const capGroup = document.getElementById('editCapacidadGroup');
        const capInput = document.getElementById('editEscCapacidad');
        if (!data.is_official && data.modo === 'general') {
            capGroup.style.display = '';
            capInput.value = String(data.capacidad_total || 100);
        } else {
            capGroup.style.display = 'none';
        }

        const sectorsWrap = document.getElementById('editSectorsList');
        sectorsWrap.innerHTML = '';
        const sectors = Array.isArray(data.sectores) ? data.sectores : [];

        if (!sectors.length) {
            sectorsWrap.innerHTML = '<div class="text-sm text-muted">Este escenario no tiene sectores registrados.</div>';
        } else {
            sectors.forEach((sec) => {
                const row = document.createElement('div');
                row.className = 'edit-sector-row';
                row.innerHTML =
                    '<div>' +
                        '<strong>' + escapeHtml(sec.nombre) + '</strong> ' +
                        '<span class="text-xs text-muted">(' + escapeHtml(sec.codigo) + ' · ' + escapeHtml(sec.nivel) + (data.modo === 'numerado' ? ' · ' + Number(sec.butacas_count || 0) + ' but.' : '') + ')</span>' +
                    '</div>' +
                    '<div class="sector-field" style="margin:0;">' +
                        '<input type="number" name="sectores[' + sec.id + '][precio_base]" min="0" step="0.01" value="' + escapeHtml(Number(sec.precio_base || 0).toFixed(2)) + '" aria-label="Precio base de ' + escapeHtml(sec.nombre) + '">' +
                    '</div>' +
                    '<div class="sector-field" style="margin:0;">' +
                        '<input type="color" name="sectores[' + sec.id + '][color_hex]" value="' + escapeHtml(sec.color_hex || '#9B1C2E') + '" aria-label="Color de ' + escapeHtml(sec.nombre) + '">' +
                    '</div>' +
                    '<span class="text-xs text-muted">Bs.</span>';
                sectorsWrap.appendChild(row);
            });
        }

        window.openModal('editarEscenarioModal');
    };
})();
</script>
