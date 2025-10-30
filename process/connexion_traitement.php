<?php
// Démarrer la session en premier
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Inclure la connexion à la base de données (pdo)
require_once __DIR__ . '/../core/database.php';

// Fonction utilitaire de redirection en cas d'erreur de connexion
function redirect_with_error($message, $old_email) {
    $_SESSION['login_error_message'] = $message;
    $_SESSION['old_email'] = $old_email; // Conserver l'email pour l'utilisateur
    header('Location: /jokkofripe/connexion.php');
    exit();
}

// 2. Vérifier que la requête est bien un POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /jokkofripe/connexion.php');
    exit();
}

// Nettoyage et récupération des données
$email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
$password = $_POST['password'] ?? '';

// --- 3. Validation des champs de base ---
if (empty($email) || empty($password)) {
    redirect_with_error("Veuillez saisir votre email et votre mot de passe.", $email);
}

// --- 4. Récupération de l'utilisateur par l'email ---
try {
    // On récupère le mot de passe haché stocké
    $stmt = $pdo->prepare("SELECT id, username, password, is_admin FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    // Si aucun utilisateur n'est trouvé ou si le mot de passe ne correspond pas
    if (!$user || !password_verify($password, $user['password'])) {
        // Message générique pour des raisons de sécurité
        redirect_with_error("Identifiants incorrects. Veuillez vérifier votre email et mot de passe.", $email);
    }
    
    // --- 5. Connexion réussie : Démarrage de la session ---
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['is_logged_in'] = true; 
    $_SESSION['is_admin'] = (bool)$user['is_admin'];
    
    // Redirection vers le tableau de bord
    header('Location: /jokkofripe/mon-compte.php');
    exit();

} catch (PDOException $e) {
    // Erreur de la base de données
    error_log("Erreur de connexion BDD: " . $e->getMessage());
    redirect_with_error("Une erreur interne est survenue. Veuillez réessayer.", $email);
}