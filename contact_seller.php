<?php
require_once 'templates/header.php';

// Redirection si l'utilisateur n'est pas connecté
if (!$is_logged_in) {
    $_SESSION['error_message'] = "Veuillez vous connecter pour envoyer un message au vendeur.";
    header('Location: connexion.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $receiver_id = filter_input(INPUT_POST, 'receiver_id', FILTER_VALIDATE_INT);
    // Utilisation directe de $_POST pour ne pas altérer l'apostrophe.
    // La sécurité est assurée par la requête préparée (PDO).
    $initial_message = $_POST['message'] ?? ''; 
    $initial_message = trim($initial_message);
    $sender_id = $_SESSION['user_id'];

    if ($sender_id === $receiver_id) {
        $_SESSION['error_message'] = "Vous ne pouvez pas vous envoyer un message à vous-même.";
        header('Location: detail_produit.php?id=' . $product_id);
        exit();
    }

    if ($product_id && $receiver_id && $initial_message) {
        try {
            $pdo->beginTransaction();

            // 1. Vérifier si une conversation existe déjà pour ce produit entre ces deux users
            // C'est un peu complexe sans table 'conversations', mais nous allons simplifier :
            // Nous allons juste insérer le message et laisser 'messages.php' gérer le regroupement.
            
            // 2. Insertion du nouveau message
            $stmt = $pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, product_id, content) 
                VALUES (:sender_id, :receiver_id, :product_id, :content)
            ");
            $stmt->execute([
                'sender_id' => $sender_id,
                'receiver_id' => $receiver_id,
                'product_id' => $product_id,
                'content' => $initial_message
            ]);

            $pdo->commit();
            
            $_SESSION['success_message'] = "Votre message a été envoyé. Vous allez être redirigé vers votre boîte de réception.";
            
            // Redirection vers la boîte de réception
            header('Location: messages.php?partner=' . $receiver_id);
            exit();

        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Erreur envoi message: " . $e->getMessage());
            $_SESSION['error_message'] = "Erreur technique lors de l'envoi du message.";
            header('Location: detail_produit.php?id=' . $product_id);
            exit();
        }
    } else {
        $_SESSION['error_message'] = "Veuillez remplir le message.";
        header('Location: detail_produit.php?id=' . $product_id);
        exit();
    }
}

// Redirection si accès direct sans POST
header('Location: index.php');
exit();
?>