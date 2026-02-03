-- ============================================
-- BASE DE DONNÉES RESTAURANT M&S
-- ============================================

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS restaurant_ms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restaurant_ms;

-- ============================================
-- TABLE: users (Utilisateurs)
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    points INT DEFAULT 50,
    orders_count INT DEFAULT 0,
    is_admin BOOLEAN DEFAULT FALSE,
    is_chef BOOLEAN DEFAULT FALSE,
    is_delivery BOOLEAN DEFAULT FALSE,
    join_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    status ENUM('active', 'inactive', 'banned') DEFAULT 'active',
    INDEX idx_email (email),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: categories (Catégories de produits)
-- ============================================
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    icon VARCHAR(10),
    display_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: products (Produits du menu)
-- ============================================
CREATE TABLE IF NOT EXISTS products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    icon VARCHAR(10),
    image_url VARCHAR(255),
    viewers INT DEFAULT 0,
    is_available BOOLEAN DEFAULT TRUE,
    is_popular BOOLEAN DEFAULT FALSE,
    preparation_time INT DEFAULT 20 COMMENT 'Temps de préparation en minutes',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_category (category_id),
    INDEX idx_available (is_available),
    INDEX idx_popular (is_popular)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: orders (Commandes)
-- ============================================
CREATE TABLE IF NOT EXISTS orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    chef_id INT NULL,
    delivery_id INT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    shipping_cost DECIMAL(10, 2) DEFAULT 0,
    discount DECIMAL(10, 2) DEFAULT 0,
    total DECIMAL(10, 2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    status ENUM('pending', 'accepted', 'preparing', 'ready', 'picked_up', 'on_route', 'delivered', 'cancelled') DEFAULT 'pending',
    delivery_name VARCHAR(100),
    delivery_phone VARCHAR(20),
    delivery_city VARCHAR(50),
    delivery_address TEXT,
    delivery_lat DECIMAL(10, 8),
    delivery_lng DECIMAL(11, 8),
    delivery_instructions TEXT,
    estimated_time INT DEFAULT 45 COMMENT 'Temps estimé en minutes',
    live_show_requested BOOLEAN DEFAULT FALSE,
    live_show_approved BOOLEAN DEFAULT FALSE,
    live_show_url VARCHAR(255) NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    accepted_at TIMESTAMP NULL,
    preparing_at TIMESTAMP NULL,
    ready_at TIMESTAMP NULL,
    picked_up_at TIMESTAMP NULL,
    delivered_at TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (chef_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (delivery_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_order_number (order_number),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: order_items (Articles de commande)
-- ============================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    product_price DECIMAL(10, 2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    special_instructions TEXT,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_order (order_id),
    INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: order_tracking (Suivi de commande)
-- ============================================
CREATE TABLE IF NOT EXISTS order_tracking (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    status ENUM('pending', 'accepted', 'preparing', 'ready', 'picked_up', 'on_route', 'delivered', 'cancelled') NOT NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    notes TEXT,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_order (order_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: notifications (Notifications)
-- ============================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    order_id INT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_read (is_read),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: promotions (Promotions)
-- ============================================
CREATE TABLE IF NOT EXISTS promotions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    code VARCHAR(50) UNIQUE,
    discount_type ENUM('percentage', 'fixed') NOT NULL,
    discount_value DECIMAL(10, 2) NOT NULL,
    min_order_amount DECIMAL(10, 2) DEFAULT 0,
    max_uses INT DEFAULT NULL,
    uses_count INT DEFAULT 0,
    start_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    end_date TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_code (code),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: reviews (Avis clients)
-- ============================================
CREATE TABLE IF NOT EXISTS reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    response TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    responded_at TIMESTAMP NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_order (order_id),
    INDEX idx_user (user_id),
    INDEX idx_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: cart_sessions (Sessions de panier)
-- ============================================
CREATE TABLE IF NOT EXISTS cart_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id VARCHAR(100) UNIQUE NOT NULL,
    user_id INT NULL,
    cart_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_session (session_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: delivery_zones (Zones de livraison)
-- ============================================
CREATE TABLE IF NOT EXISTS delivery_zones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    delivery_fee DECIMAL(10, 2) NOT NULL,
    min_order_amount DECIMAL(10, 2) DEFAULT 0,
    estimated_time INT DEFAULT 45 COMMENT 'Temps estimé en minutes',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERTION DES DONNÉES INITIALES
-- ============================================

-- Insertion des catégories
INSERT INTO categories (name, slug, icon, display_order) VALUES
('Tous les plats', 'all', '🍽️', 0),
('Entrées', 'entrees', '🥗', 1),
('Pâtes', 'pates', '🍝', 2),
('Pizzas', 'pizzas', '🍕', 3),
('Plats principaux', 'plats', '🍗', 4),
('Tapas', 'tapas', '🍢', 5),
('Desserts', 'desserts', '🍰', 6),
('Boissons', 'boissons', '🥤', 7);

-- Insertion des produits - ENTRÉES
INSERT INTO products (category_id, name, description, price, icon, viewers, is_popular) VALUES
(2, 'Salade Mechouia', 'Salade tunisienne traditionnelle', 10.00, '🥗', 15, FALSE),
(2, 'Salade Niçoise', 'Thon, œufs, olives, légumes', 12.00, '🥙', 8, FALSE),
(2, 'Brick à l\'œuf', 'Feuille de brick, œuf, thon', 6.00, '🌯', 22, TRUE),
(2, 'Brick Super Chevrettes', 'Brick garnie de crevettes', 8.00, '🦐', 18, FALSE),
(2, 'Seiches Sautées', 'Seiches fraîches sautées', 20.00, '🦑', 12, FALSE),
(2, 'Seiches Grillées', 'Seiches grillées au feu de bois', 20.00, '🔥', 10, FALSE),
(2, 'Soupe de Poisson', 'Soupe traditionnelle de poisson', 10.00, '🍲', 14, FALSE),
(2, 'Thon à l\'Huile', 'Thon frais à l\'huile d\'olive', 7.00, '🐟', 9, FALSE);

-- Insertion des produits - PÂTES
INSERT INTO products (category_id, name, description, price, icon, viewers, is_popular) VALUES
(3, 'Spaghetti Bolognaise', 'Sauce rouge, viande hachée, basilic', 20.00, '🍝', 25, TRUE),
(3, 'Penne Puttanesca', 'Sauce rouge, thon, basilic, olives, piments', 17.00, '🍝', 18, FALSE),
(3, 'Spaghetti Frutti Di Mare', 'Sauce rouge, crevettes, moules, calamar', 29.00, '🦐', 32, TRUE),
(3, 'Penne Quattro Fromaggi', 'Sauce blanche, gruyère, emmental, roquefort', 26.00, '🧀', 21, FALSE),
(3, 'Penne Al Salmone', 'Sauce rouge, saumon, fromage râpé', 30.00, '🐟', 28, FALSE),
(3, 'Ravioli Viande Hachée', 'Sauce blanche, viande hachée, ricotta', 25.00, '🥟', 19, FALSE),
(3, 'Farfalle au Truffe', 'Sauce truffe, fromage truffé', 24.00, '🍝', 15, FALSE),
(3, 'Fell Tunisienne (Bnedek)', 'Sauce tomate, harissa, basilic', 12.00, '🇹🇳', 30, TRUE),
(3, 'Penne Sauce Blanche Fromage', 'Sauce blanche, gruyère râpé, tomates cerises', 19.00, '🧀', 17, FALSE),
(3, 'Tagliatelle Sauce Rosée Escalope', 'Sauce rosée, escalope de poulet, 4 fromages', 22.00, '🍝', 23, FALSE);

-- Insertion des produits - PIZZAS
INSERT INTO products (category_id, name, description, price, icon, viewers, is_popular) VALUES
(4, 'Pizza Margherita', 'Sauce tomate, mozzarella, basilic', 11.00, '🍕', 35, TRUE),
(4, 'Pizza Tonno', 'Sauce tomate, mozzarella, thon, olives', 13.00, '🍕', 28, FALSE),
(4, 'Pizza Pepperoni', 'Sauce tomate, mozzarella, pepperoni', 13.00, '🍕', 32, TRUE),
(4, 'Pizza Végétarienne', 'Sauce tomate, mozzarella, légumes', 12.00, '🍕', 24, FALSE),
(4, 'Pizza Viande Hachée', 'Sauce tomate, mozzarella, viande hachée', 17.00, '🍕', 26, FALSE),
(4, 'Pizza Pollo', 'Crème fraîche, mozzarella, poulet, champignons', 20.00, '🍕', 29, FALSE),
(4, 'Pizza Del Mare', 'Sauce tomate, fruits de mer', 25.00, '🍕', 31, FALSE),
(4, 'Pizza 4 Fromages', 'Sauce blanche, assortiment de fromages', 23.00, '🍕', 27, TRUE),
(4, 'Pizza M&S', 'Sauce tomate, mozzarella, thon, jambon, poulet', 32.00, '🍕', 20, TRUE);

-- Insertion des produits - PLATS PRINCIPAUX
INSERT INTO products (category_id, name, description, price, icon, viewers, is_popular) VALUES
(5, 'Le Grillé', 'Escalope grillée, riz, frites, légumes', 16.00, '🍗', 22, FALSE),
(5, 'Le Panée', 'Escalope panée, riz, frites', 18.00, '🍗', 25, TRUE),
(5, 'Emincé de Bœuf', 'Riz, frites, salade verte', 25.00, '🥩', 18, FALSE),
(5, 'Le Jardin', 'Salade de pâtes, salade niçoise, frites', 13.00, '🥗', 15, FALSE),
(5, 'El Pollo', 'Poulet et champignons sauce blanche', 20.00, '🍗', 20, FALSE),
(5, 'Le Marin', 'Filet de poisson, penne sauce rouge, frites', 23.00, '🐟', 16, FALSE),
(5, 'Le Djerbien', 'Riz, légumes vapeur, viande d\'agneau', 24.00, '🍖', 14, FALSE),
(5, 'Le Tunisien', 'Couscous, agneau, pois chiches, raisins secs', 26.00, '🇹🇳', 30, TRUE),
(5, 'L\'Italien', 'Lasagne bolognaise', 20.00, '🍝', 28, TRUE);

-- Insertion des produits - TAPAS
INSERT INTO products (category_id, name, description, price, icon, viewers, is_popular) VALUES
(6, 'Assiette de Frites', 'Frites maison croustillantes', 10.00, '🍟', 40, TRUE),
(6, 'Calamar Doré', '8 pièces, sauce tartare', 19.00, '🦑', 22, FALSE),
(6, 'Moules', 'Sauce, frites', 22.00, '🐚', 18, FALSE),
(6, 'Nuggets', '8 pièces de nuggets de poulet', 16.00, '🍗', 25, TRUE),
(6, 'Mini Brochettes de Kebab', '5 brochettes savoureuses', 20.00, '🍢', 19, FALSE),
(6, 'Chevrettes Panées', 'Environ 150 g de crevettes panées', 22.00, '🦐', 21, FALSE),
(6, 'Camembert Pané', '6 pièces de camembert frit', 23.00, '🧀', 17, FALSE),
(6, 'Mozzarella Cerise', '8 pièces, sauce pesto', 21.00, '🧀', 15, FALSE),
(6, 'Planche de Fromages', 'Assortiment pour 2 personnes', 35.00, '🧀', 12, FALSE),
(6, 'L\'Océan', 'Planche fruits de mer (2 pers.)', 50.00, '🐙', 10, TRUE);

-- Insertion des produits - DESSERTS
INSERT INTO products (category_id, name, description, price, icon, viewers, is_popular) VALUES
(7, 'Tiramisu', 'Tiramisu au Nutella', 12.00, '🍰', 35, TRUE),
(7, 'Mousse au Chocolat', 'Mousse légère au chocolat noir', 10.00, '🍫', 28, FALSE),
(7, 'Crème Brûlée', 'Crème vanille caramélisée', 12.00, '🍮', 25, FALSE),
(7, 'Tarte au Citron', 'Tarte citron meringuée', 13.00, '🍋', 22, FALSE),
(7, 'Glaces', '2 boules au choix', 14.00, '🍨', 40, TRUE);

-- Insertion des produits - BOISSONS
INSERT INTO products (category_id, name, description, price, icon, viewers, is_popular) VALUES
(8, 'Soda', 'Coca, Fanta, Sprite', 6.00, '🥤', 50, TRUE),
(8, 'Eau Minérale 1L', 'Eau minérale naturelle', 4.00, '💧', 45, FALSE),
(8, 'Eau Minérale 2L', 'Grande bouteille d\'eau', 7.00, '💧', 30, FALSE),
(8, 'Thé à la Menthe', 'Thé vert à la menthe fraîche', 6.00, '🍵', 35, TRUE),
(8, 'Jus de Saison', 'Jus frais de fruits de saison', 9.00, '🧃', 28, FALSE);

-- Insertion des zones de livraison
INSERT INTO delivery_zones (name, delivery_fee, min_order_amount, estimated_time) VALUES
('Tunis Centre', 0.00, 40.00, 30),
('Ariana', 5.00, 30.00, 35),
('La Marsa', 7.00, 30.00, 40),
('Sidi Bou Said', 7.00, 30.00, 45),
('Carthage', 6.00, 30.00, 40),
('Le Bardo', 5.00, 30.00, 35),
('La Goulette', 6.00, 30.00, 35),
('El Menzah', 4.00, 30.00, 30),
('Ennasr', 5.00, 30.00, 35),
('El Manar', 5.00, 30.00, 35);

-- Insertion d'un compte administrateur par défaut
-- Mot de passe: admin123 (à changer en production)
INSERT INTO users (name, email, password, phone, points, is_admin, status) VALUES
('Administrateur', 'admin@restaurant-ms.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+216 20 000 000', 0, TRUE, 'active');

-- Insertion d'un compte chef par défaut
INSERT INTO users (name, email, password, phone, points, is_chef, status) VALUES
('Chef Principal', 'chef@restaurant-ms.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+216 20 000 001', 0, TRUE, 'active');

-- Insertion d'un compte livreur par défaut
INSERT INTO users (name, email, password, phone, points, is_delivery, status) VALUES
('Livreur 1', 'delivery@restaurant-ms.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+216 20 000 002', 0, TRUE, 'active');

-- Insertion d'une promotion active
INSERT INTO promotions (title, description, code, discount_type, discount_value, min_order_amount, max_uses, end_date, is_active) VALUES
('Bienvenue15', 'Réduction de 15% pour les nouveaux clients', 'BIENVENUE15', 'percentage', 15.00, 20.00, 100, DATE_ADD(NOW(), INTERVAL 30 DAY), TRUE);

-- ============================================
-- VUES UTILES
-- ============================================

-- Vue pour les statistiques de commandes
CREATE OR REPLACE VIEW order_statistics AS
SELECT 
    DATE(created_at) as order_date,
    COUNT(*) as total_orders,
    SUM(total) as total_revenue,
    AVG(total) as average_order_value,
    COUNT(CASE WHEN status = 'delivered' THEN 1 END) as delivered_orders,
    COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_orders
FROM orders
GROUP BY DATE(created_at);

-- Vue pour les produits populaires
CREATE OR REPLACE VIEW popular_products AS
SELECT 
    p.id,
    p.name,
    p.price,
    c.name as category_name,
    COUNT(oi.id) as times_ordered,
    SUM(oi.quantity) as total_quantity,
    SUM(oi.subtotal) as total_revenue
FROM products p
LEFT JOIN order_items oi ON p.id = oi.product_id
LEFT JOIN categories c ON p.category_id = c.id
GROUP BY p.id
ORDER BY times_ordered DESC;

-- ============================================
-- TRIGGERS
-- ============================================

-- Trigger pour mettre à jour le compteur de commandes de l'utilisateur
DELIMITER //
CREATE TRIGGER after_order_insert
AFTER INSERT ON orders
FOR EACH ROW
BEGIN
    UPDATE users 
    SET orders_count = orders_count + 1,
        points = points + 50
    WHERE id = NEW.user_id;
END//
DELIMITER ;

-- Trigger pour créer une entrée de suivi lors de la création d'une commande
DELIMITER //
CREATE TRIGGER after_order_create_tracking
AFTER INSERT ON orders
FOR EACH ROW
BEGIN
    INSERT INTO order_tracking (order_id, status, notes, created_by)
    VALUES (NEW.id, NEW.status, 'Commande créée', NEW.user_id);
END//
DELIMITER ;

-- Trigger pour créer une notification lors du changement de statut
DELIMITER //
CREATE TRIGGER after_order_status_change
AFTER UPDATE ON orders
FOR EACH ROW
BEGIN
    IF OLD.status != NEW.status THEN
        INSERT INTO notifications (user_id, order_id, type, title, message)
        VALUES (
            NEW.user_id,
            NEW.id,
            CONCAT('order_', NEW.status),
            CONCAT('Commande ', NEW.order_number),
            CONCAT('Votre commande est maintenant : ', NEW.status)
        );
        
        INSERT INTO order_tracking (order_id, status, notes)
        VALUES (NEW.id, NEW.status, CONCAT('Statut changé à: ', NEW.status));
    END IF;
END//
DELIMITER ;

-- ============================================
-- INDEX SUPPLÉMENTAIRES POUR LES PERFORMANCES
-- ============================================

CREATE INDEX idx_orders_date_status ON orders(created_at, status);
CREATE INDEX idx_products_category_available ON products(category_id, is_available);
CREATE INDEX idx_notifications_user_read ON notifications(user_id, is_read);
CREATE INDEX idx_order_items_product_order ON order_items(product_id, order_id);

-- ============================================
-- FIN DU SCRIPT
-- ============================================