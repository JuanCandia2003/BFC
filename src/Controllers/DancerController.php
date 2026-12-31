<?php
declare(strict_types=1);

namespace Src\Controllers;

use PDO;
use Src\Core\Database;
use Src\Services\AdminService;

class DancerController extends Controller
{
    private AdminService $adminService;

    public function __construct(?PDO $pdo = null)
    {
        $conn = $pdo ?? Database::getInstance()->getConnection();
        parent::__construct($conn);
        $this->adminService = new AdminService($conn);
    }

    public function index(string $search = '', bool $includeInactive = false): array
    {
        return $this->adminService->getAllBailarines($search, $includeInactive);
    }

    public function show(int $id): ?array
    {
        return $this->adminService->getBailarinById($id);
    }

    public function store(array $input): array
    {
        try {
            $id = $this->adminService->createBailarin([
                'nombre' => $input['nombre'] ?? '',
                'email' => $input['email'] ?? '',
                'telefono' => $input['telefono'] ?? '',
                'genero' => $input['genero'] ?? 'Otro',
                'password' => $input['password'] ?? '',
            ]);
            return ['ok' => true, 'id' => $id, 'message' => 'Bailarín registrado correctamente.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function update(int $id, array $input): array
    {
        try {
            $data = [];
            foreach (['nombre', 'email', 'telefono', 'genero', 'password'] as $field) {
                if (array_key_exists($field, $input)) {
                    $data[$field] = $input[$field];
                }
            }
            if (array_key_exists('activo', $input)) {
                $data['activo'] = (int)$input['activo'];
            }

            $this->adminService->updateBailarin($id, $data);
            return ['ok' => true, 'message' => 'Datos del bailarín actualizados.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function destroy(int $id): array
    {
        try {
            $this->adminService->deleteBailarin($id);
            return ['ok' => true, 'message' => 'Bailarín desactivado correctamente.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function resetPassword(int $id, ?string $newPassword = null): array
    {
        try {
            $plain = $this->adminService->resetBailarinPassword($id, $newPassword);
            return [
                'ok' => true,
                'password' => $plain,
                'message' => 'Contraseña restablecida. Nueva clave temporal: ' . $plain,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function changeOwnPassword(int $id, string $currentPassword, string $newPassword): array
    {
        return $this->adminService->updateBailarinOwnPassword($id, $currentPassword, $newPassword);
    }
}
