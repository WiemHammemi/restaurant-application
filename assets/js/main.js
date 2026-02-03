/* ===================================
   Restaurant M&S - Main JavaScript
   =================================== */

// Configuration
const CONFIG = {
    apiUrl: '/api',
    assetsUrl: '/assets',
    deliveryMinOrder: 40,
    deliveryFee: 7,
    animationDuration: 300
};

// État global de l'application
const AppState = {
    cart: [],
    user: null,
    location: {
        lat: 36.8065,
        lng: 10.1815,
        address: 'Tunis'
    },
    isAuthenticated: false
};

// ===================================
// Initialisation
// ===================================
document.addEventListener('DOMContentLoaded', function () {
    initApp();
    setupEventListeners();
    animateOnScroll();
    initHeaderScroll();
});

function initApp() {
    // Charger le panier depuis localStorage
    loadCartFromStorage();

    // Vérifier l'authentification
    checkAuthStatus();

    // Charger la localisation
    loadLocationFromStorage();

    // Mettre à jour l'affichage
    updateCartDisplay();
    updateLocationDisplay();

    console.log('🍽️ Restaurant M&S initialized');
}

// ===================================
// Event Listeners
// ===================================
function setupEventListeners() {
    // Menu mobile toggle
    const menuToggle = document.querySelector('.menu-toggle');
    const mainNav = document.querySelector('.main-nav');

    if (menuToggle && mainNav) {
        menuToggle.addEventListener('click', () => {
            mainNav.classList.toggle('active');
            menuToggle.classList.toggle('active');
        });
    }

    // Fermer le menu mobile lors du clic sur un lien
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 768) {
                mainNav.classList.remove('active');
                menuToggle.classList.remove('active');
            }
        });
    });

    // Fermer les modals en cliquant à l'extérieur
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal-overlay')) {
            closeAllModals();
        }
        if (e.target.classList.contains('cart-overlay')) {
            closeCart();
        }
    });

    // Échap pour fermer les modals
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllModals();
            closeCart();
        }
    });
}

// ===================================
// Header Scroll Effect
// ===================================
function initHeaderScroll() {
    const header = document.querySelector('.main-header');
    let lastScroll = 0;

    window.addEventListener('scroll', () => {
        const currentScroll = window.pageYOffset;

        if (currentScroll > 100) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }

        lastScroll = currentScroll;
    });
}

// ===================================
// Animations au scroll
// ===================================
function animateOnScroll() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animated');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    // Observer les éléments
    const animatedElements = document.querySelectorAll('.product-card, .category-card, .benefit-card');
    animatedElements.forEach(el => observer.observe(el));
}

// ===================================
// Gestion du Panier
// ===================================
function addToCart(productId) {
    // Trouver le produit dans la page
    const productCard = document.querySelector(`[data-product-id="${productId}"]`);
    if (!productCard) {
        showNotification('Erreur', 'Produit introuvable', 'error');
        return;
    }

    const product = {
        id: productId,
        name: productCard.querySelector('.product-title')?.textContent || 'Produit',
        price: parseFloat(productCard.querySelector('.product-price')?.textContent.replace(/[^0-9.,]/g, '').replace(',', '.')) || 0,
        image: productCard.querySelector('.product-image img')?.src || '',
        icon: productCard.querySelector('.product-badge')?.textContent || '🍽️',
        quantity: 1
    };

    // Vérifier si le produit existe déjà dans le panier
    const existingItem = AppState.cart.find(item => item.id === productId);

    if (existingItem) {
        existingItem.quantity++;
        showNotification('Quantité mise à jour', `${product.name} (${existingItem.quantity})`, 'success');
    } else {
        AppState.cart.push(product);
        showNotification('Ajouté au panier', product.name, 'success');
    }

    // Sauvegarder et mettre à jour
    saveCartToStorage();
    updateCartDisplay();

    // Animation du bouton panier
    const cartBtn = document.querySelector('.cart-btn');
    if (cartBtn) {
        cartBtn.classList.add('pulse');
        setTimeout(() => cartBtn.classList.remove('pulse'), 300);
    }
}

function removeFromCart(productId) {
    const index = AppState.cart.findIndex(item => item.id === productId);
    if (index > -1) {
        const product = AppState.cart[index];
        AppState.cart.splice(index, 1);
        showNotification('Retiré du panier', product.name, 'info');
        saveCartToStorage();
        updateCartDisplay();
    }
}

function updateCartQuantity(productId, quantity) {
    const item = AppState.cart.find(item => item.id === productId);
    if (item) {
        if (quantity <= 0) {
            removeFromCart(productId);
        } else {
            item.quantity = quantity;
            saveCartToStorage();
            updateCartDisplay();
        }
    }
}

