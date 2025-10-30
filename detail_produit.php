<?php
// Inclure le header
require_once 'templates/header.php'; 

$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$product = null;
$images = [];

if ($product_id === false || $product_id === null) {
    // Rediriger si l'ID est invalide
    header('Location: produits.php');
    exit();
}

try {
    $session_key = 'viewed_product_' . $product_id;
    $vendeur_id = null; // Sera récupéré plus tard

    // Première requête pour récupérer le produit et le vendeur
    $stmt_product = $pdo->prepare("
        SELECT 
            p.*, 
            c.name AS category_name,           /* Nom de la catégorie */
            u.id AS seller_id, 
            u.phone_number AS seller_phone,    /* Correction de la colonne users.phone_number */
            u.city AS seller_city,             /* Ajout de la ville du vendeur */
            u.first_name AS seller_name
        FROM products p
        INNER JOIN users u ON p.user_id = u.id
        INNER JOIN categories c ON p.category_id = c.id /* <<-- CORRECTION CLÉ : JOINTURE AJOUTÉE */
        WHERE p.id = :id AND p.status = 'available' /* Correction de 'active' à 'available' */
    ");
    $stmt_product->execute(['id' => $product_id]);
    $product = $stmt_product->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        // Rediriger si le produit n'existe pas ou n'est pas actif
        $_SESSION['error_message'] = "Cet article n'existe pas ou n'est plus en vente.";
        header('Location: produits.php');
        exit();
    }
    
    $vendeur_id = $product['seller_id'];
    $current_user_id = $_SESSION['user_id'] ?? null;

    // Condition d'incrémentation
    if (
        // L'utilisateur n'a pas vu ce produit dans cette session
        !isset($_SESSION[$session_key]) &&
        // L'utilisateur connecté n'est pas le vendeur (pour ne pas fausser les stats)
        ($current_user_id === null || $current_user_id != $vendeur_id)
    ) {
        $pdo->prepare("UPDATE products SET views = views + 1 WHERE id = :id")->execute(['id' => $product_id]);
        $_SESSION[$session_key] = true; // Marquer comme vu pour cette session
        $product['views']++; // Mettre à jour la variable affichée immédiatement
    }

    // --- Récupération de toutes les images ---
    $stmt_images = $pdo->prepare("
        SELECT image_url, is_main
        FROM product_images
        WHERE product_id = :product_id
        ORDER BY is_main DESC, id ASC
    ");
    $stmt_images->execute(['product_id' => $product_id]);
    $images = $stmt_images->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Erreur de récupération du détail produit: " . $e->getMessage());
    $_SESSION['error_message'] = "Erreur technique lors du chargement de l'article.";
    header('Location: produits.php');
    exit();
}
?>

<div class="product-detail">
    <div class="row">
        
        <div class="col-lg-6 mb-4">
            
            <?php if (count($images) > 1): ?>
                <div id="productCarousel" class="carousel slide shadow-lg rounded-3 overflow-hidden" data-bs-ride="carousel">
                    <div class="carousel-inner">
                        <?php foreach ($images as $index => $img): ?>
                            <div class="carousel-item <?= $index === 0 ? 'active' : ''; ?>">
                                <img src="<?= htmlspecialchars($img['image_url']); ?>" 
                                     class="d-block w-100 product-img-lg" 
                                     alt="Photo <?= $index + 1; ?>"
                                     style="height: 500px; object-fit: cover;">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <button class="carousel-control-prev" type="button" data-bs-target="#productCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Précédent</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#productCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Suivant</span>
                    </button>

                    <div class="carousel-indicators">
                        <?php foreach ($images as $index => $img): ?>
                            <button type="button" data-bs-target="#productCarousel" data-bs-slide-to="<?= $index; ?>" 
                                    class="<?= $index === 0 ? 'active' : ''; ?>" aria-current="<?= $index === 0 ? 'true' : 'false'; ?>" 
                                    aria-label="Slide <?= $index + 1; ?>"></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php elseif (!empty($images)): ?>
                <img src="<?= htmlspecialchars($images[0]['image_url']); ?>" 
                     class="img-fluid shadow-lg rounded-3 product-img-lg" 
                     alt="<?= htmlspecialchars($product['title']); ?>"
                     style="height: 500px; object-fit: cover;">
            <?php else: ?>
                 <img src="/jokkofripe/assets/images/default_product.jpg" 
                     class="img-fluid shadow-lg rounded-3 product-img-lg" 
                     alt="Image par défaut"
                     style="height: 500px; object-fit: cover;">
            <?php endif; ?>

        </div>
        
        <div class="col-lg-6">
            
            <h1 class="display-5 fw-bolder" style="color: var(--color-dark);"><?= htmlspecialchars($product['title']); ?></h1>
            <p class="mb-4">
                <span class="badge bg-primary fs-6 me-2"><?= htmlspecialchars($product['category_name']); ?></span>
                <span class="text-muted"><i class="fas fa-eye me-1"></i> <?= $product['views']; ?> vues</span>
            </p>
            
            <p class="fs-1 fw-bolder mb-5" style="color: var(--color-secondary);">
                <?= number_format($product['price'], 0, ',', ' '); ?> XOF
            </p>
            
            <div class="card p-4 mb-4 bg-light border-0">
                <h4 class="mb-3" style="color: var(--color-primary);">Description de l'article</h4>
                <p style="white-space: pre-wrap;"><?= htmlspecialchars($product['description']); ?></p>
            </div>

            <div class="card p-4 shadow-sm mb-5">
                <h4 class="mb-3"><i class="fas fa-user-tag me-2"></i> Information du Vendeur</h4>
                <p class="mb-1">
                    **Vendeur :** <span class="fw-bold text-primary"><?= htmlspecialchars($product['seller_name']); ?></span>
                </p>
                <p class="mb-3">
                    **Localisation :** <span class="badge bg-info text-dark"><?= htmlspecialchars($product['seller_city']); ?></span>
                </p>
                
                <div class="card p-4 shadow-lg mb-4 bg-light-soft">
    <h3 class="mb-3" style="color: var(--color-primary);"><i class="fas fa-hand-point-right me-2"></i> Contacter le Vendeur</h3>
    
    
    
    <?php if ($is_logged_in): ?>
        <button type="button" class="btn btn-action btn-lg shadow-sm" data-bs-toggle="modal" data-bs-target="#contactModal">
            <i class="fas fa-comment-dots me-2"></i> Envoyer un Message
        </button>
    <?php else: ?>
        <a href="connexion.php" class="btn btn-action btn-lg shadow-sm">
            <i class="fas fa-sign-in-alt me-2"></i> Connectez-vous pour discuter
        </a>
    <?php endif; ?>
    
    <p class="mt-3 text-muted small text-center">
        Vendu par : **<?= htmlspecialchars($product['seller_name'] ?? 'Utilisateur Inconnu'); ?>**
    </p>
</div>
<?php if ($is_logged_in && $product['seller_id'] !== $_SESSION['user_id']): // L'utilisateur ne peut pas se contacter lui-même ?>
<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="contact_seller.php" method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="contactModalLabel">Contacter <?= htmlspecialchars($product['seller_name']); ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Vous êtes sur le point d'envoyer un message concernant l'article : **<?= htmlspecialchars($product['title']); ?>**</p>
                    <div class="mb-3">
                        <label for="message-text" class="col-form-label">Votre message :</label>
<textarea class="form-control" id="message-text" name="message" rows="4" required>Bonjour, je suis intéressé(e) par votre article "<?= htmlspecialchars($product['title']); ?>". Est-il toujours disponible ?</textarea>
                    </div>
                    <input type="hidden" name="product_id" value="<?= $product_id; ?>">
                    <input type="hidden" name="receiver_id" value="<?= $product['seller_id']; ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-action">Envoyer le message</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; 
require_once 'templates/footer.php';
?>