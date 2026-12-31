<?php
declare(strict_types=1);

namespace Src\Controllers;

use PDO;
use Src\Core\Database;
use Src\Services\LoanService;

class LoanController extends Controller
{
    private LoanService $loanService;

    public function __construct(?PDO $pdo = null)
    {
        $conn = $pdo ?? Database::getInstance()->getConnection();
        parent::__construct($conn);
        $this->loanService = new LoanService($conn);
    }

    public function index(string $estado = 'all', ?int $funcionId = null): array
    {
        return $this->loanService->getLoansGroupedByBatch($estado, $funcionId);
    }

    public function byBailarin(int $bailarinId): array
    {
        return $this->loanService->getLoansByBailarin($bailarinId);
    }

    public function requestBatch(int $bailarinId, array $input): array
    {
        $funcionId = (int)($input['funcion_id'] ?? 0);
        $danzaId = !empty($input['danza_id']) ? (int)$input['danza_id'] : null;
        $vestuarioIds = isset($input['vestuario_ids']) && is_array($input['vestuario_ids'])
            ? $input['vestuario_ids']
            : [];
        $observaciones = trim((string)($input['observaciones'] ?? ''));

        if ($funcionId <= 0) {
            return ['ok' => false, 'message' => 'Debe seleccionar una función válida.'];
        }

        try {
            $result = $this->loanService->createBatchLoan(
                $bailarinId,
                $funcionId,
                $danzaId,
                $vestuarioIds,
                $observaciones
            );

            $msg = sprintf('Solicitud enviada con %d prenda(s) (Lote #%d).', $result['items_count'], $result['lote_id']);
            if (!empty($result['skipped_duplicates'])) {
                $msg .= ' Se omitieron duplicados ya solicitados: ' . implode(', ', $result['skipped_duplicates']) . '.';
            }
            if (!empty($result['out_of_stock'])) {
                $msg .= ' Sin stock: ' . implode(', ', $result['out_of_stock']) . '.';
            }

            return ['ok' => true, 'data' => $result, 'message' => $msg];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function approve(int $id): array
    {
        try {
            $ok = $this->loanService->approveLoan($id);
            if ($ok) {
                return ['ok' => true, 'message' => 'Préstamo aprobado correctamente.'];
            }
            return ['ok' => false, 'message' => 'No se pudo aprobar (stock insuficiente o estado inválido).'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function reject(int $id): array
    {
        try {
            $ok = $this->loanService->rejectLoan($id);
            if ($ok) {
                return ['ok' => true, 'message' => 'Préstamo rechazado.'];
            }
            return ['ok' => false, 'message' => 'No se pudo rechazar (el préstamo no está pendiente).'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function markReturned(int $id): array
    {
        try {
            $ok = $this->loanService->returnLoan($id);
            if ($ok) {
                return ['ok' => true, 'message' => 'Devolución registrada y stock actualizado.'];
            }
            return ['ok' => false, 'message' => 'No se pudo registrar la devolución.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function approveBatch(int $loteId): array
    {
        try {
            $result = $this->loanService->approveBatch($loteId);
            $msg = sprintf('Se aprobaron %d prenda(s) del lote #%d.', $result['approved'], $loteId);
            if ($result['skipped'] > 0) {
                $msg .= sprintf(' %d omitida(s) por falta de stock.', $result['skipped']);
            }
            return ['ok' => $result['approved'] > 0, 'data' => $result, 'message' => $msg];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function returnBatch(int $loteId): array
    {
        try {
            $result = $this->loanService->returnBatch($loteId);
            return [
                'ok' => $result['returned'] > 0,
                'data' => $result,
                'message' => sprintf('Se devolvieron %d prenda(s) del lote #%d.', $result['returned'], $loteId),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function controlSheet(int $funcionId): array
    {
        return $this->loanService->getControlSheetByFunction($funcionId);
    }

    public function stats(): array
    {
        return $this->loanService->getStats();
    }
}
