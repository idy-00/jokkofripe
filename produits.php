<?php
// Inclure le header
require_once 'templates/header.php'; 

// --- Configuration de la Pagination ---
$per_page = 12; // Articles par page
$current_page = max(1, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT));
$offset = ($current_page - 1) * $per_page;

// --- Récupération des Filtres ---
$search_term = trim(filter_input(INPUT_GET, 'q', FILTER_SANITIZE_STRING) ?? '');
$category_filter = filter_input(INPUT_GET, 'category', FILTER_SANITIZE_STRING) ?? '';
$min_price = filter_input(INPUT_GET, 'min_price', FILTER_VALIDATE_INT);
$max_price = filter_input(INPUT_GET, 'max_price', FILTER_VALIDATE_INT);

// --- Construction de la Requête SQL Dynamique ---
// CORRECTION CLÉ : Changement de 'active' à 'available'
$where_clauses = ["p.status = 'available'"]; 
$params = [];

if (!empty($search_term)) {
    $where_clauses[] = "(p.title LIKE :search_term OR p.description LIKE :search_term)";
    $params['search_term'] = '%' . $search_term . '%';
}

if (!empty($category_filter)) {
// CORRECTION : Le filtre utilise maintenant la colonne category_slug (dénormalisée)
$where_clauses[] = "p.category_slug = :category_filter_slug";
$params['category_filter_slug'] = $category_filter;
}

if ($min_price !== false && $min_price !== null && $min_price >= 0) {
    $where_clauses[] = "p.price >= :min_price";
    $params['min_price'] = $min_price;
}

if ($max_price !== false && $max_price !== null && $max_price > 0) {
    $where_clauses[] = "p.price <= :max_price";
    $params['max_price'] = $max_price;
}

// Ligne ~45: La variable $where_sql est définie ici.
$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";

// --- CORRECTION CLÉ 1 : Initialisation de $count_stmt (Ligne ~46) ---
// Ceci est essentiel pour éviter "Undefined variable" ou "execute() on null" en cas d'erreur de préparation.
$count_stmt = null; 

// Préparation de la requête de comptage
// Ligne ~47: $count_sql est la chaîne SQL.
$count_sql = "SELECT COUNT(*) FROM products p " . $where_sql;

// Le prepare() doit être fait ici, HORS du bloc try/catch qui gère l'exécution
// Ligne ~48: Définition de l'objet PDOStatement (ou null si prepare échoue)
$count_stmt = $pdo->prepare($count_sql);

// 1. Requête de COMPTE (pour la pagination)
try {
// Ligne ~55 (Anciennement 55 dans votre trace d'erreur)
$count_stmt->execute($params); 
$total_products = $count_stmt->fetchColumn();
$total_pages = ceil($total_products / $per_page);
} catch (PDOException $e) {
// ... (suite du bloc catch)
    error_log("Erreur de comptage des produits: " . $e->getMessage());
    $total_products = 0;
    $total_pages = 0;
}


// 2. Requête des PRODUITS à afficher
$products = [];
if ($total_products > 0) {
    try {
        $sql = "
            SELECT  
                p.id, 
                p.title, 
                p.price, 
                p.views, 
                p.created_at,
                p.seller_username AS seller_name,  /* Dénormalisé */
                p.category_name,                  /* Dénormalisé */
                p.image_url AS main_image  /* Dénormalisé */
            FROM products p
            " . $where_sql . "
            ORDER BY p.created_at DESC
            LIMIT :per_page OFFSET :offset
        ";
        
        $stmt = $pdo->prepare($sql);

        // Lier la pagination (reste inchangé)
        $stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        // Liaison des autres paramètres (filtres)
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }

        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log("Erreur de récupération des produits: " . $e->getMessage());
        $products = [];
        $error_message = "Désolé, une erreur est survenue lors du chargement des articles. (Détail: " . $e->getMessage() . ")"; 
    }
}

// Liste complète des catégories pour le formulaire de filtre
// Note : Si vous passez à category_id, cette liste devra être récupérée de la table 'categories'
// Ligne ~104: Liste complète des catégories pour le formulaire de filtre
$all_categories = [
    't-shirts-polos' => 'T-Shirts & Polos',
    'pantalons-jeans' => 'Pantalons & Jeans', 
    'robes-jupes' => 'Robes & Jupes', 
    'vestes-manteaux' => 'Vestes & Manteaux', 
    'chaussures' => 'Chaussures', 
    'accessoires' => 'Accessoires', 
    'autres' => 'Autres'
];
?>

