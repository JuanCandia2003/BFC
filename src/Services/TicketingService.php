<?php
declare(strict_types=1);

namespace Src\Services;

use PDO;
use PDOException;
use RuntimeException;
use InvalidArgumentException;
use Src\Core\Database;
use Src\Core\Env;

/**
 * TicketingService - Gestión de taquilla, mapas de asientos multi-escenario y reservas.
 *
 * Preparado para pagos QR futuros (`pagos`) y validación en puerta (`boletos.codigo_qr_token`).
 */
class TicketingService
{
    private PDO $pdo;

    public const MAX_SEATS_PER_ORDER = 12;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene las funciones con taquilla activa y su conteo de disponibilidad.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveFunctions(): array
    {
        $sql = "
            SELECT
                f.id,
                f.nombre,
                f.fecha,
                f.lugar,
                f.descripcion,
                f.escenario_id,
                f.taquilla_activa,
                e.nombre AS escenario_nombre,
                e.direccion AS escenario_direccion,
                e.ciudad AS escenario_ciudad,
                e.modo AS escenario_modo,
                e.capacidad_total AS escenario_capacidad,
                (
                    SELECT COUNT(*)
                    FROM escenario_butacas eb
                    WHERE eb.escenario_id = f.escenario_id AND eb.activa = 1
                ) AS total_butacas,
                (
                    SELECT COUNT(*)
                    FROM boletos b
                    WHERE b.funcion_id = f.id AND b.estado IN ('reservado', 'vendido')
                ) AS boletos_ocupados,
                (
                    SELECT COUNT(*)
                    FROM bloqueos_butacas bl
                    WHERE bl.funcion_id = f.id
                ) AS butacas_bloqueadas,
                (
                    SELECT MIN(COALESCE(fps.precio, es.precio_base))
                    FROM escenario_sectores es
                    LEFT JOIN funcion_precios_sector fps
                        ON fps.sector_id = es.id AND fps.funcion_id = f.id
                    WHERE es.escenario_id = f.escenario_id
                ) AS precio_desde,
                (
                    SELECT MAX(COALESCE(fps.precio, es.precio_base))
                    FROM escenario_sectores es
                    LEFT JOIN funcion_precios_sector fps
                        ON fps.sector_id = es.id AND fps.funcion_id = f.id
                    WHERE es.escenario_id = f.escenario_id
                ) AS precio_hasta
            FROM funciones f
            INNER JOIN escenarios e ON e.id = f.escenario_id AND e.activo = 1
            WHERE f.activo = 1 AND f.taquilla_activa = 1
            ORDER BY f.fecha ASC, f.id ASC
        ";

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $modo = (string) ($row['escenario_modo'] ?? 'numerado');
            $total = $modo === 'general'
                ? (int) ($row['escenario_capacidad'] ?? 0)
                : (int) ($row['total_butacas'] ?? 0);
            $ocupados = (int) ($row['boletos_ocupados'] ?? 0);
            $bloqueados = $modo === 'general' ? 0 : (int) ($row['butacas_bloqueadas'] ?? 0);

            $row['total_capacidad'] = $total;
            $row['disponibles'] = max(0, $total - $ocupados - $bloqueados);
            $row['precio_desde'] = $row['precio_desde'] !== null ? (float) $row['precio_desde'] : 0.0;
            $row['precio_hasta'] = $row['precio_hasta'] !== null ? (float) $row['precio_hasta'] : 0.0;
        }
        unset($row);

