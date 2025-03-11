<?php
namespace App\Config;

class Database {
    // Configuración de la base de datos
    private static $config = [
        'host' => 'localhost',
        'name' => 'u848706566_aves',
        'user' => 'u848706566_admin',
        'pass' => 'Pablo1512$%#',
        'charset' => 'utf8mb4',
        'options' => [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
        ]
    ];

    // Instancia de PDO
    private static $instance = null;

    // Obtener conexión (singleton)
    public static function getInstance() {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . self::$config['host'] . ";dbname=" . self::$config['name'] . ";charset=" . self::$config['charset'];
                self::$instance = new \PDO($dsn, self::$config['user'], self::$config['pass'], self::$config['options']);
            } catch (\PDOException $e) {
                throw new \Exception("Error de conexión a la base de datos: " . $e->getMessage());
            }
        }
        return self::$instance;
    }

    // Evitar la clonación
    private function __clone() {}

    // Constructor privado para evitar instancias directas
    private function __construct() {}
}