<?php
// Inclure le header (gère les sessions, BDD, et $is_logged_in)
require_once 'templates/header.php'; 

// --- 0. Vérification de sécurité et de session ---
if (!$is_logged_in) {
    header('Location: connexion.php');
    exit();
}

// Récupérer l'ID du produit depuis l'URL
$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$user_id = $_SESSION['user_id'];
$product = null;
$error_message = '';
$success_message = '';

// --- 1. Récupération des données du produit ---
if ($product_id) {
    try {
        // Sélectionner les données du produit et les images
        $stmt = $pdo->prepare("
            SELECT p.*, c.name AS category_name
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.id = :id AND p.user_id = :user_id
        ");
        $stmt->execute(['id' => $product_id, 'user_id' => $user_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $error_message = "Article non trouvé ou vous n'avez pas l'autorisation de le modifier.";
            $product_id = null; // Désactive la suite du script
        }
        
        // Récupérer les images associées
        if ($product) {
            $stmt_images = $pdo->prepare("SELECT id, image_url, is_main FROM product_images WHERE product_id = :product_id ORDER BY is_main DESC, id ASC");
            $stmt_images->execute(['product_id' => $product_id]);
            $product['images'] = $stmt_images->fetchAll(PDO::FETCH_ASSOC);
        }
        
    } catch (PDOException $e) {
        error_log("Erreur de chargement de produit pour édition: " . $e->getMessage());
        $error_message = "Erreur de base de données lors du chargement de l'article.";
        $product_id = null;
    }
} else {
    $error_message = "ID de produit manquant.";
}

// Récupérer toutes les catégories pour le menu déroulant
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);


// --- 2. Logique de Mise à Jour (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $product_id) {
    
    // Nettoyage et validation des données
    $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_STRING);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $category_id = filter_input(INPUT_POST, 'category_id', FILTER_VALID_INT);
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING); // 'active', 'sold', 'draft'

    if ($title && $description && $price !== false && $category_id && in_array($status, ['active', 'sold', 'draft'])) {
        try {
            // Mise à jour des données principales dans la table products
            $stmt_update = $pdo->prepare("
                UPDATE products 
                SET title = :title, 
                    description = :description, 
                    price = :price, 
                    category_id = :category_id,
                    status = :status,
                    updated_at = NOW()
                WHERE id = :id AND user_id = :user_id
            ");

            $stmt_update->execute([
                'title' => $title,
                'description' => $description,
                'price' => $price,
                'category_id' => $category_id,
                'status' => $status,
                'id' => $product_id,
                'user_id' => $user_id
            ]);

            // --- Gestion des images (Similaire à vendre.php) ---
            require_once 'functions.php'; // Assurez-vous que le fichier des fonctions est inclus

            $new_images_uploaded = upload_product_images($product_id, $pdo);
            
            // Recharger les données pour l'affichage après succès
            header('Location: editer_produit.php?id=' . $product_id . '&status=success_update');
            exit();

        } catch (PDOException $e) {
            error_log("Erreur de mise à jour du produit: " . $e->getMessage());
            $error_message = "Erreur technique lors de la mise à jour de l'article.";
        } catch (Exception $e) {
            $error_message = $e->getMessage();
        }
    } else {
        $error_message = "Veuillez remplir tous les champs du formulaire correctement.";
    }
}

// Affichage des messages de statut (après redirection)
if (isset($_GET['status']) && $_GET['status'] === 'success_update') {
    $success_message = "Article mis à jour avec succès ! 🎉";
    // Après succès, rechargeons les données de la base pour afficher les changements
    if ($product_id) {
        header('Location: editer_produit.php?id=' . $product_id); // Redirection pour nettoyer l'URL
        exit();
    }
}

