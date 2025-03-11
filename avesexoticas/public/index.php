<?php
// Punto de entrada principal para el sitio público

// Cargar autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Iniciar sesión
session_start();

// Importar clases
use App\Utils\Router;
use App\Controllers\SpeciesController;
use App\Controllers\AuthController;

// Crear instancia del router
$router = new Router();

// Definir rutas
$router->get('home', function() {
    view('public/home', [
        'title' => 'AvesExoticas.info - La mayor base de datos de aves exóticas',
        'description' => 'Explora nuestra extensa colección de aves exóticas de todo el mundo.'
    ]);
});

// Rutas para especies
$router->get('species', 'SpeciesController@index');
$router->get('species/{slug}', 'SpeciesController@show');
$router->get('category/{slug}', 'SpeciesController@category');
$router->get('search', 'SpeciesController@search');

// Rutas para autenticación
$router->get('login', 'AuthController@loginForm');
$router->post('login', 'AuthController@login');
$router->get('register', 'AuthController@registerForm');
$router->post('register', 'AuthController@register');
$router->get('logout', 'AuthController@logout');

// Ruta para perfil de usuario
$router->get('profile', 'UserController@profile');
$router->post('profile', 'UserController@updateProfile');

// Rutas para reseñas
$router->post('review/add', 'ReviewController@add');

// Manejar rutas no encontradas
$router->notFound(function() {
    http_response_code(404);
    view('public/404', [
        'title' => 'Página no encontrada - AvesExoticas.info'
    ]);
});

// Resolver ruta
$router->resolve();