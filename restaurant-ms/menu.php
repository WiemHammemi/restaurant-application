<?php
require_once 'php/config.php';

// Récupérer la catégorie sélectionnée
$selectedCategory = isset($_GET['category']) ? $_GET['category'] : 'all';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

// Récupérer les catégories
$stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order");
$categories = $stmt->fetchAll();

// Construire la requête pour les produits
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.is_available = 1";

$params = [];

if ($selectedCategory !== 'all') {
    $sql .= " AND c.slug = ?";
    $params[] = $selectedCategory;
}

if ($searchQuery) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = '%' . $searchQuery . '%';
    $params[] = '%' . $searchQuery . '%';
}

$sql .= " ORDER BY p.is_popular DESC, p.viewers DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Restaurant M&S</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/menu.css">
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
                    <a href="menu.php" class="active">Menu</a>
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

    <!-- Menu Header -->
    <section class="menu-header">
        <div class="container">
            <h1>Notre Menu</h1>
            <p>Découvrez nos délicieux plats</p>
        </div>
    </section>

    <!-- Search & Filter -->
    <section class="search-section">
        <div class="container">
            <form action="menu.php" method="GET" class="search-form">
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($selectedCategory); ?>">
                <div class="search-input-wrapper">
                    <i class="fas fa-search"></i>
                    <input type="text" 
                           name="search" 
                           placeholder="Rechercher un plat..." 
                           value="<?php echo htmlspecialchars($searchQuery); ?>"
                           class="search-input">
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Rechercher
                </button>
            </form>
        </div>
    </section>

    <!-- Categories Filter -->
    <section class="categories-filter">
        <div class="container">
            <div class="categories-tabs">
                <?php foreach($categories as $category): ?>
                    <a href="menu.php?category=<?php echo urlencode($category['slug']); ?><?php echo $searchQuery ? '&search=' . urlencode($searchQuery) : ''; ?>" 
                       class="category-tab <?php echo $selectedCategory === $category['slug'] ? 'active' : ''; ?>">
                        <span class="category-tab-icon"><?php echo $category['icon']; ?></span>
                        <span class="category-tab-name"><?php echo htmlspecialchars($category['name']); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Products Section -->
    <section class="products-section">
        <div class="container">
            <?php if (count($products) > 0): ?>
                <div class="products-count">
                    <i class="fas fa-utensils"></i> <?php echo count($products); ?> plat<?php echo count($products) > 1 ? 's' : ''; ?> trouvé<?php echo count($products) > 1 ? 's' : ''; ?>
                </div>
                
                <div class="products-grid">
                    <?php foreach($products as $product): ?>
                        <div class="product-card">
                            <div class="product-icon"><?php echo $product['icon']; ?></div>
                            <?php if($product['is_popular']): ?>
                                <div class="product-badge">⭐ Populaire</div>
                            <?php endif; ?>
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
                                <?php if($product['preparation_time']): ?>
                                    <div class="product-prep-time">
                                        <i class="fas fa-clock"></i> Environ <?php echo $product['preparation_time']; ?> min
                                    </div>
                                <?php endif; ?>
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
            <?php else: ?>
                <div class="no-results">
                    <div class="no-results-icon">🔍</div>
                    <h2>Aucun plat trouvé</h2>
                    <p>Essayez de modifier vos critères de recherche</p>
                    <a href="menu.php" class="btn btn-primary">Voir tout le menu</a>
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
    <script src="js/main.js"></script>
</body>
</html>