<div class="product-masterclass">
    
    <h1 class="mb-2" style="color: var(--color-dark);"><i class="fas fa-store me-2"></i> La Friperie en Ligne</h1>
    <p class="lead text-muted mb-4">Trouvez la perle rare parmi <?= $total_products; ?> articles uniques.</p>

    <div class="row">
        
        <div class="col-lg-3 mb-4 sticky-top" style="top: 20px;">
            <div class="card shadow-sm p-3 filter-panel" id="filterPanel">
                <h4 class="card-title mb-3" style="color: var(--color-primary);">
                    <i class="fas fa-filter me-1"></i> Filtrer les Résultats
                </h4>
                
                <form id="filterForm" action="produits.php" method="GET">
                    
                    <div class="mb-3">
                        <label for="q" class="form-label fw-bold">Recherche rapide</label>
                        <input type="text" class="form-control" id="q" name="q" placeholder="T-shirt vintage, cuir, etc." 
                                        value="<?= htmlspecialchars($search_term); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="category" class="form-label fw-bold">Catégories</label>
                        <select class="form-select" id="category" name="category">
                            <option value="">Toutes les catégories</option>
                            <!-- Ligne ~135 -->
<?php foreach ($all_categories as $slug => $cat): ?>
 <option value="<?= htmlspecialchars($slug); ?>"
 <?= $category_filter === $slug ? 'selected' : ''; ?>>
 <?= htmlspecialchars($cat); ?>
</option>
<?php endforeach; ?>
<!-- $slug est le slug, $cat est le nom lisible -->
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Fourchette de Prix (XOF)</label>
                        <div class="row g-2">
                            <div class="col">
                                <input type="number" class="form-control" name="min_price" placeholder="Min" min="0"
                                                value="<?= htmlspecialchars($min_price ?? ''); ?>">
                            </div>
                            <div class="col">
                                <input type="number" class="form-control" name="max_price" placeholder="Max" min="0"
                                                value="<?= htmlspecialchars($max_price ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-primary btn-action-submit">
                            <i class="fas fa-redo me-1"></i> Appliquer les filtres
                        </button>
                        <a href="produits.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-1"></i> Réinitialiser
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="col-lg-9">
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error_message); ?></div>
            <?php elseif ($total_products === 0 && (empty($search_term) && empty($category_filter) && $min_price === null && $max_price === null)): ?>
                <div class="alert alert-info text-center py-5">
                    <i class="fas fa-search-dollar fa-3x mb-3"></i>
                    <h4 class="alert-heading">Aucun article n'est disponible pour le moment.</h4>
                    <p>Soyez le premier à <a href="vendre.php" class="alert-link">mettre le vôtre en vente</a> !</p>
                </div>
            <?php elseif ($total_products === 0): ?>
                   <div class="alert alert-warning text-center py-4">
                        <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                        <h4 class="alert-heading">Aucun article ne correspond à vos critères.</h4>
                        <p>Essayez d'élargir votre recherche ou de <a href="produits.php" class="alert-link">réinitialiser les filtres</a>.</p>
                    </div>
            <?php else: ?>
                
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4" id="productGrid">
                    
                    <?php foreach ($products as $product): ?>
                    
                    <div class="col">
                        <div class="card product-card h-100 shadow-sm border-0 position-relative">
                            
                            <?php 
                            $date_posted = new DateTime($product['created_at']);
                            $now = new DateTime();
                            $interval = $now->diff($date_posted);
                            if ($interval->days < 7):
                            ?>
                                <span class="badge bg-danger position-absolute top-0 end-0 mt-2 me-2 p-2 rounded-pill shadow-sm">
                                    <i class="fas fa-star me-1"></i> NOUVEAU
                                </span>
                            <?php endif; ?>

                            <a href="detail_produit.php?id=<?= $product['id']; ?>" class="text-decoration-none">
                                <?php 
                                $image_src = htmlspecialchars($product['main_image'] ?? 'assets/images/default_product.jpg');
                                ?>
                                <img src="<?= $image_src; ?>" class="card-img-top" 
                                            alt="<?= htmlspecialchars($product['title']); ?>" 
                                            style="height: 250px; object-fit: cover;">
                            </a>

                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title fw-bold truncate-title">
                                    <a href="detail_produit.php?id=<?= $product['id']; ?>" class="text-decoration-none" style="color: var(--color-dark);"><?= htmlspecialchars($product['title']); ?></a>
                                </h5>
                                <p class="card-text small text-muted">
                                    <span class="badge bg-secondary me-2"><?= htmlspecialchars($product['category_name']); ?></span>
                                    <i class="fas fa-eye me-1"></i> <?= $product['views']; ?> vues
                                </p>

                                <div class="mt-auto d-flex justify-content-between align-items-center pt-2">
                                    <span class="fs-4 fw-bolder" style="color: var(--color-secondary);">
                                        <?= number_format($product['price'], 0, ',', ' '); ?> XOF
                                    </span>
                                    
                                    <a href="detail_produit.php?id=<?= $product['id']; ?>" class="btn btn-action btn-sm">
                                        <i class="fas fa-hand-pointer me-1"></i> Voir & Acheter
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php endforeach; ?>
                    
                </div> 
                
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Pagination des produits" class="mt-5">
                        <ul class="pagination justify-content-center shadow-sm p-2 rounded-3">
                            
                            <li class="page-item <?= ($current_page <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="<?= htmlspecialchars(build_pagination_url($current_page - 1, $_GET)); ?>" aria-label="Précédent">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                            
                            <?php 
                            // Affichage des numéros de page (logique simple pour ne pas surcharger)
                            $start = max(1, $current_page - 2);
                            $end = min($total_pages, $current_page + 2);
                            
                            for ($i = $start; $i <= $end; $i++): 
                            ?>
                                <li class="page-item <?= ($i == $current_page) ? 'active' : ''; ?>">
                                    <a class="page-link" href="<?= htmlspecialchars(build_pagination_url($i, $_GET)); ?>">
                                        <?= $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <li class="page-item <?= ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="<?= htmlspecialchars(build_pagination_url($current_page + 1, $_GET)); ?>" aria-label="Suivant">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php endif; ?>
            
        </div> 
    </div> 
