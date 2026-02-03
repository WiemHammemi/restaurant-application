<?php
/**
 * Fichier de fonctions et classes globales
 * Restaurant M&S
 */

require_once __DIR__ . '/../config/config.php';

// ============================================================================
// CLASSE USER - Gestion des utilisateurs
// ============================================================================

class User {
    /**
     * Créer un nouvel utilisateur
     */
    public static function create($name, $email, $password, $phone = '', $role = 'customer') {
        try {
            $db = getDB();
            
            // Vérifier si l'email existe déjà
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Cet email est déjà utilisé'];
            }
            
            // Hacher le mot de passe
            $hashedPassword = password_hash($password, HASH_ALGORITHM);
            
            // Insérer l'utilisateur
            $stmt = $db->prepare("
                INSERT INTO users (name, email, password, phone, role, points, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$name, $email, $hashedPassword, $phone, $role, WELCOME_POINTS]);
            
            $userId = $db->lastInsertId();
            
            // Logger l'activité
            logActivity($userId, 'user_registered', "Nouvel utilisateur: $name ($email)");
            
            return [
                'success' => true,
                'message' => 'Inscription réussie!',
                'user_id' => $userId
            ];
        } catch (PDOException $e) {
            error_log("Erreur lors de la création de l'utilisateur: " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue lors de l\'inscription'];
        }
    }
    
    /**
     * Connexion utilisateur
     */
    public static function login($email, $password) {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user || !password_verify($password, $user['password'])) {
                return ['success' => false, 'message' => 'Email ou mot de passe incorrect'];
            }
            
            // Mettre à jour la date de dernière connexion
            $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Créer la session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_points'] = $user['points'];
            $_SESSION['is_admin'] = ($user['role'] === 'admin');
            $_SESSION['is_chef'] = ($user['role'] === 'chef');
            $_SESSION['is_delivery'] = ($user['role'] === 'delivery');
            
            // Logger l'activité
            logActivity($user['id'], 'user_login', 'Connexion réussie');
            
            // Retourner les infos utilisateur (sans le mot de passe)
            unset($user['password']);
            
            return [
                'success' => true,
                'message' => 'Connexion réussie!',
                'user' => $user
            ];
        } catch (PDOException $e) {
            error_log("Erreur lors de la connexion: " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue'];
        }
    }
    
    /**
     * Déconnexion utilisateur
     */
    public static function logout() {
        if (isset($_SESSION['user_id'])) {
            logActivity($_SESSION['user_id'], 'user_logout', 'Déconnexion');
        }
        
        session_destroy();
        return ['success' => true, 'message' => 'Déconnexion réussie'];
    }
    
    /**
     * Obtenir un utilisateur par ID
     */
    public static function getById($userId) {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT id, name, email, phone, role, points, created_at, last_login FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de l'utilisateur: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Mettre à jour les points
     */
    public static function updatePoints($userId, $points) {
        try {
            $db = getDB();
            $stmt = $db->prepare("UPDATE users SET points = points + ? WHERE id = ?");
            return $stmt->execute([$points, $userId]);
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour des points: " . $e->getMessage());
            return false;
        }
    }
}

// ============================================================================
// CLASSE CATEGORY - Gestion des catégories
// ============================================================================

