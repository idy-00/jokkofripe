<?php
// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../core/database.php';

function redirect_with_error($message, $old_values) {
    $_SESSION['error_message'] = $message;
    $_SESSION['old_values'] = $old_values;
    header('Location: /jokkofripe/vendre.php');
    exit();
}

function redirect_with_success($message) {
    $_SESSION['success_message'] = $message;
    header('Location: /jokkofripe/vendre.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
    header('Location: /jokkofripe/connexion.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$post = $_POST;

// --- 1. Nettoyage et validation des données textuelles ---
$title = trim(htmlspecialchars($post['title'] ?? ''));
$description = trim(htmlspecialchars($post['description'] ?? ''));
$category = trim(htmlspecialchars($post['category'] ?? ''));
$price = filter_var($post['price'] ?? 0, FILTER_VALIDATE_FLOAT);

if (empty($title) || empty($description) || empty($category) || $price === false || $price <= 0) {
    redirect_with_error("Veuillez remplir tous les champs correctement (le prix doit être positif).", $post);
}

// --- 2. Récupération des infos de catégorie ---
$stmt_cat = $pdo->prepare("SELECT id, name, slug FROM categories WHERE name = :name LIMIT 1");
$stmt_cat->execute(['name' => $category]);
$cat = $stmt_cat->fetch(PDO::FETCH_ASSOC);

if (!$cat) {
    redirect_with_error("La catégorie sélectionnée est invalide.", $post);
}

// --- 3. GESTION SÉCURISÉE DE L'UPLOAD MULTIPLE ---
$uploaded_paths = [];
$files = $_FILES['images'] ?? null;
$max_files = 3;
$max_size = 2 * 1024 * 1024; // 2 Mo
$allowed_mimes = ['image/jpeg', 'image/png', 'image/gif'];
$upload_dir = __DIR__ . '/../assets/uploads/products/';

// Vérifier si des fichiers ont été soumis
if (!$files || empty($files['name'][0])) {
    redirect_with_error("Veuillez sélectionner au moins une image pour votre article.", $post);
}

// S'assurer que le dossier d'upload existe
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true); 
}

$count_uploaded = 0;
for ($i = 0; $i < count($files['name']); $i++) {
    if ($files['error'][$i] !== UPLOAD_ERR_OK || $count_uploaded >= $max_files) {
        continue;
    }

    $file_size = $files['size'][$i];
    $tmp_name = $files['tmp_name'][$i];
    $original_name = $files['name'][$i];

    if ($file_size > $max_size) {
        redirect_with_error("Le fichier " . htmlspecialchars($original_name) . " dépasse la taille maximale (2 Mo).", $post);
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $tmp_name);
    finfo_close($finfo);

    if (!in_array($mime_type, $allowed_mimes)) {
        redirect_with_error("Le type de fichier de " . htmlspecialchars($original_name) . " est non autorisé.", $post);
    }

    $extension = pathinfo($original_name, PATHINFO_EXTENSION);
    $safe_filename = uniqid('prod_', true) . '.' . $extension;
    $destination = $upload_dir . $safe_filename;

    if (!move_uploaded_file($tmp_name, $destination)) {
        error_log("Erreur lors du déplacement d'un fichier.");
        redirect_with_error("Erreur interne lors de l'enregistrement de l'image. Veuillez réessayer.", $post);
    }

    $uploaded_paths[] = 'assets/uploads/products/' . $safe_filename;
    $count_uploaded++;
}

if (empty($uploaded_paths)) {
    redirect_with_error("Aucun fichier valide n'a pu être téléchargé. Veuillez vérifier les formats/tailles.", $post);
}

// --- 4. Insertion du Produit + Images ---
try {
    $pdo->beginTransaction();

    // Insertion produit
    $stmt_product = $pdo->prepare("
        INSERT INTO products 
        (user_id, title, description, price, category_id, category_name, category_slug, status) 
        VALUES (:user_id, :title, :description, :price, :category_id, :category_name, :category_slug, 'available')
    ");

    $stmt_product->execute([
        'user_id' => $user_id,
        'title' => $title,
        'description' => $description,
        'price' => $price,
        'category_id' => $cat['id'],
        'category_name' => $cat['name'],
        'category_slug' => $cat['slug'],
    ]);

    $product_id = $pdo->lastInsertId();

    // Insertion des images
    $stmt_image = $pdo->prepare("
        INSERT INTO product_images (product_id, image_url, is_main)
        VALUES (:product_id, :image_url, :is_main)
    ");

    $is_main = true;
    foreach ($uploaded_paths as $path) {
        $stmt_image->execute([
            'product_id' => $product_id,
            'image_url' => $path,
            'is_main' => (int)$is_main,
        ]);
        $is_main = false;
    }

    // Mettre à jour la colonne main_image_url dans products
    $pdo->prepare("UPDATE products SET main_image_url = :main WHERE id = :id")
        ->execute([
            'main' => $uploaded_paths[0], 
            'id' => $product_id
        ]);

    $pdo->commit();

    redirect_with_success("Votre article '$title' et ses " . count($uploaded_paths) . " photos ont été mis en ligne avec succès !");

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Erreur de transaction BDD: " . $e->getMessage());

    foreach ($uploaded_paths as $path) {
        $full_path = __DIR__ . '/../' . ltrim($path, '/');
        if (file_exists($full_path)) {
            unlink($full_path);
        }
    }

    redirect_with_error("Erreur interne lors de l'enregistrement de votre article.", $post);
}
