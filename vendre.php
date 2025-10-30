<?php
// Inclure le header (qui gère les sessions, la BDD, et $is_logged_in)
require_once 'templates/header.php'; 

// Rediriger si l'utilisateur n'est PAS connecté
if (!$is_logged_in) {
    // Redirection vers la connexion avec un message d'erreur
    $_SESSION['login_error_message'] = "Vous devez être connecté pour vendre un article.";
    header('Location: connexion.php');
    exit();
}

// Variables pour stocker les messages de succès ou d'erreur
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
$old_values = $_SESSION['old_values'] ?? [];

// Nettoyer les messages de session après les avoir affichés
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);
unset($_SESSION['old_values']);

// Liste de catégories fixes (pour le select HTML)
$categories = [
    'T-Shirts & Polos', 
    'Pantalons & Jeans', 
    'Robes & Jupes', 
    'Vestes & Manteaux', 
    'Chaussures', 
    'Accessoires', 
    'Autres'
];
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-lg p-5">
            <h2 class="text-center mb-4" style="color: var(--color-primary);">Mettre un article en vente</h2>
            <p class="text-center text-muted mb-4">Décrivez votre fripe, fixez votre prix et téléchargez une photo pour la vendre rapidement.</p>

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

            <form action="process/vendre_traitement.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                
                <div class="mb-3">
                    <label for="title" class="form-label">Titre de l'article</label>
                    <input type="text" class="form-control" id="title" name="title" 
                           value="<?= htmlspecialchars($old_values['title'] ?? ''); ?>"
                           placeholder="Ex: T-shirt vintage Sénégal coupe homme M" required>
                    <div class="invalid-feedback">Veuillez fournir un titre pour votre annonce.</div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Description (état, taille, marque...)</label>
                    <textarea class="form-control" id="description" name="description" rows="4" 
                              required><?= htmlspecialchars($old_values['description'] ?? ''); ?></textarea>
                    <div class="invalid-feedback">Veuillez décrire l'article de manière complète.</div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="category" class="form-label">Catégorie</label>
                        <select class="form-select" id="category" name="category" required>
                            <option value="" disabled selected>Choisir une catégorie...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat); ?>"
                                        <?= (isset($old_values['category']) && $old_values['category'] === $cat) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Veuillez choisir une catégorie.</div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="price" class="form-label">Prix (en XOF/FCFA)</label>
                        <input type="number" step="100" min="100" class="form-control" id="price" name="price" 
                               value="<?= htmlspecialchars($old_values['price'] ?? ''); ?>"
                               placeholder="Ex: 5000" required>
                        <div class="invalid-feedback">Veuillez définir un prix (minimum 100 XOF).</div>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="images" class="form-label">Photos de l'article (3 max. recommandées)</label>
                    <input type="file" class="form-control" id="images" name="images[]" accept="image/*" multiple required> 
                    <div class="form-text">Formats acceptés : JPG, PNG. 3 photos max. 2Mo par photo.</div>
                    <div class="invalid-feedback">Veuillez sélectionner au moins une image pour votre article.</div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-action btn-lg">
                        <i class="fas fa-paper-plane me-1"></i> Mettre en ligne
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<?php
require_once 'templates/footer.php';
?>