// Si la page est rechargée après un POST ou un GET, il faut recharger les données produit
if ($product_id && ($success_message || $error_message)) {
    // Rechargement des données (pour afficher les changements)
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, c.name AS category_name
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.id = :id AND p.user_id = :user_id
        ");
        $stmt->execute(['id' => $product_id, 'user_id' => $user_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt_images = $pdo->prepare("SELECT id, image_url, is_main FROM product_images WHERE product_id = :product_id ORDER BY is_main DESC, id ASC");
        $stmt_images->execute(['product_id' => $product_id]);
        $product['images'] = $stmt_images->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) { /* Gestion d'erreur minimale, déjà gérée au début */ }
}

// La suite du code gère l'affichage du formulaire HTML
?>

<div class="container my-5">
    
    <h1 class="mb-4" style="color: var(--color-primary);"><i class="fas fa-edit me-2"></i> Modifier l'article</h1>
    <p class="lead text-muted">Ajustez les détails de votre annonce : prix, description et photos.</p>

    <?php if ($success_message): ?>
        <div class="alert alert-success" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($success_message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-danger" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>

    <?php if ($product): ?>
    
        <div class="row">
            
            <div class="col-lg-8">
                <div class="card shadow-lg p-4 mb-4">
                    <h3 class="card-title mb-3">Détails de l'article</h3>
                    
                    <form method="POST" enctype="multipart/form-data">
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Titre de l'article</label>
                            <input type="text" class="form-control" id="title" name="title" value="<?= htmlspecialchars($product['title'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description détaillée</label>
                            <textarea class="form-control" id="description" name="description" rows="5" required><?= htmlspecialchars($product['description'] ?? ''); ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="price" class="form-label">Prix (XOF)</label>
                                <input type="number" step="100" min="100" class="form-control" id="price" name="price" value="<?= htmlspecialchars($product['price'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="category_id" class="form-label">Catégorie</label>
                                <select class="form-select" id="category_id" name="category_id" required>
                                    <option value="">Sélectionner...</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id']; ?>" <?= ($product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="status" class="form-label">Statut de l'annonce</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="active" <?= ($product['status'] === 'active') ? 'selected' : ''; ?>>Actif (Visible sur le site)</option>
                                <option value="draft" <?= ($product['status'] === 'draft') ? 'selected' : ''; ?>>Brouillon (Non visible)</option>
                                <option value="sold" <?= ($product['status'] === 'sold') ? 'selected' : ''; ?>>Vendu (Archivé)</option>
                            </select>
                            <div class="form-text">Si vous le marquez comme Vendu, il ne sera plus affiché dans le catalogue.</div>
                        </div>
                        
                        <hr>
                        
                        <div class="mb-4">
                            <label for="product_images" class="form-label">Ajouter de nouvelles photos (Max 4)</label>
                            <input class="form-control" type="file" id="product_images" name="product_images[]" multiple accept="image/*">
                            <div class="form-text">Les images existantes ne seront PAS supprimées. Vous pouvez en ajouter de nouvelles.</div>
                        </div>

                        <button type="submit" class="btn btn-action btn-lg w-100">
                            <i class="fas fa-save me-2"></i> Enregistrer les Modifications
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-lg p-4">
                    <h3 class="card-title mb-3">Photos Actuelles (<?= count($product['images']); ?>/4)</h3>
                    
                    <?php if (empty($product['images'])): ?>
                        <div class="alert alert-warning text-center">Aucune image pour cet article.</div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($product['images'] as $image): ?>
                            <div class="col-6 position-relative">
                                <img src="<?= htmlspecialchars($image['image_url']); ?>" 
                                     alt="Image article" 
                                     class="img-fluid rounded shadow-sm" 
                                     style="height: 100px; width: 100%; object-fit: cover;">
                                     
                                <?php if ($image['is_main']): ?>
                                    <span class="badge bg-primary position-absolute top-0 start-0 m-1">Principale</span>
                                <?php endif; ?>
                                
                                <form method="POST" action="image_action.php" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette image ?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="image_id" value="<?= $image['id']; ?>">
                                    <input type="hidden" name="product_id" value="<?= $product['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm position-absolute bottom-0 end-0 m-1" title="Supprimer l'image">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                                
                                <?php if (!$image['is_main']): ?>
                                <form method="POST" action="image_action.php" class="d-inline">
                                    <input type="hidden" name="action" value="set_main">
                                    <input type="hidden" name="image_id" value="<?= $image['id']; ?>">
                                    <input type="hidden" name="product_id" value="<?= $product['id']; ?>">
                                    <button type="submit" class="btn btn-info btn-sm position-absolute bottom-0 start-0 m-1" title="Définir comme image principale">
                                        <i class="fas fa-star"></i>
                                    </button>
                                </form>
                                <?php endif; ?>

                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                </div>
                
                <div class="mt-4 text-center">
                    <a href="mes-annonces.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Retour à mes annonces
                    </a>
                </div>
            </div>
            
        </div>
        
    <?php else: ?>
        <div class="alert alert-danger text-center mt-5">
            <?= htmlspecialchars($error_message); ?>
            <p class="mt-3"><a href="mes-annonces.php" class="btn btn-outline-danger">Voir toutes mes annonces</a></p>
        </div>
    <?php endif; ?>

</div>

<?php
require_once 'templates/footer.php';
?>