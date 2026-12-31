<?php
declare(strict_types=1);

namespace Src\Services;

use PDO;
use InvalidArgumentException;
use Src\Core\Env;

/**
 * Servicio de integración con WhatsApp y registro de leads en consultas_whatsapp.
 */
class WhatsAppService
{
    private const DEFAULT_NUMBER = '59172706455';
    private const ALLOWED_TYPES = ['contratacion', 'audicion', 'consulta', 'taquilla'];

    /**
     * Devuelve el número oficial de WhatsApp (solo dígitos, con código de país).
     */
    public function getOfficialNumber(): string
    {
        $raw = (string) Env::get('WHATSAPP_NUMBER', self::DEFAULT_NUMBER);
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        return $digits !== '' ? $digits : self::DEFAULT_NUMBER;
    }

    /**
     * Construye el enlace oficial de WhatsApp API.
     */
    public function buildWhatsAppUrl(string $message, ?string $phone = null): string
    {
        $target = $phone !== null ? (preg_replace('/\D+/', '', $phone) ?? '') : $this->getOfficialNumber();
        if ($target === '') {
            $target = $this->getOfficialNumber();
        }
        return 'https://api.whatsapp.com/send?phone=' . $target . '&text=' . rawurlencode($message);
    }

    /**
     * Redacta el mensaje profesional para WhatsApp según el tipo de consulta.
     *
     * @param array<string, mixed> $data
     */
    public function formatLeadMessage(string $tipo, string $nombre, array $data = []): string
    {
        $nombre = trim($nombre);
        $telefono = trim((string) ($data['telefono'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $detalle = trim((string) ($data['detalle'] ?? ''));

        $lines = [];
        switch ($tipo) {
            case 'contratacion':
                $lines[] = "Hola, Ballet Folclórico de Cochabamba. Deseo solicitar información para *contratar al ballet*.";
                $lines[] = "";
                $lines[] = "• *Nombre / Institución:* {$nombre}";
                if (!empty($data['tipo_evento'])) {
                    $lines[] = "• *Tipo de evento:* " . trim((string) $data['tipo_evento']);
                }
                if (!empty($data['fecha_evento'])) {
                    $lines[] = "• *Fecha tentativa:* " . trim((string) $data['fecha_evento']);
                }
                if (!empty($data['lugar'])) {
                    $lines[] = "• *Lugar / Ciudad:* " . trim((string) $data['lugar']);
                }
                if (!empty($data['invitados'])) {
                    $lines[] = "• *Público aproximado:* " . trim((string) $data['invitados']);
                }
                break;

            case 'audicion':
                $lines[] = "Hola, Ballet Folclórico de Cochabamba. Me interesa postular a *audiciones / escuela de danza*.";
                $lines[] = "";
                $lines[] = "• *Nombre:* {$nombre}";
                if (!empty($data['edad'])) {
                    $lines[] = "• *Edad:* " . trim((string) $data['edad']);
                }
                if (!empty($data['experiencia'])) {
                    $lines[] = "• *Experiencia previa:* " . trim((string) $data['experiencia']);
                }
                if (!empty($data['interes'])) {
                    $lines[] = "• *Modalidad:* " . trim((string) $data['interes']);
                }
                break;

            case 'taquilla':
                $lines[] = "Hola, Ballet Folclórico de Cochabamba. Quisiera consultar sobre *entradas y taquilla*.";
                $lines[] = "";
                $lines[] = "• *Nombre:* {$nombre}";
                if (!empty($data['codigo_reserva'])) {
                    $lines[] = "• *Código de reserva:* " . trim((string) $data['codigo_reserva']);
                }
                break;

            case 'consulta':
            default:
                $lines[] = "Hola, Ballet Folclórico de Cochabamba. Tengo una *consulta rápida* desde el portal web.";
                $lines[] = "";
                $lines[] = "• *Nombre:* {$nombre}";
                if (!empty($data['asunto'])) {
                    $lines[] = "• *Asunto:* " . trim((string) $data['asunto']);
                }
                break;
        }

        if ($telefono !== '') {
            $lines[] = "• *Teléfono:* {$telefono}";
        }
        if ($email !== '') {
            $lines[] = "• *Email:* {$email}";
        }
        if ($detalle !== '') {
            $lines[] = "• *Detalle:* {$detalle}";
        }

        return implode("\n", $lines);
    }

    /**
     * Valida y registra una consulta en la tabla consultas_whatsapp y devuelve la URL de WhatsApp.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function createLead(PDO $pdo, array $input): array
    {
        $tipo = strtolower(trim((string) ($input['tipo'] ?? 'consulta')));
        if (!in_array($tipo, self::ALLOWED_TYPES, true)) {
            throw new InvalidArgumentException('Tipo de consulta no válido.');
        }

        $nombre = trim((string) ($input['nombre'] ?? ''));
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
            throw new InvalidArgumentException('Por favor ingresa tu nombre (entre 2 y 120 caracteres).');
        }

        $telefono = trim((string) ($input['telefono'] ?? ''));
        if ($telefono !== '' && mb_strlen($telefono) > 30) {
            throw new InvalidArgumentException('El número de teléfono es demasiado largo.');
        }

        $email = trim((string) ($input['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('El correo electrónico no tiene un formato válido.');
        }
        if (mb_strlen($email) > 120) {
            throw new InvalidArgumentException('El correo electrónico es demasiado largo.');
        }

        $detalleLibre = trim((string) ($input['detalle'] ?? ''));
        if (mb_strlen($detalleLibre) > 1500) {
            $detalleLibre = mb_substr($detalleLibre, 0, 1500);
        }

        // Construir detalle consolidado para el panel administrativo
        $extraParts = [];
        $extraFields = [
            'tipo_evento' => 'Tipo de evento',
            'fecha_evento' => 'Fecha',
            'lugar' => 'Lugar',
            'invitados' => 'Público aprox.',
            'edad' => 'Edad',
            'experiencia' => 'Experiencia',
            'interes' => 'Modalidad',
            'asunto' => 'Asunto',
            'codigo_reserva' => 'Código reserva',
        ];
        foreach ($extraFields as $key => $label) {
            $val = trim((string) ($input[$key] ?? ''));
            if ($val !== '') {
                $val = mb_substr($val, 0, 160);
                $extraParts[] = "{$label}: {$val}";
            }
        }
        if ($detalleLibre !== '') {
            $extraParts[] = $detalleLibre;
        }
        $detalleGuardado = implode(' | ', $extraParts);

        $mensaje = $this->formatLeadMessage($tipo, $nombre, $input);
        $whatsappUrl = $this->buildWhatsAppUrl($mensaje);

        $stmt = $pdo->prepare(
            "INSERT INTO consultas_whatsapp (tipo, nombre, telefono, email, detalle, mensaje_generado, estado)
             VALUES (:tipo, :nombre, :telefono, :email, :detalle, :mensaje_generado, 'nueva')"
        );
        $stmt->execute([
            ':tipo' => $tipo,
            ':nombre' => $nombre,
            ':telefono' => $telefono !== '' ? $telefono : null,
            ':email' => $email !== '' ? $email : null,
            ':detalle' => $detalleGuardado !== '' ? $detalleGuardado : null,
            ':mensaje_generado' => $mensaje,
        ]);

        return [
            'id' => (int) $pdo->lastInsertId(),
            'tipo' => $tipo,
            'numero' => $this->getOfficialNumber(),
            'mensaje' => $mensaje,
            'whatsapp_url' => $whatsappUrl,
        ];
    }
}
