<!-- views/public/species/detail.php -->
<?php include 'views/public/partials/header.php'; ?>

<main class="species-detail container py-5">
    <div class="row">
        <!-- Breadcrumbs -->
        <div class="col-12 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/">Inicio</a></li>
                    <li class="breadcrumb-item"><a href="/species">Especies</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($species['name']); ?></li>
                </ol>
            </nav>
        </div>
        
        <!-- Imagen y Datos Básicos -->
        <div class="col-md-6 mb-4">
            <div class="species-gallery">
                <div class="main-image mb-3">
                    <img src="<?php echo getImageUrl($species['featured_image'], 'large'); ?>" 
                         alt="<?php echo htmlspecialchars($species['name']); ?>"
                         class="img-fluid rounded">
                </div>
                
                <!-- Galería de imágenes -->
                <?php if (count($images) > 1): ?>
                <div class="thumbnails d-flex flex-wrap">
                    <?php foreach ($images as $image): ?>
                    <div class="thumbnail-item">
                        <img src="<?php echo getImageUrl($image['image_path'], 'thumb'); ?>" 
                             alt="<?php echo htmlspecialchars($image['title'] ?? $species['name']); ?>"
                             class="img-thumbnail m-1" 
                             data-full="<?php echo getImageUrl($image['image_path'], 'large'); ?>">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="col-md-6">
            <h1 class="mb-1"><?php echo htmlspecialchars($species['name']); ?></h1>
            <p class="scientific-name text-muted mb-3"><em><?php echo htmlspecialchars($species['scientific_name']); ?></em></p>
            
            <!-- Rating -->
            <div class="mb-3">
                <div class="d-flex align-items-center">
                    <div class="rating me-2">
                        <?php echo getStarRating($species['average_rating'] ?? 0); ?>
                    </div>
                    <span class="text-muted">
                        <?php echo number_format($species['average_rating'] ?? 0, 1); ?>/5 
                        (<?php echo $species['review_count'] ?? 0; ?> reseñas)
                    </span>
                </div>
            </div>
            
            <!-- Conservation Status -->
            <div class="conservation-status mb-4">
                <span class="badge bg-<?php echo getConservationStatusClass($species['conservation_status']); ?>">
                    <?php echo getConservationStatusLabel($species['conservation_status']); ?>
                </span>
            </div>
            
            <!-- Characteristics -->
            <div class="species-characteristics mb-4">
                <h5>Características</h5>
                <div class="row">
                    <?php if ($species['size_range']): ?>
                    <div class="col-6 mb-2">
                        <strong>Tamaño:</strong> <?php echo htmlspecialchars($species['size_range']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($species['weight_range']): ?>
                    <div class="col-6 mb-2">
                        <strong>Peso:</strong> <?php echo htmlspecialchars($species['weight_range']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($species['lifespan']): ?>
                    <div class="col-6 mb-2">
                        <strong>Longevidad:</strong> <?php echo htmlspecialchars($species['lifespan']); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Share buttons -->
            <div class="share-buttons mb-4">
                <h5>Compartir</h5>
                <div class="d-flex">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(getCurrentUrl()); ?>" 
                       class="btn btn-sm btn-outline-primary me-2" target="_blank">
                        <i class="bi bi-facebook"></i> Facebook
                    </a>
                    <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(getCurrentUrl()); ?>&text=<?php echo urlencode($species['name']); ?>" 
                       class="btn btn-sm btn-outline-info me-2" target="_blank">
                        <i class="bi bi-twitter"></i> Twitter
                    </a>
                    <a href="whatsapp://send?text=<?php echo urlencode($species['name'] . ' - ' . getCurrentUrl()); ?>" 
                       class="btn btn-sm btn-outline-success" target="_blank">
                        <i class="bi bi-whatsapp"></i> WhatsApp
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Descripción Completa -->
        <div class="col-12 mt-4">
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs" id="speciesTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="description-tab" data-bs-toggle="tab" data-bs-target="#description" 
                                    type="button" role="tab" aria-controls="description" aria-selected="true">
                                Descripción
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="habitat-tab" data-bs-toggle="tab" data-bs-target="#habitat" 
                                    type="button" role="tab" aria-controls="habitat" aria-selected="false">
                                Hábitat
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" 
                                    type="button" role="tab" aria-controls="reviews" aria-selected="false">
                                Reseñas (<?php echo count($reviews); ?>)
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="speciesTabsContent">
                        <div class="tab-pane fade show active" id="description" role="tabpanel" aria-labelledby="description-tab">
                            <div class="species-description">
                                <?php echo $species['description']; ?>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="habitat" role="tabpanel" aria-labelledby="habitat-tab">
                            <div class="species-habitat">
                                <?php if ($species['habitat']): ?>
                                    <?php echo $species['habitat']; ?>
                                <?php else: ?>
                                    <p class="text-muted">No hay información disponible sobre el hábitat de esta especie.</p>
                                <?php endif; ?>
                                
                                <?php if ($species['distribution']): ?>
                                    <h5 class="mt-4">Distribución Geográfica</h5>
                                    <?php echo $species['distribution']; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="reviews" role="tabpanel" aria-labelledby="reviews-tab">
                            <!-- Reviews Section -->
                            <?php if (count($reviews) > 0): ?>
                                <div class="reviews-list mb-4">
                                    <?php foreach ($reviews as $review): ?>
                                        <div class="review-item mb-3 p-3 border-bottom">
                                            <div class="d-flex justify-content-between">
                                                <h5 class="mb-1"><?php echo htmlspecialchars($review['title']); ?></h5>
                                                <div class="review-rating">
                                                    <?php echo getStarRating($review['rating']); ?>
                                                </div>
                                            </div>
                                            <p class="review-content mb-1"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                            <small class="text-muted">
                                                Por <?php echo htmlspecialchars($review['username']); ?> el 
                                                <?php echo formatDate($review['created_at']); ?>
                                            </small>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No hay reseñas para esta especie todavía.</p>
                            <?php endif; ?>
                            
                            <!-- Add Review Form -->
                            <?php if ($userCanReview): ?>
                                <div class="add-review mt-4">
                                    <h5>Añadir una Reseña</h5>
                                    <form action="/review/add" method="POST" class="review-form">
                                        <input type="hidden" name="species_id" value="<?php echo $species['id']; ?>">
                                        
                                        <div class="mb-3">
                                            <label for="rating" class="form-label">Calificación</label>
                                            <div class="rating-input">
                                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                                <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" />
                                                <label for="star<?php echo $i; ?>">&#9733;</label>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="title" class="form-label">Título</label>
                                            <input type="text" class="form-control" id="title" name="title" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="comment" class="form-label">Comentario</label>
                                            <textarea class="form-control" id="comment" name="comment" rows="3" required></textarea>
                                        </div>
                                        
                                        <button type="submit" class="btn btn-primary">
                                            Enviar Reseña
                                        </button>
                                    </form>
                                </div>
                            <?php elseif (isLoggedIn()): ?>
                                <p class="text-muted">Ya has enviado una reseña para esta especie.</p>
                            <?php else: ?>
                                <p class="text-muted">
                                    <a href="/login?redirect=<?php echo urlencode(getCurrentUrl()); ?>">Inicia sesión</a> 
                                    para dejar una reseña.
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'views/public/partials/footer.php'; ?>