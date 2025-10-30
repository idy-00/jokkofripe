<?php
// Inclure le header
require_once 'templates/header.php'; 

// --- 0. Vérification de sécurité et de session ---
if (!$is_logged_in) {
    header('Location: connexion.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$products = [];
// Permet de filtrer : 'available', 'sold', 'pending' (draft), ou 'all'
$status_filter = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_STRING) ?? 'available'; // Changé de 'active' à 'available'

// Variables pour stocker les messages
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);


// --- Logique d'Action (Marquer comme Vendu) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_sold') {
    $product_to_sell_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    
    if ($product_to_sell_id) {
        try {
            // Début de la transaction BDD
            $pdo->beginTransaction(); 

            // 1. Mise à jour du statut dans la table products
            $stmt_update = $pdo->prepare("UPDATE products SET status = 'sold' WHERE id = :id AND user_id = :user_id");
            $stmt_update->execute(['id' => $product_to_sell_id, 'user_id' => $user_id]);

            // 2. Enregistrement de l'opération dans la table orders (transaction basique)
            $stmt_price = $pdo->prepare("SELECT price FROM products WHERE id = :id");
            $stmt_price->execute(['id' => $product_to_sell_id]);
            $price = $stmt_price->fetchColumn();

            // Note: Nous mettons buyer_id à NULL car c'est une vente hors site pour l'instant
            $stmt_order = $pdo->prepare("
                INSERT INTO orders (product_id, seller_id, buyer_id, amount, status)
                VALUES (:product_id, :seller_id, NULL, :amount, 'completed')
            ");
            $stmt_order->execute([
                'product_id' => $product_to_sell_id,
                'seller_id' => $user_id,
                'amount' => $price
            ]);
            
            $pdo->commit(); // Validation de la transaction
            
            $_SESSION['success_message'] = "L'article a été marqué comme VENDU et la transaction enregistrée ! 🎉";

        } catch (PDOException $e) {
            $pdo->rollBack(); // Annulation en cas d'erreur
            error_log("Erreur de marquage comme vendu: " . $e->getMessage());
            $_SESSION['error_message'] = "Erreur technique lors de la mise à jour.";
        }
    }
    // Rediriger pour éviter la soumission multiple du formulaire et appliquer le filtre
    header('Location: mes-annonces.php?status=' . $status_filter);
    exit();
}


// --- 1. Requête SQL pour récupérer les produits du vendeur ---
try {
    // La requête est simplifiée pour éviter les colonnes inutiles,
    // mais inclut 'views' et les données nécessaires.
    $sql = "
        SELECT 
            p.id, 
            p.title, 
            p.price, 
            p.status,
            p.views, /* Nécessite la colonne views dans la BDD */
            p.created_at,
            i.image_url AS main_image
        FROM products p
        LEFT JOIN product_images i ON p.id = i.product_id AND i.is_main = 1
        WHERE p.user_id = :user_id 
    ";
    
    // Ajout du filtre de statut
    if ($status_filter !== 'all') {
        $sql .= " AND p.status = :status_filter";
    }
    
    $sql .= " ORDER BY p.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    
    $params = ['user_id' => $user_id];
    if ($status_filter !== 'all') {
        $params['status_filter'] = $status_filter;
    }
    
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Erreur de récupération des annonces vendeur: " . $e->getMessage());
    // Affichage temporaire du détail technique si une erreur survient
    $error_message = "Erreur de chargement de vos annonces. Détail technique : " . $e->getMessage(); 
}

// L'affichage HTML commence ici
?>

<div class="container my-5">
    
    <h1 class="mb-4" style="color: var(--color-dark);"><i class="fas fa-list-check me-2"></i> Gestion de mes annonces</h1>
    <p class="lead text-muted mb-4">Gérez le statut de vos articles et suivez leur performance.</p>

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
    
    <div class="btn-group mb-4 shadow-sm" role="group" aria-label="Filtre par statut">
        <a href="?status=available" class="btn btn-outline-primary <?= $status_filter === 'available' ? 'active' : ''; ?>">
            <i class="fas fa-check-circle me-1"></i> Disponibles
        </a>
        <a href="?status=sold" class="btn btn-outline-primary <?= $status_filter === 'sold' ? 'active' : ''; ?>">
            <i class="fas fa-tag me-1"></i> Vendus
        </a>
        <a href="?status=pending" class="btn btn-outline-primary <?= $status_filter === 'pending' ? 'active' : ''; ?>">
            <i class="fas fa-pencil-alt me-1"></i> Brouillons/En attente
        </a>
        <a href="?status=all" class="btn btn-outline-primary <?= $status_filter === 'all' ? 'active' : ''; ?>">
            <i class="fas fa-th-list me-1"></i> Tout voir
        </a>
    </div>

    <div class="card shadow-lg p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr class="table-light">
                        <th scope="col">#</th>
                        <th scope="col" style="width: 30%;">Article</th>
                        <th scope="col">Prix</th>
                        <th scope="col">Vues</th>
                        <th scope="col">Statut</th>
                        <th scope="col" style="width: 25%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                Vous n'avez aucun article dans cette catégorie de statut.
                                <a href="vendre.php" class="text-primary fw-bold">Commencez à vendre !</a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $index => $product): ?>
                        <tr>
                            <td><?= $index + 1; ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php
                                    // CORRECTION DU CHEMIN DE L'IMAGE
                                    // Utilise un chemin absolu pour l'image par défaut.
                                    $image_path = htmlspecialchars($product['main_image'] ?? '/jokkofripe/assets/images/default_product.jpg');
                                    ?>
                                    <img src="<?= $image_path; ?>" 
                                         alt="<?= htmlspecialchars($product['title']); ?>" 
                                         class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                         
                                    <a href="detail_produit.php?id=<?= $product['id']; ?>" class="text-decoration-none fw-bold text-truncate" style="max-width: 200px;">
                                        <?= htmlspecialchars($product['title']); ?>
                                    </a>
                                </div>
                            </td>
                            <td><?= number_format($product['price'], 0, ',', ' '); ?> XOF</td>
                            <td><i class="fas fa-eye me-1"></i> <?= $product['views']; ?></td>
                            <td>
                                <?php 
                                // LOGIQUE DE BADGE MIS À JOUR
                                $status_badge = match($product['status']) {
                                    'available' => 'badge bg-success', // Changé de 'active'
                                    'sold' => 'badge bg-danger',
                                    'pending' => 'badge bg-secondary', // Changé de 'draft'
                                    default => 'badge bg-warning'
                                };
                                ?>
                                <span class="<?= $status_badge; ?>"><?= ucfirst($product['status']); ?></span>
                            </td>
                            <td>
                                <a href="editer_produit.php?id=<?= $product['id']; ?>" class="btn btn-sm btn-outline-info me-2" title="Modifier l'article">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                <?php if ($product['status'] === 'available'): ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir marquer cet article comme VENDU ? Cette action est irréversible et enregistre la vente.');">
                                        <input type="hidden" name="action" value="mark_sold">
                                        <input type="hidden" name="product_id" value="<?= $product['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-action" title="Marquer comme Vendu">
                                            <i class="fas fa-money-check-alt"></i> Vendu
                                        </button>
                                    </form>
                                <?php elseif ($product['status'] === 'sold'): ?>
                                    <span class="text-success fw-bold">Vente Enregistrée</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="mt-4">
        <a href="mon-compte.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Retour au Tableau de Bord
        </a>
    </div>

</div>

<?php
require_once 'templates/footer.php';
?>