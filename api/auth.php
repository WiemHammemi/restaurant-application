<?php
/**
 * API Authentification
 * Gestion de l'inscription, connexion et déconnexion
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../includes/functions.php';

// Gérer les requêtes OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'register':
        handleRegister();
        break;
    
    case 'login':
        handleLogin();
        break;
    
    case 'logout':
        handleLogout();
        break;
    
    case 'check':
        handleCheck();
        break;
    
    case 'profile':
        handleProfile();
        break;
    
    default:
        sendJSONResponse(false, [], 'Action non valide', 400);
}

/**
 * Gérer l'inscription
 */
function handleRegister() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJSONResponse(false, [], 'Méthode non autorisée', 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validation des données
    $name = cleanInput($data['name'] ?? '');
    $email = filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $data['password'] ?? '';
    $confirm = $data['confirm'] ?? '';
    $phone = cleanInput($data['phone'] ?? '');
    
    // Vérifications
    if (empty($name) || empty($email) || empty($password)) {
        sendJSONResponse(false, [], 'Tous les champs obligatoires doivent être remplis', 400);
    }
    
    if (!$email) {
        sendJSONResponse(false, [], 'Email invalide', 400);
    }
    
    if (strlen($password) < 6) {
        sendJSONResponse(false, [], 'Le mot de passe doit contenir au moins 6 caractères', 400);
    }
    
    if ($password !== $confirm) {
        sendJSONResponse(false, [], 'Les mots de passe ne correspondent pas', 400);
    }
    
    // Créer l'utilisateur
    $result = User::create($name, $email, $password, $phone);
    
    if ($result['success']) {
        // Connecter automatiquement l'utilisateur
        $loginResult = User::login($email, $password);
        if ($loginResult['success']) {
            sendJSONResponse(true, [
                'user' => $loginResult['user'],
                'points_welcome' => WELCOME_POINTS
            ], 'Inscription réussie! Bienvenue!');
        } else {
            sendJSONResponse(true, [], 'Inscription réussie! Veuillez vous connecter.');
        }
    } else {
        sendJSONResponse(false, [], $result['message'], 400);
    }
}

/**
 * Gérer la connexion
 */
function handleLogin() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJSONResponse(false, [], 'Méthode non autorisée', 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $email = filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $data['password'] ?? '';
    
    if (!$email || empty($password)) {
        sendJSONResponse(false, [], 'Email et mot de passe requis', 400);
    }
    
    $result = User::login($email, $password);
    
    if ($result['success']) {
        sendJSONResponse(true, ['user' => $result['user']], $result['message']);
    } else {
        sendJSONResponse(false, [], $result['message'], 401);
    }
}

/**
 * Gérer la déconnexion
 */
function handleLogout() {
    $result = User::logout();
    sendJSONResponse(true, [], $result['message']);
}

/**
 * Vérifier si l'utilisateur est connecté
 */
function handleCheck() {
    if (isLoggedIn()) {
        $user = User::getById($_SESSION['user_id']);
        sendJSONResponse(true, [
            'logged_in' => true,
            'user' => $user,
            'is_admin' => isAdmin(),
            'is_chef' => isChef(),
            'is_delivery' => isDelivery()
        ]);
    } else {
        sendJSONResponse(true, ['logged_in' => false]);
    }
}

/**
 * Obtenir le profil de l'utilisateur
 */
function handleProfile() {
    requireLogin();
    
    $user = User::getById($_SESSION['user_id']);
    if ($user) {
        // Récupérer les dernières commandes
        $orders = Order::getByUserId($_SESSION['user_id'], 5);
        
        sendJSONResponse(true, [
            'user' => $user,
            'orders' => $orders
        ]);
    } else {
        sendJSONResponse(false, [], 'Utilisateur non trouvé', 404);
    }
}
?>