</div> 

<?php
function build_pagination_url($page, $get_params) {
    // Supprime la page actuelle des paramètres GET
    unset($get_params['page']);
    
    // Ajoute la nouvelle page
    $get_params['page'] = $page;
    
    // Reconstruit l'URL avec les paramètres de filtre conservés
    return 'produits.php?' . http_build_query($get_params);
}
?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filterForm');
    const resultArea = document.getElementById('productGrid');
    
    // Idée ingénieuse : Cacher le panel de filtres sur mobile
    const filterPanel = document.getElementById('filterPanel');
    const toggleButton = document.createElement('button');
    toggleButton.className = 'btn btn-outline-secondary d-lg-none w-100 mb-3';
    toggleButton.innerHTML = '<i class="fas fa-sliders-h me-1"></i> Afficher les filtres';
    toggleButton.setAttribute('type', 'button');
    
    // Insérer le bouton juste avant le panneau de filtres sur mobile
    if (filterPanel) {
        filterPanel.parentNode.insertBefore(toggleButton, filterPanel);
        filterPanel.style.display = 'none'; // Cacher par défaut sur mobile
    }

    toggleButton.addEventListener('click', function() {
        if (filterPanel.style.display === 'none' || filterPanel.style.display === '') {
            filterPanel.style.display = 'block';
            toggleButton.innerHTML = '<i class="fas fa-times me-1"></i> Cacher les filtres';
        } else {
            filterPanel.style.display = 'none';
            toggleButton.innerHTML = '<i class="fas fa-sliders-h me-1"></i> Afficher les filtres';
        }
    });

    // CODE AJAX (Commenté, car cela nécessiterait un endpoint API séparé, mais montre l'intention)
    /*
    filterForm.addEventListener('submit', function(e) {
        e.preventDefault(); // Empêche l'envoi classique du formulaire
        
        const formData = new FormData(filterForm);
        const params = new URLSearchParams(formData).toString();
        
        resultArea.innerHTML = '<div class="text-center py-5"><i class="fas fa-spinner fa-spin fa-3x" style="color: var(--color-primary);"></i><p class="mt-2">Recherche en cours...</p></div>';

        fetch('api/produits.php?' + params) // Cet endpoint devrait être créé
            .then(response => response.json())
            .then(data => {
                // Ici, vous reconstruisez le HTML de la grille des produits avec les données reçues
                // et mettez à jour la pagination sans recharger la page.
                console.log('Résultats Ajax reçus:', data); 
                // ... (Logique pour injecter data.html ou data.products)
            })
            .catch(error => {
                resultArea.innerHTML = '<div class="alert alert-danger">Erreur lors du filtrage des produits.</div>';
                console.error('Erreur AJAX:', error);
            });
    });
    */
});
</script>

<?php
require_once 'templates/footer.php';
?>