<?php
declare(strict_types=1);

namespace Src\Services;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Src\Core\Database;

class AdminService
{
    private PDO $pdo;

    private const VALID_GENEROS_BAILARIN = ['M', 'F', 'Otro'];

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
    }

    /**
     * KPIs principales para el Dashboard administrativo.
     */
    public function getDashboardKpis(): array
    {
        $stockRow = $this->pdo->query(
            'SELECT COUNT(*) AS vestuarios_activos,
                    COALESCE(SUM(cantidad_total), 0) AS piezas_totales,
                    COALESCE(SUM(cantidad_disponible), 0) AS piezas_disponibles,
                    SUM(CASE WHEN cantidad_disponible <= 1 THEN 1 ELSE 0 END) AS alertas_stock
             FROM vestuarios
             WHERE activo = 1'
        )->fetch() ?: [];

        $ordenesPendientes = 0;
        try {
            $ordenesPendientes = (int)$this->pdo->query(
                "SELECT COUNT(*) FROM ordenes_taquilla WHERE estado = 'pendiente'"
            )->fetchColumn();
        } catch (\Throwable $e) {
            $ordenesPendientes = 0;
        }

        return [
            'bailarines_activos' => (int)$this->pdo->query('SELECT COUNT(*) FROM bailarines WHERE activo = 1')->fetchColumn(),
            'vestuarios_activos' => (int)($stockRow['vestuarios_activos'] ?? 0),
            'piezas_totales' => (int)($stockRow['piezas_totales'] ?? 0),
            'piezas_disponibles' => (int)($stockRow['piezas_disponibles'] ?? 0),
            'piezas_en_prestamo' => (int)$this->pdo->query("SELECT COALESCE(SUM(cantidad), 0) FROM prestamos WHERE estado = 'aprobado'")->fetchColumn(),
            'lotes_pendientes' => (int)$this->pdo->query("SELECT COUNT(*) FROM prestamo_lotes WHERE estado IN ('pendiente', 'parcial')")->fetchColumn(),
            'proximas_funciones' => (int)$this->pdo->query('SELECT COUNT(*) FROM funciones WHERE activo = 1 AND fecha >= NOW()')->fetchColumn(),
            'alertas_stock' => (int)($stockRow['alertas_stock'] ?? 0),
            'consultas_nuevas' => (int)$this->pdo->query("SELECT COUNT(*) FROM consultas_whatsapp WHERE estado = 'nueva'")->fetchColumn(),
            'ordenes_pendientes' => $ordenesPendientes,
        ];
    }

    /**
     * Listar bailarines con búsqueda y conteos de préstamos activos/pendientes.
     */
    public function getAllBailarines(string $search = '', bool $includeInactive = false): array
    {
        $where = [];
        $params = [];

        if (!$includeInactive) {
            $where[] = 'b.activo = 1';
        }

        if (trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $where[] = '(b.nombre LIKE ? OR b.email LIKE ? OR b.telefono LIKE ?)';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql = "SELECT b.id, b.nombre, b.email, b.telefono, b.genero, b.activo, b.creado_en,
                    COALESCE((SELECT SUM(p.cantidad) FROM prestamos p WHERE p.bailarin_id = b.id AND p.estado = 'aprobado'), 0) AS prestamos_activos,
                    (SELECT COUNT(*) FROM prestamo_lotes l WHERE l.bailarin_id = b.id AND l.estado IN ('pendiente', 'parcial')) AS lotes_pendientes
                FROM bailarines b";

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY b.nombre ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Obtener un bailarín por ID (sin exponer hash de contraseña).
     */
    public function getBailarinById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, email, telefono, genero, activo, creado_en FROM bailarines WHERE id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Registrar un nuevo bailarín.
     */
    public function createBailarin(array $data): int
    {
        $nombre = trim((string)($data['nombre'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));

        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre es obligatorio.');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Debe ingresar un correo electrónico válido.');
        }

        $check = $this->pdo->prepare('SELECT id FROM bailarines WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            throw new RuntimeException('Ya existe un bailarín registrado con ese correo.');
        }

        $telefono = trim((string)($data['telefono'] ?? ''));
        $genero = $this->normalizeGenero((string)($data['genero'] ?? 'Otro'));
        $rawPassword = (string)($data['password'] ?? '');
        if ($rawPassword === '') {
            $rawPassword = $this->generateRandomPassword(10);
        }
        $passwordHash = password_hash($rawPassword, PASSWORD_DEFAULT);

        $stmt = $this->pdo->prepare(
            'INSERT INTO bailarines (nombre, email, telefono, genero, password, activo) VALUES (?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([$nombre, $email, $telefono, $genero, $passwordHash]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Actualizar datos de un bailarín.
     */
    public function updateBailarin(int $id, array $data): bool
    {
        $current = $this->getBailarinById($id);
        if (!$current) {
            throw new RuntimeException('Bailarín no encontrado.');
        }

        $nombre = array_key_exists('nombre', $data) ? trim((string)$data['nombre']) : $current['nombre'];
        $email = array_key_exists('email', $data) ? strtolower(trim((string)$data['email'])) : $current['email'];

        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre es obligatorio.');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Debe ingresar un correo electrónico válido.');
        }

        $check = $this->pdo->prepare('SELECT id FROM bailarines WHERE email = ? AND id != ?');
        $check->execute([$email, $id]);
        if ($check->fetch()) {
            throw new RuntimeException('Otro bailarín ya usa ese correo electrónico.');
        }

        $telefono = array_key_exists('telefono', $data) ? trim((string)$data['telefono']) : (string)$current['telefono'];
        $genero = array_key_exists('genero', $data) ? $this->normalizeGenero((string)$data['genero']) : $current['genero'];
        $activo = array_key_exists('activo', $data) ? ((int)$data['activo'] ? 1 : 0) : (int)$current['activo'];

        $sql = 'UPDATE bailarines SET nombre = ?, email = ?, telefono = ?, genero = ?, activo = ?';
        $params = [$nombre, $email, $telefono, $genero, $activo];

        if (!empty($data['password'])) {
            $sql .= ', password = ?';
            $params[] = password_hash((string)$data['password'], PASSWORD_DEFAULT);
        }

        $sql .= ' WHERE id = ?';
        $params[] = $id;

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Eliminación lógica de bailarín (activo = 0).
     */
    public function deleteBailarin(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE bailarines SET activo = 0 WHERE id = ?');
        return $stmt->execute([$id]);
    }

    /**
     * Restablecer contraseña de un bailarín a una clave aleatoria o personalizada.
     * Retorna la contraseña en texto plano una sola vez para entregarla al bailarín.
     */
    public function resetBailarinPassword(int $id, ?string $newPassword = null): string
    {
        $check = $this->pdo->prepare('SELECT id FROM bailarines WHERE id = ?');
        $check->execute([$id]);
        if (!$check->fetch()) {
            throw new RuntimeException('Bailarín no encontrado.');
        }

        $plain = ($newPassword !== null && trim($newPassword) !== '')
            ? trim($newPassword)
            : $this->generateRandomPassword(10);

        if (strlen($plain) < 6) {
            throw new InvalidArgumentException('La contraseña debe tener al menos 6 caracteres.');
        }

        $hash = password_hash($plain, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare('UPDATE bailarines SET password = ? WHERE id = ?');
        $stmt->execute([$hash, $id]);

        return $plain;
    }

    /**
     * Permitir al bailarín cambiar su propia contraseña verificando la actual.
     */
    public function updateBailarinOwnPassword(int $id, string $currentPassword, string $newPassword): array
    {
        if (strlen($newPassword) < 6) {
            return ['ok' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres.'];
        }

        $stmt = $this->pdo->prepare('SELECT password FROM bailarines WHERE id = ? AND activo = 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPassword, $row['password'])) {
            return ['ok' => false, 'message' => 'La contraseña actual no es correcta.'];
        }

        $upd = $this->pdo->prepare('UPDATE bailarines SET password = ? WHERE id = ?');
        $upd->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);

        return ['ok' => true, 'message' => 'Contraseña actualizada correctamente.'];
    }

    /**
     * Permitir al administrador cambiar su propia contraseña verificando la actual.
     */
    public function updateAdminOwnPassword(int $id, string $currentPassword, string $newPassword): array
    {
        if (strlen($newPassword) < 6) {
            return ['ok' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres.'];
        }

        $stmt = $this->pdo->prepare('SELECT password FROM admin WHERE id = ? AND activo = 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPassword, $row['password'])) {
            return ['ok' => false, 'message' => 'La contraseña actual no es correcta.'];
        }

        $upd = $this->pdo->prepare('UPDATE admin SET password = ? WHERE id = ?');
        $upd->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);

        return ['ok' => true, 'message' => 'Contraseña de administrador actualizada.'];
    }

    /**
     * Listar funciones con información de escenario y conteo de solicitudes.
     */
    public function getAllFunciones(bool $includeInactive = false, bool $onlyUpcoming = false): array
    {
        $where = [];
        if (!$includeInactive) {
            $where[] = 'f.activo = 1';
        }
        if ($onlyUpcoming) {
            $where[] = 'f.fecha >= NOW()';
        }

        $sql = "SELECT f.*,
                    e.nombre AS escenario_nombre,
                    e.modo AS escenario_modo,
                    e.capacidad_total AS escenario_capacidad,
                    (SELECT COUNT(*) FROM prestamo_lotes l WHERE l.funcion_id = f.id AND l.estado IN ('pendiente', 'parcial')) AS lotes_pendientes,
                    (SELECT COUNT(*) FROM prestamos p WHERE p.funcion_id = f.id AND p.estado = 'aprobado') AS prendas_aprobadas
                FROM funciones f
                LEFT JOIN escenarios e ON f.escenario_id = e.id";

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY f.fecha DESC, f.id DESC';

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Obtener una función por ID con precios configurados por sector.
     */
    public function getFuncionById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT f.*, e.nombre AS escenario_nombre, e.modo AS escenario_modo
             FROM funciones f
             LEFT JOIN escenarios e ON f.escenario_id = e.id
             WHERE f.id = ?'
        );
        $stmt->execute([$id]);
        $funcion = $stmt->fetch();

        if (!$funcion) {
            return null;
        }

        $pStmt = $this->pdo->prepare(
            'SELECT fps.sector_id, fps.precio, s.codigo, s.nombre, s.nivel, s.precio_base, s.color_hex
             FROM funcion_precios_sector fps
             JOIN escenario_sectores s ON fps.sector_id = s.id
             WHERE fps.funcion_id = ?
             ORDER BY s.orden ASC, s.id ASC'
        );
        $pStmt->execute([$id]);
        $funcion['precios_sector'] = $pStmt->fetchAll();

        return $funcion;
    }

    /**
     * Listar escenarios activos junto con sus sectores.
     */
    public function getEscenarios(): array
    {
        $escenarios = $this->pdo->query(
            'SELECT * FROM escenarios WHERE activo = 1 ORDER BY nombre ASC'
        )->fetchAll();

        if (empty($escenarios)) {
            return [];
        }

        $sStmt = $this->pdo->query(
            'SELECT * FROM escenario_sectores ORDER BY escenario_id ASC, orden ASC, id ASC'
        );
        $byEscenario = [];
        foreach ($sStmt->fetchAll() as $s) {
            $byEscenario[(int)$s['escenario_id']][] = $s;
        }

        foreach ($escenarios as &$esc) {
            $esc['sectores'] = $byEscenario[(int)$esc['id']] ?? [];
        }
        unset($esc);

        return $escenarios;
    }

    /**
     * Crear una función con escenario opcional, estado de taquilla y precios por sector.
     */
    public function createFuncion(array $data, array $sectorPrices = []): int
    {
        $nombre = trim((string)($data['nombre'] ?? ''));
        $fecha = trim((string)($data['fecha'] ?? ''));
        $lugar = trim((string)($data['lugar'] ?? ''));

        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre de la función es obligatorio.');
        }
        if ($fecha === '') {
            throw new InvalidArgumentException('La fecha de la función es obligatoria.');
        }

        $fecha = str_replace('T', ' ', $fecha);
        if (strlen($fecha) === 16) {
            $fecha .= ':00';
        }

        $descripcion = trim((string)($data['descripcion'] ?? ''));
        $escenarioId = !empty($data['escenario_id']) ? (int)$data['escenario_id'] : null;
        $taquillaActiva = !empty($data['taquilla_activa']) ? 1 : 0;

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO funciones (nombre, fecha, lugar, descripcion, escenario_id, taquilla_activa, activo)
                 VALUES (?, ?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([$nombre, $fecha, $lugar, $descripcion, $escenarioId, $taquillaActiva]);
            $funcionId = (int)$this->pdo->lastInsertId();

            if (!empty($sectorPrices)) {
                $this->saveSectorPrices($funcionId, $sectorPrices);
            } elseif ($escenarioId !== null) {
                // Inicializar con los precios base del escenario
                $baseStmt = $this->pdo->prepare(
                    'SELECT id, precio_base FROM escenario_sectores WHERE escenario_id = ?'
                );
                $baseStmt->execute([$escenarioId]);
                $defaults = [];
                foreach ($baseStmt->fetchAll() as $sec) {
                    $defaults[(int)$sec['id']] = (float)$sec['precio_base'];
                }
                if (!empty($defaults)) {
                    $this->saveSectorPrices($funcionId, $defaults);
                }
            }

            $this->pdo->commit();
            return $funcionId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Actualizar una función y opcionalmente sus precios por sector.
     */
    public function updateFuncion(int $id, array $data, ?array $sectorPrices = null): bool
    {
        $current = $this->getFuncionById($id);
        if (!$current) {
            throw new RuntimeException('Función no encontrada.');
        }

        $nombre = array_key_exists('nombre', $data) ? trim((string)$data['nombre']) : $current['nombre'];
        $fecha = array_key_exists('fecha', $data) ? trim((string)$data['fecha']) : $current['fecha'];
        if ($nombre === '' || $fecha === '') {
            throw new InvalidArgumentException('Nombre y fecha de la función son obligatorios.');
        }

        $fecha = str_replace('T', ' ', $fecha);
        if (strlen($fecha) === 16) {
            $fecha .= ':00';
        }

        $lugar = array_key_exists('lugar', $data) ? trim((string)$data['lugar']) : (string)$current['lugar'];
        $descripcion = array_key_exists('descripcion', $data) ? trim((string)$data['descripcion']) : (string)$current['descripcion'];
        $escenarioId = array_key_exists('escenario_id', $data)
            ? (!empty($data['escenario_id']) ? (int)$data['escenario_id'] : null)
            : ($current['escenario_id'] !== null ? (int)$current['escenario_id'] : null);
        $taquillaActiva = array_key_exists('taquilla_activa', $data)
            ? (!empty($data['taquilla_activa']) ? 1 : 0)
            : (int)$current['taquilla_activa'];
        $activo = array_key_exists('activo', $data) ? ((int)$data['activo'] ? 1 : 0) : (int)$current['activo'];

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'UPDATE funciones
                 SET nombre = ?, fecha = ?, lugar = ?, descripcion = ?, escenario_id = ?, taquilla_activa = ?, activo = ?
                 WHERE id = ?'
            );
            $ok = $stmt->execute([$nombre, $fecha, $lugar, $descripcion, $escenarioId, $taquillaActiva, $activo, $id]);

            if ($sectorPrices !== null) {
                $this->saveSectorPrices($id, $sectorPrices);
            }

            $this->pdo->commit();
            return $ok;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Activar o desactivar la taquilla para una función.
     */
    public function toggleTaquillaActiva(int $funcionId, ?int $active = null): bool
    {
        if ($active === null) {
            $stmt = $this->pdo->prepare('UPDATE funciones SET taquilla_activa = IF(taquilla_activa = 1, 0, 1) WHERE id = ?');
            return $stmt->execute([$funcionId]);
        }

        $stmt = $this->pdo->prepare('UPDATE funciones SET taquilla_activa = ? WHERE id = ?');
        return $stmt->execute([$active ? 1 : 0, $funcionId]);
    }

    /**
     * Eliminación lógica de función (activo = 0).
     */
    public function deleteFuncion(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE funciones SET activo = 0 WHERE id = ?');
        return $stmt->execute([$id]);
    }

    /**
     * Listar consultas de WhatsApp.
     */
    public function getConsultas(string $estado = 'all'): array
    {
        if ($estado === 'nueva' || $estado === 'atendida') {
            $stmt = $this->pdo->prepare(
                'SELECT * FROM consultas_whatsapp WHERE estado = ? ORDER BY creado_en DESC, id DESC'
            );
            $stmt->execute([$estado]);
            return $stmt->fetchAll();
        }

        return $this->pdo->query(
            'SELECT * FROM consultas_whatsapp ORDER BY FIELD(estado, "nueva", "atendida"), creado_en DESC, id DESC'
        )->fetchAll();
    }

    /**
     * Marcar una consulta de WhatsApp como atendida.
     */
    public function markConsultaAtendida(int $id): bool
    {
        $stmt = $this->pdo->prepare("UPDATE consultas_whatsapp SET estado = 'atendida' WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Guardar/actualizar precios por sector para una función.
     */
    private function saveSectorPrices(int $funcionId, array $sectorPrices): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO funcion_precios_sector (funcion_id, sector_id, precio)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE precio = VALUES(precio)'
        );

        foreach ($sectorPrices as $sectorId => $precio) {
            $sid = (int)$sectorId;
            if ($sid <= 0) {
                continue;
            }
            $val = max(0.0, (float)$precio);
            $stmt->execute([$funcionId, $sid, $val]);
        }
    }

    /**
     * Normalizar género al ENUM('M', 'F', 'Otro').
     */
    private function normalizeGenero(string $genero): string
    {
        $g = strtoupper(trim($genero));
        if ($g === 'M' || $g === 'MASCULINO' || $g === 'HOMBRE') {
            return 'M';
        }
        if ($g === 'F' || $g === 'FEMENINO' || $g === 'MUJER') {
            return 'F';
        }
        return in_array($genero, self::VALID_GENEROS_BAILARIN, true) ? $genero : 'Otro';
    }

    /**
     * Generar contraseña aleatoria legible y segura.
     */
    private function generateRandomPassword(int $length = 10): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $max = strlen($alphabet) - 1;
        $pwd = '';
        for ($i = 0; $i < $length; $i++) {
            $pwd .= $alphabet[random_int(0, $max)];
        }
        return $pwd;
    }
}
