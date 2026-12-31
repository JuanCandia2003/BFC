<?php
declare(strict_types=1);

namespace Src\Services;

use PDO;
use Throwable;
use Src\Core\Env;

/**
 * Asistente BFC de doble nivel:
 * - Nivel 1 (Predeterminado, $0 siempre, 100% local PHP): Matching de intenciones con palabras clave,
 *   normalización en español y similar_text, conectado en vivo a MySQL.
 * - Nivel 2 (Opcional Plug & Play): Si AI_API_KEY está configurado en .env, consulta Gemini o un
 *   endpoint compatible con OpenAI vía cURL, con respaldo automático silencioso al Nivel 1.
 */
class AiAssistantService
{
    private PDO $pdo;
    private WhatsAppService $whatsApp;

    public function __construct(PDO $pdo, ?WhatsAppService $whatsApp = null)
    {
        $this->pdo = $pdo;
        $this->whatsApp = $whatsApp ?? new WhatsAppService();
    }

    /**
     * Genera una respuesta para el mensaje del visitante.
     *
     * @return array{reply:string,source:string,intent:string,actions:array<int,array<string,string>>}
     */
    public function reply(string $userMessage): array
    {
        $clean = trim($userMessage);
        if ($clean === '') {
            return [
                'reply' => 'Escribe tu pregunta sobre funciones, entradas, danzas, contrataciones o audiciones y te ayudaré enseguida.',
                'source' => 'local',
                'intent' => 'empty',
                'actions' => $this->defaultQuickActions(),
            ];
        }

        // Intentar Nivel 2 solo si el administrador configuró AI_API_KEY
        $apiKey = trim((string) Env::get('AI_API_KEY', ''));
        if ($apiKey !== '' && function_exists('curl_init')) {
            try {
                $localHint = $this->respondLocal($clean);
                $aiReply = $this->callExternalAi($clean, $apiKey);
                if ($aiReply !== null && $aiReply !== '') {
                    return [
                        'reply' => $aiReply,
                        'source' => 'ai',
                        'intent' => $localHint['intent'],
                        'actions' => $localHint['actions'],
                    ];
                }
            } catch (Throwable $e) {
                error_log('AiAssistantService fallback to local: ' . $e->getMessage());
            }
        }

        return $this->respondLocal($clean);
    }