class Category {
    /**
     * Obtenir toutes les catégories
     */
    public static function getAll() {
        try {
            $db = getDB();
            $stmt = $db->query("
                SELECT c.*, COUNT(p.id) as product_count
                FROM categories c
                LEFT JOIN products p ON c.id = p.category_id AND p.is_available = 1
                WHERE c.is_active = 1
                GROUP BY c.id
                ORDER BY c.display_order ASC
            ");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des catégories: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtenir une catégorie par slug
     */
    public static function getBySlug($slug) {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM categories WHERE slug = ? AND is_active = 1");
            $stmt->execute([$slug]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de la catégorie: " . $e->getMessage());
            return null;
        }
    }
}

// ============================================================================
// CLASSE PRODUCT - Gestion des produits
// ============================================================================

class Product {
    /**
     * Obtenir tous les produits (avec filtre catégorie optionnel)
     */
    public static function getAll($categorySlug = null) {
        try {
            $db = getDB();
            
            if ($categorySlug && $categorySlug !== 'all') {
                $stmt = $db->prepare("
                    SELECT p.*, c.name as category_name, c.slug as category_slug
                    FROM products p
                    INNER JOIN categories c ON p.category_id = c.id
                    WHERE c.slug = ? AND p.is_available = 1
                    ORDER BY p.is_popular DESC, p.name ASC
                ");
                $stmt->execute([$categorySlug]);
            } else {
                $stmt = $db->query("
                    SELECT p.*, c.name as category_name, c.slug as category_slug
                    FROM products p
                    INNER JOIN categories c ON p.category_id = c.id
                    WHERE p.is_available = 1
                    ORDER BY p.is_popular DESC, c.display_order ASC, p.name ASC
                ");
            }
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des produits: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtenir un produit par ID
     */
    public static function getById($productId) {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT p.*, c.name as category_name, c.slug as category_slug
                FROM products p
                INNER JOIN categories c ON p.category_id = c.id
                WHERE p.id = ?
            ");
            $stmt->execute([$productId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération du produit: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Incrémenter le compteur de vues
     */
    public static function incrementViewers($productId) {
        try {
            $db = getDB();
            $stmt = $db->prepare("UPDATE products SET viewers = viewers + 1 WHERE id = ?");
            return $stmt->execute([$productId]);
        } catch (PDOException $e) {
            error_log("Erreur lors de l'incrémentation des vues: " . $e->getMessage());
            return false;
        }
    }
}

// ============================================================================
// CLASSE CART - Gestion du panier (Session)
// ============================================================================

class Cart {
    /**
     * Obtenir les articles du panier
     */
    public static function getItems() {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        $cart = [];
        foreach ($_SESSION['cart'] as $productId => $quantity) {
            $product = Product::getById($productId);
            if ($product && $product['is_available']) {
                $cart[$productId] = [
                    'product_id' => $product['id'],
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'quantity' => $quantity,
                    'icon' => $product['icon'],
                    'image_url' => $product['image_url'],
                    'subtotal' => $product['price'] * $quantity
                ];
            }
        }
        
        return $cart;
    }
    
    /**
     * Ajouter un article au panier
     */
    public static function addItem($productId, $quantity = 1) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        $product = Product::getById($productId);
        if (!$product || !$product['is_available']) {
            return ['success' => false, 'message' => 'Produit non disponible'];
        }
        
        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] += $quantity;
        } else {
            $_SESSION['cart'][$productId] = $quantity;
        }
        
        return [
            'success' => true,
            'message' => 'Produit ajouté au panier',
            'cart' => self::getItems()
        ];
    }
    
    /**
     * Mettre à jour la quantité d'un article
     */
    public static function updateQuantity($productId, $quantity) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        if ($quantity <= 0) {
            unset($_SESSION['cart'][$productId]);
        } else {
            $_SESSION['cart'][$productId] = $quantity;
        }
        
        return [
            'success' => true,
            'message' => 'Panier mis à jour',
            'cart' => self::getItems()
        ];
    }
    
    /**
     * Vider le panier
     */
    public static function clear() {
        $_SESSION['cart'] = [];
        return ['success' => true, 'message' => 'Panier vidé'];
    }
    
    /**
     * Obtenir le total du panier
     */
    public static function getTotal() {
        $items = self::getItems();
        $total = 0;
        foreach ($items as $item) {
            $total += $item['subtotal'];
        }
        return $total;
    }
}

// ============================================================================
// CLASSE ORDER - Gestion des commandes
// ============================================================================

class Order {
    /**
     * Créer une nouvelle commande
     */
    public static function create($userId, $items, $location, $paymentMethod) {
        try {
            $db = getDB();
            $db->beginTransaction();
            
            // Calculer les montants
            $subtotal = 0;
            foreach ($items as $item) {
                $subtotal += $item['subtotal'];
            }
            
            $shippingCost = calculateShippingCost($subtotal, $location['city']);
            $discount = 0;
            
            // Appliquer les promotions si applicable
            if ($subtotal >= 200) {
                $discount = 6; // Boisson gratuite
            }
            
            $total = $subtotal + $shippingCost - $discount;
            
            // Générer le numéro de commande
            $orderNumber = generateOrderNumber();
            
            // Insérer la commande
            $stmt = $db->prepare("
                INSERT INTO orders (
                    order_number, user_id, delivery_name, delivery_phone, 
                    delivery_address, delivery_city, delivery_location_lat, 
                    delivery_location_lng, items, payment_method, subtotal, 
                    shipping_cost, discount, total_amount, status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            
            $stmt->execute([
                $orderNumber,
                $userId,
                $location['deliveryName'],
                $location['deliveryPhone'],
                $location['deliveryAddress'],
                $location['city'],
                $location['lat'] ?? null,
                $location['lng'] ?? null,
                json_encode(array_values($items)),
                $paymentMethod,
                $subtotal,
                $shippingCost,
                $discount,
                $total
            ]);
            
            $orderId = $db->lastInsertId();
            
            // Ajouter l'historique de suivi
            $stmt = $db->prepare("
                INSERT INTO order_tracking (order_id, status, notes, created_by, created_at)
                VALUES (?, 'pending', 'Commande créée', ?, NOW())
            ");
            $stmt->execute([$orderId, $userId]);
            
            // Envoyer notification
            sendNotification(null, $orderId, 'order_pending', 
                'Nouvelle commande', 
                "Nouvelle commande $orderNumber"
            );
            
            $db->commit();
            
            // Logger l'activité
            logActivity($userId, 'order_created', "Commande $orderNumber créée");
            
            return [
                'success' => true,
                'message' => 'Commande créée avec succès!',
                'order_id' => $orderId,
                'order_number' => $orderNumber
            ];
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Erreur lors de la création de la commande: " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue'];
        }
    }
    
    /**
     * Obtenir une commande par ID
     */
    public static function getById($orderId) {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT o.*, u.name as user_name, u.email as user_email,
                       d.name as delivery_person_name
                FROM orders o
                INNER JOIN users u ON o.user_id = u.id
                LEFT JOIN users d ON o.delivery_person_id = d.id
                WHERE o.id = ?
            ");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            
            if ($order) {
                // Compter les articles
                $items = json_decode($order['items'], true);
                $order['items_count'] = count($items);
            }
            
            return $order;
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de la commande: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Obtenir les commandes par utilisateur
     */
    public static function getByUserId($userId, $limit = 10) {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT o.*, 
                       LENGTH(o.items) - LENGTH(REPLACE(o.items, '{', '')) as items_count
                FROM orders o
                WHERE o.user_id = ?
                ORDER BY o.created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$userId, $limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des commandes: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtenir toutes les commandes (admin/chef/delivery)
     */
    public static function getAll($status = '', $limit = 50) {
        try {
            $db = getDB();
            
            if ($status) {
                $stmt = $db->prepare("
                    SELECT o.*, u.name as user_name,
                           LENGTH(o.items) - LENGTH(REPLACE(o.items, '{', '')) as items_count
                    FROM orders o
                    INNER JOIN users u ON o.user_id = u.id
                    WHERE o.status = ?
                    ORDER BY o.created_at DESC
                    LIMIT ?
                ");
                $stmt->execute([$status, $limit]);
            } else {
                $stmt = $db->prepare("
                    SELECT o.*, u.name as user_name,
                           LENGTH(o.items) - LENGTH(REPLACE(o.items, '{', '')) as items_count
                    FROM orders o
                    INNER JOIN users u ON o.user_id = u.id
                    ORDER BY o.created_at DESC
                    LIMIT ?
                ");
                $stmt->execute([$limit]);
            }
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des commandes: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Mettre à jour le statut d'une commande
     */
    public static function updateStatus($orderId, $status, $userId = null) {
        try {
            $db = getDB();
            $db->beginTransaction();
            
            // Mettre à jour le statut
            $stmt = $db->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$status, $orderId]);
            
            // Si le statut est "picked_up", assigner le livreur
            if ($status === 'picked_up' && $userId) {
                $stmt = $db->prepare("UPDATE orders SET delivery_person_id = ? WHERE id = ?");
                $stmt->execute([$userId, $orderId]);
            }
            
            // Si le statut est "delivered", enregistrer la date
            if ($status === 'delivered') {
                $stmt = $db->prepare("UPDATE orders SET delivered_at = NOW() WHERE id = ?");
                $stmt->execute([$orderId]);
            }
            
            // Ajouter l'historique de suivi
            $stmt = $db->prepare("
                INSERT INTO order_tracking (order_id, status, created_by, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$orderId, $status, $userId]);
            
            // Récupérer la commande pour les notifications
            $order = self::getById($orderId);
            
            // Envoyer notification au client
            sendNotification($order['user_id'], $orderId, "order_$status", 
                ORDER_STATUSES[$status], 
                "Votre commande {$order['order_number']} est maintenant: " . ORDER_STATUSES[$status]
            );
            
            $db->commit();
            
            return [
                'success' => true,
                'message' => 'Statut mis à jour'
            ];
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Erreur lors de la mise à jour du statut: " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue'];
        }
    }
}

// ============================================================================
// FONCTION REQUIRE DELIVERY
// ============================================================================

function requireDelivery() {
    requireLogin();
    if (!isDelivery()) {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}
?>