
let currentIndex = 0;
let exitIntentShown = false;

// Initialisation de l'application
document.addEventListener('DOMContentLoaded', function() {
    // Initialiser les modules
    initAuth();
    initCart();
    initLocation();
    initNotifications();
    
    // Afficher les produits
    displayProducts(menuProducts);
    
    // Démarrer le compte à rebours
    startCountdown();
    
    // Initialiser Google Maps (sera appelé par l'API)
    if (typeof google !== 'undefined') {
        initMap();
    }
    
    // Exit intent
    document.addEventListener('mouseleave', handleExitIntent);
});

// Afficher les produits
function displayProducts(products) {
    const grid = document.getElementById('productGrid');
    grid.innerHTML = '';
    
    products.forEach(product => {
        const productCard = document.createElement('div');
        productCard.className = 'product-card';
        productCard.dataset.id = product.id;
        productCard.dataset.category = product.category;
        
        const cartItem = cart.find(item => item.id === product.id);
        const isInCart = cartItem ? true : false;
        const buttonText = isInCart ? '✅ Ajouté' : 'Ajouter au Panier';
        const buttonClass = isInCart ? 'product-btn added' : 'product-btn';
        
        // Badge de stock
        let stockBadge = '';
        if (product.stock && product.stock < 10) {
            stockBadge = `<div class="product-badge" style="background: #ff6b6b;">Stock: ${product.stock}</div>`;
        }
        
        productCard.innerHTML = `
            ${stockBadge}
            <div class="product-image">${product.icon}</div>
            <div class="product-title">${product.name}</div>
            <div class="product-description">${product.description}</div>
            <div class="product-price">${Utils.formatPrice(product.price)}</div>
            <div class="product-viewers">🔥 ${product.viewers} personnes regardent</div>
            <button class="${buttonClass}" onclick="addToCart(${product.id})">${buttonText}</button>
        `;
        
        grid.appendChild(productCard);
    });
}

// Filtrer le menu
function filterMenu(category) {
    document.querySelectorAll('.nav-item').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
    
    let filteredProducts;
    if (category === 'all') {
        filteredProducts = menuProducts;
    } else {
        filteredProducts = menuProducts.filter(product => product.category === category);
    }
    
    displayProducts(filteredProducts);
}

// Compte à rebours
function startCountdown() {
    let hours = 23, minutes = 59, seconds = 59;
    
    setInterval(() => {
        seconds--;
        if (seconds < 0) { seconds = 59; minutes--; }
        if (minutes < 0) { minutes = 59; hours--; }
        if (hours < 0) { hours = 23; minutes = 59; seconds = 59; }
        
        document.getElementById('countdownTimer').textContent = 
            String(hours).padStart(2, '0') + ':' +
            String(minutes).padStart(2, '0') + ':' +
            String(seconds).padStart(2, '0');
    }, 1000);
}

// Gestion de l'exit intent
function handleExitIntent(e) {
    if (e.clientY < 10 && !exitIntentShown) {
        exitIntentShown = true;
        document.getElementById('exitPopup').classList.add('show');
    }
}

// Fermer le popup d'exit
function closeExitPopup() {
    document.getElementById('exitPopup').classList.remove('show');
}

// Toast notification
function showToast(type, title, message) {
    // Créer le toast s'il n'existe pas
    let toast = document.getElementById('toastNotification');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toastNotification';
        toast.className = 'toast-notification';
        document.body.appendChild(toast);
    }
    
    toast.className = `toast-notification ${type}`;
    toast.innerHTML = `
        <div class="toast-icon ${type}">
            <i class="fas ${type === 'success' ? 'fa-check' : type === 'error' ? 'fa-times' : type === 'warning' ? 'fa-exclamation' : 'fa-info'}"></i>
        </div>
        <div class="toast-content">
            <div class="toast-title">${title}</div>
            <div class="toast-message">${message}</div>
        </div>
    `;
    
    toast.classList.add('show');
    
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}