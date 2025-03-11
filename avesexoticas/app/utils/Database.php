<?php
namespace App\Utils;

use App\Config\Database as DBConfig;

class Database {
    private $db;

    public function __construct() {
        $this->db = DBConfig::getInstance();
    }

    /**
     * Ejecutar una consulta SQL
     * 
     * @param string $sql Consulta SQL
     * @param array $params Parámetros para la consulta
     * @return \PDOStatement
     */
    public function query($sql, $params = []) {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Obtener un solo registro
     * 
     * @param string $sql Consulta SQL
     * @param array $params Parámetros para la consulta
     * @return array|false
     */
    public function fetch($sql, $params = []) {
        return $this->query($sql, $params)->fetch();
    }

    /**
     * Obtener todos los registros
     * 
     * @param string $sql Consulta SQL
     * @param array $params Parámetros para la consulta
     * @return array
     */
    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Obtener un solo valor
     * 
     * @param string $sql Consulta SQL
     * @param array $params Parámetros para la consulta
     * @return mixed
     */
    public function fetchColumn($sql, $params = []) {
        return $this->query($sql, $params)->fetchColumn();
    }

    /**
     * Insertar un registro
     * 
     * @param string $table Nombre de la tabla
     * @param array $data Datos a insertar
     * @return int|false ID insertado o false si falla
     */
    public function insert($table, $data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $this->query($sql, array_values($data));
        
        return $this->db->lastInsertId();
    }

    /**
     * Actualizar un registro
     * 
     * @param string $table Nombre de la tabla
     * @param array $data Datos a actualizar
     * @param string $where Condición WHERE
     * @param array $params Parámetros para la condición
     * @return int Número de filas afectadas
     */
    public function update($table, $data, $where, $params = []) {
        $sets = [];
        foreach ($data as $column => $value) {
            $sets[] = "{$column} = ?";
        }
        
        $sql = "UPDATE {$table} SET " . implode(', ', $sets) . " WHERE {$where}";
        $stmt = $this->query($sql, array_merge(array_values($data), $params));
        
        return $stmt->rowCount();
    }

    /**
     * Eliminar un registro
     * 
     * @param string $table Nombre de la tabla
     * @param string $where Condición WHERE
     * @param array $params Parámetros para la condición
     * @return int Número de filas afectadas
     */
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $this->query($sql, $params);
        
        return $stmt->rowCount();
    }

    /**
     * Iniciar una transacción
     */
    public function beginTransaction() {
        $this->db->beginTransaction();
    }

    /**
     * Confirmar una transacción
     */
    public function commit() {
        $this->db->commit();
    }

    /**
     * Revertir una transacción
     */
    public function rollback() {
        $this->db->rollBack();
    }
}