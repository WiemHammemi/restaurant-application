<?php
/**
 * API Produits
 * Gestion des produits et du menu
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../includes/functions.php';

// Gérer les requêtes OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200); 
    exit;
}

$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'list':
        handleList();
        break;
    
    case 'get':
        handleGet();
        break;
    
    case 'categories':
        handleCategories();
        break;
    
    case 'popular':
        handlePopular();
        break;
    
    case 'search':
        handleSearch();
        break;
    
    default:
        sendJSONResponse(false, [], 'Action non valide', 400);
}

/**
 * Lister les produits
 */
function handleList() {
    $category = $_GET['category'] ?? null;
    $products = Product::getAll($category);
    
    sendJSONResponse(true, ['products' => $products]);
}

/**
 * Obtenir un produit spécifique
 */
function handleGet() {
    $productId = $_GET['id'] ?? 0;
    
    if (empty($productId)) {
        sendJSONResponse(false, [], 'ID du produit requis', 400);
    }
    
    $product = Product::getById($productId);
    
    if ($product) {
        // Incrémenter le compteur de vues
        Product::incrementViewers($productId);
        
        sendJSONResponse(true, ['product' => $product]);
    } else {
        sendJSONResponse(false, [], 'Produit non trouvé', 404);
    }
}

/**
 * Lister les catégories
 */
function handleCategories() {
    $categories = Category::getAll();
    sendJSONResponse(true, ['categories' => $categories]);
}

/**
 * Obtenir les produits populaires
 */
function handlePopular() {
    try {
        $db = getDB();
        $stmt = $db->query("
            SELECT p.*, c.name as category_name
            FROM products p
            INNER JOIN categories c ON p.category_id = c.id
            WHERE p.is_popular = 1 AND p.is_available = 1
            ORDER BY p.viewers DESC
            LIMIT 10
        ");
        $products = $stmt->fetchAll();
        
        sendJSONResponse(true, ['products' => $products]);
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des produits populaires: " . $e->getMessage());
        sendJSONResponse(false, [], 'Une erreur est survenue', 500);
    }
}

/**
 * Rechercher des produits
 */
function handleSearch() {
    $query = cleanInput($_GET['q'] ?? '');
    
    if (empty($query)) {
        sendJSONResponse(false, [], 'Requête de recherche vide', 400);
    }
    
    try {
        $db = getDB();
        $searchTerm = "%$query%";
        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name
            FROM products p
            INNER JOIN categories c ON p.category_id = c.id
            WHERE (p.name LIKE ? OR p.description LIKE ?) AND p.is_available = 1
            ORDER BY p.is_popular DESC, p.name ASC
            LIMIT 20
        ");
        $stmt->execute([$searchTerm, $searchTerm]);
        $products = $stmt->fetchAll();
        
        sendJSONResponse(true, [
            'products' => $products,
            'query' => $query,
            'count' => count($products)
        ]);
    } catch (PDOException $e) {
        error_log("Erreur lors de la recherche: " . $e->getMessage());
        sendJSONResponse(false, [], 'Une erreur est survenue', 500);
    }
}
?>