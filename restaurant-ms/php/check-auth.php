<?php
require_once 'config.php';

header('Content-Type: application/json');

echo json_encode([
    'loggedIn' => isLoggedIn(),
    'userId' => $_SESSION['user_id'] ?? null
]);
?>