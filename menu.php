<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$categories = Category::getAll();
$selectedCategory = cleanInput($_GET['category'] ?? 'all');

$pageTitle = "Menu - " . SITE_NAME;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="Découvrez notre menu complet avec une variété de plats délicieux">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/style.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/header.css">
        <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/footer.css">

    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/cart.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/modal.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/menu.css">
</head>
<body>

<!-- Header -->
<!-- Header -->
<?php include __DIR__ . '/includes/header.php'; ?>
<!-- Menu Section -->
<section class="menu-section">
    <div class="container">
        <div class="menu-header">
            <h1>Notre Menu</h1>
            <div class="menu-search">
                <input type="text" id="searchInput" placeholder="Rechercher un plat...">
                <button onclick="searchProducts()">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </div>
        
        <!-- Filtres par catégorie -->
        <div class="category-filters">
            <?php foreach ($categories as $category): ?>
                <button 
                    class="category-filter <?php echo $selectedCategory === $category['slug'] ? 'active' : ''; ?>"
                    data-category="<?php echo $category['slug']; ?>"
                    onclick="filterByCategory('<?php echo $category['slug']; ?>')">
                    <?php echo $category['icon']; ?>
                    <span><?php echo htmlspecialchars($category['name']); ?></span>
                </button>
            <?php endforeach; ?>
        </div>
        
        <!-- Grille de produits -->
        <!-- <div id="productsContainer" class="products-grid">
            <div class="loading-spinner">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Chargement des produits...</p>
            </div>
        </div> -->
        
        <!-- Message si aucun résultat -->
        <div id="noResults" class="no-results" style="display: none;">
            <i class="fas fa-search"></i>
            <h3>Aucun produit trouvé</h3>
            <p>Essayez une autre recherche ou catégorie</p>
        </div>
    </div>
</section>

<!-- Modal Détails Produit -->
<!-- <div id="productModal" class="modal">
    <div class="modal-content modal-large">
        <span class="close" onclick="closeProductModal()">&times;</span>
        <div id="productDetails" class="product-details-modal">
        </div>
    </div>
</div> -->

<!-- Footer -->
<?php include __DIR__ . '/includes/footer.php'; ?>

<!-- Scripts -->
<script src="<?php echo ASSETS_URL; ?>/js/config.js"></script>
<script src="<?php echo ASSETS_URL; ?>/js/api.js"></script>
<script src="<?php echo ASSETS_URL; ?>/js/auth.js"></script>
<script src="<?php echo ASSETS_URL; ?>/js/cart.js"></script>
<script src="<?php echo ASSETS_URL; ?>/js/menu.js"></script>

<script>
// État actuel
let currentCategory = '<?php echo $selectedCategory; ?>';
let allProducts = [];

// Charger les produits au chargement de la page
document.addEventListener('DOMContentLoaded', async function() {
    await checkAuthStatus();
    await loadProducts(currentCategory);
    updateCartDisplay();
});

// Charger les produits
async function loadProducts(category = 'all') {
    const container = document.getElementById('productsContainer');
    const noResults = document.getElementById('noResults');
    
    try {
        container.innerHTML = '<div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i><p>Chargement...</p></div>';
        noResults.style.display = 'none';
        
        const response = await API.products.getAll(category === 'all' ? null : category);
        allProducts = response.data.products;
        
        if (allProducts.length === 0) {
            container.innerHTML = '';
            noResults.style.display = 'block';
            return;
        }
        
        displayProducts(allProducts);
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur lors du chargement des produits', 'error');
        container.innerHTML = '<div class="error-message"><i class="fas fa-exclamation-circle"></i><p>Erreur de chargement</p></div>';
    }
}

// Afficher les produits
function displayProducts(products) {
    const container = document.getElementById('productsContainer');
    
    if (products.length === 0) {
        container.innerHTML = '';
        document.getElementById('noResults').style.display = 'block';
        return;
    }
    
    container.innerHTML = products.map(product => `
        <div class="product-card" data-product-id="${product.id}">
            <div class="product-badge">${product.icon}</div>
            ${!product.is_available ? '<div class="product-unavailable">Indisponible</div>' : ''}
            <div class="product-image" onclick="showProductDetails(${product.id})">
                ${product.image_url 
                    ? `<img src="/restaurant-application/uploads/${product.image_url}" alt="${product.name}">`
                    : `<div class="product-icon-large">${product.icon}</div>`
                }
            </div>
            <div class="product-info">
                <h3 class="product-title">${product.name}</h3>
                <p class="product-description">${product.description}</p>
                <div class="product-footer">
                    <span class="product-price">${formatPrice(product.price)}</span>
                    ${product.is_available 
                        ? `<button class="btn btn-sm btn-primary" onclick="addToCart(${product.id})">
                            <i class="fas fa-plus"></i> Ajouter
                        </button>`
                        : '<button class="btn btn-sm btn-disabled" disabled>Indisponible</button>'
                    }
                </div>
            </div>
        </div>
    `).join('');
}

// Filtrer par catégorie
function filterByCategory(category) {
    currentCategory = category;
    
    // Mettre à jour l'interface
    document.querySelectorAll('.category-filter').forEach(btn => {
        btn.classList.remove('active');
    });
    document.querySelector(`[data-category="${category}"]`).classList.add('active');
    
    // Mettre à jour l'URL
    const url = new URL(window.location);
    url.searchParams.set('category', category);
    window.history.pushState({}, '', url);
    
    // Charger les produits
    loadProducts(category);
}

// Rechercher des produits
async function searchProducts() {
    const query = document.getElementById('searchInput').value.trim();
    
    if (!query) {
        loadProducts(currentCategory);
        return;
    }
    
    try {
        const container = document.getElementById('productsContainer');
        container.innerHTML = '<div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i></div>';
        
        const response = await API.products.search(query);
        displayProducts(response.data.products);
        
        // Désactiver le filtre de catégorie
        document.querySelectorAll('.category-filter').forEach(btn => {
            btn.classList.remove('active');
        });
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur lors de la recherche', 'error');
    }
}

// Permettre la recherche avec Enter
document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchProducts();
    }
});

// Afficher les détails d'un produit
async function showProductDetails(productId) {
    try {
        const response = await API.products.getById(productId);
        const product = response.data.product;
        
        document.getElementById('productDetails').innerHTML = `
            <div class="product-detail-image">
                ${product.image_url 
                    ? `<img src="/restaurant-application/uploads/${product.image_url}" alt="${product.name}">`
                    : `<div class="product-icon-xxl">${product.icon}</div>`
                }
            </div>
            <div class="product-detail-info">
                <h2>${product.name}</h2>
                <p class="product-detail-description">${product.description}</p>
                <div class="product-detail-price">${formatPrice(product.price)}</div>
                ${product.is_available 
                    ? `<button class="btn btn-large btn-primary" onclick="addToCart(${product.id}); closeProductModal();">
                        <i class="fas fa-shopping-cart"></i> Ajouter au panier
                    </button>`
                    : '<div class="alert alert-warning">Ce produit est actuellement indisponible</div>'
                }
            </div>
        `;
        
        document.getElementById('productModal').style.display = 'block';
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur lors du chargement des détails', 'error');
    }
}

// Fermer le modal produit
function closeProductModal() {
    document.getElementById('productModal').style.display = 'none';
}

// Formater le prix
function formatPrice(price) {
    return new Intl.NumberFormat('fr-TN', {
        style: 'decimal',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(price) + ' DT';
}
</script>

</body>
</html>