function clearCart() {
    if (confirm('Voulez-vous vraiment vider votre panier ?')) {
        AppState.cart = [];
        saveCartToStorage();
        updateCartDisplay();
        showNotification('Panier vidé', 'Tous les articles ont été retirés', 'info');
    }
}

function saveCartToStorage() {
    localStorage.setItem('ms_cart', JSON.stringify(AppState.cart));
}

function loadCartFromStorage() {
    const savedCart = localStorage.getItem('ms_cart');
    if (savedCart) {
        try {
            AppState.cart = JSON.parse(savedCart);
        } catch (e) {
            console.error('Error loading cart:', e);
            AppState.cart = [];
        }
    }
}

function updateCartDisplay() {
    const cartCount = document.getElementById('cartCount');
    const totalItems = AppState.cart.reduce((sum, item) => sum + item.quantity, 0);

    if (cartCount) {
        cartCount.textContent = totalItems;
        cartCount.style.display = totalItems > 0 ? 'flex' : 'none';
    }
}

// ===================================
// Panier UI
// ===================================
function openCart() {
    let cartOverlay = document.querySelector('.cart-overlay');

    if (!cartOverlay) {
        cartOverlay = createCartUI();
        document.body.appendChild(cartOverlay);
    }

    renderCartItems();

    // Afficher avec animation
    setTimeout(() => {
        cartOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }, 10);
}

function closeCart() {
    const cartOverlay = document.querySelector('.cart-overlay');
    if (cartOverlay) {
        cartOverlay.classList.remove('active');
        document.body.style.overflow = '';

        setTimeout(() => {
            cartOverlay.remove();
        }, 300);
    }
}

function createCartUI() {
    const overlay = document.createElement('div');
    overlay.className = 'cart-overlay';
    overlay.innerHTML = `
        <div class="cart-panel">
            <div class="cart-header">
                <h2><i class="fas fa-shopping-cart"></i> Mon Panier</h2>
                <button class="cart-close" onclick="closeCart()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="cart-content" id="cartContent">
                <!-- Les articles seront insérés ici -->
            </div>
            <div class="cart-footer" id="cartFooter">
                <!-- Le résumé sera inséré ici -->
            </div>
        </div>
    `;

    return overlay;
}

