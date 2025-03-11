<?php
// Punto de entrada para el panel de administración

// Cargar autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Iniciar sesión
session_start();

// Importar clases
use App\Utils\Router;
use App\Controllers\AdminController;

// Crear instancia del router
$router = new Router();

// Verificar autenticación y rol para todas las rutas
$router->get('.*', function() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        header('Location: /login');
        exit;
    }
});

// Dashboard
$router->get('', 'AdminController@dashboard');
$router->get('dashboard', 'AdminController@dashboard');

// Gestión de especies
$router->get('species', 'AdminController@speciesList');
$router->get('species/add', 'AdminController@speciesAdd');
$router->post('species/add', 'AdminController@speciesStore');
$router->get('species/edit/{id}', 'AdminController@speciesEdit');
$router->post('species/edit/{id}', 'AdminController@speciesUpdate');
$router->get('species/delete/{id}', 'AdminController@speciesDelete');

// Gestión de usuarios
$router->get('users', 'AdminController@usersList');
$router->get('users/add', 'AdminController@usersAdd');
$router->post('users/add', 'AdminController@usersStore');
$router->get('users/edit/{id}', 'AdminController@usersEdit');
$router->post('users/edit/{id}', 'AdminController@usersUpdate');
$router->get('users/delete/{id}', 'AdminController@usersDelete');

// Gestión de categorías
$router->get('categories', 'AdminController@categoriesList');
$router->get('categories/add', 'AdminController@categoriesAdd');
$router->post('categories/add', 'AdminController@categoriesStore');
$router->get('categories/edit/{id}', 'AdminController@categoriesEdit');
$router->post('categories/edit/{id}', 'AdminController@categoriesUpdate');
$router->get('categories/delete/{id}', 'AdminController@categoriesDelete');

// Gestión de reseñas
$router->get('reviews', 'AdminController@reviewsList');
$router->get('reviews/approve/{id}', 'AdminController@reviewsApprove');
$router->get('reviews/reject/{id}', 'AdminController@reviewsReject');
$router->get('reviews/delete/{id}', 'AdminController@reviewsDelete');

// Manejar rutas no encontradas
$router->notFound(function() {
    http_response_code(404);
    view('admin/404', [
        'title' => 'Página no encontrada - Panel de Administración'
    ]);
});

// Resolver ruta
$router->resolve();