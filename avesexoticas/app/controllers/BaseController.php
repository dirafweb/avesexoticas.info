<?php
namespace App\Controllers;

class BaseController {
    /**
     * Renderizar una vista
     * 
     * @param string $view Nombre de la vista
     * @param array $data Datos para la vista
     * @return void
     */
    protected function render($view, $data = []) {
        // Definir valores por defecto para SEO
        $data['title'] = $data['title'] ?? APP_NAME;
        $data['description'] = $data['description'] ?? 'Base de datos de aves exóticas';
        
        // Extraer variables para la vista
        extract($data);
        
        // Incluir la vista
        include VIEW_PATH . '/' . $view . '.php';
    }

    /**
     * Responder con JSON
     * 
     * @param mixed $data Datos a convertir a JSON
     * @param int $statusCode Código HTTP
     * @return void
     */
    protected function json($data, $statusCode = 200) {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        echo json_encode($data);
        exit;
    }

    /**
     * Redireccionar a una URL
     * 
     * @param string $url URL a redireccionar
     * @return void
     */
    protected function redirect($url) {
        header('Location: ' . $url);
        exit;
    }

    /**
     * Obtener datos de formulario
     * 
     * @param array $fields Campos a obtener
     * @return array
     */
    protected function getFormData($fields = []) {
        $data = [];
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $data[$field] = sanitize($_POST[$field]);
            }
        }
        
        return $data;
    }

    /**
     * Validar que los campos requeridos estén presentes
     * 
     * @param array $data Datos a validar
     * @param array $required Campos requeridos
     * @return bool
     */
    protected function validateRequired($data, $required) {
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * Verificar si la solicitud es por AJAX
     * 
     * @return bool
     */
    protected function isAjax() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Verificar si el usuario está autenticado
     * 
     * @return bool
     */
    protected function isAuthenticated() {
        return isset($_SESSION['user_id']);
    }

    /**
     * Requerir autenticación
     * 
     * @param string $redirect URL a redireccionar si no está autenticado
     * @return void
     */
    protected function requireAuth($redirect = '/login') {
        if (!$this->isAuthenticated()) {
            $this->redirect($redirect);
        }
    }

    /**
     * Verificar si el usuario tiene el rol especificado
     * 
     * @param string|array $roles Rol o roles permitidos
     * @return bool
     */
    protected function hasRole($roles) {
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        if (!is_array($roles)) {
            $roles = [$roles];
        }
        
        return in_array($_SESSION['user_role'], $roles);
    }

    /**
     * Requerir un rol específico
     * 
     * @param string|array $roles Rol o roles permitidos
     * @param string $redirect URL a redireccionar si no tiene el rol
     * @return void
     */
    protected function requireRole($roles, $redirect = '/login') {
        $this->requireAuth($redirect);
        
        if (!$this->hasRole($roles)) {
            $this->redirect($redirect);
        }
    }
}