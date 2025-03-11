<?php
namespace App\Utils;

class Router {
    private $routes = [];
    private $notFoundCallback;

    // Registrar rutas GET
    public function get($path, $callback) {
        $this->routes['GET'][$path] = $callback;
        return $this;
    }

    // Registrar rutas POST
    public function post($path, $callback) {
        $this->routes['POST'][$path] = $callback;
        return $this;
    }

    // Registrar rutas PUT
    public function put($path, $callback) {
        $this->routes['PUT'][$path] = $callback;
        return $this;
    }

    // Registrar rutas DELETE
    public function delete($path, $callback) {
        $this->routes['DELETE'][$path] = $callback;
        return $this;
    }

    // Manejar 404
    public function notFound($callback) {
        $this->notFoundCallback = $callback;
        return $this;
    }

    // Resolver ruta
    public function resolve() {
        // Obtener método y ruta
        $method = $_SERVER['REQUEST_METHOD'];
        $path = $_GET['route'] ?? '';
        $path = trim($path, '/');
        $path = $path ?: 'home';

        // Soporte para PUT y DELETE usando _method en formularios
        if ($method === 'POST' && isset($_POST['_method'])) {
            if ($_POST['_method'] === 'PUT' || $_POST['_method'] === 'DELETE') {
                $method = $_POST['_method'];
            }
        }

        // Buscar ruta exacta
        if (isset($this->routes[$method][$path])) {
            $callback = $this->routes[$method][$path];
            return $this->executeCallback($callback);
        }

        // Buscar rutas con parámetros
        foreach ($this->routes[$method] as $route => $callback) {
            // Convertir rutas con parámetros {id} a expresiones regulares
            $pattern = "@^" . preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[a-zA-Z0-9_-]+)', $route) . "$@";
            
            if (preg_match($pattern, $path, $matches)) {
                // Extraer parámetros
                $params = array_filter($matches, function($key) {
                    return !is_numeric($key);
                }, ARRAY_FILTER_USE_KEY);
                
                return $this->executeCallback($callback, $params);
            }
        }

        // Si no se encontró ninguna ruta
        if ($this->notFoundCallback) {
            return $this->executeCallback($this->notFoundCallback);
        }

        // Respuesta de error por defecto
        header("HTTP/1.0 404 Not Found");
        echo "Página no encontrada";
    }

    // Ejecutar callback
    private function executeCallback($callback, $params = []) {
        if (is_callable($callback)) {
            return call_user_func_array($callback, $params);
        }

        if (is_string($callback)) {
            // Formato: 'ControllerClass@method'
            $parts = explode('@', $callback);
            if (count($parts) === 2) {
                $controller = 'App\\Controllers\\' . $parts[0];
                $method = $parts[1];
                
                if (class_exists($controller) && method_exists($controller, $method)) {
                    $controllerInstance = new $controller();
                    return call_user_func_array([$controllerInstance, $method], $params);
                }
            }
        }

        throw new \Exception("Callback no válido");
    }
}