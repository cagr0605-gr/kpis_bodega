<?php
/**
 * Conexión a la base de datos "pruebas"
 * 
 * Configuración por defecto de XAMPP:
 * - Host: localhost
 * - Usuario: root
 * - Contraseña: (vacía)
 * - Base de datos: pruebas
 * - Puerto: 3306
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pruebas');
define('DB_PORT', 3306);
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $PDOconnection = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die("Error de conexión a la base de datos 'pruebas': " . $e->getMessage());
}

/**
 * Clase simple para compatibilidad con consultas estilo $ObjConn->QueryAll()
 * Utiliza la misma conexión PDO.
 */
class DBConnection {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Ejecuta una consulta SQL y retorna todos los resultados como objetos.
     */
    public function QueryAll(string $sql): array {
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * Ejecuta una consulta SQL y retorna un solo resultado como objeto.
     */
    public function QueryOne(string $sql): ?object {
        $stmt = $this->pdo->query($sql);
        $result = $stmt->fetch(PDO::FETCH_OBJ);
        return $result ?: null;
    }

    /**
     * Ejecuta una consulta SQL (INSERT, UPDATE, DELETE).
     */
    public function Execute(string $sql): int {
        return $this->pdo->exec($sql);
    }
}

$ObjConn = new DBConnection($PDOconnection);
