<?php
// Inclure les configurations de base (session, BDD)
require_once 'templates/header.php'; 
require_once 'functions.php'; // Pour la fonction de suppression de fichier

// Redirection si l'utilisateur n'est pas connecté
if (!$is_logged_in) {
    header('Location: connexion.php');
    exit();
}

// Vérifier les données POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['image_id'], $_POST['product_id'])) {
    
    $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);
    $image_id = filter_input(INPUT_POST, 'image_id', FILTER_VALIDATE_INT);
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $user_id = $_SESSION['user_id'];
    
    $redirect_url = 'editer_produit.php?id=' . $product_id;
    
    if (!$image_id || !$product_id) {
        $_SESSION['error_message'] = "Requête invalide.";
        header('Location: mes-annonces.php');
        exit();
    }
    
    try {
        // Sécurité : Vérifier que l'image appartient bien à l'utilisateur et au produit
        $stmt_check = $pdo->prepare("
            SELECT pi.image_url, p.user_id 
            FROM product_images pi
            JOIN products p ON pi.product_id = p.id
            WHERE pi.id = :image_id AND p.id = :product_id AND p.user_id = :user_id
        ");
        $stmt_check->execute(['image_id' => $image_id, 'product_id' => $product_id, 'user_id' => $user_id]);
        $image_data = $stmt_check->fetch(PDO::FETCH_ASSOC);

        if (!$image_data) {
            $_SESSION['error_message'] = "Image non trouvée ou accès non autorisé.";
            header('Location: ' . $redirect_url);
            exit();
        }

        // --- Logique de l'action ---
        switch ($action) {
            case 'delete':
                // 1. Supprimer le fichier physique sur le serveur
                if (file_exists(BASE_DIR . $image_data['image_url'])) {
                    unlink(BASE_DIR . $image_data['image_url']);
                }
                
                // 2. Supprimer l'entrée dans la BDD
                $stmt_delete = $pdo->prepare("DELETE FROM product_images WHERE id = :image_id");
                $stmt_delete->execute(['image_id' => $image_id]);
                
                $_SESSION['success_message'] = "Image supprimée avec succès.";
                break;

            case 'set_main':
                // 1. Mettre toutes les images de ce produit à is_main = 0
                $pdo->prepare("UPDATE product_images SET is_main = 0 WHERE product_id = :product_id")
                    ->execute(['product_id' => $product_id]);

                // 2. Mettre l'image sélectionnée à is_main = 1
                $pdo->prepare("UPDATE product_images SET is_main = 1 WHERE id = :image_id")
                    ->execute(['image_id' => $image_id]);

                $_SESSION['success_message'] = "Image principale mise à jour.";
                break;
            
            default:
                $_SESSION['error_message'] = "Action non reconnue.";
        }

    } catch (PDOException $e) {
        error_log("Erreur BDD action image: " . $e->getMessage());
        $_SESSION['error_message'] = "Erreur technique lors de l'action sur l'image.";
    }

} else {
    $_SESSION['error_message'] = "Méthode non autorisée.";
}

// Rediriger vers la page d'édition après l'action
header('Location: ' . $redirect_url);
exit();

?>