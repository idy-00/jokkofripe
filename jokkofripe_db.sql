-- =========================================================
-- JOKKO FRIPE - SCRIPT D'INITIALISATION SANS DROP (ROBUSTE)
-- =========================================================

-- 1. Création et sélection de la base de données (Si l'option vous est permise)
CREATE DATABASE IF NOT EXISTS `jokkofripe_db` 
    DEFAULT CHARACTER SET utf8mb4 
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `jokkofripe_db`;

-- 2. Désactiver temporairement la vérification des clés étrangères
SET FOREIGN_KEY_CHECKS = 0;


-- ---------------------------------------------------------
-- 3. TABLE users (La base, aucune dépendance)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL, 
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    city VARCHAR(100) NOT NULL,
    phone_number VARCHAR(20) NULL,
    is_admin BOOLEAN DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------
-- 4. TABLE products (Dépend de users)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    category VARCHAR(50) NOT NULL,
    image_url VARCHAR(255) NULL,
    status ENUM('active', 'sold', 'draft', 'deleted') DEFAULT 'active',
    views INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE -- Clé étrangère immédiatement créée
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------
-- 5. TABLE orders (Dépend des deux, liens créés à la fin)
-- ---------------------------------------------------------
-- Nous créons la table SANS les clés étrangères
CREATE TABLE IF NOT EXISTS `orders` (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    seller_id INT UNSIGNED NOT NULL,
    buyer_id INT UNSIGNED NULL,
    amount DECIMAL(10, 2) NOT NULL,
    order_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'paid', 'shipped', 'completed', 'cancelled') DEFAULT 'paid'
    
    -- NOTE : PAS de FOREIGN KEY ici pour éviter l'erreur 1005 immédiate
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------
-- 6. AJOUT DES CLÉS ÉTRANGÈRES À LA TABLE orders
-- ---------------------------------------------------------
-- On ajoute les contraintes MAINTENANT que toutes les tables existent.
ALTER TABLE `orders`
    ADD CONSTRAINT fk_order_product 
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT, 
    ADD CONSTRAINT fk_order_seller 
        FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    ADD CONSTRAINT fk_order_buyer 
        FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS `product_images` (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL, -- L'article auquel appartient la photo
    image_url VARCHAR(255) NOT NULL, -- Le chemin vers le fichier (ex: /jokkofripe/assets/uploads/products/prod_123.jpg)
    is_main BOOLEAN DEFAULT 0, -- Utile pour identifier la photo principale (optionnel, mais bon)
    
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `messages` (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, -- MODIFIÉ (si nécessaire)
    sender_id INT UNSIGNED NOT NULL COMMENT 'ID de l utilisateur qui envoie le message',
    receiver_id INT UNSIGNED NOT NULL COMMENT 'ID de l utilisateur qui reçoit le message',
    product_id INT UNSIGNED NULL COMMENT 'L article concerné par la discussion (peut être null)', -- MODIFIÉ (si nécessaire)
    content TEXT NOT NULL COMMENT 'Contenu du message',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_read BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (sender_id) REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);
CREATE TABLE IF NOT EXISTS `categories` (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (name, slug) VALUES 
('T-Shirts & Polos', 't-shirts-polos'),
('Robes & Jupes', 'robes-jupes'),
('Chaussures', 'chaussures'),
('Accessoires', 'accessoires'),
('Pantalons & Jeans', 'pantalons-jeans'),
('Vestes & Manteaux', 'vestes-manteaux');
-- 7. Réactiver la vérification des clés étrangères
SET FOREIGN_KEY_CHECKS = 1;

-- =========================================================
-- FIN DU SCRIPT SQL DÉFINITIF ET ROBUSTE
-- =========================================================