<?php
require_once 'php/config.php';

// Récupérer les catégories
$stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order");
$categories = $stmt->fetchAll();

// Récupérer les produits populaires
$stmt = $pdo->query("SELECT p.*, c.name as category_name 
                     FROM products p 
                     JOIN categories c ON p.category_id = c.id 
                     WHERE p.is_popular = 1 AND p.is_available = 1 
                     ORDER BY p.viewers DESC 
                     LIMIT 6");
$popularProducts = $stmt->fetchAll();

// Récupérer la promotion active
$stmt = $pdo->query("SELECT * FROM promotions WHERE is_active = 1 AND (end_date IS NULL OR end_date > NOW()) LIMIT 1");
$promotion = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant M&S - Commandez en ligne</title>
    <link rel="stylesheet" href="css/style.css">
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
                    <a href="index.php" class="active">Accueil</a>
                    <a href="menu.php">Menu</a>
                    <a href="cart.php" class="cart-link">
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

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h2>Bienvenue chez Restaurant M&S</h2>
                <p>Découvrez nos délicieux plats et commandez en ligne avec suivi en temps réel</p>
                <?php if($promotion): ?>
                    <div class="promo-badge">
                        <i class="fas fa-gift"></i> <?php echo htmlspecialchars($promotion['title']); ?> - Code: <strong><?php echo htmlspecialchars($promotion['code']); ?></strong>
                    </div>
                <?php endif; ?>
                <div class="hero-buttons">
                    <a href="menu.php" class="btn btn-primary btn-large">
                        <i class="fas fa-utensils"></i> Commander maintenant
                    </a>
                    <a href="#popular" class="btn btn-secondary btn-large">
                        <i class="fas fa-star"></i> Voir les plats populaires
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories">
        <div class="container">
            <h2 class="section-title">Nos Catégories</h2>
            <div class="categories-grid">
                <?php foreach($categories as $category): ?>
                    <?php if($category['slug'] !== 'all'): ?>
                        <a href="menu.php?category=<?php echo urlencode($category['slug']); ?>" class="category-card">
                            <div class="category-icon"><?php echo $category['icon']; ?></div>
                            <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Popular Products Section -->
    <section class="popular-products" id="popular">
        <div class="container">
            <h2 class="section-title">Plats Populaires</h2>
            <div class="products-grid">
                <?php foreach($popularProducts as $product): ?>
                    <div class="product-card">
                        <div class="product-icon"><?php echo $product['icon']; ?></div>
                        <div class="product-badge">⭐ Populaire</div>
                        <div class="product-info">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                            <div class="product-meta">
                                <span class="product-category">
                                    <i class="fas fa-tag"></i> <?php echo htmlspecialchars($product['category_name']); ?>
                                </span>
                                <span class="product-viewers">
                                    <i class="fas fa-eye"></i> <?php echo $product['viewers']; ?> vues
                                </span>
                            </div>
                            <div class="product-footer">
                                <span class="product-price"><?php echo number_format($product['price'], 2); ?> TND</span>
                                <button class="btn btn-primary btn-small add-to-cart" 
                                        data-id="<?php echo $product['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($product['name']); ?>"
                                        data-price="<?php echo $product['price']; ?>"
                                        data-icon="<?php echo $product['icon']; ?>">
                                    <i class="fas fa-plus"></i> Ajouter
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center" style="margin-top: 2rem;">
                <a href="menu.php" class="btn btn-primary">Voir tout le menu</a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">Pourquoi nous choisir ?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">🚀</div>
                    <h3>Livraison Rapide</h3>
                    <p>Livraison en 30-45 minutes dans toute la ville de Tunis</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📱</div>
                    <h3>Suivi en Temps Réel</h3>
                    <p>Suivez votre commande et votre livreur en direct sur la carte</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">💳</div>
                    <h3>Paiement Sécurisé</h3>
                    <p>Plusieurs moyens de paiement disponibles et sécurisés</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">⭐</div>
                    <h3>Qualité Garantie</h3>
                    <p>Des ingrédients frais et des plats préparés avec soin</p>
                </div>
            </div>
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
    <script src="js/main.js"></script>
</body>
</html>