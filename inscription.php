<?php
// Inclure le header (qui gère les sessions et la connexion BDD)
require_once 'templates/header.php'; 

// Rediriger l'utilisateur s'il est déjà connecté
if ($is_logged_in) {
    header('Location: mon-compte.php');
    exit();
}

// Récupération des messages d'erreur et des anciennes valeurs
$error_message = $_SESSION['error_message'] ?? '';
$old_values = $_SESSION['old_values'] ?? [];

// Nettoyer les messages de session
unset($_SESSION['error_message']);
unset($_SESSION['old_values']);
?>

<div class="row justify-content-center">
    <div class="col-lg-6 col-md-8">
        <div class="card shadow-lg p-5">
            <h2 class="text-center mb-4" style="color: var(--color-primary);">Créer votre compte Jokko Fripe</h2>
            <p class="text-center text-muted">Rejoignez la communauté de seconde main au Sénégal.</p>

            <?php if ($error_message): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form action="process/inscription_traitement.php" method="POST" class="needs-validation" novalidate>
                
                <div class="mb-3">
                    <label for="username" class="form-label">Nom d'utilisateur</label>
                    <input type="text" class="form-control" id="username" name="username" 
                           value="<?= htmlspecialchars($old_values['username'] ?? ''); ?>" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Adresse Email</label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?= htmlspecialchars($old_values['email'] ?? ''); ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="first_name" class="form-label">Prénom</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" 
                               value="<?= htmlspecialchars($old_values['first_name'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="last_name" class="form-label">Nom de Famille</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" 
                               value="<?= htmlspecialchars($old_values['last_name'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="city" class="form-label">Ville (Ex: Dakar, Thies)</label>
                    <input type="text" class="form-control" id="city" name="city" 
                           value="<?= htmlspecialchars($old_values['city'] ?? ''); ?>" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Mot de Passe</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                    
                    <div id="password-strength-container" class="mt-2">
                        <small class="form-text text-muted" id="initial-hint">
                            Minimum 8 caractères, un chiffre et une majuscule.
                        </small>
                        <div class="progress d-none" style="height: 10px;">
                            <div id="password-strength-bar" class="progress-bar" role="progressbar" 
                                 style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                            </div>
                        </div>
                        <small id="strength-text" class="form-text mt-1"></small>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="password_confirm" class="form-label">Confirmer le Mot de Passe</label>
                    <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-action btn-lg">Créer mon Compte</button>
                </div>
            </form>

            <p class="text-center mt-3">
                Déjà inscrit ? <a href="connexion.php" style="color: var(--color-primary);" class="text-decoration-none">Connectez-vous ici</a>
            </p>
        </div>
    </div>
</div>

<?php
// Inclure le footer (qui inclut le JS de Bootstrap)
require_once 'templates/footer.php';
?>