<?php
// Démarrer la session pour gérer les messages d'erreur et la connexion
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Inclure la connexion à la base de données (pdo)
require_once __DIR__ . '/../core/database.php';

// Fonction utilitaire de redirection
function redirect_with_error($message, $old_values) {
    $_SESSION['error_message'] = $message;
    $_SESSION['old_values'] = $old_values;
    header('Location: /jokkofripe/inscription.php');
    exit();
}

// 2. Vérifier que la requête est bien un POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /jokkofripe/inscription.php');
    exit();
}

// Nettoyage et récupération des données postées
$post = array_map('trim', $_POST);
$old_values = $post; 

$username = htmlspecialchars($post['username'] ?? '');
$email = filter_var($post['email'] ?? '', FILTER_SANITIZE_EMAIL);
$first_name = htmlspecialchars($post['first_name'] ?? '');
$last_name = htmlspecialchars($post['last_name'] ?? '');
$city = htmlspecialchars($post['city'] ?? '');
$password = $post['password'] ?? '';
$password_confirm = $post['password_confirm'] ?? '';

// --- 3. Validation des champs vides et basique ---
if (empty($username) || empty($email) || empty($first_name) || empty($last_name) || empty($city) || empty($password) || empty($password_confirm)) {
    redirect_with_error("Veuillez remplir tous les champs du formulaire.", $old_values);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_with_error("L'adresse email fournie n'est pas valide.", $old_values);
}

if ($password !== $password_confirm) {
    redirect_with_error("Les deux mots de passe ne correspondent pas.", $old_values);
}

// --- 4. Validation de la complexité du mot de passe ---
// Exigence: minimum 8 caractères, une majuscule, un chiffre
if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
    // Note: Le JS offre une jauge, mais la vérification PHP reste la sécurité finale.
    redirect_with_error("Le mot de passe doit faire au moins 8 caractères et inclure une majuscule et un chiffre.", $old_values);
}


// --- 5. Vérification de l'unicité de l'email et du nom d'utilisateur dans la BDD ---
try {
    // Vérification de l'email
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    if ($stmt->fetchColumn() > 0) {
        redirect_with_error("Cette adresse email est déjà utilisée.", $old_values);
    }
    
    // Vérification du nom d'utilisateur
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :username");
    $stmt->execute(['username' => $username]);
    if ($stmt->fetchColumn() > 0) {
        redirect_with_error("Ce nom d'utilisateur est déjà pris.", $old_values);
    }

} catch (PDOException $e) {
    error_log("Erreur de vérification BDD: " . $e->getMessage());
    redirect_with_error("Une erreur interne est survenue lors de la vérification. Veuillez réessayer.", $old_values);
}


// --- 6. Hachage du mot de passe et Insertion ---
$hashed_password = password_hash($password, PASSWORD_BCRYPT);
$is_admin = 0; 

try {
    // CORRECTION APPLIQUÉE : La colonne est nommée 'password'
    $stmt = $pdo->prepare("
        INSERT INTO users (username, email, password, first_name, last_name, city, is_admin, created_at)
        VALUES (:username, :email, :password, :first_name, :last_name, :city, :is_admin, NOW())
    ");
    
    $stmt->execute([
        'username' => $username,
        'email' => $email,
        'password' => $hashed_password, // <-- CORRIGÉ
        'first_name' => $first_name,
        'last_name' => $last_name,
        'city' => $city,
        'is_admin' => $is_admin
    ]);
    
    // --- 7. Inscription réussie : Connexion automatique et redirection ---
    
    $user_id = $pdo->lastInsertId();

    // Initialiser la session utilisateur
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $username;
    $_SESSION['is_logged_in'] = true; // Ajout d'une clé booléenne pour la clarté
    $_SESSION['is_admin'] = (bool)$is_admin;
    
    // Succès! Rediriger vers la page du compte
    header('Location: /jokkofripe/mon-compte.php');
    exit();

} catch (PDOException $e) {
    // Ce bloc ne devrait plus s'activer si l'erreur était le nom de colonne
    error_log("Erreur d'insertion BDD: " . $e->getMessage());
    redirect_with_error("Erreur lors de la création du compte. Contactez l'administrateur.", $old_values);
}