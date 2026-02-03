// ============================================
// GESTION DE LA PAGE PANIER
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    renderCart();
    
    // Vider le panier
    document.getElementById('clearCart').addEventListener('click', function() {
        if (confirm('Êtes-vous sûr de vouloir vider votre panier ?')) {
            cart.clear();
            renderCart();
        }
    });
});

function renderCart() {
    const cartContent = document.getElementById('cartContent');
    const items = cart.items;
    
    if (items.length === 0) {
        cartContent.innerHTML = `
            <div class="empty-cart">
                <div class="empty-cart-icon">🛒</div>
                <h2>Votre panier est vide</h2>
                <p>Commencez à ajouter des plats délicieux !</p>
                <a href="menu.php" class="btn btn-primary btn-large">
                    <i class="fas fa-utensils"></i> Découvrir le menu
                </a>
            </div>
        `;
        return;
    }
    
    // Calculer les totaux
    const subtotal = cart.getTotal();
    const shippingCost = subtotal >= 40 ? 0 : 5; // Livraison gratuite à partir de 40 TND
    const total = subtotal + shippingCost;
    
    cartContent.innerHTML = `
        <div class="cart-items">
            ${items.map(item => `
                <div class="cart-item" data-id="${item.id}">
                    <div class="cart-item-icon">${item.icon}</div>
                    <div class="cart-item-info">
                        <div class="cart-item-name">${item.name}</div>
                        <div class="cart-item-price">${item.price.toFixed(2)} TND × ${item.quantity}</div>
                    </div>
                    <div class="cart-item-controls">
                        <div class="quantity-controls">
                            <button class="quantity-btn decrease-qty" data-id="${item.id}">
                                <i class="fas fa-minus"></i>
                            </button>
                            <span class="quantity-display">${item.quantity}</span>
                            <button class="quantity-btn increase-qty" data-id="${item.id}">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <button class="remove-btn" data-id="${item.id}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            `).join('')}
        </div>
        
        <div class="cart-summary">
            <h3>Récapitulatif</h3>
            <div class="summary-row">
                <span class="summary-label">Sous-total</span>
                <span class="summary-value">${subtotal.toFixed(2)} TND</span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Frais de livraison</span>
                <span class="summary-value">${shippingCost === 0 ? 'Gratuit' : shippingCost.toFixed(2) + ' TND'}</span>
            </div>
            ${subtotal < 40 && subtotal > 0 ? `
                <div class="summary-row">
                    <span class="summary-label" style="font-size: 0.85rem; color: var(--accent-color);">
                        <i class="fas fa-truck"></i> Plus que ${(40 - subtotal).toFixed(2)} TND pour la livraison gratuite !
                    </span>
                </div>
            ` : ''}
            <div class="summary-row total">
                <span class="summary-label">Total</span>
                <span class="summary-value">${total.toFixed(2)} TND</span>
            </div>
            <button class="checkout-btn" onclick="proceedToCheckout()">
                <i class="fas fa-check-circle"></i> Passer la commande
            </button>
            <button class="continue-shopping" onclick="window.location.href='menu.php'">
                <i class="fas fa-arrow-left"></i> Continuer mes achats
            </button>
        </div>
    `;
    
    // Ajouter les événements
    attachCartEvents();
}

function attachCartEvents() {
    // Augmenter quantité
    document.querySelectorAll('.increase-qty').forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.dataset.id;
            const item = cart.items.find(i => i.id === productId);
            if (item) {
                cart.updateQuantity(productId, item.quantity + 1);
                renderCart();
            }
        });
    });
    
    // Diminuer quantité
    document.querySelectorAll('.decrease-qty').forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.dataset.id;
            const item = cart.items.find(i => i.id === productId);
            if (item) {
                cart.updateQuantity(productId, item.quantity - 1);
                renderCart();
            }
        });
    });
    
    // Retirer du panier
    document.querySelectorAll('.remove-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.dataset.id;
            if (confirm('Retirer cet article du panier ?')) {
                cart.removeItem(productId);
                renderCart();
            }
        });
    });
}

function proceedToCheckout() {
    if (cart.items.length === 0) {
        alert('Votre panier est vide !');
        return;
    }
    
    // Vérifier si l'utilisateur est connecté
    fetch('php/check-auth.php')
        .then(response => response.json())
        .then(data => {
            if (data.loggedIn) {
                window.location.href = 'checkout.php';
            } else {
                // Rediriger vers la page de connexion avec retour vers checkout
                window.location.href = 'login.php?redirect=checkout';
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            // En cas d'erreur, rediriger vers la connexion
            window.location.href = 'login.php?redirect=checkout';
        });
}