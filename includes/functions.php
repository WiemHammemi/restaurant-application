<?php
/**
 * Fichier de fonctions utilitaires
 * Restaurant M&S
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Classe User - Gestion des utilisateurs
 */
class User {
    
    /**
     * Créer un nouvel utilisateur
     */
    public static function create($name, $email, $password, $phone = '') {
        try {
            $db = getDB();
            
            // Vérifier si l'email existe déjà
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Un compte avec cet email existe déjà'];
            }
            
            // Hasher le mot de passe
            $hashedPassword = password_hash($password, HASH_ALGORITHM);
            
            // Insérer l'utilisateur
            $stmt = $db->prepare("
                INSERT INTO users (name, email, password, phone, points)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $email, $hashedPassword, $phone, WELCOME_POINTS]);
            
            $userId = $db->lastInsertId();
            
            return ['success' => true, 'user_id' => $userId, 'message' => 'Compte créé avec succès'];
            
        } catch (PDOException $e) {
            error_log("Erreur lors de la création de l'utilisateur: " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue'];
        }
    }
    
    /**
     * Authentifier un utilisateur
     */
    public static function login($email, $password) {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT id, name, email, password, phone, points, is_admin, is_chef, is_delivery
                FROM users 
                WHERE email = ? AND status = 'active'
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Mettre à jour la dernière connexion
                $updateStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $updateStmt->execute([$user['id']]);
                
                // Créer la session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_points'] = $user['points'];
                $_SESSION['is_admin'] = (bool)$user['is_admin'];
                $_SESSION['is_chef'] = (bool)$user['is_chef'];
                $_SESSION['is_delivery'] = (bool)$user['is_delivery'];
                
                unset($user['password']);
                return ['success' => true, 'user' => $user, 'message' => 'Connexion réussie'];
            }
            
            return ['success' => false, 'message' => 'Email ou mot de passe incorrect'];
            
        } catch (PDOException $e) {
            error_log("Erreur lors de la connexion: " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue'];
        }
    }
    
    /**
     * Déconnecter un utilisateur
     */
    public static function logout() {
        session_destroy();
        return ['success' => true, 'message' => 'Déconnexion réussie'];
    }
    
    /**
     * Obtenir les informations d'un utilisateur
     */
    public static function getById($userId) {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT id, name, email, phone, points, orders_count, join_date, last_login
                FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$userId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de l'utilisateur: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Mettre à jour les points d'un utilisateur
     */
    public static function addPoints($userId, $points) {
        try {
            $db = getDB();
            $stmt = $db->prepare("UPDATE users SET points = points + ? WHERE id = ?");
            return $stmt->execute([$points, $userId]);
        } catch (PDOException $e) {
            error_log("Erreur lors de l'ajout de points: " . $e->getMessage());
            return false;
        }
    }
}

/**
 * Classe Product - Gestion des produits
 */
class Product {
    
