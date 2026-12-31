<?php
declare(strict_types=1);

namespace Src\Services;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Src\Core\Database;

class WardrobeService
{
    private PDO $pdo;

    private const VALID_TIPOS = ['prenda', 'calzado', 'accesorio'];
    private const VALID_GENEROS = ['Hombre', 'Mujer', 'Unisex'];

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
    }

    /**
     * Listar vestuarios con filtros opcionales y conteos de préstamos activos/pendientes.
     */
    public function getAllVestuarios(array $filters = []): array
    {
        $where = [];
        $params = [];

        $includeInactive = !empty($filters['include_inactive']);
        if (!$includeInactive) {
            $where[] = 'v.activo = 1';
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim((string)$filters['search']) . '%';
            $where[] = '(v.nombre LIKE ? OR v.descripcion LIKE ? OR v.talla LIKE ? OR v.color LIKE ?)';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        if (!empty($filters['tipo']) && in_array($filters['tipo'], self::VALID_TIPOS, true)) {
            $where[] = 'v.tipo = ?';
            $params[] = $filters['tipo'];
        }

        if (!empty($filters['genero']) && in_array($filters['genero'], self::VALID_GENEROS, true)) {
            $where[] = 'v.genero = ?';
            $params[] = $filters['genero'];
        }

        $stock = $filters['stock'] ?? 'all';
        if ($stock === 'available') {
            $where[] = 'v.cantidad_disponible > 0';
        } elseif ($stock === 'unavailable') {
            $where[] = 'v.cantidad_disponible = 0';
        } elseif ($stock === 'low') {
            $where[] = 'v.cantidad_disponible > 0 AND v.cantidad_disponible <= 2';
        }

        $sql = "SELECT v.*,
                    COALESCE((SELECT SUM(p.cantidad) FROM prestamos p WHERE p.vestuario_id = v.id AND p.estado = 'aprobado'), 0) AS prestamos_activos,
                    COALESCE((SELECT SUM(p.cantidad) FROM prestamos p WHERE p.vestuario_id = v.id AND p.estado = 'pendiente'), 0) AS prestamos_pendientes,
                    (SELECT COUNT(DISTINCT dv.danza_id) FROM danza_vestuarios dv WHERE dv.vestuario_id = v.id) AS danzas_count
                FROM vestuarios v";

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY v.nombre ASC, v.talla ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Obtener un vestuario por ID con sus préstamos y danzas vinculadas.
     */
    public function getVestuarioById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT v.*,
                COALESCE((SELECT SUM(p.cantidad) FROM prestamos p WHERE p.vestuario_id = v.id AND p.estado = 'aprobado'), 0) AS prestamos_activos,
                COALESCE((SELECT SUM(p.cantidad) FROM prestamos p WHERE p.vestuario_id = v.id AND p.estado = 'pendiente'), 0) AS prestamos_pendientes
             FROM vestuarios v
             WHERE v.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $dStmt = $this->pdo->prepare('SELECT DISTINCT danza_id FROM danza_vestuarios WHERE vestuario_id = ?');
        $dStmt->execute([$id]);
        $row['danza_ids'] = array_map('intval', $dStmt->fetchAll(PDO::FETCH_COLUMN));

        return $row;
    }

    /**
     * Crear un nuevo vestuario.
     */
    public function createVestuario(array $data): int
    {
        $nombre = trim((string)($data['nombre'] ?? ''));
        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre del vestuario es obligatorio.');
        }

        $tipo = in_array($data['tipo'] ?? '', self::VALID_TIPOS, true) ? $data['tipo'] : 'prenda';
        $genero = in_array($data['genero'] ?? '', self::VALID_GENEROS, true) ? $data['genero'] : 'Unisex';
        $talla = trim((string)($data['talla'] ?? ''));
        $color = trim((string)($data['color'] ?? ''));
        $descripcion = trim((string)($data['descripcion'] ?? ''));
        $cantidadTotal = max(0, (int)($data['cantidad_total'] ?? 1));
        $imagen = isset($data['imagen']) && trim((string)$data['imagen']) !== '' ? trim((string)$data['imagen']) : null;

        $stmt = $this->pdo->prepare(
            'INSERT INTO vestuarios (nombre, tipo, genero, talla, color, descripcion, cantidad_total, cantidad_disponible, imagen, activo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([
            $nombre,
            $tipo,
            $genero,
            $talla,
            $color,
            $descripcion,
            $cantidadTotal,
            $cantidadTotal,
            $imagen,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Actualizar un vestuario recalculando cantidad_disponible de forma segura
     * respetando los préstamos aprobados activos (nunca < 0 ni > cantidad_total).
     */
    public function updateVestuario(int $id, array $data): bool
    {
        $this->pdo->beginTransaction();

        try {
            $lockStmt = $this->pdo->prepare('SELECT * FROM vestuarios WHERE id = ? FOR UPDATE');
            $lockStmt->execute([$id]);
            $current = $lockStmt->fetch();

            if (!$current) {
                $this->pdo->rollBack();
                throw new RuntimeException('Vestuario no encontrado.');
            }

            $nombre = array_key_exists('nombre', $data) ? trim((string)$data['nombre']) : $current['nombre'];
            if ($nombre === '') {
                $this->pdo->rollBack();
                throw new InvalidArgumentException('El nombre del vestuario es obligatorio.');
            }

            $tipo = array_key_exists('tipo', $data) && in_array($data['tipo'], self::VALID_TIPOS, true)
                ? $data['tipo']
                : $current['tipo'];
            $genero = array_key_exists('genero', $data) && in_array($data['genero'], self::VALID_GENEROS, true)
                ? $data['genero']
                : $current['genero'];
            $talla = array_key_exists('talla', $data) ? trim((string)$data['talla']) : (string)$current['talla'];
            $color = array_key_exists('color', $data) ? trim((string)$data['color']) : (string)$current['color'];
            $descripcion = array_key_exists('descripcion', $data) ? trim((string)$data['descripcion']) : (string)$current['descripcion'];
            $cantidadTotal = array_key_exists('cantidad_total', $data)
                ? max(0, (int)$data['cantidad_total'])
                : (int)$current['cantidad_total'];
            $imagen = array_key_exists('imagen', $data)
                ? (trim((string)$data['imagen']) !== '' ? trim((string)$data['imagen']) : null)
                : $current['imagen'];
            $activo = array_key_exists('activo', $data) ? ((int)$data['activo'] ? 1 : 0) : (int)$current['activo'];

            // Recalcular stock disponible respecto a préstamos aprobados activos
            $activeStmt = $this->pdo->prepare(
                "SELECT COALESCE(SUM(cantidad), 0) FROM prestamos WHERE vestuario_id = ? AND estado = 'aprobado'"
            );
            $activeStmt->execute([$id]);
            $prestadosActivos = (int)$activeStmt->fetchColumn();

            $cantidadDisponible = max(0, min($cantidadTotal, $cantidadTotal - $prestadosActivos));

            $updateStmt = $this->pdo->prepare(
                'UPDATE vestuarios
                 SET nombre = ?, tipo = ?, genero = ?, talla = ?, color = ?, descripcion = ?,
                     cantidad_total = ?, cantidad_disponible = ?, imagen = ?, activo = ?
                 WHERE id = ?'
            );
            $result = $updateStmt->execute([
                $nombre,
                $tipo,
                $genero,
                $talla,
                $color,
                $descripcion,
                $cantidadTotal,
                $cantidadDisponible,
                $imagen,
                $activo,
                $id,
            ]);

            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Eliminación lógica de vestuario (activo = 0).
     */
    public function deleteVestuario(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE vestuarios SET activo = 0 WHERE id = ?');
        return $stmt->execute([$id]);
    }

    /**
     * Listar danzas (opcionalmente incluyendo inactivas).
     */
    public function getAllDanzas(bool $includeInactive = false): array
    {
        $sql = 'SELECT d.*,
                    (SELECT COUNT(*) FROM danza_vestuarios dv WHERE dv.danza_id = d.id) AS total_prendas
                FROM danzas d';
        if (!$includeInactive) {
            $sql .= ' WHERE d.activo = 1';
        }
        $sql .= ' ORDER BY d.nombre ASC';

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Obtener una danza por ID con todas sus prendas asignadas.
     */
    public function getDanzaById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM danzas WHERE id = ?');
        $stmt->execute([$id]);
        $danza = $stmt->fetch();

        if (!$danza) {
            return null;
        }

        $itemsStmt = $this->pdo->prepare(
            'SELECT dv.id, dv.danza_id, dv.vestuario_id, dv.genero AS genero_uso, dv.cantidad_por_bailarin,
                    v.nombre, v.tipo, v.genero AS vestuario_genero, v.talla, v.color,
                    v.cantidad_total, v.cantidad_disponible, v.activo
             FROM danza_vestuarios dv
             JOIN vestuarios v ON dv.vestuario_id = v.id
             WHERE dv.danza_id = ?
             ORDER BY dv.genero ASC, v.tipo ASC, v.nombre ASC'
        );
        $itemsStmt->execute([$id]);
        $danza['items'] = $itemsStmt->fetchAll();

        return $danza;
    }

    /**
     * Crear una nueva danza.
     */
    public function createDanza(array $data): int
    {
        $nombre = trim((string)($data['nombre'] ?? ''));
        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre de la danza es obligatorio.');
        }

        $region = trim((string)($data['region'] ?? ''));
        $descripcion = trim((string)($data['descripcion'] ?? ''));

        $stmt = $this->pdo->prepare(
            'INSERT INTO danzas (nombre, region, descripcion, activo) VALUES (?, ?, ?, 1)'
        );
        $stmt->execute([$nombre, $region, $descripcion]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Actualizar una danza existente.
     */
    public function updateDanza(int $id, array $data): bool
    {
        $current = $this->getDanzaById($id);
        if (!$current) {
            throw new RuntimeException('Danza no encontrada.');
        }

        $nombre = array_key_exists('nombre', $data) ? trim((string)$data['nombre']) : $current['nombre'];
        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre de la danza es obligatorio.');
        }

        $region = array_key_exists('region', $data) ? trim((string)$data['region']) : (string)$current['region'];
        $descripcion = array_key_exists('descripcion', $data) ? trim((string)$data['descripcion']) : (string)$current['descripcion'];
        $activo = array_key_exists('activo', $data) ? ((int)$data['activo'] ? 1 : 0) : (int)$current['activo'];

        $stmt = $this->pdo->prepare(
            'UPDATE danzas SET nombre = ?, region = ?, descripcion = ?, activo = ? WHERE id = ?'
        );
        return $stmt->execute([$nombre, $region, $descripcion, $activo, $id]);
    }

    /**
     * Eliminación lógica de danza (activo = 0).
     */
    public function deleteDanza(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE danzas SET activo = 0 WHERE id = ?');
        return $stmt->execute([$id]);
    }

    /**
     * Reemplazar limpiamente los vínculos N:M de una danza dentro de una transacción.
     * Permite que una misma prenda pertenezca a múltiples danzas.
     *
     * Formato aceptado de cada elemento en $items:
     * - ['vestuario_id' => int, 'genero' => 'Hombre'|'Mujer'|'Unisex', 'cantidad_por_bailarin' => int]
     * - O simplemente un entero vestuario_id (usa 'Unisex' y cantidad 1).
     */
    public function syncDanzaVestuarios(int $danzaId, array $items): bool
    {
        $this->pdo->beginTransaction();

        try {
            $checkDanza = $this->pdo->prepare('SELECT id FROM danzas WHERE id = ? FOR UPDATE');
            $checkDanza->execute([$danzaId]);
            if (!$checkDanza->fetch()) {
                $this->pdo->rollBack();
                throw new RuntimeException('Danza no encontrada.');
            }

            $delStmt = $this->pdo->prepare('DELETE FROM danza_vestuarios WHERE danza_id = ?');
            $delStmt->execute([$danzaId]);

            $insertStmt = $this->pdo->prepare(
                'INSERT INTO danza_vestuarios (danza_id, vestuario_id, genero, cantidad_por_bailarin)
                 VALUES (?, ?, ?, ?)'
            );

            $checkVestuario = $this->pdo->prepare('SELECT id, genero FROM vestuarios WHERE id = ? AND activo = 1');

            $seen = [];
            foreach ($items as $item) {
                if (is_numeric($item)) {
                    $vestuarioId = (int)$item;
                    $genero = null;
                    $cantidad = 1;
                } elseif (is_array($item)) {
                    $vestuarioId = (int)($item['vestuario_id'] ?? 0);
                    $genero = isset($item['genero']) && in_array($item['genero'], self::VALID_GENEROS, true)
                        ? $item['genero']
                        : null;
                    $cantidad = max(1, (int)($item['cantidad_por_bailarin'] ?? 1));
                } else {
                    continue;
                }

                if ($vestuarioId <= 0) {
                    continue;
                }

                $checkVestuario->execute([$vestuarioId]);
                $vRow = $checkVestuario->fetch();
                if (!$vRow) {
                    continue;
                }

                $finalGenero = $genero ?? (in_array($vRow['genero'], self::VALID_GENEROS, true) ? $vRow['genero'] : 'Unisex');
                $key = $vestuarioId . '|' . $finalGenero;
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $insertStmt->execute([$danzaId, $vestuarioId, $finalGenero, $cantidad]);
            }

            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Retornar cada danza activa con sus prendas y cálculo de disponibilidad:
     * cuántos bailarines soporta el stock actual e identificación de la prenda cuello de botella por género.
     */
    public function getDanzasWithReadiness(): array
    {
        $danzas = $this->pdo->query(
            'SELECT id, nombre, region, descripcion, activo, creado_en
             FROM danzas
             WHERE activo = 1
             ORDER BY nombre ASC'
        )->fetchAll();

        if (empty($danzas)) {
            return [];
        }

        $itemsStmt = $this->pdo->query(
            'SELECT dv.id, dv.danza_id, dv.vestuario_id, dv.genero AS genero_uso, dv.cantidad_por_bailarin,
                    v.nombre, v.tipo, v.genero AS vestuario_genero, v.talla, v.color,
                    v.cantidad_total, v.cantidad_disponible
             FROM danza_vestuarios dv
             JOIN vestuarios v ON dv.vestuario_id = v.id
             WHERE v.activo = 1
             ORDER BY dv.genero ASC, v.tipo ASC, v.nombre ASC'
        );

        $itemsByDance = [];
        foreach ($itemsStmt->fetchAll() as $row) {
            $itemsByDance[(int)$row['danza_id']][] = $row;
        }

        foreach ($danzas as &$danza) {
            $danceId = (int)$danza['id'];
            $items = $itemsByDance[$danceId] ?? [];
            $danza['items'] = $items;
            $danza['total_prendas'] = count($items);

            if (empty($items)) {
                $danza['capacidad_hombre'] = 0;
                $danza['capacidad_mujer'] = 0;
                $danza['capacidad_max'] = 0;
                $danza['cuello_botella'] = ['hombre' => null, 'mujer' => null];
                $danza['estado_stock'] = 'sin_items';
                continue;
            }

            $hombreBottleneck = $this->computeBottleneckForGender($items, 'Hombre');
            $mujerBottleneck = $this->computeBottleneckForGender($items, 'Mujer');

            $capH = $hombreBottleneck ? $hombreBottleneck['max_bailarines'] : null;
            $capM = $mujerBottleneck ? $mujerBottleneck['max_bailarines'] : null;

            $caps = array_filter([$capH, $capM], static fn($v) => $v !== null);
            $capMax = !empty($caps) ? min($caps) : 0;

            $danza['capacidad_hombre'] = $capH ?? 0;
            $danza['capacidad_mujer'] = $capM ?? 0;
            $danza['capacidad_max'] = $capMax;
            $danza['cuello_botella'] = [
                'hombre' => $hombreBottleneck,
                'mujer' => $mujerBottleneck,
            ];

            if ($capMax <= 0) {
                $danza['estado_stock'] = 'critico';
            } elseif ($capMax <= 2) {
                $danza['estado_stock'] = 'bajo';
            } else {
                $danza['estado_stock'] = 'ok';
            }
        }
        unset($danza);

        return $danzas;
    }

    /**
     * Analizador local de stock y conflictos para una función próxima.
     */
    public function getStockAlertsForFunction(int $funcionId): array
    {
        $fStmt = $this->pdo->prepare('SELECT id, nombre, fecha, lugar FROM funciones WHERE id = ?');
        $fStmt->execute([$funcionId]);
        $funcion = $fStmt->fetch();

        if (!$funcion) {
            return [
                'funcion_id' => $funcionId,
                'funcion_nombre' => '',
                'nivel_riesgo' => 'bajo',
                'alertas' => [],
                'resumen' => 'Función no encontrada.',
            ];
        }

        $alertas = [];

        // 1. Demanda pendiente de la función vs stock disponible actual
        $demandStmt = $this->pdo->prepare(
            "SELECT p.vestuario_id,
                    v.nombre,
                    v.talla,
                    v.color,
                    v.cantidad_total,
                    v.cantidad_disponible,
                    SUM(CASE WHEN p.estado = 'pendiente' THEN p.cantidad ELSE 0 END) AS pendiente_funcion,
                    SUM(CASE WHEN p.estado = 'aprobado' THEN p.cantidad ELSE 0 END) AS aprobado_funcion,
                    COUNT(DISTINCT CASE WHEN p.estado = 'pendiente' THEN p.bailarin_id ELSE NULL END) AS bailarines_esperando
             FROM prestamos p
             JOIN vestuarios v ON p.vestuario_id = v.id
             WHERE p.funcion_id = ? AND p.estado IN ('pendiente', 'aprobado')
             GROUP BY p.vestuario_id, v.nombre, v.talla, v.color, v.cantidad_total, v.cantidad_disponible"
        );
        $demandStmt->execute([$funcionId]);
        $demandas = $demandStmt->fetchAll();

        foreach ($demandas as $d) {
            $disponible = (int)$d['cantidad_disponible'];
            $pendiente = (int)$d['pendiente_funcion'];
            $total = (int)$d['cantidad_total'];

            if ($pendiente > $disponible) {
                $faltante = $pendiente - $disponible;
                $alertas[] = [
                    'severidad' => 'alta',
                    'tipo' => 'deficit_solicitudes',
                    'vestuario_id' => (int)$d['vestuario_id'],
                    'vestuario' => $d['nombre'],
                    'disponible' => $disponible,
                    'requerido' => $pendiente,
                    'mensaje' => sprintf(
                        'Déficit de %d unidad(es) en "%s": %d solicitud(es) pendiente(s) frente a %d disponible(s).',
                        $faltante,
                        $d['nombre'],
                        $pendiente,
                        $disponible
                    ),
                    'sugerencia' => 'Priorizar aprobaciones, revisar devoluciones pendientes de otras funciones o reponer inventario.',
                ];
            } elseif ($pendiente > 0 && $disponible - $pendiente <= 1) {
                $alertas[] = [
                    'severidad' => 'media',
                    'tipo' => 'stock_ajustado',
                    'vestuario_id' => (int)$d['vestuario_id'],
                    'vestuario' => $d['nombre'],
                    'disponible' => $disponible,
                    'requerido' => $pendiente,
                    'mensaje' => sprintf(
                        'Stock ajustado para "%s": tras aprobar %d pendiente(s) quedaría(n) %d unidad(es) libre(s).',
                        $d['nombre'],
                        $pendiente,
                        $disponible - $pendiente
                    ),
                    'sugerencia' => 'Evitar nuevos préstamos simultáneos de esta prenda hasta confirmar devoluciones.',
                ];
            } elseif ($total > 0 && $disponible === 0) {
                $alertas[] = [
                    'severidad' => 'media',
                    'tipo' => 'sin_stock',
                    'vestuario_id' => (int)$d['vestuario_id'],
                    'vestuario' => $d['nombre'],
                    'disponible' => 0,
                    'requerido' => $pendiente,
                    'mensaje' => sprintf('"%s" no tiene unidades disponibles en almacén actualmente.', $d['nombre']),
                    'sugerencia' => 'Gestionar devoluciones de préstamos aprobados si se requieren más unidades.',
                ];
            }
        }

        // 2. Conflictos con préstamos aprobados en otras funciones activas
        $conflictStmt = $this->pdo->prepare(
            "SELECT v.id AS vestuario_id,
                    v.nombre,
                    v.cantidad_disponible,
                    SUM(p_other.cantidad) AS en_otras_funciones,
                    GROUP_CONCAT(DISTINCT f_other.nombre SEPARATOR ', ') AS otras_funciones
             FROM prestamos p_curr
             JOIN vestuarios v ON p_curr.vestuario_id = v.id
             JOIN prestamos p_other ON p_other.vestuario_id = v.id
                  AND p_other.funcion_id != p_curr.funcion_id
                  AND p_other.estado = 'aprobado'
             JOIN funciones f_other ON f_other.id = p_other.funcion_id
             WHERE p_curr.funcion_id = ? AND p_curr.estado = 'pendiente'
             GROUP BY v.id, v.nombre, v.cantidad_disponible
             HAVING v.cantidad_disponible < 2"
        );
        $conflictStmt->execute([$funcionId]);
        foreach ($conflictStmt->fetchAll() as $c) {
            $alertas[] = [
                'severidad' => 'media',
                'tipo' => 'conflicto_funcion',
                'vestuario_id' => (int)$c['vestuario_id'],
                'vestuario' => $c['nombre'],
                'disponible' => (int)$c['cantidad_disponible'],
                'requerido' => (int)$c['en_otras_funciones'],
                'mensaje' => sprintf(
                    '"%s" tiene %d unidad(es) prestada(s) en otra(s) función(es): %s.',
                    $c['nombre'],
                    (int)$c['en_otras_funciones'],
                    $c['otras_funciones']
                ),
                'sugerencia' => 'Coordinar devolución anticipada antes de la fecha de esta función.',
            ];
        }

        // 3. Si no hay solicitudes aún para esta función, reportar prendas críticas del catálogo
        if (empty($demandas)) {
            $lowStmt = $this->pdo->query(
                "SELECT id, nombre, cantidad_total, cantidad_disponible
                 FROM vestuarios
                 WHERE activo = 1 AND cantidad_total > 0 AND cantidad_disponible <= 1
                 ORDER BY cantidad_disponible ASC, nombre ASC
                 LIMIT 5"
            );
            foreach ($lowStmt->fetchAll() as $low) {
                $alertas[] = [
                    'severidad' => ((int)$low['cantidad_disponible'] === 0) ? 'alta' : 'baja',
                    'tipo' => 'stock_bajo_catalogo',
                    'vestuario_id' => (int)$low['id'],
                    'vestuario' => $low['nombre'],
                    'disponible' => (int)$low['cantidad_disponible'],
                    'requerido' => 1,
                    'mensaje' => sprintf(
                        'Stock bajo en catálogo: "%s" (%d / %d disponibles).',
                        $low['nombre'],
                        (int)$low['cantidad_disponible'],
                        (int)$low['cantidad_total']
                    ),
                    'sugerencia' => 'Considerar ampliar stock o verificar devoluciones pendientes.',
                ];
            }
        }

        $hasAlta = false;
        $hasMedia = false;
        foreach ($alertas as $a) {
            if ($a['severidad'] === 'alta') {
                $hasAlta = true;
            } elseif ($a['severidad'] === 'media') {
                $hasMedia = true;
            }
        }

        $nivelRiesgo = $hasAlta ? 'alto' : ($hasMedia ? 'medio' : 'bajo');
        $resumen = empty($alertas)
            ? 'Sin alertas de inventario detectadas para esta función.'
            : sprintf('Se detectaron %d alerta(s) de inventario (riesgo %s).', count($alertas), $nivelRiesgo);

        return [
            'funcion_id' => (int)$funcion['id'],
            'funcion_nombre' => $funcion['nombre'],
            'funcion_fecha' => $funcion['fecha'],
            'nivel_riesgo' => $nivelRiesgo,
            'total_alertas' => count($alertas),
            'alertas' => $alertas,
            'resumen' => $resumen,
        ];
    }

    /**
     * Calcular la prenda cuello de botella para un género específico.
     */
    private function computeBottleneckForGender(array $items, string $gender): ?array
    {
        $applicable = array_filter($items, static function (array $item) use ($gender): bool {
            $g = $item['genero_uso'] ?? 'Unisex';
            return $g === 'Unisex' || $g === $gender;
        });

        if (empty($applicable)) {
            return null;
        }

        $bottleneck = null;
        foreach ($applicable as $item) {
            $req = max(1, (int)$item['cantidad_por_bailarin']);
            $disp = max(0, (int)$item['cantidad_disponible']);
            $maxDancers = intdiv($disp, $req);

            if ($bottleneck === null || $maxDancers < $bottleneck['max_bailarines']) {
                $bottleneck = [
                    'vestuario_id' => (int)$item['vestuario_id'],
                    'nombre' => $item['nombre'],
                    'disponible' => $disp,
                    'requerido' => $req,
                    'max_bailarines' => $maxDancers,
                ];
            }
        }

        return $bottleneck;
    }
}
