<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$categories = Category::getAll();

try {
    $db = getDB();
    $stmt = $db->query("
        SELECT p.*, c.slug as category_slug
        FROM products p
        INNER JOIN categories c ON p.category_id = c.id
        WHERE p.is_popular = 1 AND p.is_available = 1
        ORDER BY p.viewers DESC
        LIMIT 6
    ");
    $popularProducts = $stmt->fetchAll();
} catch (PDOException $e) {
    $popularProducts = [];
}

try {
    $stmt = $db->query("
        SELECT * FROM promotions
        WHERE is_active = 1 AND (end_date IS NULL OR end_date > NOW())
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $activePromotion = $stmt->fetch();
} catch (PDOException $e) {
    $activePromotion = null;
}

$pageTitle = "Accueil - " . SITE_NAME;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="Restaurant M&S - Commande en ligne avec livraison rapide. Menu varié, suivi en temps réel.">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Styles personnalisés -->
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/style.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/header.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/cart.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/modal.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/notifications.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/admin.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/footer.css">
    
        
    <!-- Google Maps API -->
    <script src="https://maps.googleapis.com/maps/api/js?key=<?php echo GOOGLE_MAPS_API_KEY; ?>&libraries=places"></script>
</head>
<body>

<!-- Header -->
<header class="main-header">
    <div class="header-container">
        <div class="logo">
            <i class="fas fa-utensils"></i>
            <span><?php echo SITE_NAME; ?></span>
        </div>
        
        <nav class="main-nav">
            <a href="index.php" class="nav-link active">Accueil</a>
            <a href="menu.php" class="nav-link">Menu</a>
            <a href="#" class="nav-link">Promotions</a>
            <a href="#" class="nav-link">Contact</a>
        </nav>
        
        <div class="header-actions">
            <div class="location-info" onclick="openLocationModal()">
                <i class="fas fa-map-marker-alt"></i>
                <span id="currentLocation">Tunis</span>
            </div>
            
            <?php if (isLoggedIn()): ?>
                <div class="user-menu">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                    </div>
                    <div class="user-dropdown">
                        <a href="profile.php"><i class="fas fa-user"></i> Mon Profil</a>
                        <a href="orders.php"><i class="fas fa-receipt"></i> Mes Commandes</a>
                        <?php if (isAdmin()): ?>
                            <a href="admin/"><i class="fas fa-cog"></i> Administration</a>
                        <?php endif; ?>
                        <?php if (isChef()): ?>
                            <a href="chef/"><i class="fas fa-hat-chef"></i> Espace Chef</a>
                        <?php endif; ?>
                        <?php if (isDelivery()): ?>
                            <a href="delivery/"><i class="fas fa-truck"></i> Livraisons</a>
                        <?php endif; ?>
                        <a href="#" onclick="logout()"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                    </div>
                </div>
            <?php else: ?>
                <button class="btn btn-primary" onclick="openLoginModal()">
                    <i class="fas fa-user"></i> Connexion
                </button>
            <?php endif; ?>
            
            <button class="cart-btn" onclick="openCart()">
                <i class="fas fa-shopping-cart"></i>
                <span class="cart-badge" id="cartCount">0</span>
            </button>
        </div>
    </div>
</header>

<!-- Bannière Promotion -->
<?php if ($activePromotion): ?>
<div class="promo-banner">
    <div class="promo-content">
        <i class="fas fa-gift"></i>
        <span><?php echo htmlspecialchars($activePromotion['title']); ?></span>
        <?php if ($activePromotion['code']): ?>
            <strong>Code: <?php echo htmlspecialchars($activePromotion['code']); ?></strong>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-content">
        <h1>Bienvenue chez Restaurant M&S</h1>
        <p class="hero-subtitle">Commandez en ligne et profitez de la livraison gratuite dès 40 DT</p>
        <div class="hero-features">
            <div class="feature">
                <i class="fas fa-clock"></i>
                <span>Livraison rapide</span>
            </div>
            <div class="feature">
                <i class="fas fa-shield-alt"></i>
                <span>Paiement sécurisé</span>
            </div>
            <div class="feature">
                <i class="fas fa-video"></i>
                <span>Suivi en direct</span>
            </div>
        </div>
        <a href="menu.php" class="btn btn-large btn-primary">
            <i class="fas fa-utensils"></i> Commander Maintenant
        </a>
    </div>
    <div class="hero-image">
        <img src="<?php echo ASSETS_URL; ?>/images/hero-food.png" alt="Plats délicieux">
    </div>
</section>

<!-- Catégories -->
<section class="categories-section">
    <div class="container">
        <h2 class="section-title">Nos Catégories</h2>
        <div class="categories-grid">
            <?php foreach ($categories as $category): ?>
                <?php if ($category['slug'] !== 'all'): ?>
                <a href="menu.php?category=<?php echo $category['slug']; ?>" class="category-card">
                    <div class="category-icon"><?php echo $category['icon']; ?></div>
                    <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Produits Populaires -->
<section class="popular-section">
    <div class="container">
        <h2 class="section-title">Nos Plats Populaires</h2>
        <div class="products-grid">
            <?php foreach ($popularProducts as $product): ?>
            <div class="product-card" data-product-id="<?php echo $product['id']; ?>">
                <div class="product-badge"><?php echo $product['icon']; ?></div>
                <div class="product-image">
                    <?php if ($product['image_url']): ?>
                        <img src="<?php echo UPLOAD_URL . '/' . $product['image_url']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <?php else: ?>
                        <div class="product-icon-large"><?php echo $product['icon']; ?></div>
                    <?php endif; ?>
                </div>
                <div class="product-info">
                    <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                    <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                    <div class="product-footer">
                        <span class="product-price"><?php echo formatPrice($product['price']); ?></span>
                        <button class="btn btn-sm btn-primary" onclick="addToCart(<?php echo $product['id']; ?>)">
                            <i class="fas fa-plus"></i> Ajouter
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center">
            <a href="menu.php" class="btn btn-outline">Voir tout le menu</a>
        </div>
    </div>
</section>

<!-- Avantages -->
<section class="benefits-section">
    <div class="container">
        <h2 class="section-title">Pourquoi Choisir Restaurant M&S ?</h2>
        <div class="benefits-grid">
            <div class="benefit-card">
                <i class="fas fa-shipping-fast"></i>
                <h3>Livraison Rapide</h3>
                <p>Recevez votre commande en 30-45 minutes</p>
            </div>
            <div class="benefit-card">
                <i class="fas fa-star"></i>
                <h3>Qualité Premium</h3>
                <p>Ingrédients frais et de qualité</p>
            </div>
            <div class="benefit-card">
                <i class="fas fa-eye"></i>
                <h3>Transparence</h3>
                <p>Suivez la préparation de votre commande en direct</p>
            </div>
            <div class="benefit-card">
                <i class="fas fa-crown"></i>
                <h3>Programme Fidélité</h3>
                <p>Gagnez des points à chaque commande</p>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="main-footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-section">
                <h4>À Propos</h4>
                <ul>
                    <li><a href="#">Notre Histoire</a></li>
                    <li><a href="#">Notre Équipe</a></li>
                    <li><a href="#">Carrières</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Service Client</h4>
                <ul>
                    <li><a href="#">FAQ</a></li>
                    <li><a href="#">Livraison</a></li>
                    <li><a href="#">Retours</a></li>
                    <li><a href="#">Contact</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Légal</h4>
                <ul>
                    <li><a href="#">Mentions Légales</a></li>
                    <li><a href="#">CGV</a></li>
                    <li><a href="#">Confidentialité</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Suivez-nous</h4>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 <?php echo SITE_NAME; ?>. Tous droits réservés.</p>
        </div>
    </div>
</footer>

<!-- Scripts -->
    <script src="<?php echo ASSETS_URL; ?>/js/config.js"></script>
    <script src="<?php echo ASSETS_URL; ?>/js/auth.js"></script>
    <script src="<?php echo ASSETS_URL; ?>/js/cart.js"></script>
    <script src="<?php echo ASSETS_URL; ?>/js/location.js"></script>
    <script src="<?php echo ASSETS_URL; ?>/js/payment.js"></script>
    <script src="<?php echo ASSETS_URL; ?>/js/tracking.js"></script>
    <script src="<?php echo ASSETS_URL; ?>/js/notifications.js"></script>
    <script src="<?php echo ASSETS_URL; ?>/js/admin.js"></script>
    <script src="<?php echo ASSETS_URL; ?>/js/main.js"></script>
    <script>
    // Initialiser l'application
    document.addEventListener('DOMContentLoaded', function() {
        checkAuthStatus();
        updateCartDisplay();
    });
</script>

</body>
</html>