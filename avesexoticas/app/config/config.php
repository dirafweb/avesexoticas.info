<?php
// Configuración general de la aplicación
define('APP_NAME', 'AvesExoticas.info');
define('APP_URL', 'https://avesexoticas.info');
define('APP_VERSION', '1.0.0');

// Configuración de timezone
date_default_timezone_set('America/Mexico_City');

// Rutas del sistema
define('ROOT_PATH', dirname(dirname(__DIR__)));
define('APP_PATH', ROOT_PATH . '/app');
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('VIEW_PATH', APP_PATH . '/views');

// Configuración de imágenes
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('IMAGE_SIZES', [
    'thumb' => ['width' => 150, 'height' => 150],
    'medium' => ['width' => 400, 'height' => 300],
    'large' => ['width' => 800, 'height' => 600]
]);

// Mostrar errores solo en desarrollo
if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1') {
    define('DEV_MODE', true);
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    define('DEV_MODE', false);
    ini_set('display_errors', 0);
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
}

// Función para cargar una vista
function view($name, $data = []) {
    extract($data);
    include VIEW_PATH . '/' . $name . '.php';
}

// Función para redirecionar
function redirect($path = '') {
    header('Location: ' . APP_URL . '/' . $path);
    exit;
}

// Función para sanitizar entrada
function sanitize($input) {
    if (is_array($input)) {
        foreach ($input as $key => $value) {
            $input[$key] = sanitize($value);
        }
        return $input;
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}