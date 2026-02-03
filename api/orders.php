<?php
/**
 * API Commandes
 * Gestion des commandes (création, suivi, mise à jour de statut)
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../includes/functions.php';

// Gérer les requêtes OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        handleCreate();
        break;
    
    case 'get':
        handleGet();
        break;
    
    case 'list':
        handleList();
        break;
    
    case 'my-orders':
        handleMyOrders();
        break;
    
    case 'update-status':
        handleUpdateStatus();
        break;
    
    case 'tracking':
        handleTracking();
        break;
    
    case 'request-live':
        handleRequestLive();
        break;
    
    case 'approve-live':
        handleApproveLive();
        break;
    
    default:
        sendJSONResponse(false, [], 'Action non valide', 400);
}

/**
 * Créer une nouvelle commande
 */
function handleCreate() {
    requireLogin();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJSONResponse(false, [], 'Méthode non autorisée', 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validation des données
    $items = Cart::getItems();
    if (empty($items)) {
        sendJSONResponse(false, [], 'Le panier est vide', 400);
    }
    
    $location = $data['location'] ?? [];
    $paymentMethod = cleanInput($data['payment_method'] ?? '');
    
    // Vérifier les informations de livraison
    if (empty($location['deliveryName']) || empty($location['deliveryPhone']) || empty($location['city'])) {
        sendJSONResponse(false, [], 'Informations de livraison incomplètes', 400);
    }
    
    // Vérifier la méthode de paiement
    if (!in_array($paymentMethod, array_keys(PAYMENT_METHODS))) {
        sendJSONResponse(false, [], 'Méthode de paiement invalide', 400);
    }
    
    // Créer la commande
    $result = Order::create($_SESSION['user_id'], $items, $location, $paymentMethod);
    
    if ($result['success']) {
        // Vider le panier
        Cart::clear();
        
        // Mettre à jour la session utilisateur
        $_SESSION['user_points'] += POINTS_PER_ORDER;
        
        sendJSONResponse(true, [
            'order' => $result
        ], $result['message']);
    } else {
        sendJSONResponse(false, [], $result['message'], 500);
    }
}

/**
 * Obtenir les détails d'une commande
 */
function handleGet() {
    requireLogin();
    
    $orderId = intval($_GET['id'] ?? 0);
    
    if ($orderId <= 0) {
        sendJSONResponse(false, [], 'ID de commande invalide', 400);
    }
    
    $order = Order::getById($orderId);
    
    if (!$order) {
        sendJSONResponse(false, [], 'Commande non trouvée', 404);
    }
    
    // Vérifier les permissions
    if ($order['user_id'] != $_SESSION['user_id'] && !isAdmin() && !isChef() && !isDelivery()) {
        sendJSONResponse(false, [], 'Accès non autorisé', 403);
    }
    
    sendJSONResponse(true, ['order' => $order]);
}

/**
 * Lister les commandes (admin/chef/livreur)
 */
function handleList() {
    // Vérifier les permissions
    if (!isAdmin() && !isChef() && !isDelivery()) {
        sendJSONResponse(false, [], 'Accès non autorisé', 403);
    }
    
    $status = cleanInput($_GET['status'] ?? '');
    $limit = intval($_GET['limit'] ?? 50);
    
    $orders = Order::getAll($status, $limit);
    
    sendJSONResponse(true, [
        'orders' => $orders,
        'count' => count($orders)
    ]);
}

/**
 * Obtenir les commandes de l'utilisateur connecté
 */
function handleMyOrders() {
    requireLogin();
    
    $limit = intval($_GET['limit'] ?? 10);
    $orders = Order::getByUserId($_SESSION['user_id'], $limit);
    
    sendJSONResponse(true, [
        'orders' => $orders,
        'count' => count($orders)
    ]);
}

/**
 * Mettre à jour le statut d'une commande
 */
function handleUpdateStatus() {
    // Vérifier les permissions
    if (!isAdmin() && !isChef() && !isDelivery()) {
        sendJSONResponse(false, [], 'Accès non autorisé', 403);
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJSONResponse(false, [], 'Méthode non autorisée', 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $orderId = intval($data['order_id'] ?? 0);
    $status = cleanInput($data['status'] ?? '');
    
    if ($orderId <= 0) {
        sendJSONResponse(false, [], 'ID de commande invalide', 400);
    }
    
    if (!in_array($status, array_keys(ORDER_STATUSES))) {
        sendJSONResponse(false, [], 'Statut invalide', 400);
    }
    
    $result = Order::updateStatus($orderId, $status, $_SESSION['user_id']);
    
    if ($result['success']) {
        sendJSONResponse(true, [], $result['message']);
    } else {
        sendJSONResponse(false, [], $result['message'], 500);
    }
}

/**
 * Obtenir l'historique de suivi d'une commande
 */
function handleTracking() {
    requireLogin();
    
    $orderId = intval($_GET['id'] ?? 0);
    
    if ($orderId <= 0) {
        sendJSONResponse(false, [], 'ID de commande invalide', 400);
    }
    
    $order = Order::getById($orderId);
    
    if (!$order) {
        sendJSONResponse(false, [], 'Commande non trouvée', 404);
    }
    
    // Vérifier les permissions
    if ($order['user_id'] != $_SESSION['user_id'] && !isAdmin() && !isChef() && !isDelivery()) {
        sendJSONResponse(false, [], 'Accès non autorisé', 403);
    }
    
    try {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT ot.*, u.name as user_name
            FROM order_tracking ot
            LEFT JOIN users u ON ot.created_by = u.id
            WHERE ot.order_id = ?
            ORDER BY ot.created_at ASC
        ");
        $stmt->execute([$orderId]);
        $tracking = $stmt->fetchAll();
        
        sendJSONResponse(true, [
            'order' => $order,
            'tracking' => $tracking
        ]);
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération du suivi: " . $e->getMessage());
        sendJSONResponse(false, [], 'Une erreur est survenue', 500);
    }
}

/**
 * Demander un live show
 */
function handleRequestLive() {
    requireLogin();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJSONResponse(false, [], 'Méthode non autorisée', 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $orderId = intval($data['order_id'] ?? 0);
    
    if ($orderId <= 0) {
        sendJSONResponse(false, [], 'ID de commande invalide', 400);
    }
    
    $order = Order::getById($orderId);
    
    if (!$order) {
        sendJSONResponse(false, [], 'Commande non trouvée', 404);
    }
    
    if ($order['user_id'] != $_SESSION['user_id']) {
        sendJSONResponse(false, [], 'Accès non autorisé', 403);
    }
    
    try {
        $db = getDB();
        $stmt = $db->prepare("UPDATE orders SET live_show_requested = 1 WHERE id = ?");
        $stmt->execute([$orderId]);
        
        // Envoyer une notification au chef
        sendNotification(null, $orderId, 'live_show_request', 
            "Demande de Live Show", 
            "Le client demande à voir la préparation de la commande {$order['order_number']}"
        );
        
        sendJSONResponse(true, [], 'Demande de live show envoyée');
    } catch (PDOException $e) {
        error_log("Erreur lors de la demande de live show: " . $e->getMessage());
        sendJSONResponse(false, [], 'Une erreur est survenue', 500);
    }
}

/**
 * Approuver ou refuser un live show
 */
function handleApproveLive() {
    requireChef();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJSONResponse(false, [], 'Méthode non autorisée', 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $orderId = intval($data['order_id'] ?? 0);
    $approved = boolval($data['approved'] ?? false);
    $liveUrl = cleanInput($data['live_url'] ?? '');
    
    if ($orderId <= 0) {
        sendJSONResponse(false, [], 'ID de commande invalide', 400);
    }
    
    try {
        $db = getDB();
        $stmt = $db->prepare("
            UPDATE orders 
            SET live_show_approved = ?, live_show_url = ?
            WHERE id = ?
        ");
        $stmt->execute([$approved ? 1 : 0, $liveUrl, $orderId]);
        
        // Récupérer la commande
        $order = Order::getById($orderId);
        
        // Envoyer une notification au client
        $message = $approved 
            ? "Votre demande de live show a été approuvée! Vous pouvez maintenant voir la préparation de votre commande."
            : "Votre demande de live show n'a pas pu être approuvée pour le moment.";
        
        sendNotification($order['user_id'], $orderId, 
            $approved ? 'live_show_approved' : 'live_show_rejected',
            "Live Show", 
            $message
        );
        
        sendJSONResponse(true, [], $approved ? 'Live show approuvé' : 'Live show refusé');
    } catch (PDOException $e) {
        error_log("Erreur lors de l'approbation du live show: " . $e->getMessage());
        sendJSONResponse(false, [], 'Une erreur est survenue', 500);
    }
}
?>