function renderCartItems() {
    const cartContent = document.getElementById('cartContent');
    const cartFooter = document.getElementById('cartFooter');

    if (!cartContent || !cartFooter) return;

    if (AppState.cart.length === 0) {
        cartContent.innerHTML = `
            <div class="cart-empty">
                <i class="fas fa-shopping-cart"></i>
                <h3>Votre panier est vide</h3>
                <p>Ajoutez des produits pour commencer</p>
            </div>
        `;
        cartFooter.innerHTML = '';
        return;
    }

    // Rendu des articles
    cartContent.innerHTML = `
        <div class="cart-items">
            ${AppState.cart.map(item => `
                <div class="cart-item">
                    <div class="cart-item-image">
                        ${item.image ?
            `<img src="${item.image}" alt="${item.name}">` :
            `<div class="cart-item-icon">${item.icon}</div>`
        }
                    </div>
                    <div class="cart-item-details">
                        <div class="cart-item-name">${item.name}</div>
                        <div class="cart-item-price">${formatPrice(item.price)}</div>
                        <div class="cart-item-actions">
                            <div class="quantity-controls">
                                <button class="quantity-btn" onclick="updateCartQuantity(${item.id}, ${item.quantity - 1})">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <span class="quantity-value">${item.quantity}</span>
                                <button class="quantity-btn" onclick="updateCartQuantity(${item.id}, ${item.quantity + 1})">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <button class="remove-item" onclick="removeFromCart(${item.id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `).join('')}
        </div>
    `;

    // Calculs
    const subtotal = AppState.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const deliveryFee = subtotal >= CONFIG.deliveryMinOrder ? 0 : CONFIG.deliveryFee;
    const total = subtotal + deliveryFee;

    // Rendu du résumé
    cartFooter.innerHTML = `
        <div class="cart-summary">
            <div class="summary-row">
                <span class="summary-label">Sous-total</span>
                <span class="summary-value">${formatPrice(subtotal)}</span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Livraison</span>
                <span class="summary-value ${deliveryFee === 0 ? 'delivery-free' : ''}">
                    ${deliveryFee === 0 ? 'GRATUITE' : formatPrice(deliveryFee)}
                </span>
            </div>
            ${subtotal < CONFIG.deliveryMinOrder ? `
                <div class="summary-row">
                    <span class="summary-label" style="font-size: 0.85rem; color: var(--warning-color);">
                        <i class="fas fa-info-circle"></i> 
                        Plus que ${formatPrice(CONFIG.deliveryMinOrder - subtotal)} pour la livraison gratuite
                    </span>
                </div>
            ` : ''}
            <div class="summary-row total">
                <span class="summary-label">Total</span>
                <span class="amount">${formatPrice(total)}</span>
            </div>
        </div>
        <button class="checkout-btn" onclick="proceedToCheckout()">
            <i class="fas fa-credit-card"></i> Passer la commande
        </button>
    `;
}

function formatPrice(price) {
    return price.toFixed(2).replace('.', ',') + ' DT';
}

function proceedToCheckout() {
    if (!AppState.isAuthenticated) {
        closeCart();
        openLoginModal();
        showNotification('Connexion requise', 'Veuillez vous connecter pour continuer', 'info');
        return;
    }

    // Rediriger vers la page de paiement
    window.location.href = 'checkout.php';
}

// ===================================
// Authentification
// ===================================
function checkAuthStatus() {
    // Vérifier si l'utilisateur est connecté (via PHP session)
    // Cette fonction sera appelée au chargement de la page
    const userAvatar = document.querySelector('.user-avatar');
    AppState.isAuthenticated = !!userAvatar;

    if (AppState.isAuthenticated) {
        // Charger les informations utilisateur si nécessaire
        loadUserData();
    }
}

function loadUserData() {
    // Charger les données utilisateur depuis le serveur
    fetch('/api/user/profile.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                AppState.user = data.user;
            }
        })
        .catch(error => console.error('Error loading user data:', error));
}

function logout() {
    if (confirm('Voulez-vous vraiment vous déconnecter ?')) {
        fetch('/api/auth/logout.php', {
            method: 'POST'
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Logout error:', error);
                window.location.reload();
            });
    }
}

// ===================================
// Localisation
// ===================================
function openLocationModal() {
    // Cette fonction ouvrira le modal de localisation
    // Elle sera implémentée dans location.js
    console.log('Opening location modal...');
    showNotification('En développement', 'La sélection de localisation sera bientôt disponible', 'info');
}

function loadLocationFromStorage() {
    const savedLocation = localStorage.getItem('ms_location');
    if (savedLocation) {
        try {
            AppState.location = JSON.parse(savedLocation);
            updateLocationDisplay();
        } catch (e) {
            console.error('Error loading location:', e);
        }
    }
}

function updateLocationDisplay() {
    const locationElement = document.getElementById('currentLocation');
    if (locationElement) {
        locationElement.textContent = AppState.location.address || 'Tunis';
    }
}

// ===================================
// Modals
// ===================================
function openLoginModal() {
    document.getElementById('authModal').classList.add('show');

    if (isLogin) {
        showLoginForm();
    } else {
        showRegisterForm();
    }
}

function closeAllModals() {
    const modals = document.querySelectorAll('.modal-overlay');
    modals.forEach(modal => {
        modal.classList.remove('active');
        setTimeout(() => modal.remove(), 300);
    });
    document.body.style.overflow = '';
}

// ===================================
// Notifications
// ===================================
function showNotification(title, message, type = 'info') {
    let container = document.querySelector('.notifications-container');

    if (!container) {
        container = document.createElement('div');
        container.className = 'notifications-container';
        document.body.appendChild(container);
    }

    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <div class="notification-icon">
            <i class="fas fa-${getNotificationIcon(type)}"></i>
        </div>
        <div class="notification-content">
            <div class="notification-title">${title}</div>
            <p class="notification-message">${message}</p>
        </div>
        <button class="notification-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
        <div class="notification-progress"></div>
    `;

    container.appendChild(notification);

    // Afficher avec animation
    setTimeout(() => notification.classList.add('show'), 10);

    // Auto-fermeture après 5 secondes
    setTimeout(() => {
        notification.classList.add('hide');
        setTimeout(() => notification.remove(), 300);
    }, 5000);
}

function getNotificationIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    return icons[type] || 'info-circle';
}

// ===================================
// Utilitaires
// ===================================
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function throttle(func, limit) {
    let inThrottle;
    return function () {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// Ajouter une classe CSS pour l'animation pulse
const style = document.createElement('style');
style.textContent = `
    .pulse {
        animation: pulse 0.3s ease-in-out;
    }
    
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.2); }
        100% { transform: scale(1); }
    }
`;
document.head.appendChild(style);

// Export pour utilisation dans d'autres fichiers
window.AppState = AppState;
window.CONFIG = CONFIG;
window.showNotification = showNotification;
window.openCart = openCart;
window.closeCart = closeCart;
window.addToCart = addToCart;
window.removeFromCart = removeFromCart;
window.updateCartQuantity = updateCartQuantity;
window.openLoginModal = openLoginModal;
window.openLocationModal = openLocationModal;
window.logout = logout;
window.proceedToCheckout = proceedToCheckout;