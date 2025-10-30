<?php
// Démarrer la session en premier
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$is_logged_in = isset($_SESSION['user_id']); 
// On inclut la connexion à la base de données
require_once __DIR__ . '/../core/database.php';

// Vérification de l'état de connexion
$unread_msg_count = 0;
if ($is_logged_in && isset($_SESSION['user_id'])) {
    try {
        $stmt_unread = $pdo->prepare("
            SELECT COUNT(id) 
            FROM messages 
            WHERE receiver_id = :user_id AND is_read = 0
        ");
        $stmt_unread->execute(['user_id' => $_SESSION['user_id']]);
        $unread_msg_count = $stmt_unread->fetchColumn();
    } catch (PDOException $e) {
        // Optionnel : gérer l'erreur de BDD
        error_log("Erreur de récupération des messages non lus: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jokko Fripe - La mode de seconde main au Sénégal</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" 
          rel="stylesheet" 
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" 
          crossorigin="anonymous">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <link rel="stylesheet" href="/jokkofripe/assets/css/style.css">
</head>
<body>

<header>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container-fluid container">
            <a class="navbar-brand" href="/jokkofripe/index.php">
                <img src="/jokkofripe/assets/images/logo.png" alt="Logo Jokko Fripe" width="30" height="30" class="d-inline-block align-text-top me-2">
                <span class="fw-bold">Jokko Fripe</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <?php if ($is_logged_in): ?>
                        <li class="nav-item"><a class="nav-link" href="/jokkofripe/vendre.php"><i class="fas fa-camera"></i> Vendre </a></li>
                        <li class="nav-item"><a class="nav-link" href="/jokkofripe/produits.php"><i class="fas fa-bag-shopping"></i> acheter </a></li>
                        
                        <?php endif; ?>
                    
                    
                    </ul>

                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <?php if ($is_logged_in): ?>
                        <li class="nav-item"><a class="nav-link" href="/jokkofripe/mon-compte.php"><i class="fas fa-user-circle"></i> Mon Compte</a></li>
                        <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
    <?php if ($is_logged_in): ?>
        
        <li class="nav-item me-2">
            <a class="nav-link" href="messages.php" title="Messagerie privée">
                <i class="fas fa-comment-dots"></i> Messagerie 
                <?php if ($unread_msg_count > 0): ?>
                    <span class="badge rounded-pill bg-danger ms-1">
                        <?= $unread_msg_count; ?>
                    </span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="mes-annonces.php">
                <i class="fas fa-store"></i> Mes Annonces
            </a>
        </li>
                                <li class="nav-item ms-lg-3"><a class="btn btn-sm btn-outline-primary" href="/jokkofripe/deconnexion.php">Déconnexion</a></li>

        
        <?php else: ?>
    <?php endif; ?>
</ul>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="/jokkofripe/connexion.php">Se connecter</a></li>
                        <li class="nav-item"><span class="auth-separator d-none d-lg-block"></span></li>
                        <li class="nav-item"><a class="nav-link" href="/jokkofripe/inscription.php">Inscription</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

</header>
<main class="container my-4">
    