    /**
     * Motor local Nivel 1 ($0, sin claves externas).
     *
     * @return array{reply:string,source:string,intent:string,actions:array<int,array<string,string>>}
     */
    private function respondLocal(string $message): array
    {
        $normalized = $this->normalizeSpanish($message);
        $tokens = array_values(array_filter(explode(' ', $normalized), static fn(string $t): bool => strlen($t) >= 2));

        // Verificar primero si el usuario pregunta por una danza específica en la BD
        $danzaMatch = $this->findSpecificDance($normalized);
        if ($danzaMatch !== null) {
            $region = !empty($danzaMatch['region']) ? " (región: {$danzaMatch['region']})" : '';
            $desc = !empty($danzaMatch['descripcion'])
                ? trim((string) $danzaMatch['descripcion'])
                : 'Forma parte del repertorio tradicional que interpreta el Ballet Folclórico de Cochabamba.';
            return [
                'reply' => "{$danzaMatch['nombre']}{$region}\n\n{$desc}\n\n¿Te gustaría ver nuestra próxima presentación o contratar este cuadro para tu evento?",
                'source' => 'local',
                'intent' => 'repertorio_detalle',
                'actions' => [
                    ['label' => 'Ver Trayectoria', 'type' => 'anchor', 'href' => '#trayectoria'],
                    ['label' => 'Contratar al Ballet', 'type' => 'modal', 'modal' => 'contratacion'],
                ],
            ];
        }

        $intents = [
            'contratacion' => [
                'keywords' => ['contratar', 'contratacion', 'contrato', 'evento', 'eventos', 'boda', 'bodas', 'matrimonio', 'gala', 'privado', 'privada', 'cotizar', 'cotizacion', 'fiesta', 'empresa', 'corporativo', 'show privado', 'presupuesto'],
                'weight' => 1.3,
            ],
            'audicion' => [
                'keywords' => ['audicion', 'audiciones', 'clase', 'clases', 'escuela', 'ingresar', 'unirme', 'unirse', 'ser parte', 'convocatoria', 'bailarin', 'bailarines', 'ensayo', 'ensayos', 'inscribir', 'inscripcion', 'aprender', 'formar parte'],
                'weight' => 1.3,
            ],
            'taquilla' => [
                'keywords' => ['entrada', 'entradas', 'boleto', 'boletos', 'ticket', 'tickets', 'reservar', 'reserva', 'comprar', 'compra', 'precio', 'precios', 'butaca', 'butacas', 'asiento', 'asientos', 'taquilla', 'costo', 'cuanto cuesta', 'valor', 'palco', 'platea'],
                'weight' => 1.25,
            ],
            'funciones' => [
                'keywords' => ['funcion', 'funciones', 'cartelera', 'proximo', 'proxima', 'proximas', 'cuando', 'fecha', 'fechas', 'espectaculo', 'presentacion', 'presentaciones', 'calendario', 'actuacion', 'horario'],
                'weight' => 1.15,
            ],
            'teatro' => [
                'keywords' => ['teatro', 'acha', 'jose maria', 'ubicacion', 'direccion', 'donde', 'queda', 'llegar', 'sede', 'escenario', 'mapa', 'plaza'],
                'weight' => 1.1,
            ],
            'repertorio' => [
                'keywords' => ['danza', 'danzas', 'baile', 'bailes', 'repertorio', 'ritmos', 'cultura', 'folclore', 'folklore', 'bolivia', 'regiones', 'traje', 'trajes', 'vestuario'],
                'weight' => 1.05,
            ],
            'historia' => [
                'keywords' => ['historia', 'trayectoria', 'mision', 'vision', 'quienes son', 'quienes', 'sobre', 'gira', 'giras', 'viaje', 'viajes', 'internacional', 'anos', 'nosotros'],
                'weight' => 1.0,
            ],
            'contacto' => [
                'keywords' => ['contacto', 'contactar', 'telefono', 'celular', 'whatsapp', 'correo', 'email', 'numero', 'llamar', 'escribir', 'comunicar'],
                'weight' => 1.0,
            ],
            'saludo' => [
                'keywords' => ['hola', 'buenas', 'buenos dias', 'buenas tardes', 'buenas noches', 'hey', 'saludos', 'que tal'],
                'weight' => 0.8,
            ],
            'gracias' => [
                'keywords' => ['gracias', 'muchas gracias', 'genial', 'perfecto', 'excelente', 'chau', 'adios', 'hasta luego'],
                'weight' => 0.8,
            ],
        ];

        $bestIntent = 'fallback';
        $bestScore = 0.0;

        foreach ($intents as $name => $config) {
            $score = 0.0;
            foreach ($config['keywords'] as $kw) {
                if (str_contains($normalized, $kw)) {
                    $score += (str_contains($kw, ' ') ? 2.6 : 1.8) * $config['weight'];
                    continue;
                }
                // Coincidencia difusa por token para tolerar errores tipográficos leves
                foreach ($tokens as $token) {
                    if (strlen($token) < 4 || strlen($kw) < 4 || str_contains($kw, ' ')) {
                        continue;
                    }
                    $pct = 0.0;
                    similar_text($token, $kw, $pct);
                    if ($pct >= 78.0) {
                        $score += ($pct / 100.0) * 1.15 * $config['weight'];
                    }
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIntent = $name;
            }
        }

        if ($bestScore < 1.0) {
            $bestIntent = 'fallback';
        }

        return match ($bestIntent) {
            'saludo' => [
                'reply' => '¡Hola! Soy el Asistente BFC del Ballet Folclórico de Cochabamba. Puedo ayudarte con próximas funciones, reservas en el Teatro José María Achá, repertorio de danzas, contrataciones o audiciones. ¿Qué deseas consultar?',
                'source' => 'local',
                'intent' => 'saludo',
                'actions' => $this->defaultQuickActions(),
            ],
            'funciones' => $this->buildFunctionsResponse(),
            'taquilla' => $this->buildTicketingResponse(),
            'teatro' => [
                'reply' => "Nuestras galas principales se presentan en el Teatro José María Achá (Calle España entre Heroínas y Colombia, Cochabamba).\n\nNuestra sede institucional se encuentra en Pasaje F. #123 entre Santa Cruz y Tomás Frías, Cochabamba.",
                'source' => 'local',
                'intent' => 'teatro',
                'actions' => [
                    ['label' => 'Ver Mapa de Butacas', 'type' => 'link', 'href' => 'taquilla.php'],
                    ['label' => 'Consulta Rápida', 'type' => 'modal', 'modal' => 'consulta'],
                ],
            ],
            'repertorio' => $this->buildRepertoireResponse(),
            'contratacion' => [
                'reply' => 'Llevamos la fuerza del folclore boliviano a bodas, galas institucionales, festivales y eventos corporativos con elenco completo, vestuario tradicional y puesta en escena profesional. Completa el formulario rápido para recibir una cotización directa por WhatsApp.',
                'source' => 'local',
                'intent' => 'contratacion',
                'actions' => [
                    ['label' => 'Solicitar Contratación', 'type' => 'modal', 'modal' => 'contratacion'],
                ],
            ],
            'audicion' => [
                'reply' => 'El Ballet Folclórico de Cochabamba abre periódicamente convocatorias para nuevos bailarines y estudiantes en nuestra escuela de danza. Cuéntanos tu edad y experiencia y te contactaremos vía WhatsApp con las próximas fechas de ensayo y audición.',
                'source' => 'local',
                'intent' => 'audicion',
                'actions' => [
                    ['label' => 'Postular a Audiciones', 'type' => 'modal', 'modal' => 'audicion'],
                ],
            ],
            'historia' => [
                'reply' => "El Ballet Folclórico de Cochabamba (BFC) fue fundado en 1973 a iniciativa de Mario Leyes Méndez, bajo los auspicios del Centro Pedagógico y Cultural Simón I. Patiño.\n\nEn 1984 obtuvo la Medalla de Oro en Dijon (Francia) como primer país latinoamericano entre más de 40 naciones, y es miembro oficial de CIOFF (UNESCO). Hoy está dirigido por Karla Rocha, Violeta Costas y Susana Rocha.",
                'source' => 'local',
                'intent' => 'historia',
                'actions' => [
                    ['label' => 'Leer Historia', 'type' => 'anchor', 'href' => '#historia'],
                    ['label' => 'Premios y Giras', 'type' => 'anchor', 'href' => '#trayectoria'],
                ],
            ],
            'contacto' => [
                'reply' => "Puedes comunicarte con el Ballet Folclórico de Cochabamba por:\n\n• Teléfonos: 4798184 – 4286641\n• Celulares: 72258777 – 70756634\n• WhatsApp: +{$this->whatsApp->getOfficialNumber()}\n• Emails: bfc_bolivia@yahoo.es · violetacj@gmail.com\n• Dirección: Pasaje F. #123 entre Santa Cruz y Tomás Frías, Cochabamba",
                'source' => 'local',
                'intent' => 'contacto',
                'actions' => [
                    ['label' => 'Escribir por WhatsApp', 'type' => 'modal', 'modal' => 'consulta'],
                ],
            ],
            'gracias' => [
                'reply' => '¡Con mucho gusto! Cuando necesites información sobre el Ballet Folclórico de Cochabamba, aquí estaré. ¡Te esperamos en el teatro!',
                'source' => 'local',
                'intent' => 'gracias',
                'actions' => [
                    ['label' => 'Ir a Taquilla', 'type' => 'link', 'href' => 'taquilla.php'],
                ],
            ],
            default => [
                'reply' => 'No estoy seguro de haber entendido tu consulta. Puedo informarte sobre próximas funciones, reservas de entradas, precios, el Teatro Achá, nuestro repertorio boliviano, contrataciones o audiciones.',
                'source' => 'local',
                'intent' => 'fallback',
                'actions' => $this->defaultQuickActions(),
            ],
        };
    }

    /**
     * @return array{reply:string,source:string,intent:string,actions:array<int,array<string,string>>}
     */
    private function buildFunctionsResponse(): array
    {
        $funciones = $this->fetchUpcomingFunctions(4);
        if (empty($funciones)) {
            return [
                'reply' => 'Actualmente estamos preparando nuestra próxima cartelera oficial. Escríbenos por WhatsApp para enterarte antes que nadie de las nuevas fechas y lanzamientos.',
                'source' => 'local',
                'intent' => 'funciones',
                'actions' => [
                    ['label' => 'Consulta Rápida', 'type' => 'modal', 'modal' => 'consulta'],
                ],
            ];
        }

        $lines = ['Estas son nuestras próximas funciones confirmadas:'];
        foreach ($funciones as $f) {
            $fecha = $this->formatDateEs((string) $f['fecha']);
            $lugar = !empty($f['lugar']) ? " · {$f['lugar']}" : '';
            $taquillaTag = ((int) ($f['taquilla_activa'] ?? 0) === 1) ? ' [Taquilla abierta]' : '';
            $lines[] = "• {$f['nombre']} — {$fecha}{$lugar}{$taquillaTag}";
        }

        return [
            'reply' => implode("\n", $lines),
            'source' => 'local',
            'intent' => 'funciones',
            'actions' => [
                ['label' => 'Reservar Entradas', 'type' => 'link', 'href' => 'taquilla.php'],
                ['label' => 'Ver Cartelera', 'type' => 'anchor', 'href' => '#cartelera'],
            ],
        ];
    }

    /**
     * @return array{reply:string,source:string,intent:string,actions:array<int,array<string,string>>}
     */
    private function buildTicketingResponse(): array
    {
        $funciones = $this->fetchTicketingFunctions();
        if (empty($funciones)) {
            return [
                'reply' => 'La reserva en línea se habilita próximamente para nuestra siguiente gala. Puedes ir a la sección de taquilla o escribirnos por WhatsApp para consultar disponibilidad.',
                'source' => 'local',
                'intent' => 'taquilla',
                'actions' => [
                    ['label' => 'Ir a Taquilla', 'type' => 'link', 'href' => 'taquilla.php'],
                    ['label' => 'Consultar por WhatsApp', 'type' => 'modal', 'modal' => 'consulta'],
                ],
            ];
        }

        $first = $funciones[0];
        $lines = [
            "Puedes elegir tus butacas en línea en nuestra Taquilla oficial:",
            "• {$first['nombre']} (" . $this->formatDateEs((string) $first['fecha']) . ")",
        ];

        $precios = $this->fetchSectorPrices((int) $first['id']);
        if (!empty($precios)) {
            $lines[] = "\nPrecios por sector:";
            foreach ($precios as $p) {
                $lines[] = "• {$p['nombre']}: Bs. " . number_format((float) $p['precio'], 2, '.', ',');
            }
        }
        $lines[] = "\nAl confirmar tu reserva recibirás un código único y el enlace para validarla por WhatsApp.";

        return [
            'reply' => implode("\n", $lines),
            'source' => 'local',
            'intent' => 'taquilla',
            'actions' => [
                ['label' => 'Elegir Butacas', 'type' => 'link', 'href' => 'taquilla.php?funcion=' . (int) $first['id']],
                ['label' => 'Consulta por WhatsApp', 'type' => 'modal', 'modal' => 'consulta'],
            ],
        ];
    }

    /**
     * @return array{reply:string,source:string,intent:string,actions:array<int,array<string,string>>}
     */
    private function buildRepertoireResponse(): array
    {
        $danzas = $this->fetchDances();
        if (empty($danzas)) {
            return [
                'reply' => 'Nuestro repertorio abarca danzas representativas del altiplano, los valles y el oriente boliviano, como Tinku, Pujllay, Caporales y Cueca Cochabambina.',
                'source' => 'local',
                'intent' => 'repertorio',
                'actions' => [
                    ['label' => 'Ver Trayectoria', 'type' => 'anchor', 'href' => '#trayectoria'],
                ],
            ];
        }

        $lines = ['Nuestro repertorio actual incluye:'];
        foreach ($danzas as $d) {
            $region = !empty($d['region']) ? " ({$d['region']})" : '';
            $lines[] = "• {$d['nombre']}{$region}";
        }
        $lines[] = "\nPregúntame por cualquiera de estas danzas para conocer su historia y región.";

        return [
            'reply' => implode("\n", $lines),
            'source' => 'local',
            'intent' => 'repertorio',
            'actions' => [
                ['label' => 'Ver Trayectoria', 'type' => 'anchor', 'href' => '#trayectoria'],
                ['label' => 'Contratar al Ballet', 'type' => 'modal', 'modal' => 'contratacion'],
            ],
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function defaultQuickActions(): array
    {
        return [
            ['label' => 'Próximas funciones', 'type' => 'prompt', 'prompt' => '¿Cuándo es la próxima función?'],
            ['label' => 'Reservar entradas', 'type' => 'link', 'href' => 'taquilla.php'],
            ['label' => 'Contratar al ballet', 'type' => 'modal', 'modal' => 'contratacion'],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findSpecificDance(string $normalizedMessage): ?array
    {
        $danzas = $this->fetchDances();
        foreach ($danzas as $d) {
            $nameNorm = $this->normalizeSpanish((string) $d['nombre']);
            if ($nameNorm === '') {
                continue;
            }
            if (str_contains($normalizedMessage, $nameNorm)) {
                return $d;
            }
            // Permitir coincidencia con la primera palabra distintiva (ej. "cueca", "tinku", "pujllay")
            $firstWord = explode(' ', $nameNorm)[0] ?? '';
            if (strlen($firstWord) >= 5 && $firstWord !== 'cueca' && str_contains($normalizedMessage, $firstWord)) {
                return $d;
            }
        }
        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchUpcomingFunctions(int $limit = 4): array
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT id, nombre, fecha, lugar, taquilla_activa
                 FROM funciones
                 WHERE activo = 1 AND fecha >= DATE_SUB(NOW(), INTERVAL 1 DAY)
                 ORDER BY fecha ASC
                 LIMIT :lim"
            );
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchTicketingFunctions(): array
    {
        try {
            $stmt = $this->pdo->query(
                "SELECT id, nombre, fecha, lugar
                 FROM funciones
                 WHERE activo = 1 AND taquilla_activa = 1
                 ORDER BY fecha ASC
                 LIMIT 3"
            );
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchSectorPrices(int $funcionId): array
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT s.nombre, p.precio
                 FROM funcion_precios_sector p
                 INNER JOIN escenario_sectores s ON s.id = p.sector_id
                 WHERE p.funcion_id = :fid
                 ORDER BY s.orden ASC, p.precio DESC"
            );
            $stmt->execute([':fid' => $funcionId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchDances(): array
    {
        try {
            $stmt = $this->pdo->query(
                "SELECT id, nombre, region, descripcion
                 FROM danzas
                 WHERE activo = 1
                 ORDER BY nombre ASC
                 LIMIT 30"
            );
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Nivel 2 opcional: consulta Gemini o un endpoint compatible con OpenAI usando AI_API_KEY.
     */
    private function callExternalAi(string $userMessage, string $apiKey): ?string
    {
        $provider = strtolower(trim((string) Env::get('AI_PROVIDER', 'gemini')));
        $systemPrompt = $this->buildLiveSystemPrompt();

        if ($provider === 'openai') {
            $endpoint = trim((string) Env::get('AI_ENDPOINT', 'https://api.openai.com/v1/chat/completions'));
            $model = trim((string) Env::get('AI_MODEL', 'gpt-4o-mini'));
            $payload = [
                'model' => $model,
                'temperature' => 0.4,
                'max_tokens' => 280,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userMessage],
                ],
            ];
            $headers = [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ];
            $response = $this->httpPostJson($endpoint, $payload, $headers);
            if ($response === null) {
                return null;
            }
            $text = $response['choices'][0]['message']['content'] ?? null;
            return is_string($text) ? trim($text) : null;
        }

        // Default: Google Gemini free tier
        $model = trim((string) Env::get('AI_MODEL', 'gemini-2.0-flash'));
        $endpoint = trim((string) Env::get(
            'AI_ENDPOINT',
            'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey)
        ));
        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $userMessage]]],
            ],
            'generationConfig' => [
                'temperature' => 0.4,
                'maxOutputTokens' => 280,
            ],
        ];
        $response = $this->httpPostJson($endpoint, $payload, ['Content-Type: application/json']);
        if ($response === null) {
            return null;
        }
        $text = $response['candidates'][0]['content']['parts'][0]['text'] ?? null;
        return is_string($text) ? trim($text) : null;
    }

    private function buildLiveSystemPrompt(): string
    {
        $funciones = $this->fetchUpcomingFunctions(4);
        $danzas = $this->fetchDances();

        $funcText = empty($funciones)
            ? 'No hay funciones cargadas actualmente.'
            : implode('; ', array_map(
                fn(array $f): string => "{$f['nombre']} ({$f['fecha']}, {$f['lugar']})",
                $funciones
            ));

        $danzaText = empty($danzas)
            ? 'Tinku, Pujllay, Caporales, Cueca Cochabambina'
            : implode(', ', array_column($danzas, 'nombre'));

        return "Eres el Asistente BFC, el asistente oficial del Ballet Folclórico de Cochabamba (Bolivia). "
            . "Responde siempre en español claro, cordial y conciso (máximo 3 párrafos cortos). "
            . "No inventes fechas ni precios fuera de los datos reales. "
            . "Datos actuales: "
            . "Próximas funciones: {$funcText}. "
            . "Repertorio: {$danzaText}. "
            . "Historia: Fundado en 1973 por Mario Leyes Méndez (Centro Simón I. Patiño). Directoras actuales: Karla Rocha, Violeta Costas y Susana Rocha. Medalla de Oro en Dijon, Francia (1984). Miembro oficial CIOFF/UNESCO (Bolivia desde 1997, grupo desde 2017). "
            . "Teatro principal: Teatro José María Achá (Cochabamba). "
            . "Sede: Pasaje F. #123 entre Santa Cruz y Tomás Frías, Cochabamba. "
            . "Teléfonos: 4798184 – 4286641. Celulares: 72258777 – 70756634. WhatsApp oficial: +{$this->whatsApp->getOfficialNumber()}. "
            . "Emails: bfc_bolivia@yahoo.es, violetacj@gmail.com. "
            . "Para entradas dirige al usuario a taquilla.php. Para contrataciones o audiciones invita a usar los formularios de WhatsApp del sitio.";
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<int, string> $headers
     * @return array<string, mixed>|null
     */
    private function httpPostJson(string $url, array $payload, array $headers): ?array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($raw) || $status < 200 || $status >= 300) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function normalizeSpanish(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $map = [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n',
        ];
        $text = strtr($text, $map);
        $text = preg_replace('/[^a-z0-9\s]/', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;
        return trim($text);
    }

    private function formatDateEs(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $meses = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
            9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ];
        $dia = (int) date('j', $ts);
        $mes = $meses[(int) date('n', $ts)] ?? date('M', $ts);
        $anio = date('Y', $ts);
        $hora = date('H:i', $ts);
        return "{$dia} de {$mes} de {$anio}, {$hora}";
    }
}
