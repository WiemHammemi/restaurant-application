<?php
require_once 'php/config.php';

// Récupérer les promotions actives
$stmt = $pdo->query("SELECT * FROM promotions WHERE is_active = 1 AND (end_date IS NULL OR end_date > NOW()) ORDER BY discount_value DESC");
$promotions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panier - Restaurant M&S</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/cart-page.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1>🍽️ Restaurant M&S</h1>
                </div>
                <nav class="nav">
                    <a href="index.php">Accueil</a>
                    <a href="menu.php">Menu</a>
                    <a href="cart.php" class="cart-link active">
                        <i class="fas fa-shopping-cart"></i>
                        Panier <span class="cart-count" id="cartCount">0</span>
                    </a>
                    <?php if(isLoggedIn()): ?>
                        <a href="orders.php">Mes Commandes</a>
                        <a href="php/logout.php">Déconnexion</a>
                    <?php else: ?>
                        <a href="login.php">Connexion</a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
    </header>

    <!-- Cart Section -->
    <section class="cart-section">
        <div class="container">
            <div class="cart-header">
                <h1><i class="fas fa-shopping-cart"></i> Mon Panier</h1>
                <button id="clearCart" class="btn-clear">
                    <i class="fas fa-trash"></i> Vider le panier
                </button>
            </div>

            <div id="cartContent" class="cart-content">
                <!-- Contenu dynamique via JavaScript -->
            </div>

            <!-- Promotions disponibles -->
            <?php if(count($promotions) > 0): ?>
                <div class="promotions-section">
                    <h3><i class="fas fa-gift"></i> Promotions disponibles</h3>
                    <div class="promotions-list">
                        <?php foreach($promotions as $promo): ?>
                            <div class="promo-card">
                                <div class="promo-info">
                                    <h4><?php echo htmlspecialchars($promo['title']); ?></h4>
                                    <p><?php echo htmlspecialchars($promo['description']); ?></p>
                                    <div class="promo-code">
                                        Code: <strong><?php echo htmlspecialchars($promo['code']); ?></strong>
                                    </div>
                                    <?php if($promo['min_order_amount'] > 0): ?>
                                        <div class="promo-condition">
                                            Commande minimum: <?php echo number_format($promo['min_order_amount'], 2); ?> TND
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="promo-value">
                                    <?php if($promo['discount_type'] === 'percentage'): ?>
                                        <span class="discount-badge">-<?php echo $promo['discount_value']; ?>%</span>
                                    <?php else: ?>
                                        <span class="discount-badge">-<?php echo number_format($promo['discount_value'], 2); ?> TND</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Restaurant M&S</h3>
                    <p>Cuisine tunisienne et internationale de qualité</p>
                </div>
                <div class="footer-section">
                    <h3>Contact</h3>
                    <p><i class="fas fa-phone"></i> +216 20 000 000</p>
                    <p><i class="fas fa-envelope"></i> contact@restaurant-ms.com</p>
                </div>
                <div class="footer-section">
                    <h3>Horaires</h3>
                    <p>Lundi - Dimanche</p>
                    <p>11h00 - 23h00</p>
                </div>
                <div class="footer-section">
                    <h3>Suivez-nous</h3>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 Restaurant M&S. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <script src="js/cart.js"></script>
    <script src="js/cart-page.js"></script>
</body>
</html>