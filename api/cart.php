<?php
/**
 * API Panier
 * Gestion du panier d'achat
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../includes/functions.php';

// Gérer les requêtes OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get':
        handleGet();
        break;
    
    case 'add':
        handleAdd();
        break;
    
    case 'update':
        handleUpdate();
        break;
    
    case 'remove':
        handleRemove();
        break;
    
    case 'clear':
        handleClear();
        break;
    
    case 'summary':
        handleSummary();
        break;
    
    default:
        sendJSONResponse(false, [], 'Action non valide', 400);
}

/**
 * Obtenir le contenu du panier
 */
function handleGet() {
    $items = Cart::getItems();
    $total = Cart::getTotal();
    $itemCount = array_sum(array_column($items, 'quantity'));
    
    sendJSONResponse(true, [
        'items' => array_values($items),
        'subtotal' => $total,
        'item_count' => $itemCount
    ]);
}

/**
 * Ajouter un article au panier
 */
function handleAdd() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJSONResponse(false, [], 'Méthode non autorisée', 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $productId = intval($data['product_id'] ?? 0);
    $quantity = intval($data['quantity'] ?? 1);
    
    if ($productId <= 0) {
        sendJSONResponse(false, [], 'ID du produit invalide', 400);
    }
    
    if ($quantity <= 0) {
        $quantity = 1;
    }
    
    $result = Cart::addItem($productId, $quantity);
    
    if ($result['success']) {
        $total = Cart::getTotal();
        $itemCount = array_sum(array_column($result['cart'], 'quantity'));
        
        sendJSONResponse(true, [
            'items' => array_values($result['cart']),
            'subtotal' => $total,
            'item_count' => $itemCount
        ], $result['message']);
    } else {
        sendJSONResponse(false, [], $result['message'], 400);
    }
}

/**
 * Mettre à jour la quantité d'un article
 */
function handleUpdate() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJSONResponse(false, [], 'Méthode non autorisée', 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $productId = intval($data['product_id'] ?? 0);
    $quantity = intval($data['quantity'] ?? 1);
    
    if ($productId <= 0) {
        sendJSONResponse(false, [], 'ID du produit invalide', 400);
    }
    
    $result = Cart::updateQuantity($productId, $quantity);
    
    if ($result['success']) {
        $total = Cart::getTotal();
        $itemCount = array_sum(array_column($result['cart'], 'quantity'));
        
        sendJSONResponse(true, [
            'items' => array_values($result['cart']),
            'subtotal' => $total,
            'item_count' => $itemCount
        ], $result['message']);
    } else {
        sendJSONResponse(false, [], $result['message'], 400);
    }
}

/**
 * Supprimer un article du panier
 */
function handleRemove() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJSONResponse(false, [], 'Méthode non autorisée', 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $productId = intval($data['product_id'] ?? 0);
    
    if ($productId <= 0) {
        sendJSONResponse(false, [], 'ID du produit invalide', 400);
    }
    
    $result = Cart::updateQuantity($productId, 0);
    
    if ($result['success']) {
        $total = Cart::getTotal();
        $itemCount = array_sum(array_column($result['cart'], 'quantity'));
        
        sendJSONResponse(true, [
            'items' => array_values($result['cart']),
            'subtotal' => $total,
            'item_count' => $itemCount
        ], 'Article supprimé du panier');
    } else {
        sendJSONResponse(false, [], $result['message'], 400);
    }
}

/**
 * Vider le panier
 */
function handleClear() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJSONResponse(false, [], 'Méthode non autorisée', 405);
    }
    
    $result = Cart::clear();
    sendJSONResponse(true, [
        'items' => [],
        'subtotal' => 0,
        'item_count' => 0
    ], $result['message']);
}

/**
 * Obtenir le résumé du panier avec calcul des frais
 */
function handleSummary() {
    $data = json_decode(file_get_contents('php://input'), true);
    $city = cleanInput($data['city'] ?? 'Tunis Centre');
    
    $items = Cart::getItems();
    $subtotal = Cart::getTotal();
    $shippingCost = calculateShippingCost($subtotal, $city);
    
    // Vérifier les promotions applicables
    $discount = 0;
    $freeItem = null;
    
    if ($subtotal >= 200) {
        $discount = 6; // Boisson gratuite
        $freeItem = 'Boisson gratuite';
    }
    
    $total = $subtotal + $shippingCost - $discount;
    $itemCount = array_sum(array_column($items, 'quantity'));
    
    sendJSONResponse(true, [
        'items' => array_values($items),
        'subtotal' => $subtotal,
        'shipping_cost' => $shippingCost,
        'discount' => $discount,
        'total' => $total,
        'item_count' => $itemCount,
        'free_item' => $freeItem,
        'free_shipping' => $shippingCost == 0,
        'amount_to_free_shipping' => max(0, FREE_SHIPPING_THRESHOLD - $subtotal)
    ]);
}
?>