        return $rows;
    }

    /**
     * Devuelve el mapa completo de asientos, sectores y precios en tiempo real para una función.
     *
     * @return array<string, mixed>|null
     */
    public function getSeatingMap(int $funcionId, bool $includeAdminMeta = false): ?array
    {
        if ($funcionId <= 0) {
            return null;
        }

        $sqlFn = "
            SELECT
                f.id,
                f.nombre,
                f.fecha,
                f.lugar,
                f.descripcion,
                f.escenario_id,
                f.taquilla_activa,
                f.activo,
                e.nombre AS escenario_nombre,
                e.direccion AS escenario_direccion,
                e.ciudad AS escenario_ciudad,
                e.modo AS escenario_modo,
                e.capacidad_total AS escenario_capacidad
            FROM funciones f
            INNER JOIN escenarios e ON e.id = f.escenario_id
            WHERE f.id = :funcion_id AND f.activo = 1
            LIMIT 1
        ";
        $stmtFn = $this->pdo->prepare($sqlFn);
        $stmtFn->execute([':funcion_id' => $funcionId]);
        $funcion = $stmtFn->fetch(PDO::FETCH_ASSOC);

        if (!$funcion) {
            return null;
        }

        $escenarioId = (int) $funcion['escenario_id'];

        // Sectores y precios efectivos para esta función
        $sqlSectores = "
            SELECT
                es.id,
                es.codigo,
                es.nombre,
                es.nivel,
                es.color_hex,
                es.orden,
                es.precio_base,
                COALESCE(fps.precio, es.precio_base) AS precio,
                (
                    SELECT COUNT(*)
                    FROM boletos b
                    WHERE b.funcion_id = :fn_id_count
                      AND b.sector_id = es.id
                      AND b.estado IN ('reservado', 'vendido')
                ) AS ocupados_sector
            FROM escenario_sectores es
            LEFT JOIN funcion_precios_sector fps
                ON fps.sector_id = es.id AND fps.funcion_id = :fn_id_join
            WHERE es.escenario_id = :escenario_id
            ORDER BY es.orden ASC, es.id ASC
        ";
        $stmtSectores = $this->pdo->prepare($sqlSectores);
        $stmtSectores->execute([
            ':fn_id_count' => $funcionId,
            ':fn_id_join' => $funcionId,
            ':escenario_id' => $escenarioId,
        ]);
        $sectores = $stmtSectores->fetchAll(PDO::FETCH_ASSOC);

        foreach ($sectores as &$sec) {
            $sec['id'] = (int) $sec['id'];
            $sec['orden'] = (int) $sec['orden'];
            $sec['precio'] = (float) $sec['precio'];
            $sec['precio_base'] = (float) $sec['precio_base'];
            $sec['ocupados_sector'] = (int) $sec['ocupados_sector'];
            $sec['total_butacas'] = 0;
            $sec['disponibles'] = 0;
        }
        unset($sec);

        $sectorMap = [];
        foreach ($sectores as $idx => $s) {
            $sectorMap[$s['id']] = $idx;
        }

        $butacas = [];
        $resumen = [
            'total' => 0,
            'disponibles' => 0,
            'reservadas' => 0,
            'vendidas' => 0,
            'bloqueadas' => 0,
        ];

        if (($funcion['escenario_modo'] ?? 'numerado') === 'numerado') {
            $sqlButacas = "
                SELECT
                    eb.id,
                    eb.sector_id,
                    eb.codigo,
                    eb.fila,
                    eb.numero,
                    eb.bloque,
                    eb.pos_x,
                    eb.pos_y,
                    eb.activa,
                    es.codigo AS sector_codigo,
                    es.nombre AS sector_nombre,
                    es.nivel AS sector_nivel,
                    es.color_hex,
                    COALESCE(fps.precio, es.precio_base) AS precio,
                    b.estado AS boleto_estado,
                    b.orden_id AS boleto_orden_id,
                    bl.id AS bloqueo_id,
                    bl.motivo AS bloqueo_motivo
                FROM escenario_butacas eb
                INNER JOIN escenario_sectores es ON es.id = eb.sector_id
                LEFT JOIN funcion_precios_sector fps
                    ON fps.sector_id = eb.sector_id AND fps.funcion_id = :fn_id_precio
                LEFT JOIN boletos b
                    ON b.butaca_id = eb.id
                   AND b.funcion_id = :fn_id_boleto
                   AND b.estado IN ('reservado', 'vendido')
                LEFT JOIN bloqueos_butacas bl
                    ON bl.butaca_id = eb.id
                   AND bl.funcion_id = :fn_id_bloqueo
                WHERE eb.escenario_id = :escenario_id AND eb.activa = 1
                ORDER BY es.orden ASC, eb.fila ASC, eb.numero ASC, eb.id ASC
            ";
            $stmtButacas = $this->pdo->prepare($sqlButacas);
            $stmtButacas->execute([
                ':fn_id_precio' => $funcionId,
                ':fn_id_boleto' => $funcionId,
                ':fn_id_bloqueo' => $funcionId,
                ':escenario_id' => $escenarioId,
            ]);
            $rows = $stmtButacas->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $r) {
                $boletoEstado = $r['boleto_estado'] ?? null;
                $bloqueoId = $r['bloqueo_id'] ?? null;

                if ($boletoEstado === 'vendido') {
                    $estado = 'vendida';
                    $resumen['vendidas']++;
                } elseif ($boletoEstado === 'reservado') {
                    $estado = 'reservada';
                    $resumen['reservadas']++;
                } elseif ($bloqueoId !== null) {
                    $estado = 'bloqueada';
                    $resumen['bloqueadas']++;
                } else {
                    $estado = 'disponible';
                    $resumen['disponibles']++;
                }
                $resumen['total']++;

                $sId = (int) $r['sector_id'];
                if (isset($sectorMap[$sId])) {
                    $sectores[$sectorMap[$sId]]['total_butacas']++;
                    if ($estado === 'disponible') {
                        $sectores[$sectorMap[$sId]]['disponibles']++;
                    }
                }

                $seat = [
                    'id' => (int) $r['id'],
                    'sector_id' => $sId,
                    'sector_codigo' => (string) $r['sector_codigo'],
                    'sector_nombre' => (string) $r['sector_nombre'],
                    'sector_nivel' => (string) $r['sector_nivel'],
                    'color_hex' => (string) $r['color_hex'],
                    'codigo' => (string) $r['codigo'],
                    'fila' => (string) $r['fila'],
                    'numero' => (int) $r['numero'],
                    'bloque' => (string) $r['bloque'],
                    'pos_x' => (int) $r['pos_x'],
                    'pos_y' => (int) $r['pos_y'],
                    'precio' => (float) $r['precio'],
                    'estado' => $estado,
                ];

                if ($includeAdminMeta) {
                    $seat['orden_id'] = $r['boleto_orden_id'] !== null ? (int) $r['boleto_orden_id'] : null;
                    $seat['bloqueo_motivo'] = $r['bloqueo_motivo'] !== null ? (string) $r['bloqueo_motivo'] : null;
                }

                $butacas[] = $seat;
            }
        } else {
            // Modo general: sin butacas individuales
            $totalCap = (int) ($funcion['escenario_capacidad'] ?? 0);
            $ocupadosTotal = 0;
            foreach ($sectores as &$sec) {
                $ocupadosTotal += $sec['ocupados_sector'];
            }
            unset($sec);

            $disponiblesTotal = max(0, $totalCap - $ocupadosTotal);
            $resumen = [
                'total' => $totalCap,
                'disponibles' => $disponiblesTotal,
                'reservadas' => $ocupadosTotal,
                'vendidas' => 0,
                'bloqueadas' => 0,
            ];

            foreach ($sectores as &$sec) {
                $sec['disponibles'] = $disponiblesTotal;
            }
            unset($sec);
        }

        return [
            'funcion' => [
                'id' => (int) $funcion['id'],
                'nombre' => (string) $funcion['nombre'],
                'fecha' => (string) $funcion['fecha'],
                'lugar' => (string) $funcion['lugar'],
                'descripcion' => (string) ($funcion['descripcion'] ?? ''),
                'taquilla_activa' => (int) $funcion['taquilla_activa'],
                'escenario' => [
                    'id' => $escenarioId,
                    'nombre' => (string) $funcion['escenario_nombre'],
                    'direccion' => (string) ($funcion['escenario_direccion'] ?? ''),
                    'ciudad' => (string) ($funcion['escenario_ciudad'] ?? 'Cochabamba'),
                    'modo' => (string) ($funcion['escenario_modo'] ?? 'numerado'),
                    'capacidad_total' => (int) ($funcion['escenario_capacidad'] ?? 0),
                ],
            ],
            'sectores' => $sectores,
            'butacas' => $butacas,
            'resumen' => $resumen,
            'actualizado_en' => gmdate('c'),
        ];
    }

    /**
     * Crea una reserva numerada con transacción ACID y bloqueo de filas (`FOR UPDATE`).
     *
     * @param array<int, int|string> $butacaIds
     * @param array<string, mixed> $clienteData
     * @return array<string, mixed>
     */
    public function createReservation(int $funcionId, array $butacaIds, array $clienteData): array
    {
        if ($funcionId <= 0) {
            throw new InvalidArgumentException('Función inválida.');
        }

        $cleanIds = [];
        foreach ($butacaIds as $id) {
            $intId = (int) $id;
            if ($intId > 0) {
                $cleanIds[$intId] = $intId;
            }
        }
        $cleanIds = array_values($cleanIds);

        if (empty($cleanIds)) {
            throw new InvalidArgumentException('Debes seleccionar al menos una butaca.');
        }
        if (count($cleanIds) > self::MAX_SEATS_PER_ORDER) {
            throw new InvalidArgumentException('Máximo ' . self::MAX_SEATS_PER_ORDER . ' butacas por reserva.');
        }

        $cliente = $this->validateClienteData($clienteData);

        $this->pdo->beginTransaction();
        try {
            // 1. Verificar y bloquear la función
            $stmtFn = $this->pdo->prepare("
                SELECT f.id, f.nombre, f.fecha, f.lugar, f.escenario_id, f.taquilla_activa, f.activo,
                       e.nombre AS escenario_nombre, e.modo AS escenario_modo
                FROM funciones f
                INNER JOIN escenarios e ON e.id = f.escenario_id AND e.activo = 1
                WHERE f.id = :id
                FOR UPDATE
            ");
            $stmtFn->execute([':id' => $funcionId]);
            $funcion = $stmtFn->fetch(PDO::FETCH_ASSOC);

            if (!$funcion || (int) $funcion['activo'] !== 1 || (int) $funcion['taquilla_activa'] !== 1) {
                throw new RuntimeException('La taquilla para esta función no está disponible.');
            }
            if (($funcion['escenario_modo'] ?? 'numerado') !== 'numerado') {
                throw new RuntimeException('Esta función utiliza entrada general; elige un sector y cantidad.');
            }

            $escenarioId = (int) $funcion['escenario_id'];

            // 2. Bloquear y validar que todas las butacas existen y pertenecen al escenario
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $stmtSeats = $this->pdo->prepare("
                SELECT
                    eb.id,
                    eb.sector_id,
                    eb.codigo,
                    eb.fila,
                    eb.numero,
                    eb.bloque,
                    es.nombre AS sector_nombre,
                    COALESCE(fps.precio, es.precio_base) AS precio
                FROM escenario_butacas eb
                INNER JOIN escenario_sectores es ON es.id = eb.sector_id
                LEFT JOIN funcion_precios_sector fps
                    ON fps.sector_id = eb.sector_id AND fps.funcion_id = ?
                WHERE eb.escenario_id = ? AND eb.activa = 1 AND eb.id IN ($placeholders)
                ORDER BY eb.id ASC
                FOR UPDATE
            ");
            $paramsSeats = array_merge([$funcionId, $escenarioId], $cleanIds);
            $stmtSeats->execute($paramsSeats);
            $seats = $stmtSeats->fetchAll(PDO::FETCH_ASSOC);

            if (count($seats) !== count($cleanIds)) {
                throw new RuntimeException('Una o más butacas seleccionadas no existen o no están activas.');
            }

            // 3. Verificar que ninguna butaca esté bloqueada (cortesía / técnica)
            $stmtBlocks = $this->pdo->prepare("
                SELECT eb.codigo
                FROM bloqueos_butacas bl
                INNER JOIN escenario_butacas eb ON eb.id = bl.butaca_id
                WHERE bl.funcion_id = ? AND bl.butaca_id IN ($placeholders)
                FOR UPDATE
            ");
            $stmtBlocks->execute(array_merge([$funcionId], $cleanIds));
            $blockedCodes = $stmtBlocks->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($blockedCodes)) {
                throw new RuntimeException(
                    'Las siguientes butacas no están disponibles: ' . implode(', ', $blockedCodes) . '.'
                );
            }

            // 4. Verificar que ninguna butaca tenga boleto activo (reservado o vendido)
            $stmtTaken = $this->pdo->prepare("
                SELECT eb.codigo
                FROM boletos b
                INNER JOIN escenario_butacas eb ON eb.id = b.butaca_id
                WHERE b.funcion_id = ?
                  AND b.butaca_id IN ($placeholders)
                  AND b.estado IN ('reservado', 'vendido')
                FOR UPDATE
            ");
            $stmtTaken->execute(array_merge([$funcionId], $cleanIds));
            $takenCodes = $stmtTaken->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($takenCodes)) {
                throw new RuntimeException(
                    'Las siguientes butacas acaban de ser reservadas por otra persona: ' . implode(', ', $takenCodes) . '. Actualiza el mapa.'
                );
            }

            // 5. Calcular total exclusivamente del lado del servidor
            $total = 0.0;
            $seatSummary = [];
            foreach ($seats as $s) {
                $precio = (float) $s['precio'];
                $total += $precio;
                $seatSummary[] = [
                    'id' => (int) $s['id'],
                    'codigo' => (string) $s['codigo'],
                    'fila' => (string) $s['fila'],
                    'numero' => (int) $s['numero'],
                    'sector_id' => (int) $s['sector_id'],
                    'sector_nombre' => (string) $s['sector_nombre'],
                    'precio' => $precio,
                ];
            }
            $total = round($total, 2);

            // 6. Crear orden_taquilla con código único BFC-YYYY-XXXX
            $codigoReserva = $this->generateUniqueReservationCode();
            $stmtOrder = $this->pdo->prepare("
                INSERT INTO ordenes_taquilla
                    (codigo_reserva, funcion_id, cliente_nombre, cliente_telefono, cliente_email, total, estado, notas)
                VALUES
                    (:codigo, :funcion_id, :nombre, :telefono, :email, :total, 'pendiente', :notas)
            ");
            $stmtOrder->execute([
                ':codigo' => $codigoReserva,
                ':funcion_id' => $funcionId,
                ':nombre' => $cliente['nombre'],
                ':telefono' => $cliente['telefono'],
                ':email' => $cliente['email'],
                ':total' => $total,
                ':notas' => $cliente['notas'],
            ]);
            $ordenId = (int) $this->pdo->lastInsertId();

            // 7. Crear boletos individuales con token QR único (32 hex)
            $stmtBoleto = $this->pdo->prepare("
                INSERT INTO boletos
                    (orden_id, funcion_id, butaca_id, sector_id, precio, codigo_qr_token, estado)
                VALUES
                    (:orden_id, :funcion_id, :butaca_id, :sector_id, :precio, :qr_token, 'reservado')
            ");
            foreach ($seatSummary as &$item) {
                $qrToken = bin2hex(random_bytes(16));
                $stmtBoleto->execute([
                    ':orden_id' => $ordenId,
                    ':funcion_id' => $funcionId,
                    ':butaca_id' => $item['id'],
                    ':sector_id' => $item['sector_id'],
                    ':precio' => $item['precio'],
                    ':qr_token' => $qrToken,
                ]);
                $item['qr_token'] = $qrToken;
            }
            unset($item);

            // 8. Crear registro inicial en pagos (preparado para QR / pasarelas futuras)
            $stmtPago = $this->pdo->prepare("
                INSERT INTO pagos (orden_id, metodo, monto, estado)
                VALUES (:orden_id, 'reserva_manual', :monto, 'pendiente')
            ");
            $stmtPago->execute([
                ':orden_id' => $ordenId,
                ':monto' => $total,
            ]);

            // 9. Generar URL oficial de WhatsApp y registrar log en consultas_whatsapp
            $wa = $this->buildWhatsAppUrl($codigoReserva, $funcion, $seatSummary, $total, $cliente);
            $this->logWhatsAppReservation($cliente, $funcion, $seatSummary, $codigoReserva, $total, $wa['message']);

            $this->pdo->commit();

            return [
                'orden_id' => $ordenId,
                'codigo_reserva' => $codigoReserva,
                'estado' => 'pendiente',
                'funcion' => [
                    'id' => (int) $funcion['id'],
                    'nombre' => (string) $funcion['nombre'],
                    'fecha' => (string) $funcion['fecha'],
                    'lugar' => (string) $funcion['lugar'],
                    'escenario_nombre' => (string) $funcion['escenario_nombre'],
                ],
                'cliente' => [
                    'nombre' => $cliente['nombre'],
                    'telefono' => $cliente['telefono'],
                    'email' => $cliente['email'],
                ],
                'butacas' => $seatSummary,
                'cantidad' => count($seatSummary),
                'total' => $total,
                'whatsapp_url' => $wa['url'],
                'whatsapp_message' => $wa['message'],
                'creado_en' => gmdate('c'),
            ];
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ((string) $e->getCode() === '23000') {
                throw new RuntimeException('Una o más butacas acaban de ser reservadas simultáneamente. Por favor actualiza el mapa.');
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Crea una reserva para escenarios de entrada general (`modo = 'general'`).
     *
     * @param array<string, mixed> $clienteData
     * @return array<string, mixed>
     */
    public function createGeneralReservation(int $funcionId, int $sectorId, int $cantidad, array $clienteData): array
    {
        if ($funcionId <= 0 || $sectorId <= 0) {
            throw new InvalidArgumentException('Función o sector inválido.');
        }
        if ($cantidad < 1 || $cantidad > self::MAX_SEATS_PER_ORDER) {
            throw new InvalidArgumentException('La cantidad debe estar entre 1 y ' . self::MAX_SEATS_PER_ORDER . '.');
        }

        $cliente = $this->validateClienteData($clienteData);

        $this->pdo->beginTransaction();
        try {
            $stmtFn = $this->pdo->prepare("
                SELECT f.id, f.nombre, f.fecha, f.lugar, f.escenario_id, f.taquilla_activa, f.activo,
                       e.nombre AS escenario_nombre, e.modo AS escenario_modo, e.capacidad_total
                FROM funciones f
                INNER JOIN escenarios e ON e.id = f.escenario_id AND e.activo = 1
                WHERE f.id = :id
                FOR UPDATE
            ");
            $stmtFn->execute([':id' => $funcionId]);
            $funcion = $stmtFn->fetch(PDO::FETCH_ASSOC);

            if (!$funcion || (int) $funcion['activo'] !== 1 || (int) $funcion['taquilla_activa'] !== 1) {
                throw new RuntimeException('La taquilla para esta función no está disponible.');
            }
            if (($funcion['escenario_modo'] ?? 'numerado') !== 'general') {
                throw new RuntimeException('Esta función utiliza mapa de butacas numeradas.');
            }

            $escenarioId = (int) $funcion['escenario_id'];

            $stmtSector = $this->pdo->prepare("
                SELECT es.id, es.nombre, es.codigo, COALESCE(fps.precio, es.precio_base) AS precio
                FROM escenario_sectores es
                LEFT JOIN funcion_precios_sector fps
                    ON fps.sector_id = es.id AND fps.funcion_id = :fn_id
                WHERE es.id = :sector_id AND es.escenario_id = :escenario_id
                FOR UPDATE
            ");
            $stmtSector->execute([
                ':fn_id' => $funcionId,
                ':sector_id' => $sectorId,
                ':escenario_id' => $escenarioId,
            ]);
            $sector = $stmtSector->fetch(PDO::FETCH_ASSOC);
            if (!$sector) {
                throw new RuntimeException('El sector seleccionado no existe para este escenario.');
            }

            $stmtCap = $this->pdo->prepare("
                SELECT COUNT(*)
                FROM boletos
                WHERE funcion_id = :fn_id AND estado IN ('reservado', 'vendido')
                FOR UPDATE
            ");
            $stmtCap->execute([':fn_id' => $funcionId]);
            $ocupados = (int) $stmtCap->fetchColumn();
            $capacidad = (int) ($funcion['capacidad_total'] ?? 0);

            if ($capacidad > 0 && ($ocupados + $cantidad) > $capacidad) {
                $disp = max(0, $capacidad - $ocupados);
                throw new RuntimeException("Solo quedan {$disp} entradas disponibles para esta función.");
            }

            $precioUnitario = (float) $sector['precio'];
            $total = round($precioUnitario * $cantidad, 2);

            $codigoReserva = $this->generateUniqueReservationCode();
            $stmtOrder = $this->pdo->prepare("
                INSERT INTO ordenes_taquilla
                    (codigo_reserva, funcion_id, cliente_nombre, cliente_telefono, cliente_email, total, estado, notas)
                VALUES
                    (:codigo, :funcion_id, :nombre, :telefono, :email, :total, 'pendiente', :notas)
            ");
            $stmtOrder->execute([
                ':codigo' => $codigoReserva,
                ':funcion_id' => $funcionId,
                ':nombre' => $cliente['nombre'],
                ':telefono' => $cliente['telefono'],
                ':email' => $cliente['email'],
                ':total' => $total,
                ':notas' => $cliente['notas'],
            ]);
            $ordenId = (int) $this->pdo->lastInsertId();

            $seatSummary = [];
            $stmtBoleto = $this->pdo->prepare("
                INSERT INTO boletos
                    (orden_id, funcion_id, butaca_id, sector_id, precio, codigo_qr_token, estado)
                VALUES
                    (:orden_id, :funcion_id, NULL, :sector_id, :precio, :qr_token, 'reservado')
            ");
            for ($i = 1; $i <= $cantidad; $i++) {
                $qrToken = bin2hex(random_bytes(16));
                $stmtBoleto->execute([
                    ':orden_id' => $ordenId,
                    ':funcion_id' => $funcionId,
                    ':sector_id' => $sectorId,
                    ':precio' => $precioUnitario,
                    ':qr_token' => $qrToken,
                ]);
                $seatSummary[] = [
                    'id' => null,
                    'codigo' => $sector['codigo'] . '-G' . $i,
                    'fila' => 'General',
                    'numero' => $i,
                    'sector_id' => $sectorId,
                    'sector_nombre' => (string) $sector['nombre'],
                    'precio' => $precioUnitario,
                    'qr_token' => $qrToken,
                ];
            }

            $stmtPago = $this->pdo->prepare("
                INSERT INTO pagos (orden_id, metodo, monto, estado)
                VALUES (:orden_id, 'reserva_manual', :monto, 'pendiente')
            ");
            $stmtPago->execute([
                ':orden_id' => $ordenId,
                ':monto' => $total,
            ]);

            $wa = $this->buildWhatsAppUrl($codigoReserva, $funcion, $seatSummary, $total, $cliente);
            $this->logWhatsAppReservation($cliente, $funcion, $seatSummary, $codigoReserva, $total, $wa['message']);

            $this->pdo->commit();

            return [
                'orden_id' => $ordenId,
                'codigo_reserva' => $codigoReserva,
                'estado' => 'pendiente',
                'funcion' => [
                    'id' => (int) $funcion['id'],
                    'nombre' => (string) $funcion['nombre'],
                    'fecha' => (string) $funcion['fecha'],
                    'lugar' => (string) $funcion['lugar'],
                    'escenario_nombre' => (string) $funcion['escenario_nombre'],
                ],
                'cliente' => [
                    'nombre' => $cliente['nombre'],
                    'telefono' => $cliente['telefono'],
                    'email' => $cliente['email'],
                ],
                'butacas' => $seatSummary,
                'cantidad' => $cantidad,
                'total' => $total,
                'whatsapp_url' => $wa['url'],
                'whatsapp_message' => $wa['message'],
                'creado_en' => gmdate('c'),
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Lista órdenes de taquilla filtradas opcionalmente por función y estado.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getOrders(?int $funcionId = null, string $estado = 'all'): array
    {
        $where = [];
        $params = [];

        if ($funcionId !== null && $funcionId > 0) {
            $where[] = 'o.funcion_id = :funcion_id';
            $params[':funcion_id'] = $funcionId;
        }

        $validEstados = ['pendiente', 'confirmada', 'cancelada', 'expirada'];
        if ($estado !== 'all' && in_array($estado, $validEstados, true)) {
            $where[] = 'o.estado = :estado';
            $params[':estado'] = $estado;
        }

        $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

        $sql = "
            SELECT
                o.id,
                o.codigo_reserva,
                o.funcion_id,
                o.cliente_nombre,
                o.cliente_telefono,
                o.cliente_email,
                o.total,
                o.estado,
                o.notas,
                o.creado_en,
                f.nombre AS funcion_nombre,
                f.fecha AS funcion_fecha,
                e.nombre AS escenario_nombre,
                (
                    SELECT COUNT(*)
                    FROM boletos b
                    WHERE b.orden_id = o.id
                ) AS cantidad_boletos,
                (
                    SELECT GROUP_CONCAT(
                        COALESCE(eb.codigo, CONCAT(es.nombre, ' (General)'))
                        ORDER BY eb.fila ASC, eb.numero ASC
                        SEPARATOR ', '
                    )
                    FROM boletos b
                    LEFT JOIN escenario_butacas eb ON eb.id = b.butaca_id
                    LEFT JOIN escenario_sectores es ON es.id = b.sector_id
                    WHERE b.orden_id = o.id
                ) AS butacas_detalle,
                (
                    SELECT p.metodo
                    FROM pagos p
                    WHERE p.orden_id = o.id
                    ORDER BY p.id DESC
                    LIMIT 1
                ) AS pago_metodo,
                (
                    SELECT p.estado
                    FROM pagos p
                    WHERE p.orden_id = o.id
                    ORDER BY p.id DESC
                    LIMIT 1
                ) AS pago_estado
            FROM ordenes_taquilla o
            INNER JOIN funciones f ON f.id = o.funcion_id
            LEFT JOIN escenarios e ON e.id = f.escenario_id
            $whereSql
            ORDER BY o.creado_en DESC, o.id DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Confirma una orden pendiente: marca orden confirmada, boletos vendidos y pago aprobado.
     *
     * @return array<string, mixed>
     */
    public function confirmOrder(int $ordenId): array
    {
        if ($ordenId <= 0) {
            throw new InvalidArgumentException('ID de orden inválido.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, codigo_reserva, estado, total
                FROM ordenes_taquilla
                WHERE id = :id
                FOR UPDATE
            ");
            $stmt->execute([':id' => $ordenId]);
            $orden = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$orden) {
                throw new RuntimeException('Orden no encontrada.');
            }
            if ($orden['estado'] === 'confirmada') {
                $this->pdo->commit();
                return ['orden_id' => $ordenId, 'estado' => 'confirmada', 'codigo_reserva' => $orden['codigo_reserva']];
            }
            if ($orden['estado'] !== 'pendiente') {
                throw new RuntimeException('Solo se pueden confirmar órdenes pendientes.');
            }

            $this->pdo->prepare("UPDATE ordenes_taquilla SET estado = 'confirmada' WHERE id = :id")
                ->execute([':id' => $ordenId]);

            $this->pdo->prepare("UPDATE boletos SET estado = 'vendido' WHERE orden_id = :id AND estado = 'reservado'")
                ->execute([':id' => $ordenId]);

            $this->pdo->prepare("UPDATE pagos SET estado = 'aprobado' WHERE orden_id = :id AND estado = 'pendiente'")
                ->execute([':id' => $ordenId]);

            $this->pdo->commit();

            return [
                'orden_id' => $ordenId,
                'codigo_reserva' => (string) $orden['codigo_reserva'],
                'estado' => 'confirmada',
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cancela una orden y libera limpiamente sus butacas (respeta auditoría y UNIQUE(funcion_id, butaca_id)).
     *
     * @return array<string, mixed>
     */
    public function cancelOrder(int $ordenId): array
    {
        if ($ordenId <= 0) {
            throw new InvalidArgumentException('ID de orden inválido.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, codigo_reserva, estado
                FROM ordenes_taquilla
                WHERE id = :id
                FOR UPDATE
            ");
            $stmt->execute([':id' => $ordenId]);
            $orden = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$orden) {
                throw new RuntimeException('Orden no encontrada.');
            }
            if ($orden['estado'] === 'cancelada') {
                $this->pdo->commit();
                return ['orden_id' => $ordenId, 'estado' => 'cancelada', 'codigo_reserva' => $orden['codigo_reserva']];
            }

            $this->pdo->prepare("UPDATE ordenes_taquilla SET estado = 'cancelada' WHERE id = :id")
                ->execute([':id' => $ordenId]);

            // Liberar butaca_id (NULL permite múltiples cancelaciones históricas en UNIQUE(funcion_id, butaca_id))
            $this->pdo->prepare("UPDATE boletos SET estado = 'cancelado', butaca_id = NULL WHERE orden_id = :id")
                ->execute([':id' => $ordenId]);

            $this->pdo->prepare("UPDATE pagos SET estado = 'rechazado' WHERE orden_id = :id AND estado IN ('pendiente', 'aprobado')")
                ->execute([':id' => $ordenId]);

            $this->pdo->commit();

            return [
                'orden_id' => $ordenId,
                'codigo_reserva' => (string) $orden['codigo_reserva'],
                'estado' => 'cancelada',
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Alterna el bloqueo administrativo (Cortesía / Técnica) de una butaca en una función.
     *
     * @return array<string, mixed>
     */
    public function toggleSeatBlock(int $funcionId, int $butacaId, string $motivo = 'Cortesía'): array
    {
        if ($funcionId <= 0 || $butacaId <= 0) {
            throw new InvalidArgumentException('Función o butaca inválida.');
        }

        $motivo = trim($motivo);
        if ($motivo === '') {
            $motivo = 'Cortesía';
        }
        $motivo = mb_substr($motivo, 0, 120);

        $this->pdo->beginTransaction();
        try {
            $stmtFn = $this->pdo->prepare("SELECT id, escenario_id FROM funciones WHERE id = :id FOR UPDATE");
            $stmtFn->execute([':id' => $funcionId]);
            $fn = $stmtFn->fetch(PDO::FETCH_ASSOC);
            if (!$fn) {
                throw new RuntimeException('Función no encontrada.');
            }

            $stmtSeat = $this->pdo->prepare("
                SELECT id, codigo FROM escenario_butacas
                WHERE id = :butaca_id AND escenario_id = :escenario_id AND activa = 1
                FOR UPDATE
            ");
            $stmtSeat->execute([
                ':butaca_id' => $butacaId,
                ':escenario_id' => (int) $fn['escenario_id'],
            ]);
            $seat = $stmtSeat->fetch(PDO::FETCH_ASSOC);
            if (!$seat) {
                throw new RuntimeException('La butaca no pertenece al escenario de esta función.');
            }

            $stmtCheck = $this->pdo->prepare("
                SELECT id FROM bloqueos_butacas
                WHERE funcion_id = :fn_id AND butaca_id = :butaca_id
                FOR UPDATE
            ");
            $stmtCheck->execute([':fn_id' => $funcionId, ':butaca_id' => $butacaId]);
            $existingId = $stmtCheck->fetchColumn();

            if ($existingId !== false) {
                $this->pdo->prepare("DELETE FROM bloqueos_butacas WHERE id = :id")
                    ->execute([':id' => (int) $existingId]);
                $this->pdo->commit();
                return [
                    'funcion_id' => $funcionId,
                    'butaca_id' => $butacaId,
                    'codigo' => (string) $seat['codigo'],
                    'estado' => 'disponible',
                    'bloqueada' => false,
                ];
            }

            // No permitir bloquear si tiene reserva o venta activa
            $stmtBoleto = $this->pdo->prepare("
                SELECT estado FROM boletos
                WHERE funcion_id = :fn_id AND butaca_id = :butaca_id AND estado IN ('reservado', 'vendido')
                LIMIT 1
                FOR UPDATE
            ");
            $stmtBoleto->execute([':fn_id' => $funcionId, ':butaca_id' => $butacaId]);
            $boletoEstado = $stmtBoleto->fetchColumn();
            if ($boletoEstado !== false) {
                throw new RuntimeException('No se puede bloquear una butaca que está ' . $boletoEstado . '. Cancela la orden primero.');
            }

            $stmtIns = $this->pdo->prepare("
                INSERT INTO bloqueos_butacas (funcion_id, butaca_id, motivo)
                VALUES (:fn_id, :butaca_id, :motivo)
            ");
            $stmtIns->execute([
                ':fn_id' => $funcionId,
                ':butaca_id' => $butacaId,
                ':motivo' => $motivo,
            ]);

            $this->pdo->commit();

            return [
                'funcion_id' => $funcionId,
                'butaca_id' => $butacaId,
                'codigo' => (string) $seat['codigo'],
                'estado' => 'bloqueada',
                'bloqueada' => true,
                'motivo' => $motivo,
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Valida y normaliza los datos del cliente.
     *
     * @param array<string, mixed> $data
     * @return array{nombre: string, telefono: string, email: ?string, notas: ?string}
     */
    private function validateClienteData(array $data): array
    {
        $nombre = trim((string) ($data['nombre'] ?? ''));
        $telefono = trim((string) ($data['telefono'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $notas = trim((string) ($data['notas'] ?? ''));

        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
            throw new InvalidArgumentException('Por favor ingresa tu nombre completo.');
        }

        $digits = preg_replace('/\D+/', '', $telefono) ?? '';
        if (strlen($digits) < 6 || mb_strlen($telefono) > 30) {
            throw new InvalidArgumentException('Por favor ingresa un número de teléfono / WhatsApp válido.');
        }

        if ($email !== '') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
                throw new InvalidArgumentException('El correo electrónico ingresado no es válido.');
            }
        } else {
            $email = null;
        }

        $notasVal = $notas !== '' ? mb_substr($notas, 0, 500) : null;

        return [
            'nombre' => $nombre,
            'telefono' => $telefono,
            'email' => $email,
            'notas' => $notasVal,
        ];
    }

    /**
     * Genera un código único con formato BFC-YYYY-XXXX.
     */
    private function generateUniqueReservationCode(): string
    {
        $year = date('Y');
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $len = strlen($alphabet);

        for ($attempt = 0; $attempt < 15; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 4; $i++) {
                $suffix .= $alphabet[random_int(0, $len - 1)];
            }
            $code = "BFC-{$year}-{$suffix}";

            $stmt = $this->pdo->prepare("SELECT 1 FROM ordenes_taquilla WHERE codigo_reserva = :code LIMIT 1");
            $stmt->execute([':code' => $code]);
            if ($stmt->fetchColumn() === false) {
                return $code;
            }
        }

        return 'BFC-' . $year . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * Construye el enlace oficial de WhatsApp para enviar el comprobante de reserva.
     *
     * @param array<string, mixed> $funcion
     * @param array<int, array<string, mixed>> $seats
     * @param array{nombre: string, telefono: string, email: ?string, notas: ?string} $cliente
     * @return array{url: string, message: string}
     */
    public function buildWhatsAppUrl(
        string $codigoReserva,
        array $funcion,
        array $seats,
        float $total,
        array $cliente
    ): array {
        $rawPhone = (string) Env::get('WHATSAPP_NUMBER', '59172706455');
        $phone = preg_replace('/\D+/', '', $rawPhone) ?: '59172706455';

        $fechaRaw = (string) ($funcion['fecha'] ?? '');
        $fechaFmt = $fechaRaw !== '' ? date('d/m/Y H:i', strtotime($fechaRaw)) : 'Por confirmar';

        $seatLines = [];
        foreach ($seats as $s) {
            $seatLines[] = sprintf(
                '- %s (%s) — Bs. %.2f',
                $s['codigo'],
                $s['sector_nombre'],
                (float) $s['precio']
            );
        }

        $lines = [
            "Hola, Ballet Folclórico de Cochabamba.",
            "Quiero confirmar mi reserva de entradas:",
            "",
            "Código: {$codigoReserva}",
            "Función: {$funcion['nombre']}",
            "Fecha: {$fechaFmt}",
            "Escenario: {$funcion['escenario_nombre']}",
            "Nombre: {$cliente['nombre']}",
            "Teléfono: {$cliente['telefono']}",
            "",
            "Butacas seleccionadas (" . count($seats) . "):",
            implode("\n", $seatLines),
            "",
            sprintf("Total a pagar: Bs. %.2f", $total),
        ];

        if (!empty($cliente['notas'])) {
            $lines[] = "Notas: {$cliente['notas']}";
        }

        $message = implode("\n", $lines);
        $url = 'https://api.whatsapp.com/send?phone=' . $phone . '&text=' . rawurlencode($message);

        return [
            'url' => $url,
            'message' => $message,
        ];
    }

    /**
     * Registra la reserva en consultas_whatsapp sin abortar la transacción si fallara el log.
     *
     * @param array{nombre: string, telefono: string, email: ?string, notas: ?string} $cliente
     * @param array<string, mixed> $funcion
     * @param array<int, array<string, mixed>> $seats
     */
    private function logWhatsAppReservation(
        array $cliente,
        array $funcion,
        array $seats,
        string $codigoReserva,
        float $total,
        string $message
    ): void {
        $codes = array_map(static fn(array $s): string => (string) $s['codigo'], $seats);
        $detalle = sprintf(
            'Reserva %s | Función: %s | Butacas: %s | Total: Bs. %.2f',
            $codigoReserva,
            (string) ($funcion['nombre'] ?? ''),
            implode(', ', $codes),
            $total
        );

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO consultas_whatsapp (tipo, nombre, telefono, email, detalle, mensaje_generado, estado)
                VALUES ('taquilla', :nombre, :telefono, :email, :detalle, :mensaje, 'nueva')
            ");
            $stmt->execute([
                ':nombre' => $cliente['nombre'],
                ':telefono' => $cliente['telefono'],
                ':email' => $cliente['email'],
                ':detalle' => $detalle,
                ':mensaje' => $message,
            ]);
        } catch (PDOException $e) {
            error_log('No se pudo registrar log en consultas_whatsapp: ' . $e->getMessage());
        }
    }
}
