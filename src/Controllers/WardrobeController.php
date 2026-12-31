<?php
declare(strict_types=1);

namespace Src\Controllers;

use PDO;
use Src\Core\Database;
use Src\Services\WardrobeService;

class WardrobeController extends Controller
{
    private WardrobeService $wardrobeService;

    public function __construct(?PDO $pdo = null)
    {
        $conn = $pdo ?? Database::getInstance()->getConnection();
        parent::__construct($conn);
        $this->wardrobeService = new WardrobeService($conn);
    }

    public function index(array $filters = []): array
    {
        if (empty($filters)) {
            $filters = [
                'search' => $_GET['search'] ?? '',
                'tipo' => $_GET['tipo'] ?? '',
                'genero' => $_GET['genero'] ?? '',
                'stock' => $_GET['stock'] ?? 'all',
            ];
        }
        return $this->wardrobeService->getAllVestuarios($filters);
    }

    public function show(int $id): ?array
    {
        return $this->wardrobeService->getVestuarioById($id);
    }

    public function store(array $input): array
    {
        try {
            $id = $this->wardrobeService->createVestuario([
                'nombre' => $input['nombre'] ?? '',
                'tipo' => $input['tipo'] ?? 'prenda',
                'genero' => $input['genero'] ?? 'Unisex',
                'talla' => $input['talla'] ?? '',
                'color' => $input['color'] ?? '',
                'descripcion' => $input['descripcion'] ?? '',
                'cantidad_total' => (int)($input['cantidad_total'] ?? 1),
                'imagen' => $input['imagen'] ?? null,
            ]);
            return ['ok' => true, 'id' => $id, 'message' => 'Vestuario creado correctamente.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function update(int $id, array $input): array
    {
        try {
            $data = [];
            foreach (['nombre', 'tipo', 'genero', 'talla', 'color', 'descripcion', 'imagen'] as $field) {
                if (array_key_exists($field, $input)) {
                    $data[$field] = $input[$field];
                }
            }
            if (array_key_exists('cantidad_total', $input)) {
                $data['cantidad_total'] = (int)$input['cantidad_total'];
            }
            if (array_key_exists('activo', $input)) {
                $data['activo'] = (int)$input['activo'];
            }

            $this->wardrobeService->updateVestuario($id, $data);
            return ['ok' => true, 'message' => 'Vestuario actualizado correctamente.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function destroy(int $id): array
    {
        try {
            $this->wardrobeService->deleteVestuario($id);
            return ['ok' => true, 'message' => 'Vestuario eliminado del catálogo activo.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function danzas(): array
    {
        return $this->wardrobeService->getDanzasWithReadiness();
    }

    public function showDanza(int $id): ?array
    {
        return $this->wardrobeService->getDanzaById($id);
    }

    public function storeDanza(array $input): array
    {
        try {
            $danzaId = $this->wardrobeService->createDanza([
                'nombre' => $input['nombre'] ?? '',
                'region' => $input['region'] ?? '',
                'descripcion' => $input['descripcion'] ?? '',
            ]);

            if (!empty($input['items']) && is_array($input['items'])) {
                $this->wardrobeService->syncDanzaVestuarios($danzaId, $input['items']);
            }

            return ['ok' => true, 'id' => $danzaId, 'message' => 'Danza creada correctamente.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function updateDanza(int $id, array $input): array
    {
        try {
            $this->wardrobeService->updateDanza($id, [
                'nombre' => $input['nombre'] ?? '',
                'region' => $input['region'] ?? '',
                'descripcion' => $input['descripcion'] ?? '',
            ]);

            if (array_key_exists('items', $input) && is_array($input['items'])) {
                $this->wardrobeService->syncDanzaVestuarios($id, $input['items']);
            }

            return ['ok' => true, 'message' => 'Danza actualizada correctamente.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function syncDanzaItems(int $danzaId, array $items): array
    {
        try {
            $this->wardrobeService->syncDanzaVestuarios($danzaId, $items);
            return ['ok' => true, 'message' => 'Prendas de la danza actualizadas.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function destroyDanza(int $id): array
    {
        try {
            $this->wardrobeService->deleteDanza($id);
            return ['ok' => true, 'message' => 'Danza desactivada correctamente.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function alertsForFunction(int $funcionId): array
    {
        return $this->wardrobeService->getStockAlertsForFunction($funcionId);
    }
}
