<?php
// Inclure le header (gère les sessions, BDD, et $is_logged_in)
require_once 'templates/header.php'; 

// --- PHP : Récupération des Produits Mis en Avant pour les sections ---
$recent_products = [];
$top_viewed_products = [];

try {
    // Récupérer les 4 produits actifs les plus récents
    $stmt_recent = $pdo->prepare("
        SELECT 
            p.id, 
            p.title, 
            p.price, 
            p.category,
            i.image_url AS main_image
        FROM products p
        LEFT JOIN product_images i ON p.id = i.product_id AND i.is_main = 1
        WHERE p.status = 'active'
        ORDER BY p.created_at DESC
        LIMIT 4
    ");
    $stmt_recent->execute();
    $recent_products = $stmt_recent->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les 4 produits les plus vus (simulons une collection populaire)
    $stmt_top_viewed = $pdo->prepare("
        SELECT 
            p.id, 
            p.title, 
            p.price, 
            p.category,
            i.image_url AS main_image
        FROM products p
        LEFT JOIN product_images i ON p.id = i.product_id AND i.is_main = 1
        WHERE p.status = 'active'
        ORDER BY p.views DESC, p.created_at DESC
        LIMIT 4
    ");
    $stmt_top_viewed->execute();
    $top_viewed_products = $stmt_top_viewed->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Erreur de récupération des produits pour l'accueil: " . $e->getMessage());
    // Les tableaux restent vides en cas d'erreur BDD
}

// Définition des liens d'action pour les non-connectés
$link_vendre = $is_logged_in ? 'vendre.php' : 'connexion.php';
$link_vendre_label = $is_logged_in ? 'Poster mon article' : 'Commencer à Vendre';

// Liste des catégories pour les sections
$categories_for_display = [
    ['name' => 'T-Shirts & Polos', 'icon' => 'fas fa-tshirt', 'image' => '/jokkofripe/assets/images/categories/tshirts.jpg'],
    ['name' => 'Robes & Jupes', 'icon' => 'fas fa-female', 'image' => '/jokkofripe/assets/images/categories/dresses.jpg'],
    ['name' => 'Chaussures', 'icon' => 'fas fa-shoe-prints', 'image' => '/jokkofripe/assets/images/categories/shoes.jpg'],
    ['name' => 'Accessoires', 'icon' => 'fas fa-glasses', 'image' => '/jokkofripe/assets/images/categories/accessories.jpg'],
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jokko Fripe - La mode de seconde main au Sénégal</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="/jokkofripe/assets/css/style.css">
    
    <style>
        /* --- Styles spécifiques pour cette Masterclass Homepage --- */
        :root {
            --hero-text-color: #fff; /* Couleur du texte sur le hero */
            --hero-btn-bg: var(--color-primary); /* Fond du bouton du hero */
            --hero-btn-text: #fff; /* Texte du bouton du hero */
            --hero-overlay: rgba(0, 0, 0, 0.4); /* Opacité de l'overlay sur l'image hero */
        }

        /* Hero Section */
        .hero-section {
            position: relative;
            height: 90vh; /* Grande hauteur pour un effet immersif */
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--hero-text-color);
            text-align: center;
            overflow: hidden; /* Cache le débordement des images du carrousel */
        }

        .hero-background-carousel .carousel-item {
            height: 90vh;
            background-size: cover;
            background-position: center;
            transition: transform 0.8s ease-in-out; /* Transition douce pour le carrousel */
        }
        
        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--hero-overlay);
            z-index: 1;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 800px;
            padding: 2rem;
            animation: fadeIn 1.5s ease-out forwards; /* Animation d'apparition */
        }

        .hero-content h1 {
            font-size: 3.8rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
            animation: slideInLeft 1s ease-out forwards; /* Animation du titre */
            opacity: 0;
        }

        .hero-content p {
            font-size: 1.5rem;
            margin-bottom: 2rem;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.4);
            animation: slideInRight 1s ease-out 0.3s forwards; /* Animation du paragraphe */
            opacity: 0;
        }

        .hero-content .btn {
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px; /* Boutons pill */
            transition: all 0.3s ease;
            animation: fadeIn 1s ease-out 0.6s forwards; /* Animation des boutons */
            opacity: 0;
        }

        .hero-content .btn-primary {
            background-color: var(--hero-btn-bg);
            border-color: var(--hero-btn-bg);
            color: var(--hero-btn-text);
        }
        .hero-content .btn-primary:hover {
            background-color: var(--color-secondary);
            border-color: var(--color-secondary);
            transform: translateY(-3px);
        }
        .hero-content .btn-outline-light:hover {
            background-color: rgba(255, 255, 255, 0.1);
            transform: translateY(-3px);
        }

        /* Section Catégories */
        .category-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            height: 250px; /* Hauteur fixe pour les cartes de catégories */
        }
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .category-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: brightness(0.7); /* Assombrit l'image pour le texte */
            transition: filter 0.3s ease;
        }
        .category-card:hover img {
            filter: brightness(0.9);
        }
        .category-card-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.3);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            padding: 1rem;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
        }
        .category-card-overlay h3 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .category-card-overlay i {
            font-size: 2.5rem;
            margin-bottom: 0.8rem;
        }

        /* Product Cards (similaire à produits.php, mais avec un style un peu plus punchy) */
        .product-section .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
            background-color: #fff;
        }
        .product-section .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .product-section .card-img-top {
            height: 200px;
            object-fit: cover;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
        }
        .product-section .card-body {
            padding: 1rem;
        }
        .product-section .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .product-section .card-text {
            color: var(--color-secondary);
            font-size: 1.3rem;
            font-weight: bold;
        }

        /* Testimonials Section */
        .testimonial-card {
            background-color: var(--color-light);
            border: none;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }
        .testimonial-card:hover {
            transform: translateY(-5px);
        }
        .testimonial-card p {
            font-style: italic;
            margin-bottom: 1.5rem;
            color: var(--color-dark);
        }
        .testimonial-card .author {
            font-weight: bold;
            color: var(--color-primary);
        }
        .testimonial-card .author-meta {
            font-size: 0.9rem;
            color: var(--color-secondary);
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(45deg, var(--color-primary) 0%, var(--color-secondary) 100%);
            color: white;
            padding: 5rem 0;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        .cta-section h2 {
            font-size: 2.8rem;
            margin-bottom: 1.5rem;
            font-weight: 700;
        }
        .cta-section p {
            font-size: 1.2rem;
            margin-bottom: 2.5rem;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }
        .cta-section .btn {
            background-color: white;
            color: var(--color-primary);
            font-weight: 600;
            padding: 1rem 3rem;
            border-radius: 50px;
            transition: all 0.3s ease;
        }
        .cta-section .btn:hover {
            background-color: var(--color-dark);
            color: white;
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideInLeft {
            from { transform: translateX(-50px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideInRight {
            from { transform: translateX(50px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        /* Responsive adjustments */
        @media (max-width: 992px) {
            .hero-section { height: 70vh; }
            .hero-background-carousel .carousel-item { height: 70vh; }
            .hero-content h1 { font-size: 2.5rem; }
            .hero-content p { font-size: 1.2rem; }
            .hero-content .btn { padding: 0.8rem 2rem; font-size: 1rem; }
            .category-card { height: 200px; }
            .category-card-overlay h3 { font-size: 1.5rem; }
            .category-card-overlay i { font-size: 2rem; }
            .cta-section h2 { font-size: 2rem; }
            .cta-section p { font-size: 1rem; }
        }
        @media (max-width: 768px) {
            .hero-section { height: 60vh; }
            .hero-background-carousel .carousel-item { height: 60vh; }
            .hero-content h1 { font-size: 2rem; }
            .hero-content p { font-size: 1rem; }
            .hero-content .btn { padding: 0.7rem 1.5rem; font-size: 0.9rem; }
            .category-card { height: 180px; }
            .category-card-overlay h3 { font-size: 1.3rem; }
            .category-card-overlay i { font-size: 1.8rem; }
            .cta-section { padding: 3rem 0; }
        }
    </style>
</head>
<body>
    <main class="container-fluid p-0">
        <section class="hero-section">
            <div id="heroCarousel" class="carousel slide hero-background-carousel" data-bs-ride="carousel" data-bs-interval="5000">
                <div class="carousel-inner">
                    <div class="carousel-item active" style="background-image: url('/jokkofripe/assets/images/hero/hero1.jpg');"></div>
                    <div class="carousel-item" style="background-image: url('/jokkofripe/assets/images/hero/hero2.jpg');"></div>
                    </div>
            </div>
            <div class="hero-overlay"></div>
            <div class="hero-content">
    <h1 class="display-3 fw-bolder text-white mb-3">La Friperie chez vous. Des Trésors à portée de clic.</h1>
    <p class="fs-4 text-white-50 mb-4">
        Le meilleur de la seconde main au Sénégal. Chaque pièce raconte une histoire.
    </p>
    
    <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
        <a href="produits.php" class="btn btn-primary btn-lg px-4 me-sm-3 fw-bold">
            <i class="fas fa-search me-2"></i> Explorer le catalogue
        </a>
        <a href="<?= $link_vendre; ?>" class="btn btn-outline-light btn-lg px-4 fw-bold">
            <i class="fas fa-hand-holding-usd me-2"></i> <?= $link_vendre_label; ?>
        </a>
            </div>
        </section>

        <div class="container my-5 py-5">
            <section class="category-section mb-5 pb-4">
                <h2 class="text-center display-5 fw-bold mb-5" style="color: var(--color-dark);">
                    Nos Univers de la Fripe
                </h2>
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                    <?php foreach ($categories_for_display as $cat): ?>
                    <div class="col">
                        <a href="produits.php?category=<?= urlencode($cat['name']); ?>" class="text-decoration-none">
                            <div class="card category-card shadow-sm">
                                <img src="<?= htmlspecialchars($cat['image']); ?>" class="card-img-top" alt="<?= htmlspecialchars($cat['name']); ?>">
                                <div class="category-card-overlay">
                                    <i class="<?= htmlspecialchars($cat['icon']); ?>"></i>
                                    <h3><?= htmlspecialchars($cat['name']); ?></h3>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="product-section mb-5 pb-4">
                <h2 class="text-center display-5 fw-bold mb-5" style="color: var(--color-dark);">
                    <i class="fas fa-star me-2 text-warning"></i> Les Derniers Arrivages
                </h2>
                <?php if (empty($recent_products)): ?>
                    <div class="alert alert-info text-center py-4">
                        <p class="mb-0">Aucune nouveauté pour le moment. Revenez bientôt !</p>
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                        <?php foreach ($recent_products as $product): ?>
                        <div class="col">
                            <div class="card h-100">
                                <a href="detail_produit.php?id=<?= $product['id']; ?>">
                                    <img src="<?= htmlspecialchars($product['main_image'] ?? '/jokkofripe/assets/images/default_product.jpg'); ?>" 
                                         class="card-img-top" alt="<?= htmlspecialchars($product['title']); ?>">
                                </a>
                                <div class="card-body">
                                    <h5 class="card-title text-truncate">
                                        <a href="detail_produit.php?id=<?= $product['id']; ?>" class="text-decoration-none" style="color: var(--color-dark);">
                                            <?= htmlspecialchars($product['title']); ?>
                                        </a>
                                    </h5>
                                    <p class="card-text"><?= number_format($product['price'], 0, ',', ' '); ?> XOF</p>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($product['category']); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-5">
                        <a href="produits.php" class="btn btn-outline-primary btn-lg">
                            <i class="fas fa-arrow-right me-2"></i> Voir toutes les nouveautés
                        </a>
                    </div>
                <?php endif; ?>
            </section>

            <section class="product-section mb-5 pb-4">
                <h2 class="text-center display-5 fw-bold mb-5" style="color: var(--color-dark);">
                    <i class="fas fa-fire me-2 text-danger"></i> Nos Pépites Populaires
                </h2>
                <?php if (empty($top_viewed_products)): ?>
                    <div class="alert alert-info text-center py-4">
                        <p class="mb-0">Pas d'articles populaires pour le moment. Soyez le premier à poster !</p>
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                        <?php foreach ($top_viewed_products as $product): ?>
                        <div class="col">
                            <div class="card h-100">
                                <a href="detail_produit.php?id=<?= $product['id']; ?>">
                                    <img src="<?= htmlspecialchars($product['main_image'] ?? '/jokkofripe/assets/images/default_product.jpg'); ?>" 
                                         class="card-img-top" alt="<?= htmlspecialchars($product['title']); ?>">
                                </a>
                                <div class="card-body">
                                    <h5 class="card-title text-truncate">
                                        <a href="detail_produit.php?id=<?= $product['id']; ?>" class="text-decoration-none" style="color: var(--color-dark);">
                                            <?= htmlspecialchars($product['title']); ?>
                                        </a>
                                    </h5>
                                    <p class="card-text"><?= number_format($product['price'], 0, ',', ' '); ?> XOF</p>
                                    <span class="badge bg-info text-dark"><?= htmlspecialchars($product['category']); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-5">
                        <a href="produits.php" class="btn btn-outline-success btn-lg">
                            <i class="fas fa-list me-2"></i> Découvrir tous les trésors
                        </a>
                    </div>
                <?php endif; ?>
            </section>

            <section class="testimonials-section mb-5 py-5 bg-light rounded-3 shadow-sm">
                <h2 class="text-center display-5 fw-bold mb-5" style="color: var(--color-dark);">
                    Ce que nos utilisateurs en disent
                </h2>
                <div class="row justify-content-center g-4">
                    <div class="col-md-6 col-lg-4">
                        <div class="testimonial-card">
                            <i class="fas fa-quote-left fa-2x mb-3 text-secondary"></i>
                            <p>"J'ai trouvé des pièces incroyables à des prix imbattables. Le contact avec les vendeurs est super facile. Jokko Fripe, c'est l'avenir !"</p>
                            <div class="author">- Fatou Ndiaye</div>
                            <div class="author-meta">Acheteuse passionnée</div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <div class="testimonial-card">
                            <i class="fas fa-quote-left fa-2x mb-3 text-secondary"></i>
                            <p>"Vendre mes vêtements inutilisés n'a jamais été aussi simple. En quelques clics, mon article était en ligne et vendu. Un excellent service !"</p>
                            <div class="author">- Moussa Diallo</div>
                            <div class="author-meta">Vendeur satisfait</div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="cta-section my-5 py-5">
                <h2 class="text-white">Prêt à donner ou trouver votre prochain look ?</h2>
                <p class="text-white-50">Que vous soyez à la recherche de votre prochaine pièce favorite ou que vous souhaitiez désencombrer votre dressing, Jokko Fripe est là pour vous.</p>
                <a href="<?= $link_vendre; ?>" class="btn btn-light me-3">
                    <i class="fas fa-tag me-2"></i> Commencer à Vendre
                </a>
                <a href="produits.php" class="btn btn-light">
                    <i class="fas fa-bag-shopping me-2"></i> Découvrir la Boutique
                </a>
            </section>

        </div> </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // JS pour s'assurer que le carrousel hero démarre correctement
        document.addEventListener('DOMContentLoaded', function() {
            var heroCarousel = document.getElementById('heroCarousel');
            if (heroCarousel) {
                var carousel = new bootstrap.Carousel(heroCarousel, {
                    interval: 5000, // Change d'image toutes les 5 secondes
                    pause: 'hover' // Pause au survol
                });
            }
        });
    </script>
</body>
</html>
<?php
require_once 'templates/footer.php';
?>