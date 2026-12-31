<?php
declare(strict_types=1);

namespace Src\Controllers;

use PDO;
use Src\Core\Database;
use Src\Services\AdminService;

class FunctionController extends Controller
{
    private AdminService $adminService;

    public function __construct(?PDO $pdo = null)
    {
        $conn = $pdo ?? Database::getInstance()->getConnection();
        parent::__construct($conn);
        $this->adminService = new AdminService($conn);
    }

    public function index(bool $includeInactive = false, bool $onlyUpcoming = false): array
    {
        return $this->adminService->getAllFunciones($includeInactive, $onlyUpcoming);
    }

    public function show(int $id): ?array
    {
        return $this->adminService->getFuncionById($id);
    }

    public function escenarios(): array
    {
        return $this->adminService->getEscenarios();
    }

    public function store(array $input): array
    {
        try {
            $sectorPrices = isset($input['precios_sector']) && is_array($input['precios_sector'])
                ? $input['precios_sector']
                : [];

            $id = $this->adminService->createFuncion([
                'nombre' => $input['nombre'] ?? '',
                'fecha' => $input['fecha'] ?? '',
                'lugar' => $input['lugar'] ?? '',
                'descripcion' => $input['descripcion'] ?? '',
                'escenario_id' => !empty($input['escenario_id']) ? (int)$input['escenario_id'] : null,
                'taquilla_activa' => !empty($input['taquilla_activa']) ? 1 : 0,
            ], $sectorPrices);

            return ['ok' => true, 'id' => $id, 'message' => 'Función creada correctamente.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function update(int $id, array $input): array
    {
        try {
            $data = [];
            foreach (['nombre', 'fecha', 'lugar', 'descripcion'] as $field) {
                if (array_key_exists($field, $input)) {
                    $data[$field] = $input[$field];
                }
            }
            if (array_key_exists('escenario_id', $input)) {
                $data['escenario_id'] = !empty($input['escenario_id']) ? (int)$input['escenario_id'] : null;
            }
            if (array_key_exists('taquilla_activa', $input)) {
                $data['taquilla_activa'] = !empty($input['taquilla_activa']) ? 1 : 0;
            }
            if (array_key_exists('activo', $input)) {
                $data['activo'] = (int)$input['activo'];
            }

            $sectorPrices = array_key_exists('precios_sector', $input) && is_array($input['precios_sector'])
                ? $input['precios_sector']
                : null;

            $this->adminService->updateFuncion($id, $data, $sectorPrices);
            return ['ok' => true, 'message' => 'Función actualizada correctamente.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function toggleTaquilla(int $id, ?int $active = null): array
    {
        try {
            $this->adminService->toggleTaquillaActiva($id, $active);
            return ['ok' => true, 'message' => 'Estado de taquilla actualizado.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function destroy(int $id): array
    {
        try {
            $this->adminService->deleteFuncion($id);
            return ['ok' => true, 'message' => 'Función desactivada correctamente.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}
