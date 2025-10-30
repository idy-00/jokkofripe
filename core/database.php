<?php

// --- PARAMÈTRES DE CONNEXION ---
// À MODIFIER avec vos propres identifiants
define('DB_HOST', 'localhost');
define('DB_NAME', 'jokkofripe_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Variable globale pour stocker la connexion
$pdo = null;

try {
    // Construction du DSN (Data Source Name)
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    
    // Options PDO pour gérer les erreurs et le mode de récupération des données
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Afficher les exceptions en cas d'erreur (idéal pour le développement)
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Récupérer les résultats sous forme de tableau associatif
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Désactiver l'émulation pour de meilleures performances et sécurité
    ];

    // Établissement de la connexion
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

} catch (\PDOException $e) {
    // Arrêter le script et afficher un message d'erreur si la connexion échoue
    // En production, il est préférable d'afficher un message générique.
    die("Erreur de connexion à la base de données: " . $e->getMessage());
}

// $pdo est maintenant l'objet de connexion que vous utiliserez pour toutes les requêtes SQL.