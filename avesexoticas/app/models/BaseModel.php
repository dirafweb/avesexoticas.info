<?php
namespace App\Models;

use App\Utils\Database;

abstract class BaseModel {
    protected $db;
    protected $table;
    protected $primaryKey = 'id';
    protected $fillable = [];

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Encontrar registro por ID
     * 
     * @param int $id ID del registro
     * @return array|false
     */
    public function find($id) {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?",
            [$id]
        );
    }

    /**
     * Obtener todos los registros
     * 
     * @param string $orderBy Campo para ordenar
     * @param string $order Dirección del orden (ASC, DESC)
     * @return array
     */
    public function all($orderBy = null, $order = 'ASC') {
        $sql = "SELECT * FROM {$this->table}";
        
        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy} {$order}";
        }
        
        return $this->db->fetchAll($sql);
    }

    /**
     * Crear un nuevo registro
     * 
     * @param array $data Datos a insertar
     * @return int|false ID insertado o false si falla
     */
    public function create($data) {
        // Filtrar solo campos permitidos
        $filteredData = array_intersect_key($data, array_flip($this->fillable));
        return $this->db->insert($this->table, $filteredData);
    }

    /**
     * Actualizar un registro
     * 
     * @param int $id ID del registro
     * @param array $data Datos a actualizar
     * @return int Número de filas afectadas
     */
    public function update($id, $data) {
        // Filtrar solo campos permitidos
        $filteredData = array_intersect_key($data, array_flip($this->fillable));
        return $this->db->update(
            $this->table,
            $filteredData,
            "{$this->primaryKey} = ?",
            [$id]
        );
    }

    /**
     * Eliminar un registro
     * 
     * @param int $id ID del registro
     * @return int Número de filas afectadas
     */
    public function delete($id) {
        return $this->db->delete(
            $this->table,
            "{$this->primaryKey} = ?",
            [$id]
        );
    }

    /**
     * Buscar registros por condición
     * 
     * @param string $column Nombre de la columna
     * @param mixed $value Valor a buscar
     * @return array
     */
    public function where($column, $value) {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE {$column} = ?",
            [$value]
        );
    }

    /**
     * Contar registros
     * 
     * @param string $condition Condición opcional
     * @param array $params Parámetros para la condición
     * @return int
     */
    public function count($condition = '', $params = []) {
        $sql = "SELECT COUNT(*) FROM {$this->table}";
        
        if ($condition) {
            $sql .= " WHERE {$condition}";
        }
        
        return $this->db->fetchColumn($sql, $params);
    }

    /**
     * Paginación de registros
     * 
     * @param int $page Número de página
     * @param int $perPage Registros por página
     * @param string $orderBy Campo para ordenar
     * @param string $order Dirección del orden (ASC, DESC)
     * @return array
     */
    public function paginate($page = 1, $perPage = 10, $orderBy = null, $order = 'ASC') {
        $offset = ($page - 1) * $perPage;
        
        $sql = "SELECT * FROM {$this->table}";
        
        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy} {$order}";
        }
        
        $sql .= " LIMIT {$perPage} OFFSET {$offset}";
        
        $items = $this->db->fetchAll($sql);
        $total = $this->count();
        
        return [
            'items' => $items,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => ceil($total / $perPage)
        ];
    }
}