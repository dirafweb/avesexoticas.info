<?php
// api/index.php
require_once '../includes/config.php';

class API {
    private $db;
    private $cache;
    private $method;
    private $endpoint;
    private $params;
    private $apiKey;
    private $cacheTime = 1800; // 30 minutos

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->method = $_SERVER['REQUEST_METHOD'];
        $this->parseEndpoint();
        $this->initializeCache();
        $this->validateApiKey();
    }

    private function initializeCache() {
        try {
            $this->cache = new Redis();
            $this->cache->connect('127.0.0.1', 6379);
        } catch (Exception $e) {
            error_log("Redis connection failed: " . $e->getMessage());
            $this->cache = null;
        }
    }

    private function parseEndpoint() {
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $uri = explode('/', trim($uri, '/'));
        
        // Remover 'api' del inicio del path
        array_shift($uri);
        
        $this->endpoint = $uri[0] ?? '';
        $this->params = array_slice($uri, 1);
    }

    private function validateApiKey() {
        $this->apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
        
        if (empty($this->apiKey)) {
            $this->jsonResponse(['error' => 'API key is required'], 401);
        }

        // Verificar API key en la base de datos
        $stmt = $this->db->prepare("
            SELECT status, rate_limit, requests_today 
            FROM api_keys 
            WHERE api_key = ? AND status = 'active'
        ");
        $stmt->execute([$this->apiKey]);
        $keyInfo = $stmt->fetch();

        if (!$keyInfo) {
            $this->jsonResponse(['error' => 'Invalid API key'], 401);
        }

        // Verificar límite de peticiones
        if ($keyInfo['requests_today'] >= $keyInfo['rate_limit']) {
            $this->jsonResponse(['error' => 'Rate limit exceeded'], 429);
        }

        // Actualizar contador de peticiones
        $this->db->prepare("
            UPDATE api_keys 
            SET requests_today = requests_today + 1 
            WHERE api_key = ?
        ")->execute([$this->apiKey]);
    }

    public function handleRequest() {
        switch ($this->method) {
            case 'GET':
                $this->handleGet();
                break;
            case 'POST':
                $this->handlePost();
                break;
            case 'PUT':
                $this->handlePut();
                break;
            case 'DELETE':
                $this->handleDelete();
                break;
            default:
                $this->jsonResponse(['error' => 'Method not allowed'], 405);
        }
    }

    private function handleGet() {
        $cacheKey = "api:{$this->endpoint}:" . md5(serialize($this->params));
        $cached = $this->cache ? $this->cache->get($cacheKey) : false;

        if ($cached !== false) {
            $this->jsonResponse(json_decode($cached, true));
        }

        $result = null;

        switch ($this->endpoint) {
            case 'species':
                if (empty($this->params)) {
                    $result = $this->getAllSpecies();
                } else {
                    $result = $this->getSpecies($this->params[0]);
                }
                break;

            case 'taxonomy':
                $result = $this->getTaxonomy($this->params[0] ?? null);
                break;

            case 'categories':
                $result = $this->getCategories($this->params[0] ?? null);
                break;

            case 'search':
                $result = $this->search($_GET['q'] ?? '', $_GET['type'] ?? 'all');
                break;

            default:
                $this->jsonResponse(['error' => 'Invalid endpoint'], 404);
        }

        if ($this->cache) {
            $this->cache->setex($cacheKey, $this->cacheTime, json_encode($result));
        }

        $this->jsonResponse($result);
    }

    private function getAllSpecies() {
        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $limit = isset($_GET['limit']) ? min(100, max(1, intval($_GET['limit']))) : 20;
        $offset = ($page - 1) * $limit;

        $where = ["status = 'published'"];
        $params = [];

        // Filtros
        if (isset($_GET['category'])) {
            $where[] = "id IN (SELECT species_id FROM species_categories WHERE category_id = ?)";
            $params[] = $_GET['category'];
        }

        if (isset($_GET['order'])) {
            $where[] = "order_id = ?";
            $params[] = $_GET['order'];
        }

        if (isset($_GET['family'])) {
            $where[] = "family_id = ?";
            $params[] = $_GET['family'];
        }

        $whereClause = implode(" AND ", $where);

        // Total de registros
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM species WHERE $whereClause");
        $stmt->execute($params);
        $total = $stmt->fetchColumn();

        // Obtener registros
        $sql = "
            SELECT s.*, 
                   o.name as order_name, 
                   f.name as family_name,
                   g.name as genus_name,
                   GROUP_CONCAT(DISTINCT c.name) as categories,
                   COALESCE(AVG(r.rating), 0) as average_rating,
                   COUNT(DISTINCT r.id) as review_count
            FROM species s
            LEFT JOIN taxonomic_orders o ON s.order_id = o.id
            LEFT JOIN taxonomic_families f ON s.family_id = f.id
            LEFT JOIN taxonomic_genera g ON s.genus_id = g.id
            LEFT JOIN species_categories sc ON s.id = sc.species_id
            LEFT JOIN categories c ON sc.category_id = c.id
            LEFT JOIN reviews r ON s.id = r.species_id AND r.status = 'approved'
            WHERE $whereClause
            GROUP BY s.id
            ORDER BY s.name
            LIMIT ? OFFSET ?
        ";

        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $species = $stmt->fetchAll();

        return [
            'total' => $total,
            'pages' => ceil($total / $limit),
            'current_page' => $page,
            'per_page' => $limit,
            'species' => $species
        ];
    }

    private function getSpecies($identifier) {
        // Puede ser ID o slug
        $field = is_numeric($identifier) ? 'id' : 'slug';
        
        $sql = "
            SELECT s.*, 
                   o.name as order_name, 
                   o.scientific_name as order_scientific_name,
                   f.name as family_name,
                   f.scientific_name as family_scientific_name,
                   g.name as genus_name,
                   g.scientific_name as genus_scientific_name,
                   GROUP_CONCAT(DISTINCT c.name) as categories,
                   COALESCE(AVG(r.rating), 0) as average_rating,
                   COUNT(DISTINCT r.id) as review_count
            FROM species s
            LEFT JOIN taxonomic_orders o ON s.order_id = o.id
            LEFT JOIN taxonomic_families f ON s.family_id = f.id
            LEFT JOIN taxonomic_genera g ON s.genus_id = g.id
            LEFT JOIN species_categories sc ON s.id = sc.species_id
            LEFT JOIN categories c ON sc.category_id = c.id
            LEFT JOIN reviews r ON s.id = r.species_id AND r.status = 'approved'
            WHERE s.$field = ? AND s.status = 'published'
            GROUP BY s.id
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$identifier]);
        $species = $stmt->fetch();

        if (!$species) {
            $this->jsonResponse(['error' => 'Species not found'], 404);
        }

        // Obtener imágenes
        $stmt = $this->db->prepare("
            SELECT filepath, thumbnails
            FROM media
            WHERE species_id = ? AND type = 'species'
            ORDER BY created_at DESC
        ");
        $stmt->execute([$species['id']]);
        $species['images'] = $stmt->fetchAll();

        // Obtener reseñas
        $stmt = $this->db->prepare("
            SELECT rating, comment, created_at
            FROM reviews
            WHERE species_id = ? AND status = 'approved'
            ORDER BY created_at DESC
            LIMIT 10
        ");
        $stmt->execute([$species['id']]);
        $species['reviews'] = $stmt->fetchAll();

        return $species;
    }

    private function getTaxonomy($type = null) {
        $result = [];

        if ($type) {
            switch ($type) {
                case 'orders':
                    $result = $this->getTaxonomicOrders();
                    break;
                case 'families':
                    $result = $this->getTaxonomicFamilies();
                    break;
                case 'genera':
                    $result = $this->getTaxonomicGenera();
                    break;
                default:
                    $this->jsonResponse(['error' => 'Invalid taxonomy type'], 400);
            }
        } else {
            $result = [
                'orders' => $this->getTaxonomicOrders(),
                'families' => $this->getTaxonomicFamilies(),
                'genera' => $this->getTaxonomicGenera()
            ];
        }

        return $result;
    }

    private function getTaxonomicOrders() {
        $stmt = $this->db->query("
            SELECT o.*, 
                   COUNT(DISTINCT s.id) as species_count
            FROM taxonomic_orders o
            LEFT JOIN species s ON o.id = s.order_id AND s.status = 'published'
            WHERE o.status = 'active'
            GROUP BY o.id
            ORDER BY o.name
        ");
        return $stmt->fetchAll();
    }

    private function getTaxonomicFamilies() {
        $stmt = $this->db->query("
            SELECT f.*, 
                   o.name as order_name,
                   COUNT(DISTINCT s.id) as species_count
            FROM taxonomic_families f
            LEFT JOIN taxonomic_orders o ON f.order_id = o.id
            LEFT JOIN species s ON f.id = s.family_id AND s.status = 'published'
            WHERE f.status = 'active'
            GROUP BY f.id
            ORDER BY f.name
        ");
        return $stmt->fetchAll();
    }

    private function getTaxonomicGenera() {
        $stmt = $this->db->query("
            SELECT g.*, 
                   f.name as family_name,
                   COUNT(DISTINCT s.id) as species_count
            FROM taxonomic_genera g
            LEFT JOIN taxonomic_families f ON g.family_id = f.id
            LEFT JOIN species s ON g.id = s.genus_id AND s.status = 'published'
            WHERE g.status = 'active'
            GROUP BY g.id
            ORDER BY g.name
        ");
        return $stmt->fetchAll();
    }

    private function getCategories($parentId = null) {
        $sql = "
            SELECT c.*, 
                   p.name as parent_name,
                   COUNT(DISTINCT sc.species_id) as species_count
            FROM categories c
            LEFT JOIN categories p ON c.parent_id = p.id
            LEFT JOIN species_categories sc ON c.id = sc.category_id
            LEFT JOIN species s ON sc.species_id = s.id AND s.status = 'published'
            WHERE c.status = 'active'
        ";

        if ($parentId !== null) {
            $sql .= " AND c.parent_id " . ($parentId ? "= ?" : "IS NULL");
        }

        $sql .= " GROUP BY c.id ORDER BY c.name";

        $stmt = $this->db->prepare($sql);
        
        if ($parentId !== null && $parentId) {
            $stmt->execute([$parentId]);
        } else {
            $stmt->execute();
        }

        return $stmt->fetchAll();
    }

    private function search($query, $type = 'all') {
        if (strlen($query) < 2) {
            $this->jsonResponse(['error' => 'Search query too short'], 400);
        }

        $params = ["%$query%", "%$query%"];
        $results = [];

        switch ($type) {
            case 'all':
            case 'species':
                $stmt = $this->db->prepare("
                    SELECT 'species' as type, id, name, scientific_name, slug
                    FROM species
                    WHERE (name LIKE ? OR scientific_name LIKE ?) 
                    AND status = 'published'
                    LIMIT 10
                ");
                $stmt->execute($params);
                $results['species'] = $stmt->fetchAll();

                if ($type === 'species') break;

            case 'taxonomy':
                $sql = "
                    SELECT 'order' as type, id, name, scientific_name
                    FROM taxonomic_orders
                    WHERE (name LIKE ? OR scientific_name LIKE ?) 
                    AND status = 'active'
                    UNION
                    SELECT 'family' as type, id, name, scientific_name
                    FROM taxonomic_families
                    WHERE (name LIKE ? OR scientific_name LIKE ?) 
                    AND status = 'active'
                    UNION
                    SELECT 'genus' as type, id, name, scientific_name
                    FROM taxonomic_genera
                    WHERE (name LIKE ? OR scientific_name LIKE ?) 
                    AND status = 'active'
                    LIMIT 15
                ";
                $stmt = $this->db->prepare($sql);
                $stmt->execute(array_merge($params, $params, $params));
                $results['taxonomy'] = $stmt->fetchAll();
                break;

            case 'categories':
                $stmt = $this->db->prepare("
                    SELECT id, name, description, icon,
                           (SELECT name FROM categories p WHERE p.id = c.parent_id) as parent_name
                    FROM categories c
                    WHERE name LIKE ? AND status = 'active'
                    LIMIT 10
                ");
                $stmt->execute(["%$query%"]);
                $results['categories'] = $stmt->fetchAll();
                break;

            default:
                $this->jsonResponse(['error' => 'Invalid search type'], 400);
        }

        return $results;
    }

    private function handlePost() {
        // Para crear nuevos recursos (especies, categorías, etc)
        if (!$this->checkAdminApiKey()) {
            $this->jsonResponse(['error' => 'Insufficient permissions'], 403);
        }

        switch ($this->endpoint) {
            case 'species':
                $this->createSpecies();
                break;

            case 'category':
                $this->createCategory();
                break;

            default:
                $this->jsonResponse(['error' => 'Invalid endpoint for POST'], 404);
        }
    }

    private function handlePut() {
        // Para actualizar recursos existentes
        if (!$this->checkAdminApiKey()) {
            $this->jsonResponse(['error' => 'Insufficient permissions'], 403);
        }

        if (empty($this->params)) {
            $this->jsonResponse(['error' => 'Resource ID required'], 400);
        }

        $id = $this->params[0];

        switch ($this->endpoint) {
            case 'species':
                $this->updateSpecies($id);
                break;

            case 'category':
                $this->updateCategory($id);
                break;

            default:
                $this->jsonResponse(['error' => 'Invalid endpoint for PUT'], 404);
        }
    }

    private function handleDelete() {
        // Para eliminar recursos
        if (!$this->checkAdminApiKey()) {
            $this->jsonResponse(['error' => 'Insufficient permissions'], 403);
        }

        if (empty($this->params)) {
            $this->jsonResponse(['error' => 'Resource ID required'], 400);
        }

        $id = $this->params[0];

        switch ($this->endpoint) {
            case 'species':
                $this->deleteSpecies($id);
                break;

            case 'category':
                $this->deleteCategory($id);
                break;

            default:
                $this->jsonResponse(['error' => 'Invalid endpoint for DELETE'], 404);
        }
    }

    private function checkAdminApiKey() {
        $stmt = $this->db->prepare("
            SELECT admin_privileges
            FROM api_keys
            WHERE api_key = ?
        ");
        $stmt->execute([$this->apiKey]);
        $result = $stmt->fetch();

        return $result && $result['admin_privileges'] == 1;
    }

    private function createSpecies() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Validar datos requeridos
        if (!isset($data['name']) || !isset($data['scientific_name'])) {
            $this->jsonResponse(['error' => 'Missing required fields'], 400);
        }
        
        try {
            $this->db->beginTransaction();
            
            // Generar slug
            $slug = $this->generateSlug($data['name']);
            
            // Insertar especie
            $stmt = $this->db->prepare("
                INSERT INTO species (
                    name, scientific_name, slug, description, habitat, 
                    distribution, status, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['name'],
                $data['scientific_name'],
                $slug,
                $data['description'] ?? null,
                $data['habitat'] ?? null,
                $data['distribution'] ?? null,
                $data['status'] ?? 'draft',
                $data['created_by'] ?? null
            ]);
            
            $speciesId = $this->db->lastInsertId();
            
            // Asignar categorías si existen
            if (isset($data['categories']) && is_array($data['categories'])) {
                $this->assignCategories($speciesId, $data['categories']);
            }
            
            $this->db->commit();
            
            $this->jsonResponse([
                'success' => true, 
                'id' => $speciesId, 
                'message' => 'Species created successfully'
            ]);
            
        } catch (Exception $e) {
            $this->db->rollBack();
            $this->jsonResponse(['error' => 'Error creating species: ' . $e->getMessage()], 500);
        }
    }

    private function updateSpecies($id) {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Verificar que la especie existe
        $stmt = $this->db->prepare("SELECT id FROM species WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            $this->jsonResponse(['error' => 'Species not found'], 404);
        }
        
        try {
            $this->db->beginTransaction();
            
            // Construir consulta de actualización
            $updateFields = [];
            $params = [];
            
            $allowedFields = [
                'name', 'scientific_name', 'description', 'habitat', 
                'distribution', 'size_range', 'weight_range', 'lifespan', 
                'diet', 'status', 'conservation_status'
            ];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateFields[] = "$field = ?";
                    $params[] = $data[$field];
                }
            }
            
            if (!empty($updateFields)) {
                $sql = "UPDATE species SET " . implode(', ', $updateFields) . " WHERE id = ?";
                $params[] = $id;
                
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
            }
            
            // Actualizar categorías si se proporcionan
            if (isset($data['categories'])) {
                // Primero eliminar categorías existentes
                $stmt = $this->db->prepare("DELETE FROM species_categories WHERE species_id = ?");
                $stmt->execute([$id]);
                
                // Luego agregar las nuevas
                $this->assignCategories($id, $data['categories']);
            }
            
            $this->db->commit();
            
            $this->jsonResponse([
                'success' => true,
                'message' => 'Species updated successfully'
            ]);
            
        } catch (Exception $e) {
            $this->db->rollBack();
            $this->jsonResponse(['error' => 'Error updating species: ' . $e->getMessage()], 500);
        }
    }

    private function deleteSpecies($id) {
        try {
            // Verificar que la especie existe
            $stmt = $this->db->prepare("SELECT id FROM species WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                $this->jsonResponse(['error' => 'Species not found'], 404);
            }
            
            $this->db->beginTransaction();
            
            // Eliminar relaciones en especies_categorías
            $stmt = $this->db->prepare("DELETE FROM species_categories WHERE species_id = ?");
            $stmt->execute([$id]);
            
            // Eliminar reseñas
            $stmt = $this->db->prepare("DELETE FROM reviews WHERE species_id = ?");
            $stmt->execute([$id]);
            
            // Eliminar la especie
            $stmt = $this->db->prepare("DELETE FROM species WHERE id = ?");
            $stmt->execute([$id]);
            
            $this->db->commit();
            
            $this->jsonResponse([
                'success' => true,
                'message' => 'Species deleted successfully'
            ]);
            
        } catch (Exception $e) {
            $this->db->rollBack();
            $this->jsonResponse(['error' => 'Error deleting species: ' . $e->getMessage()], 500);
        }
    }

    private function createCategory() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Validar datos requeridos
        if (!isset($data['name'])) {
            $this->jsonResponse(['error' => 'Category name is required'], 400);
        }
        
        try {
            // Generar slug
            $slug = $this->generateSlug($data['name']);
            
            $stmt = $this->db->prepare("
                INSERT INTO categories (
                    name, slug, description, parent_id, icon
                ) VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['name'],
                $slug,
                $data['description'] ?? null,
                $data['parent_id'] ?? null,
                $data['icon'] ?? null
            ]);
            
            $categoryId = $this->db->lastInsertId();
            
            $this->jsonResponse([
                'success' => true,
                'id' => $categoryId,
                'message' => 'Category created successfully'
            ]);
            
        } catch (Exception $e) {
            $this->jsonResponse(['error' => 'Error creating category: ' . $e->getMessage()], 500);
        }
    }

    private function updateCategory($id) {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Verificar que la categoría existe
        $stmt = $this->db->prepare("SELECT id FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            $this->jsonResponse(['error' => 'Category not found'], 404);
        }
        
        try {
            $updateFields = [];
            $params = [];
            
            $allowedFields = ['name', 'description', 'parent_id', 'icon', 'status'];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateFields[] = "$field = ?";
                    $params[] = $data[$field];
                }
            }
            
            if (!empty($updateFields)) {
                $sql = "UPDATE categories SET " . implode(', ', $updateFields) . " WHERE id = ?";
                $params[] = $id;
                
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
            }
            
            $this->jsonResponse([
                'success' => true,
                'message' => 'Category updated successfully'
            ]);
            
        } catch (Exception $e) {
            $this->jsonResponse(['error' => 'Error updating category: ' . $e->getMessage()], 500);
        }
    }

    private function deleteCategory($id) {
        try {
            // Verificar que la categoría existe
            $stmt = $this->db->prepare("SELECT id FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                $this->jsonResponse(['error' => 'Category not found'], 404);
            }
            
            // Verificar si hay especies usando esta categoría
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM species_categories WHERE category_id = ?");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                $this->jsonResponse(['error' => 'Cannot delete category with associated species'], 400);
            }
            
            // Verificar si hay categorías hijas
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM categories WHERE parent_id = ?");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                $this->jsonResponse(['error' => 'Cannot delete category with child categories'], 400);
            }
            
            $stmt = $this->db->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            
            $this->jsonResponse([
                'success' => true,
                'message' => 'Category deleted successfully'
            ]);
            
        } catch (Exception $e) {
            $this->jsonResponse(['error' => 'Error deleting category: ' . $e->getMessage()], 500);
        }
    }

    private function generateSlug($text) {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        $text = strtolower($text);

        if (empty($text)) {
            return 'n-a';
        }

        return $text;
    }

    private function assignCategories($speciesId, $categories) {
        $stmt = $this->db->prepare("
            INSERT INTO species_categories (species_id, category_id)
            VALUES (?, ?)
        ");

        foreach ($categories as $categoryId) {
            $stmt->execute([$speciesId, $categoryId]);
        }
    }

    private function jsonResponse($data, $status = 200) {
        http_response_code($status);
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, X-API-Key');
        
        $response = [
            'success' => $status === 200,
            'data' => $data
        ];

        if ($status !== 200) {
            $response['error'] = is_array($data) && isset($data['error']) ? $data['error'] : 'Unknown error';
            unset($response['data']);
        }

        // Agregar metadatos de la API
        $response['meta'] = [
            'version' => '1.0',
            'timestamp' => date('c'),
            'endpoint' => $this->endpoint,
            'params' => $this->params
        ];

        echo json_encode($response, JSON_PRETTY_PRINT);
        exit;
    }
}

// Inicializar y ejecutar la API
$api = new API();
$api->handleRequest();