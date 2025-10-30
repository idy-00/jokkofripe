<?php
// Inclure le header (qui gère les sessions, la BDD, et $is_logged_in)
require_once 'templates/header.php'; 

// Rediriger l'utilisateur s'il est déjà connecté
if ($is_logged_in) {
    header('Location: mon-compte.php');
    exit();
}

// Variables pour stocker les messages d'erreur et les anciennes valeurs (en cas d'échec)
$error_message = $_SESSION['login_error_message'] ?? '';
$old_email = $_SESSION['old_email'] ?? '';

// Nettoyer les messages de session après les avoir affichés
unset($_SESSION['login_error_message']);
unset($_SESSION['old_email']);
?>

<div class="row justify-content-center">
    <div class="col-lg-5 col-md-7">
        <div class="card shadow-lg p-5">
            <h2 class="text-center mb-4" style="color: var(--color-primary);">Connexion à votre compte</h2>
            <p class="text-center text-muted">Retrouvez vos articles et reprenez vos ventes.</p>

            <?php if ($error_message): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form action="process/connexion_traitement.php" method="POST" class="needs-validation" novalidate>
                
                <div class="mb-3">
                    <label for="email" class="form-label">Adresse Email</label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?= htmlspecialchars($old_email); ?>"
                           required autofocus>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Mot de Passe</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                    <small class="form-text text-muted text-end w-100 d-block">
                        <a href="modifier_mot_de_passe.php" style="color: var(--color-secondary);" class="text-decoration-none">Mot de passe oublié ?</a>
                    </small>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-action btn-lg">Se connecter</button>
                </div>
            </form>

            <p class="text-center mt-4">
                Pas encore de compte ? <a href="inscription.php" style="color: var(--color-primary);" class="text-decoration-none fw-bold">Créez votre compte ici</a>
            </p>
        </div>
    </div>
</div>

<?php
require_once 'templates/footer.php';
?>