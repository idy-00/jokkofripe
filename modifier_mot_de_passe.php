<?php

// Inclure les fichiers de configuration et d'accès à la base de données
require_once 'core/database.php';

// 1. Vérification de l'authentification
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    // Rediriger l'utilisateur s'il n'est pas connecté
    header('Location: connexion.php');
    exit();
}

$user_id = $_SESSION['user']['id'];
$errors = [];
$success_message = '';

// 2. Gestion de la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = filter_input(INPUT_POST, 'current_password', FILTER_SANITIZE_STRING);
    $new_password = filter_input(INPUT_POST, 'new_password', FILTER_SANITIZE_STRING);
    $confirm_password = filter_input(INPUT_POST, 'confirm_password', FILTER_SANITIZE_STRING);

    // --- Validation des champs ---
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $errors[] = "Tous les champs de mot de passe sont obligatoires.";
    }

    if (strlen($new_password) < 8) {
        $errors[] = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
    }

    if ($new_password !== $confirm_password) {
        $errors[] = "Le nouveau mot de passe et la confirmation ne correspondent pas.";
    }

    if (empty($errors)) {
        try {
            // 3. Récupérer le mot de passe hashé actuel de l'utilisateur
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id");
            $stmt->execute(['id' => $user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                // Cette erreur ne devrait pas arriver si la vérification de session est correcte
                $errors[] = "Utilisateur non trouvé. Veuillez vous reconnecter.";
            } else {
                // 4. Vérifier si le mot de passe actuel est correct
                if (password_verify($current_password, $user['password'])) {
                    
                    // 5. Mise à jour du nouveau mot de passe
                    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    $update_stmt = $pdo->prepare("UPDATE users SET password = :new_password WHERE id = :id");
                    
                    if ($update_stmt->execute(['new_password' => $new_password_hash, 'id' => $user_id])) {
                        $success_message = "Votre mot de passe a été mis à jour avec succès.";
                        // Vider les variables pour ne pas les réafficher dans les champs
                        $current_password = $new_password = $confirm_password = '';
                    } else {
                        $errors[] = "Une erreur est survenue lors de la mise à jour du mot de passe.";
                    }
                } else {
                    $errors[] = "Le mot de passe actuel est incorrect.";
                }
            }

        } catch (PDOException $e) {
            error_log("Erreur PDO lors de la mise à jour du mot de passe: " . $e->getMessage());
            $errors[] = "Erreur de base de données. Veuillez réessayer plus tard.";
        }
    }
}

// Inclure le header et le contenu HTML
require_once 'templates/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card shadow-lg p-4">
                
                <h2 class="card-title text-center mb-4" style="color: var(--color-dark);">
                    <i class="fas fa-lock me-2"></i> Modifier mon Mot de Passe
                </h2>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p class="mb-0"><?= htmlspecialchars($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success_message): ?>
                    <div class="alert alert-success">
                        <p class="mb-0"><?= htmlspecialchars($success_message); ?></p>
                    </div>
                <?php endif; ?>

                <form action="modifier_mot_de_passe.php" method="POST">
                    
                    <div class="mb-3">
                        <label for="current_password" class="form-label fw-bold">Mot de passe Actuel</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label fw-bold">Nouveau Mot de passe</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" required minlength="8">
                        <div class="form-text">Minimum 8 caractères.</div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label fw-bold">Confirmer le Nouveau Mot de passe</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8">
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-action-submit">
                            <i class="fas fa-save me-2"></i> Enregistrer le nouveau Mot de Passe
                        </button>
                    </div>
                </form>

                <div class="text-center mt-3">
                    <a href="profil.php" class="text-secondary"><i class="fas fa-arrow-left me-1"></i> Retour au Profil</a>
                </div>

            </div>
        </div>
    </div>
</div>

<?php
require_once 'templates/footer.php';
?>
