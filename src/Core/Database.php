<?php

declare(strict_types=1);

namespace Src\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?self $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        $host = (string) (Env::get('DB_HOST') ?? (defined('DB_HOST') ? DB_HOST : 'db'));
        $portRaw = Env::get('DB_PORT');
        if ($portRaw !== null && $portRaw !== '') {
            $port = (int) $portRaw;
        } elseif (defined('DB_PORT')) {
            $port = (int) DB_PORT;
        } else {
            $port = 3306;
        }
        if ($port <= 0) {
            $port = 3306;
        }
        $dbname = (string) (Env::get('DB_NAME') ?? (defined('DB_NAME') ? DB_NAME : 'BFC'));
        $username = (string) (Env::get('DB_USER') ?? (defined('DB_USER') ? DB_USER : 'usuario'));
        $password = (string) (Env::get('DB_PASS') ?? (defined('DB_PASS') ? DB_PASS : ''));
        $charset = (string) (Env::get('DB_CHARSET') ?? (defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4'));

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbname, $charset);

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $this->pdo = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            $detailedMessage = sprintf(
                'Error al conectar con la base de datos "%s" en "%s:%d": %s',
                $dbname,
                $host,
                $port,
                $e->getMessage()
            );
            $appEnv = (string) (Env::get('APP_ENV') ?? (defined('APP_ENV') ? APP_ENV : 'development'));
            if (strtolower($appEnv) === 'production') {
                error_log($detailedMessage);
                throw new RuntimeException('Error de conexión con la base de datos.');
            }
            throw new RuntimeException($detailedMessage, (int) $e->getCode(), $e);
        }
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    private function __clone()
    {
    }

    public function __wakeup(): void
    {
        throw new RuntimeException('No se puede deserializar la instancia singleton de Database.');
    }
}
