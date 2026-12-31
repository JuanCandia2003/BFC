<?php
declare(strict_types=1);

namespace Src\Services;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Src\Core\Database;

class LoanService
{
    private PDO $pdo;

    private const VALID_LOTE_ESTADOS = ['pendiente', 'parcial', 'aprobado', 'rechazado', 'devuelto'];

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
    }

    /**
     * Crear un lote de préstamo (1 fila en prestamo_lotes + N filas en prestamos).
     * Valida existencia, stock disponible y previene envíos duplicados/spam.
     */
    public function createBatchLoan(
        int $bailarinId,
        int $funcionId,
        ?int $danzaId,
        array $vestuarioIds,
        string $observaciones = ''
    ): array {
        $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $vestuarioIds), static fn(int $v) => $v > 0)));
        if (empty($uniqueIds)) {
            throw new InvalidArgumentException('Debe seleccionar al menos una prenda para solicitar.');
        }

        $observaciones = trim($observaciones);
        if (strlen($observaciones) > 1000) {
            $observaciones = substr($observaciones, 0, 1000);
        }

        $this->pdo->beginTransaction();

        try {
            // Verificar bailarín activo
            $bStmt = $this->pdo->prepare('SELECT id FROM bailarines WHERE id = ? AND activo = 1');
            $bStmt->execute([$bailarinId]);
            if (!$bStmt->fetch()) {
                $this->pdo->rollBack();
                throw new RuntimeException('El bailarín no existe o está inactivo.');
            }

            // Verificar función activa
            $fStmt = $this->pdo->prepare('SELECT id FROM funciones WHERE id = ? AND activo = 1');
            $fStmt->execute([$funcionId]);
            if (!$fStmt->fetch()) {
                $this->pdo->rollBack();
                throw new RuntimeException('La función seleccionada no existe o no está activa.');
            }

            // Verificar danza opcional
            if ($danzaId !== null && $danzaId > 0) {
                $dStmt = $this->pdo->prepare('SELECT id FROM danzas WHERE id = ? AND activo = 1');
                $dStmt->execute([$danzaId]);
                if (!$dStmt->fetch()) {
                    $danzaId = null;
                }
            } else {
                $danzaId = null;
            }

            // Prevención anti-spam: bloquear reenvío en los últimos 10 segundos
            $spamStmt = $this->pdo->prepare(
                "SELECT id FROM prestamo_lotes
                 WHERE bailarin_id = ? AND funcion_id = ? AND estado = 'pendiente'
                   AND fecha_solicitud >= (NOW() - INTERVAL 10 SECOND)
                 LIMIT 1"
            );
            $spamStmt->execute([$bailarinId, $funcionId]);
            if ($spamStmt->fetch()) {
                $this->pdo->rollBack();
                throw new RuntimeException('Ya enviaste una solicitud reciente para esta función. Espera unos segundos.');
            }

            // Validar cada prenda con lock y evitar solicitudes duplicadas activas para la misma función
            $vStmt = $this->pdo->prepare(
                'SELECT id, nombre, cantidad_disponible, activo FROM vestuarios WHERE id = ? FOR UPDATE'
            );
            $dupStmt = $this->pdo->prepare(
                "SELECT id FROM prestamos
                 WHERE bailarin_id = ? AND funcion_id = ? AND vestuario_id = ?
                   AND estado IN ('pendiente', 'aprobado')
                 LIMIT 1"
            );

            $validVestuarios = [];
            $skippedDuplicates = [];
            $outOfStock = [];

            foreach ($uniqueIds as $vid) {
                $vStmt->execute([$vid]);
                $v = $vStmt->fetch();
                if (!$v || !(int)$v['activo']) {
                    continue;
                }

                $dupStmt->execute([$bailarinId, $funcionId, $vid]);
                if ($dupStmt->fetch()) {
                    $skippedDuplicates[] = $v['nombre'];
                    continue;
                }

                if ((int)$v['cantidad_disponible'] < 1) {
                    $outOfStock[] = $v['nombre'];
                    continue;
                }

                $validVestuarios[] = (int)$v['id'];
            }

            if (empty($validVestuarios)) {
                $this->pdo->rollBack();
                if (!empty($outOfStock)) {
                    throw new RuntimeException('Sin stock disponible para: ' . implode(', ', $outOfStock));
                }
                if (!empty($skippedDuplicates)) {
                    throw new RuntimeException('Ya tienes solicitudes activas para: ' . implode(', ', $skippedDuplicates));
                }
                throw new RuntimeException('Ninguna de las prendas seleccionadas es válida para préstamo.');
            }

            // Insertar cabecera del lote
            $loteStmt = $this->pdo->prepare(
                "INSERT INTO prestamo_lotes (bailarin_id, funcion_id, danza_id, observaciones, estado, fecha_solicitud)
                 VALUES (?, ?, ?, ?, 'pendiente', NOW())"
            );
            $loteStmt->execute([$bailarinId, $funcionId, $danzaId, $observaciones]);
            $loteId = (int)$this->pdo->lastInsertId();

            // Insertar detalle de préstamos
            $itemStmt = $this->pdo->prepare(
                "INSERT INTO prestamos (lote_id, bailarin_id, vestuario_id, funcion_id, cantidad, fecha_solicitud, estado, observaciones)
                 VALUES (?, ?, ?, ?, 1, NOW(), 'pendiente', ?)"
            );
            $prestamoIds = [];
            foreach ($validVestuarios as $vid) {
                $itemStmt->execute([$loteId, $bailarinId, $vid, $funcionId, $observaciones]);
                $prestamoIds[] = (int)$this->pdo->lastInsertId();
            }

            $this->pdo->commit();

            return [
                'lote_id' => $loteId,
                'items_count' => count($prestamoIds),
                'prestamo_ids' => $prestamoIds,
                'skipped_duplicates' => $skippedDuplicates,
                'out_of_stock' => $outOfStock,
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Asignación directa por administrador (ACID + SELECT ... FOR UPDATE).
     * Acepta un array de vestuario_id (int) o de ['vestuario_id' => int, 'cantidad' => int].
     * Crea 1 lote en estado 'aprobado' + N préstamos 'aprobado' y descuenta stock de inmediato.
     */
    public function assignBatchByAdmin(
        int $bailarinId,
        int $funcionId,
        ?int $danzaId,
        array $items,
        string $observaciones = ''
    ): array {
        $normalized = [];
        $seenIds = [];
        foreach ($items as $entry) {
            if (is_array($entry)) {
                $vid = (int)($entry['vestuario_id'] ?? 0);
                $qty = max(1, (int)($entry['cantidad'] ?? 1));
            } else {
                $vid = (int)$entry;
                $qty = 1;
            }
            if ($vid <= 0) {
                continue;
            }
            if (isset($seenIds[$vid])) {
                continue;
            }
            $seenIds[$vid] = true;
            $normalized[] = [
                'vestuario_id' => $vid,
                'cantidad' => $qty,
            ];
        }

        if (empty($normalized)) {
            throw new InvalidArgumentException('Debe seleccionar al menos una prenda para asignar.');
        }

        $observaciones = trim($observaciones);
        if (strlen($observaciones) > 1000) {
            $observaciones = substr($observaciones, 0, 1000);
        }

        $this->pdo->beginTransaction();

        try {
            // Verificar bailarín activo
            $bStmt = $this->pdo->prepare('SELECT id, nombre FROM bailarines WHERE id = ? AND activo = 1');
            $bStmt->execute([$bailarinId]);
            if (!$bStmt->fetch()) {
                $this->pdo->rollBack();
                throw new RuntimeException('El bailarín no existe o está inactivo.');
            }

            // Verificar función activa
            $fStmt = $this->pdo->prepare('SELECT id, nombre FROM funciones WHERE id = ? AND activo = 1');
            $fStmt->execute([$funcionId]);
            if (!$fStmt->fetch()) {
                $this->pdo->rollBack();
                throw new RuntimeException('La función seleccionada no existe o no está activa.');
            }

            // Verificar danza opcional
            if ($danzaId !== null && $danzaId > 0) {
                $dStmt = $this->pdo->prepare('SELECT id FROM danzas WHERE id = ? AND activo = 1');
                $dStmt->execute([$danzaId]);
                if (!$dStmt->fetch()) {
                    $danzaId = null;
                }
            } else {
                $danzaId = null;
            }

            $vStmt = $this->pdo->prepare(
                'SELECT id, nombre, cantidad_disponible, activo FROM vestuarios WHERE id = ? FOR UPDATE'
            );
            $dupStmt = $this->pdo->prepare(
                "SELECT id FROM prestamos
                 WHERE bailarin_id = ? AND funcion_id = ? AND vestuario_id = ?
                   AND estado IN ('pendiente', 'aprobado')
                 LIMIT 1"
            );

            $validItems = [];
            $skippedDuplicates = [];
            $outOfStock = [];

            foreach ($normalized as $req) {
                $vid = $req['vestuario_id'];
                $qty = $req['cantidad'];

                $vStmt->execute([$vid]);
                $v = $vStmt->fetch();
                if (!$v || !(int)$v['activo']) {
                    continue;
                }

                $dupStmt->execute([$bailarinId, $funcionId, $vid]);
                if ($dupStmt->fetch()) {
                    $skippedDuplicates[] = (string)$v['nombre'];
                    continue;
                }

                $disp = (int)$v['cantidad_disponible'];
                if ($disp < $qty) {
                    $outOfStock[] = sprintf('%s (disp: %d, req: %d)', (string)$v['nombre'], $disp, $qty);
                    continue;
                }

                $validItems[] = [
                    'vestuario_id' => $vid,
                    'cantidad' => $qty,
                    'nombre' => (string)$v['nombre'],
                ];
            }

            if (empty($validItems)) {
                $this->pdo->rollBack();
                $parts = [];
                if (!empty($outOfStock)) {
                    $parts[] = 'Stock insuficiente para: ' . implode(', ', $outOfStock);
                }
                if (!empty($skippedDuplicates)) {
                    $parts[] = 'Ya tiene préstamo activo/pendiente para: ' . implode(', ', $skippedDuplicates);
                }
                throw new RuntimeException(!empty($parts) ? implode('. ', $parts) : 'Ninguna de las prendas seleccionadas es válida para asignar.');
            }

            // Insertar cabecera del lote directamente en estado 'aprobado'
            $loteStmt = $this->pdo->prepare(
                "INSERT INTO prestamo_lotes (bailarin_id, funcion_id, danza_id, observaciones, estado, fecha_solicitud)
                 VALUES (?, ?, ?, ?, 'aprobado', NOW())"
            );
            $loteStmt->execute([$bailarinId, $funcionId, $danzaId, $observaciones]);
            $loteId = (int)$this->pdo->lastInsertId();

            // Descontar stock de forma segura e insertar cada préstamo como 'aprobado'
            $decStmt = $this->pdo->prepare(
                'UPDATE vestuarios SET cantidad_disponible = cantidad_disponible - ? WHERE id = ? AND cantidad_disponible >= ?'
            );
            $itemStmt = $this->pdo->prepare(
                "INSERT INTO prestamos (lote_id, bailarin_id, vestuario_id, funcion_id, cantidad, fecha_solicitud, estado, observaciones)
                 VALUES (?, ?, ?, ?, ?, NOW(), 'aprobado', ?)"
            );

            $prestamoIds = [];
            $totalPiezas = 0;

            foreach ($validItems as $item) {
                $decStmt->execute([$item['cantidad'], $item['vestuario_id'], $item['cantidad']]);
                if ($decStmt->rowCount() === 0) {
                    $this->pdo->rollBack();
                    throw new RuntimeException('Stock insuficiente al descontar: ' . $item['nombre']);
                }

                $itemStmt->execute([
                    $loteId,
                    $bailarinId,
                    $item['vestuario_id'],
                    $funcionId,
                    $item['cantidad'],
                    $observaciones,
                ]);
                $prestamoIds[] = (int)$this->pdo->lastInsertId();
                $totalPiezas += $item['cantidad'];
            }

            $this->pdo->commit();

            return [
                'lote_id' => $loteId,
                'items_count' => count($prestamoIds),
                'total_piezas' => $totalPiezas,
                'prestamo_ids' => $prestamoIds,
                'skipped_duplicates' => $skippedDuplicates,
                'out_of_stock' => $outOfStock,
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Devolver en una transacción ACID todos los préstamos aprobados sin lote de un (bailarín, función).
     */
    public function returnOrphanGroup(int $bailarinId, int $funcionId): array
    {
        if ($bailarinId <= 0 || $funcionId <= 0) {
            throw new InvalidArgumentException('Bailarín y función inválidos.');
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "SELECT id, cantidad
                 FROM prestamos
                 WHERE lote_id IS NULL AND bailarin_id = ? AND funcion_id = ? AND estado = 'aprobado'
                 ORDER BY id ASC
                 FOR UPDATE"
            );
            $stmt->execute([$bailarinId, $funcionId]);
            $rows = $stmt->fetchAll();

            $returned = 0;
            $totalPiezas = 0;
            foreach ($rows as $row) {
                if ($this->returnLoanInternal((int)$row['id'], false)) {
                    $returned++;
                    $totalPiezas += max(1, (int)$row['cantidad']);
                }
            }

            $this->pdo->commit();

            return [
                'bailarin_id' => $bailarinId,
                'funcion_id' => $funcionId,
                'returned' => $returned,
                'total_piezas' => $totalPiezas,
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Devolver todos los préstamos aprobados de una función (con lote y sin lote),
     * recalculando los estados de cada lote padre afectado.
     */
    public function returnAllByFunction(int $funcionId): array
    {
        if ($funcionId <= 0) {
            throw new InvalidArgumentException('Función inválida.');
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "SELECT id, lote_id, cantidad
                 FROM prestamos
                 WHERE funcion_id = ? AND estado = 'aprobado'
                 ORDER BY id ASC
                 FOR UPDATE"
            );
            $stmt->execute([$funcionId]);
            $rows = $stmt->fetchAll();

            $returned = 0;
            $returnedBatchItems = 0;
            $returnedOrphans = 0;
            $totalPiezas = 0;
            $affectedLoteIds = [];

            foreach ($rows as $row) {
                if ($this->returnLoanInternal((int)$row['id'], false)) {
                    $returned++;
                    $totalPiezas += max(1, (int)$row['cantidad']);
                    if (!empty($row['lote_id'])) {
                        $returnedBatchItems++;
                        $affectedLoteIds[(int)$row['lote_id']] = true;
                    } else {
                        $returnedOrphans++;
                    }
                }
            }

            foreach (array_keys($affectedLoteIds) as $lid) {
                $this->recalculateBatchStatus((int)$lid);
            }

            $this->pdo->commit();

            return [
                'funcion_id' => $funcionId,
                'returned' => $returned,
                'returned_batch_items' => $returnedBatchItems,
                'returned_orphans' => $returnedOrphans,
                'total_piezas' => $totalPiezas,
                'lotes_actualizados' => count($affectedLoteIds),
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Aprobar un préstamo individual de forma atómica (ACID + SELECT ... FOR UPDATE).
     */
    public function approveLoan(int $id): bool
    {
        $this->pdo->beginTransaction();

        try {
            $ok = $this->approveLoanInternal($id);
            if ($ok) {
                $this->pdo->commit();
            } else {
                $this->pdo->rollBack();
            }
            return $ok;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Rechazar un préstamo individual pendiente.
     */
    public function rejectLoan(int $id): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare('SELECT id, lote_id, estado FROM prestamos WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $prestamo = $stmt->fetch();

            if (!$prestamo || $prestamo['estado'] !== 'pendiente') {
                $this->pdo->rollBack();
                return false;
            }

            $upd = $this->pdo->prepare("UPDATE prestamos SET estado = 'rechazado' WHERE id = ?");
            $upd->execute([$id]);

            if (!empty($prestamo['lote_id'])) {
                $this->recalculateBatchStatus((int)$prestamo['lote_id']);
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
     * Registrar devolución de un préstamo aprobado (ACID + SELECT ... FOR UPDATE).
     */
    public function returnLoan(int $id): bool
    {
        $this->pdo->beginTransaction();

        try {
            $ok = $this->returnLoanInternal($id);
            if ($ok) {
                $this->pdo->commit();
            } else {
                $this->pdo->rollBack();
            }
            return $ok;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Aprobar en un clic todas las prendas pendientes de un lote que tengan stock.
     */
    public function approveBatch(int $loteId): array
    {
        $this->pdo->beginTransaction();

        try {
            $loteStmt = $this->pdo->prepare('SELECT id FROM prestamo_lotes WHERE id = ? FOR UPDATE');
            $loteStmt->execute([$loteId]);
            if (!$loteStmt->fetch()) {
                $this->pdo->rollBack();
                throw new RuntimeException('Lote no encontrado.');
            }

            $itemsStmt = $this->pdo->prepare(
                "SELECT p.id, v.nombre
                 FROM prestamos p
                 JOIN vestuarios v ON p.vestuario_id = v.id
                 WHERE p.lote_id = ? AND p.estado = 'pendiente'
                 ORDER BY p.id ASC
                 FOR UPDATE"
            );
            $itemsStmt->execute([$loteId]);
            $items = $itemsStmt->fetchAll();

            $approved = 0;
            $skipped = 0;
            $errors = [];

            foreach ($items as $item) {
                if ($this->approveLoanInternal((int)$item['id'], false)) {
                    $approved++;
                } else {
                    $skipped++;
                    $errors[] = 'Sin stock suficiente para: ' . $item['nombre'];
                }
            }

            $estadoLote = $this->recalculateBatchStatus($loteId);
            $this->pdo->commit();

            return [
                'approved' => $approved,
                'skipped' => $skipped,
                'estado_lote' => $estadoLote,
                'errors' => $errors,
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Devolver en un clic todas las prendas aprobadas de un lote.
     */
    public function returnBatch(int $loteId): array
    {
        $this->pdo->beginTransaction();

        try {
            $loteStmt = $this->pdo->prepare('SELECT id FROM prestamo_lotes WHERE id = ? FOR UPDATE');
            $loteStmt->execute([$loteId]);
            if (!$loteStmt->fetch()) {
                $this->pdo->rollBack();
                throw new RuntimeException('Lote no encontrado.');
            }

            $itemsStmt = $this->pdo->prepare(
                "SELECT id FROM prestamos WHERE lote_id = ? AND estado = 'aprobado' ORDER BY id ASC FOR UPDATE"
            );
            $itemsStmt->execute([$loteId]);
            $items = $itemsStmt->fetchAll();

            $returned = 0;
            foreach ($items as $item) {
                if ($this->returnLoanInternal((int)$item['id'], false)) {
                    $returned++;
                }
            }

            $estadoLote = $this->recalculateBatchStatus($loteId);
            $this->pdo->commit();

            return [
                'returned' => $returned,
                'estado_lote' => $estadoLote,
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Obtener préstamos agrupados por lote (incluyendo préstamos históricos sin lote_id).
     */
    public function getLoansGroupedByBatch(string $estado = 'all', ?int $funcionId = null): array
    {
        $where = [];
        $params = [];

        if ($estado !== 'all' && in_array($estado, self::VALID_LOTE_ESTADOS, true)) {
            $where[] = 'l.estado = ?';
            $params[] = $estado;
        }

        if ($funcionId !== null && $funcionId > 0) {
            $where[] = 'l.funcion_id = ?';
            $params[] = $funcionId;
        }

        $sql = 'SELECT l.*,
                    b.nombre AS bailarin_nombre,
                    b.email AS bailarin_email,
                    b.telefono AS bailarin_telefono,
                    f.nombre AS funcion_nombre,
                    f.fecha AS funcion_fecha,
                    d.nombre AS danza_nombre
                FROM prestamo_lotes l
                JOIN bailarines b ON l.bailarin_id = b.id
                JOIN funciones f ON l.funcion_id = f.id
                LEFT JOIN danzas d ON l.danza_id = d.id';

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY l.fecha_solicitud DESC, l.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $lotes = $stmt->fetchAll();

        $result = [];
        $loteIds = array_map(static fn(array $r) => (int)$r['id'], $lotes);

        $itemsByLote = [];
        if (!empty($loteIds)) {
            $placeholders = implode(',', array_fill(0, count($loteIds), '?'));
            $iStmt = $this->pdo->prepare(
                "SELECT p.*,
                        v.nombre AS vestuario_nombre,
                        v.tipo AS vestuario_tipo,
                        v.genero AS vestuario_genero,
                        v.talla AS vestuario_talla,
                        v.color AS vestuario_color,
                        v.cantidad_disponible AS vestuario_disponible,
                        v.cantidad_total AS vestuario_total
                 FROM prestamos p
                 JOIN vestuarios v ON p.vestuario_id = v.id
                 WHERE p.lote_id IN ({$placeholders})
                 ORDER BY v.tipo ASC, v.nombre ASC"
            );
            $iStmt->execute($loteIds);
            foreach ($iStmt->fetchAll() as $item) {
                $itemsByLote[(int)$item['lote_id']][] = $item;
            }
        }

        foreach ($lotes as $lote) {
            $lid = (int)$lote['id'];
            $items = $itemsByLote[$lid] ?? [];
            $counts = ['pendiente' => 0, 'aprobado' => 0, 'rechazado' => 0, 'devuelto' => 0];
            foreach ($items as $it) {
                $est = $it['estado'] ?? 'pendiente';
                if (isset($counts[$est])) {
                    $counts[$est]++;
                }
            }

            $lote['items'] = $items;
            $lote['total_items'] = count($items);
            $lote['resumen'] = $counts;
            $lote['es_legado'] = false;
            $result[] = $lote;
        }

        // Incluir préstamos históricos sin lote_id para mantener compatibilidad total
        $orphanWhere = ['p.lote_id IS NULL'];
        $orphanParams = [];
        if ($estado !== 'all' && in_array($estado, ['pendiente', 'aprobado', 'rechazado', 'devuelto'], true)) {
            $orphanWhere[] = 'p.estado = ?';
            $orphanParams[] = $estado;
        } elseif ($estado === 'parcial') {
            $orphanWhere[] = '1 = 0';
        }
        if ($funcionId !== null && $funcionId > 0) {
            $orphanWhere[] = 'p.funcion_id = ?';
            $orphanParams[] = $funcionId;
        }

        $orphanStmt = $this->pdo->prepare(
            'SELECT p.*,
                    b.nombre AS bailarin_nombre,
                    b.email AS bailarin_email,
                    b.telefono AS bailarin_telefono,
                    f.nombre AS funcion_nombre,
                    f.fecha AS funcion_fecha,
                    v.nombre AS vestuario_nombre,
                    v.tipo AS vestuario_tipo,
                    v.genero AS vestuario_genero,
                    v.talla AS vestuario_talla,
                    v.color AS vestuario_color,
                    v.cantidad_disponible AS vestuario_disponible,
                    v.cantidad_total AS vestuario_total
             FROM prestamos p
             JOIN bailarines b ON p.bailarin_id = b.id
             JOIN funciones f ON p.funcion_id = f.id
             JOIN vestuarios v ON p.vestuario_id = v.id
             WHERE ' . implode(' AND ', $orphanWhere) . '
             ORDER BY p.fecha_solicitud DESC, p.id DESC'
        );
        $orphanStmt->execute($orphanParams);
        foreach ($orphanStmt->fetchAll() as $orphan) {
            $est = $orphan['estado'];
            $result[] = [
                'id' => null,
                'bailarin_id' => (int)$orphan['bailarin_id'],
                'funcion_id' => (int)$orphan['funcion_id'],
                'danza_id' => null,
                'observaciones' => $orphan['observaciones'],
                'estado' => $est,
                'fecha_solicitud' => $orphan['fecha_solicitud'],
                'bailarin_nombre' => $orphan['bailarin_nombre'],
                'bailarin_email' => $orphan['bailarin_email'],
                'bailarin_telefono' => $orphan['bailarin_telefono'],
                'funcion_nombre' => $orphan['funcion_nombre'],
                'funcion_fecha' => $orphan['funcion_fecha'],
                'danza_nombre' => null,
                'items' => [$orphan],
                'total_items' => 1,
                'resumen' => [
                    'pendiente' => $est === 'pendiente' ? 1 : 0,
                    'aprobado' => $est === 'aprobado' ? 1 : 0,
                    'rechazado' => $est === 'rechazado' ? 1 : 0,
                    'devuelto' => $est === 'devuelto' ? 1 : 0,
                ],
                'es_legado' => true,
            ];
        }

        return $result;
    }

    /**
     * Obtener datos agrupados por bailarín para la Hoja de Control imprimible de una función.
     */
    public function getControlSheetByFunction(int $funcionId): array
    {
        $fStmt = $this->pdo->prepare(
            'SELECT f.*, e.nombre AS escenario_nombre
             FROM funciones f
             LEFT JOIN escenarios e ON f.escenario_id = e.id
             WHERE f.id = ?'
        );
        $fStmt->execute([$funcionId]);
        $funcion = $fStmt->fetch();

        if (!$funcion) {
            return [
                'funcion' => null,
                'bailarines' => [],
                'totales' => [
                    'total_bailarines' => 0,
                    'total_piezas' => 0,
                    'pendientes' => 0,
                    'aprobadas' => 0,
                    'devueltas' => 0,
                ],
            ];
        }

        $pStmt = $this->pdo->prepare(
            "SELECT p.*,
                    b.nombre AS bailarin_nombre,
                    b.telefono AS bailarin_telefono,
                    b.genero AS bailarin_genero,
                    v.nombre AS vestuario_nombre,
                    v.tipo AS vestuario_tipo,
                    v.talla AS vestuario_talla,
                    v.color AS vestuario_color,
                    d.nombre AS danza_nombre
             FROM prestamos p
             JOIN bailarines b ON p.bailarin_id = b.id
             JOIN vestuarios v ON p.vestuario_id = v.id
             LEFT JOIN prestamo_lotes l ON p.lote_id = l.id
             LEFT JOIN danzas d ON l.danza_id = d.id
             WHERE p.funcion_id = ? AND p.estado != 'rechazado'
             ORDER BY b.nombre ASC, v.tipo ASC, v.nombre ASC"
        );
        $pStmt->execute([$funcionId]);

        $byDancer = [];
        $totales = [
            'total_bailarines' => 0,
            'total_piezas' => 0,
            'pendientes' => 0,
            'aprobadas' => 0,
            'devueltas' => 0,
        ];

        foreach ($pStmt->fetchAll() as $row) {
            $bid = (int)$row['bailarin_id'];
            if (!isset($byDancer[$bid])) {
                $byDancer[$bid] = [
                    'bailarin_id' => $bid,
                    'nombre' => $row['bailarin_nombre'],
                    'telefono' => $row['bailarin_telefono'],
                    'genero' => $row['bailarin_genero'],
                    'items' => [],
                ];
            }
            $byDancer[$bid]['items'][] = $row;
            $qty = max(1, (int)$row['cantidad']);
            $totales['total_piezas'] += $qty;
            if ($row['estado'] === 'pendiente') {
                $totales['pendientes'] += $qty;
            } elseif ($row['estado'] === 'aprobado') {
                $totales['aprobadas'] += $qty;
            } elseif ($row['estado'] === 'devuelto') {
                $totales['devueltas'] += $qty;
            }
        }

        $totales['total_bailarines'] = count($byDancer);

        return [
            'funcion' => $funcion,
            'bailarines' => array_values($byDancer),
            'totales' => $totales,
        ];
    }

    /**
     * Listar préstamos de un bailarín específico.
     */
    public function getLoansByBailarin(int $bailarinId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*,
                    v.nombre AS vestuario_nombre,
                    v.tipo AS vestuario_tipo,
                    v.genero AS vestuario_genero,
                    v.talla AS vestuario_talla,
                    v.color AS vestuario_color,
                    f.nombre AS funcion_nombre,
                    f.fecha AS funcion_fecha,
                    d.nombre AS danza_nombre
             FROM prestamos p
             JOIN vestuarios v ON p.vestuario_id = v.id
             JOIN funciones f ON p.funcion_id = f.id
             LEFT JOIN prestamo_lotes l ON p.lote_id = l.id
             LEFT JOIN danzas d ON l.danza_id = d.id
             WHERE p.bailarin_id = ?
             ORDER BY p.fecha_solicitud DESC, p.id DESC'
        );
        $stmt->execute([$bailarinId]);
        return $stmt->fetchAll();
    }

    /**
     * Estadísticas rápidas de préstamos y lotes.
     */
    public function getStats(): array
    {
        return [
            'total_lotes' => (int)$this->pdo->query('SELECT COUNT(*) FROM prestamo_lotes')->fetchColumn(),
            'lotes_pendientes' => (int)$this->pdo->query("SELECT COUNT(*) FROM prestamo_lotes WHERE estado = 'pendiente'")->fetchColumn(),
            'lotes_parciales' => (int)$this->pdo->query("SELECT COUNT(*) FROM prestamo_lotes WHERE estado = 'parcial'")->fetchColumn(),
            'lotes_aprobados' => (int)$this->pdo->query("SELECT COUNT(*) FROM prestamo_lotes WHERE estado = 'aprobado'")->fetchColumn(),
            'lotes_devueltos' => (int)$this->pdo->query("SELECT COUNT(*) FROM prestamo_lotes WHERE estado = 'devuelto'")->fetchColumn(),
            'piezas_en_prestamo' => (int)$this->pdo->query("SELECT COALESCE(SUM(cantidad), 0) FROM prestamos WHERE estado = 'aprobado'")->fetchColumn(),
            'piezas_pendientes' => (int)$this->pdo->query("SELECT COALESCE(SUM(cantidad), 0) FROM prestamos WHERE estado = 'pendiente'")->fetchColumn(),
        ];
    }

    /**
     * Recalcular y guardar el estado consolidado del lote padre.
     */
    public function recalculateBatchStatus(int $loteId): string
    {
        $stmt = $this->pdo->prepare('SELECT estado FROM prestamos WHERE lote_id = ?');
        $stmt->execute([$loteId]);
        $estados = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($estados)) {
            return 'pendiente';
        }

        $counts = array_count_values($estados);
        $total = count($estados);
        $pendiente = $counts['pendiente'] ?? 0;
        $aprobado = $counts['aprobado'] ?? 0;
        $rechazado = $counts['rechazado'] ?? 0;
        $devuelto = $counts['devuelto'] ?? 0;

        if ($pendiente === $total) {
            $newEstado = 'pendiente';
        } elseif ($rechazado === $total) {
            $newEstado = 'rechazado';
        } elseif ($pendiente === 0 && $aprobado === 0 && $devuelto > 0) {
            $newEstado = 'devuelto';
        } elseif ($pendiente === 0 && $devuelto === 0 && $aprobado > 0) {
            $newEstado = 'aprobado';
        } else {
            $newEstado = 'parcial';
        }

        $upd = $this->pdo->prepare('UPDATE prestamo_lotes SET estado = ? WHERE id = ?');
        $upd->execute([$newEstado, $loteId]);

        return $newEstado;
    }

    /**
     * Lógica interna de aprobación (reutilizada por approveLoan y approveBatch).
     */
    private function approveLoanInternal(int $id, bool $recalcBatch = true): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, lote_id, vestuario_id, cantidad, estado FROM prestamos WHERE id = ? FOR UPDATE'
        );
        $stmt->execute([$id]);
        $prestamo = $stmt->fetch();

        if (!$prestamo || $prestamo['estado'] !== 'pendiente') {
            return false;
        }

        $qty = max(1, (int)$prestamo['cantidad']);
        $vStmt = $this->pdo->prepare(
            'SELECT id, cantidad_disponible FROM vestuarios WHERE id = ? FOR UPDATE'
        );
        $vStmt->execute([(int)$prestamo['vestuario_id']]);
        $vestuario = $vStmt->fetch();

        if (!$vestuario || (int)$vestuario['cantidad_disponible'] < $qty) {
            return false;
        }

        $dec = $this->pdo->prepare(
            'UPDATE vestuarios SET cantidad_disponible = cantidad_disponible - ? WHERE id = ? AND cantidad_disponible >= ?'
        );
        $dec->execute([$qty, (int)$prestamo['vestuario_id'], $qty]);
        if ($dec->rowCount() === 0) {
            return false;
        }

        $upd = $this->pdo->prepare("UPDATE prestamos SET estado = 'aprobado' WHERE id = ?");
        $upd->execute([$id]);

        if ($recalcBatch && !empty($prestamo['lote_id'])) {
            $this->recalculateBatchStatus((int)$prestamo['lote_id']);
        }

        return true;
    }

    /**
     * Lógica interna de devolución (reutilizada por returnLoan y returnBatch).
     */
    private function returnLoanInternal(int $id, bool $recalcBatch = true): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, lote_id, vestuario_id, cantidad, estado FROM prestamos WHERE id = ? FOR UPDATE'
        );
        $stmt->execute([$id]);
        $prestamo = $stmt->fetch();

        if (!$prestamo || $prestamo['estado'] !== 'aprobado') {
            return false;
        }

        $qty = max(1, (int)$prestamo['cantidad']);
        $vStmt = $this->pdo->prepare(
            'SELECT id, cantidad_total, cantidad_disponible FROM vestuarios WHERE id = ? FOR UPDATE'
        );
        $vStmt->execute([(int)$prestamo['vestuario_id']]);
        if (!$vStmt->fetch()) {
            return false;
        }

        $inc = $this->pdo->prepare(
            'UPDATE vestuarios SET cantidad_disponible = LEAST(cantidad_total, cantidad_disponible + ?) WHERE id = ?'
        );
        $inc->execute([$qty, (int)$prestamo['vestuario_id']]);

        $upd = $this->pdo->prepare("UPDATE prestamos SET estado = 'devuelto', fecha_devolucion = NOW() WHERE id = ?");
        $upd->execute([$id]);

        if ($recalcBatch && !empty($prestamo['lote_id'])) {
            $this->recalculateBatchStatus((int)$prestamo['lote_id']);
        }

        return true;
    }
}
