<?php
/**
 * Clase Database - Manejo de Conexión a MySQL
 *
 * Implementa el patrón Singleton para garantizar
 * una única instancia de conexión.
 */

class Database {
    private static $instance = null;
    private $connection;
    private $host;
    private $dbname;
    private $username;
    private $password;
    private $charset;

    /**
     * Constructor privado - Patrón Singleton
     */
    private function __construct() {
        $this->host = DB_HOST;
        $this->dbname = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
        $this->charset = DB_CHARSET;

        $this->connect();
    }

    /**
     * Obtener instancia única de la clase
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Establecer conexión a la base de datos
     */
    private function connect() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => false
            ];

            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            throw new RuntimeException("No se pudo conectar con la base de datos.");
        }
    }

    /**
     * Obtener la conexión PDO
     */
    public function getConnection() {
        return $this->connection;
    }

    /**
     * Ejecutar una consulta SQL
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            throw new RuntimeException("Error al ejecutar la consulta.");
        }
    }

    /**
     * Obtener una fila como array asociativo
     */
    public function fetch($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }

    /**
     * Obtener todas las filas como array
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Obtener el valor de una columna
     */
    public function fetchColumn($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchColumn();
    }

    /**
     * Insertar registro y obtener ID
     */
    public function insert($table, $data) {
        if (!$data) { throw new InvalidArgumentException('Los datos de inserción están vacíos.'); }
        foreach (array_keys($data) as $identifier) { if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier)) throw new InvalidArgumentException('Identificador SQL inválido.'); }
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) throw new InvalidArgumentException('Tabla SQL inválida.');
        $columns = implode(', ', array_map(fn($key) => '`'.$key.'`', array_keys($data)));
        $placeholders = ':' . implode(', :', array_keys($data));

        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";

        $stmt = $this->connection->prepare($sql);
        $stmt->execute($data);

        return $this->connection->lastInsertId();
    }

    /**
     * Actualizar registros
     */
    public function update($table, $data, $where, $whereParams = []) {
        $this->assertIdentifier($table);
        if (!$data) throw new InvalidArgumentException('Los datos de actualización están vacíos.');
        $set = [];
        foreach (array_keys($data) as $key) {
            $this->assertIdentifier($key);
            $set[] = '`'.$key.'` = :'.$key;
        }
        $this->assertWhere($where, $whereParams);
        if (array_intersect(array_keys($data), array_keys($whereParams))) throw new InvalidArgumentException('Separa los nombres de parámetros SET y WHERE.');
        $setClause = implode(', ', $set);

        $sql = "UPDATE `{$table}` SET {$setClause} WHERE {$where}";

        $params = array_merge($data, $whereParams);
        $stmt = $this->connection->prepare($sql);

        return $stmt->execute($params);
    }

    /**
     * Eliminar registros
     */
    public function delete($table, $where, $params = []) {
        $this->assertIdentifier($table); $this->assertWhere($where, $params);
        $sql = "DELETE FROM `{$table}` WHERE {$where}";
        $stmt = $this->connection->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Iniciar transacción
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }

    /**
     * Confirmar transacción
     */
    public function commit() {
        return $this->connection->commit();
    }

    /**
     * Revertir transacción
     */
    public function rollBack() {
        return $this->connection->rollBack();
    }

    /**
     * Verificar si existe registro
     */
    public function exists($table, $where, $params = []) {
        $this->assertIdentifier($table); $this->assertWhere($where, $params);
        $sql = "SELECT 1 FROM `{$table}` WHERE {$where} LIMIT 1";
        return (bool) $this->fetchColumn($sql, $params);
    }

    /**
     * Contar registros
     */
    public function count($table, $where = '1=1', $params = []) {
        $this->assertIdentifier($table); $this->assertWhere($where, $params, true);
        $sql = "SELECT COUNT(*) FROM `{$table}` WHERE {$where}";
        return (int) $this->fetchColumn($sql, $params);
    }


    private function assertIdentifier($identifier) {
        if (!is_string($identifier) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier)) {
            throw new InvalidArgumentException('Identificador SQL inválido.');
        }
    }

    private function assertWhere($where, $params, $allowAll = false) {
        if (!is_string($where) || trim($where) === '' || preg_match('/;|--|#|\/\*|\*\//', $where) || strpbrk($where, "\"'") !== false) {
            throw new InvalidArgumentException('Condición SQL inválida; usa marcadores y parámetros.');
        }
        $where = trim($where);
        if ($allowAll && in_array($where, ['1=1', '1 = 1'], true) && !$params) return;
        $column = '`?[a-zA-Z_][a-zA-Z0-9_]*`?';
        $value = '(?:\?|:[a-zA-Z_][a-zA-Z0-9_]*)';
        $condition = '(?:'.$column.'\s*(?:=|<>|!=|<=|>=|<|>|LIKE)\s*'.$value.'|'.$column.'\s+IS\s+(?:NOT\s+)?NULL)';
        if (!preg_match('/^'.$condition.'(?:\s+AND\s+'.$condition.')*$/i', $where)) {
            throw new InvalidArgumentException('Usa condiciones simples enlazadas por AND.');
        }
        $positional = substr_count($where, '?');
        preg_match_all('/:([a-zA-Z_][a-zA-Z0-9_]*)/', $where, $named);
        if ($positional + count($named[0]) !== count($params)) {
            throw new InvalidArgumentException('La cantidad de parámetros no coincide con la condición.');
        }
    }

    // Previene clonación del objeto
    private function __clone() {}

    // Previene deserialización del objeto
    public function __wakeup() {
        throw new Exception("No se puede deserializar Singleton");
    }
}

/**
 * Función helper para acceso rápido a la base de datos
 */
function db() {
    return Database::getInstance();
}