    /**
     * Obtenir tous les produits disponibles
     */
    public static function getAll($categorySlug = null) {
        try {
            $db = getDB();
            
            if ($categorySlug && $categorySlug !== 'all') {
                $stmt = $db->prepare("
                    SELECT p.*, c.name as category_name, c.slug as category_slug
                    FROM products p
                    INNER JOIN categories c ON p.category_id = c.id
                    WHERE p.is_available = 1 AND c.slug = ?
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
     * Obtenir un produit par son ID
     */
    public static function getById($productId) {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT p.*, c.name as category_name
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
     * Incrémenter le compteur de vues d'un produit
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

/**
 * Classe Category - Gestion des catégories
 */
class Category {
    
    /**
     * Obtenir toutes les catégories actives
     */
    public static function getAll() {
        try {
            $db = getDB();
            $stmt = $db->query("
                SELECT * FROM categories 
                WHERE is_active = 1 
                ORDER BY display_order ASC
            ");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des catégories: " . $e->getMessage());
            return [];
        }
    }
}

/**
 * Classe Order - Gestion des commandes
 */
class Order {
    
    /**
     * Créer une nouvelle commande
     */
    public static function create($userId, $items, $location, $paymentMethod) {
        try {
            $db = getDB();
            $db->beginTransaction();
            
            // Calculer les totaux
            $subtotal = 0;
            foreach ($items as $item) {
                $product = Product::getById($item['id']);
                if ($product) {
                    $subtotal += $product['price'] * $item['quantity'];
                }
            }
            
            // Calculer les frais de livraison
            $shippingCost = calculateShippingCost($subtotal, $location['city']);
            
            // Appliquer les promotions si applicable
            $discount = 0;
            if ($subtotal >= 200) {
                $discount = 6; // Boisson gratuite
            }
            
            $total = $subtotal + $shippingCost - $discount;
            
            // Générer le numéro de commande
            $orderNumber = generateOrderNumber();
            
            // Insérer la commande
            $stmt = $db->prepare("
                INSERT INTO orders (
                    order_number, user_id, subtotal, shipping_cost, discount, total,
                    payment_method, delivery_name, delivery_phone, delivery_city,
                    delivery_address, delivery_lat, delivery_lng, delivery_instructions
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $orderNumber,
                $userId,
                $subtotal,
                $shippingCost,
                $discount,
                $total,
                $paymentMethod,
                $location['deliveryName'],
                $location['deliveryPhone'],
                $location['city'],
                $location['address'],
                $location['lat'],
                $location['lng'],
                $location['instructions']
            ]);
            
            $orderId = $db->lastInsertId();
            
            // Insérer les articles de la commande
            $stmt = $db->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            foreach ($items as $item) {
                $product = Product::getById($item['id']);
                if ($product) {
                    $itemSubtotal = $product['price'] * $item['quantity'];
                    $stmt->execute([
                        $orderId,
                        $product['id'],
                        $product['name'],
                        $product['price'],
                        $item['quantity'],
                        $itemSubtotal
                    ]);
                }
            }
            
            // Créer une notification pour les chefs
            sendNotification(null, $orderId, 'new_order', 'Nouvelle commande', "Commande $orderNumber reçue");
            
            $db->commit();
            
            return [
                'success' => true,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'total' => $total,
                'message' => 'Commande créée avec succès'
            ];
            
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Erreur lors de la création de la commande: " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue'];
        }
    }
    
    /**
     * Obtenir une commande par son ID
     */
    public static function getById($orderId) {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT o.*, u.name as user_name, u.email as user_email
                FROM orders o
                INNER JOIN users u ON o.user_id = u.id
                WHERE o.id = ?
            ");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            
            if ($order) {
                // Récupérer les articles de la commande
                $stmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
                $stmt->execute([$orderId]);
                $order['items'] = $stmt->fetchAll();
            }
            
            return $order;
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de la commande: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Obtenir les commandes d'un utilisateur
     */
    public static function getByUserId($userId, $limit = 10) {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT * FROM orders 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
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
     * Mettre à jour le statut d'une commande
     */
    public static function updateStatus($orderId, $status, $userId = null) {
        try {
            $db = getDB();
            
            // Colonnes de timestamp à mettre à jour selon le statut
            $timestampField = null;
            switch ($status) {
                case 'accepted':
                    $timestampField = 'accepted_at';
                    break;
                case 'preparing':
                    $timestampField = 'preparing_at';
                    break;
                case 'ready':
                    $timestampField = 'ready_at';
                    break;
                case 'picked_up':
                    $timestampField = 'picked_up_at';
                    break;
                case 'delivered':
                    $timestampField = 'delivered_at';
                    break;
            }
            
            if ($timestampField) {
                $stmt = $db->prepare("
                    UPDATE orders 
                    SET status = ?, $timestampField = NOW() 
                    WHERE id = ?
                ");
            } else {
                $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ?");
            }
            
            $stmt->execute([$status, $orderId]);
            
            // Envoyer une notification à l'utilisateur
            $order = self::getById($orderId);
            if ($order) {
                $statusLabel = ORDER_STATUSES[$status] ?? $status;
                sendNotification(
                    $order['user_id'],
                    $orderId,
                    "order_$status",
                    "Commande {$order['order_number']}",
                    "Votre commande est maintenant: $statusLabel"
                );
            }
            
            return ['success' => true, 'message' => 'Statut mis à jour'];
            
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour du statut: " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue'];
        }
    }
    
    /**
     * Obtenir toutes les commandes (pour admin/chef)
     */
    public static function getAll($status = null, $limit = 50) {
        try {
            $db = getDB();
            
            if ($status) {
                $stmt = $db->prepare("
                    SELECT o.*, u.name as user_name
                    FROM orders o
                    INNER JOIN users u ON o.user_id = u.id
                    WHERE o.status = ?
                    ORDER BY o.created_at DESC
                    LIMIT ?
                ");
                $stmt->execute([$status, $limit]);
            } else {
                $stmt = $db->prepare("
                    SELECT o.*, u.name as user_name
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
}

/**
 * Classe Cart - Gestion du panier
 */
class Cart {
    
    /**
     * Ajouter un article au panier
     */
    public static function addItem($productId, $quantity = 1) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        $product = Product::getById($productId);
        if (!$product) {
            return ['success' => false, 'message' => 'Produit non trouvé'];
        }
        
        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$productId] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'icon' => $product['icon'],
                'quantity' => $quantity
            ];
        }
        
        return ['success' => true, 'cart' => $_SESSION['cart'], 'message' => 'Article ajouté au panier'];
    }
    
    /**
     * Mettre à jour la quantité d'un article
     */
    public static function updateQuantity($productId, $quantity) {
        if (!isset($_SESSION['cart'][$productId])) {
            return ['success' => false, 'message' => 'Article non trouvé dans le panier'];
        }
        
        if ($quantity <= 0) {
            unset($_SESSION['cart'][$productId]);
        } else {
            $_SESSION['cart'][$productId]['quantity'] = $quantity;
        }
        
        return ['success' => true, 'cart' => $_SESSION['cart'], 'message' => 'Panier mis à jour'];
    }
    
    /**
     * Vider le panier
     */
    public static function clear() {
        $_SESSION['cart'] = [];
        return ['success' => true, 'message' => 'Panier vidé'];
    }
    
    /**
     * Obtenir le contenu du panier
     */
    public static function getItems() {
        return $_SESSION['cart'] ?? [];
    }
    
    /**
     * Calculer le total du panier
     */
    public static function getTotal() {
        $total = 0;
        if (isset($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                $total += $item['price'] * $item['quantity'];
            }
        }
        return $total;
    }
}
?>