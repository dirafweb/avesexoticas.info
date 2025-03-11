<?php
// app/Controllers/SpeciesController.php

namespace App\Controllers;

use App\Models\Species;
use App\Models\Category;
use App\Models\Review;

class SpeciesController
{
    /**
     * Muestra listado de especies
     */
    public function index()
    {
        // Obtener parámetros de paginación
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 12;
        
        // Obtener especies destacadas
        $species = Species::getAll($page, $limit);
        $totalPages = Species::getTotalPages($limit);
        
        // Renderizar vista
        view('public/species/index', [
            'title' => 'Catálogo de Aves Exóticas',
            'description' => 'Explora nuestro catálogo completo de aves exóticas.',
            'species' => $species,
            'currentPage' => $page,
            'totalPages' => $totalPages
        ]);
    }
    
    /**
     * Muestra detalle de una especie
     */
    public function show($slug)
    {
        // Obtener especie por slug
        $species = Species::getBySlug($slug);
        
        if (!$species) {
            http_response_code(404);
            return view('public/404', [
                'title' => 'Especie no encontrada - AvesExoticas.info'
            ]);
        }
        
        // Incrementar vistas
        Species::incrementViews($species['id']);
        
        // Obtener imágenes y reseñas
        $images = Species::getImages($species['id']);
        $reviews = Review::getBySpeciesId($species['id']);
        
        // Metadata para SEO
        $seoTitle = "{$species['name']} ({$species['scientific_name']}) - AvesExoticas.info";
        $seoDescription = substr(strip_tags($species['description']), 0, 160);
        
        // Renderizar vista
        view('public/species/detail', [
            'title' => $seoTitle,
            'description' => $seoDescription,
            'species' => $species,
            'images' => $images,
            'reviews' => $reviews,
            'userCanReview' => isLoggedIn() && !Review::hasUserReviewed($species['id'], getCurrentUserId())
        ]);
    }
    
    /**
     * Muestra especies de una categoría
     */
    public function category($slug)
    {
        // Obtener categoría
        $category = Category::getBySlug($slug);
        
        if (!$category) {
            http_response_code(404);
            return view('public/404', [
                'title' => 'Categoría no encontrada - AvesExoticas.info'
            ]);
        }
        
        // Obtener especies de esta categoría
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 12;
        
        $species = Species::getByCategoryId($category['id'], $page, $limit);
        $totalPages = Species::getTotalPagesByCategory($category['id'], $limit);
        
        // Renderizar vista
        view('public/species/category', [
            'title' => "Aves {$category['name']} - AvesExoticas.info",
            'description' => "Explora nuestra colección de aves de la categoría {$category['name']}.",
            'category' => $category,
            'species' => $species,
            'currentPage' => $page,
            'totalPages' => $totalPages
        ]);
    }
    
    /**
     * Búsqueda de especies
     */
    public function search()
    {
        // Parámetros de búsqueda
        $query = $_GET['q'] ?? '';
        $category = $_GET['category'] ?? '';
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 12;
        
        // Realizar búsqueda
        $species = Species::search([
            'query' => $query,
            'category' => $category,
            'page' => $page,
            'limit' => $limit
        ]);
        
        $totalPages = Species::getTotalSearchPages([
            'query' => $query,
            'category' => $category,
            'limit' => $limit
        ]);
        
        // Obtener todas las categorías para el filtro
        $categories = Category::getAll();
        
        // Renderizar vista
        view('public/species/search', [
            'title' => "Resultados de búsqueda: {$query} - AvesExoticas.info",
            'description' => "Resultados de búsqueda para '{$query}' en nuestra base de datos de aves exóticas.",
            'species' => $species,
            'query' => $query,
            'category' => $category,
            'categories' => $categories,
            'currentPage' => $page,
            'totalPages' => $totalPages
        ]);
    }
}