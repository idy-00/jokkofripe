<?php
// Démarrer la session pour pouvoir y accéder
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Suppression des variables de session
// On peut simplement réinitialiser le tableau $_SESSION
$_SESSION = array();

// 2. Destruction de la session
// Invalide la session courante.
session_destroy(); 

// 3. Redirection vers la page d'accueil
header('Location: index.php');
exit();
?>