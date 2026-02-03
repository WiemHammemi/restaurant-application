<?php
/**
 * Configuration générale du système
 * Restaurant M&S
 */

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclure la configuration de la base de données
require_once __DIR__ . '/database.php';

// Configuration du site
define('SITE_NAME', 'Restaurant M&S');
define('SITE_URL', 'http://localhost/restaurant-application');
define('SITE_EMAIL', 'contact@restaurant-ms.com');
define('ADMIN_EMAIL', 'admin@restaurant-ms.com');

// Configuration des chemins
define('BASE_PATH', dirname(__DIR__));
define('INCLUDES_PATH', BASE_PATH . '/includes');
define('API_PATH', BASE_PATH . '/api');
define('ASSETS_PATH', BASE_PATH . '/assets');
define('UPLOAD_PATH', BASE_PATH . '/uploads');

// Configuration des URLs
define('ASSETS_URL', SITE_URL . '/assets');
define('UPLOAD_URL', SITE_URL . '/uploads');
define('API_URL', SITE_URL . '/api');

// Configuration de la livraison
define('FREE_SHIPPING_THRESHOLD', 40.00); // Livraison gratuite à partir de 40 DT
define('DEFAULT_SHIPPING_COST', 8.00);    // Coût de livraison par défaut
define('MIN_ORDER_AMOUNT', 10.00);        // Montant minimum de commande

// Configuration des points de fidélité
define('POINTS_PER_ORDER', 50);           // Points gagnés par commande
define('WELCOME_POINTS', 50);             // Points de bienvenue
define('POINTS_TO_CURRENCY_RATE', 0.1);   // 1 point = 0.1 DT

// Configuration du temps de préparation
define('DEFAULT_PREPARATION_TIME', 30);   // Temps de préparation par défaut en minutes
define('MAX_PREPARATION_TIME', 90);       // Temps maximum de préparation

// Configuration des paiements
define('PAYMENT_METHODS', [
    'cmi' => 'CMI',
    'edinar' => 'e-Dinar',
    'carte' => 'Carte bancaire',
    'livraison' => 'Paiement à la livraison'
]);

// Configuration des statuts de commande
define('ORDER_STATUSES', [
    'pending' => 'En attente',
    'accepted' => 'Acceptée',
    'preparing' => 'En préparation',
    'ready' => 'Prête',
    'picked_up' => 'Récupérée',
    'on_route' => 'En route',
    'delivered' => 'Livrée',
    'cancelled' => 'Annulée'
]);

// Configuration du fuseau horaire
date_default_timezone_set('Africa/Tunis');

// Configuration des erreurs (à désactiver en production)
if ($_SERVER['SERVER_NAME'] === 'localhost') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL);
}

// Configuration de la sécurité
define('HASH_ALGORITHM', PASSWORD_DEFAULT);
define('SESSION_LIFETIME', 7200); // 2 heures
define('CSRF_TOKEN_LENGTH', 32);

// Configuration de l'API Google Maps (à remplacer par votre clé)
define('GOOGLE_MAPS_API_KEY', 'AIzaSyC5uKcX1V3Q4q3q7q8q9q0q1q2q3q4q5q6');

// Configuration des notifications
define('NOTIFICATION_TYPES', [
    'order_pending' => 'Commande en attente',
    'order_accepted' => 'Commande acceptée',
    'order_preparing' => 'Commande en préparation',
    'order_ready' => 'Commande prête',
    'order_picked_up' => 'Commande récupérée',
    'order_on_route' => 'Livreur en route',
    'order_delivered' => 'Commande livrée',
    'order_cancelled' => 'Commande annulée',
    'live_show_approved' => 'Live show approuvé',
    'live_show_rejected' => 'Live show refusé'
]);

// Configuration du live show
define('LIVE_SHOW_ENABLED', true);
define('LIVE_SHOW_APPROVAL_REQUIRED', true);

// Vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Vérifier si l'utilisateur est admin
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

// Vérifier si l'utilisateur est chef
function isChef() {
    return isLoggedIn() && isset($_SESSION['is_chef']) && $_SESSION['is_chef'] === true;
}

// Vérifier si l'utilisateur est livreur
function isDelivery() {
    return isLoggedIn() && isset($_SESSION['is_delivery']) && $_SESSION['is_delivery'] === true;
}

// Rediriger vers la page de connexion si non connecté
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

// Rediriger vers la page d'accueil si non admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}

// Rediriger vers la page d'accueil si non chef
function requireChef() {
    requireLogin();
    if (!isChef()) {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}

// Générer un token CSRF
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

// Vérifier le token CSRF
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Nettoyer les entrées utilisateur
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Formater le prix
function formatPrice($price) {
    return number_format($price, 2, '.', ' ') . ' DT';
}

// Formater la date
function formatDate($date, $format = 'd/m/Y H:i') {
    return date($format, strtotime($date));
}

// Envoyer une réponse JSON
function sendJSONResponse($success, $data = [], $message = '', $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Générer un numéro de commande unique
function generateOrderNumber() {
    return 'CMD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

// Calculer les frais de livraison
function calculateShippingCost($subtotal, $city = 'Tunis Centre') {
    if ($subtotal >= FREE_SHIPPING_THRESHOLD) {
        return 0;
    }
    
    // Récupérer les frais de livraison selon la zone
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT delivery_fee FROM delivery_zones WHERE name = ? AND is_active = 1");
        $stmt->execute([$city]);
        $zone = $stmt->fetch();
        
        if ($zone) {
            return $zone['delivery_fee'];
        }
    } catch (PDOException $e) {
        error_log("Erreur lors du calcul des frais de livraison: " . $e->getMessage());
    }
    
    return DEFAULT_SHIPPING_COST;
}

// Envoyer une notification
function sendNotification($userId, $orderId, $type, $title, $message) {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, order_id, type, title, message)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$userId, $orderId, $type, $title, $message]);
    } catch (PDOException $e) {
        error_log("Erreur lors de l'envoi de la notification: " . $e->getMessage());
        return false;
    }
}

// Enregistrer une action dans le log
function logActivity($userId, $action, $details = '') {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO activity_log (user_id, action, details, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $userId,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    } catch (PDOException $e) {
        error_log("Erreur lors de l'enregistrement de l'activité: " . $e->getMessage());
        return false;
    }
}
?>