

let cart = [];

// Initialiser le panier
function initCart() {
    cart = Storage.get(APP_CONFIG.storageKeys.CART, []);
    updateCart();
}

// Ajouter au panier
function addToCart(productId) {
    const product = menuProducts.find(p => p.id === productId);
    
    if (!product) {
        showToast('error', 'Erreur', 'Produit introuvable');
        return;
    }
    
    // Vérifier le stock
    if (product.stock && product.stock <= 0) {
        showToast('warning', 'Stock épuisé', 'Ce produit n\'est plus disponible');
        return;
    }
    
    const existingItem = cart.find(item => item.id === productId);
    
    if (existingItem) {
        existingItem.quantity++;
    } else {
        cart.push({
            ...product,
            quantity: 1
        });
    }
    
    Storage.set(APP_CONFIG.storageKeys.CART, cart);
    updateCart();
    
    // Animation du bouton
    const button = event.target;
    const originalText = button.innerHTML;
    button.innerHTML = '✅ Ajouté';
    button.className = 'product-btn added';
    
    setTimeout(() => {
        button.innerHTML = originalText;
        button.className = 'product-btn';
    }, 2000);
    
    showQuickNotification(product.name);
}

// Mettre à jour la quantité
function updateQuantity(productId, change) {
    const item = cart.find(item => item.id === productId);
    
    if (item) {
        item.quantity += change;
        
        if (item.quantity <= 0) {
            cart = cart.filter(item => item.id !== productId);
            showToast('info', 'Produit retiré', 'Le produit a été retiré du panier');
        }
        
        Storage.set(APP_CONFIG.storageKeys.CART, cart);
        updateCart();
        
        // Mettre à jour le bouton du produit si visible
        const productCard = document.querySelector(`.product-card[data-id="${productId}"]`);
        if (productCard) {
            const button = productCard.querySelector('.product-btn');
            if (item.quantity > 0) {
                button.textContent = '✅ Ajouté';
                button.className = 'product-btn added';
            } else {
                button.textContent = 'Ajouter au Panier';
                button.className = 'product-btn';
            }
        }
    }
}

// Mettre à jour le panier
function updateCart() {
    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const shipping = subtotal >= APP_CONFIG.freeShippingThreshold ? 0 : APP_CONFIG.deliveryFee;
    const total = subtotal + shipping;
    
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    document.getElementById('cartBadge').textContent = totalItems;
    
    updateCartModal();
    updateProgressBar(subtotal);
    
    return { subtotal, shipping, total, totalItems };
}

// Mettre à jour le modal du panier
function updateCartModal() {
    const cartBody = document.getElementById('cartBody');
    
    if (cart.length === 0) {
        cartBody.innerHTML = `
            <div class="cart-empty">
                <div style="font-size: 50px; margin-bottom: 20px;"><i class="fas fa-shopping-cart"></i></div>
                <p>Votre panier est vide</p>
                <p style="font-size: 14px; color: #999;">Ajoutez des plats délicieux !</p>
            </div>
        `;
    } else {
        cartBody.innerHTML = cart.map(item => `
            <div class="cart-item">
                <div class="cart-item-info">
                    <div class="cart-item-name">${item.icon} ${item.name}</div>
                    <div class="cart-item-price">${Utils.formatPrice(item.price)}</div>
                </div>
                <div class="cart-item-quantity">
                    <button class="quantity-btn" onclick="updateQuantity(${item.id}, -1)">-</button>
                    <span>${item.quantity}</span>
                    <button class="quantity-btn" onclick="updateQuantity(${item.id}, 1)">+</button>
                </div>
            </div>
        `).join('');
    }
    
    const totals = updateCart();
    document.getElementById('cartSubtotal').textContent = Utils.formatPrice(totals.subtotal);
    document.getElementById('cartShipping').textContent = totals.shipping === 0 ? 'GRATUITE' : Utils.formatPrice(totals.shipping);
    document.getElementById('cartTotal').textContent = Utils.formatPrice(totals.total);
}

// Mettre à jour la barre de progression
function updateProgressBar(subtotal) {
    const percent = Math.min((subtotal / APP_CONFIG.freeShippingThreshold) * 100, 100);
    document.getElementById('progressBar').style.width = percent + '%';
    
    if (subtotal >= APP_CONFIG.freeShippingThreshold) {
        document.getElementById('shippingText').textContent = '🎉 Livraison gratuite débloquée!';
    } else {
        const needed = APP_CONFIG.freeShippingThreshold - subtotal;
        document.getElementById('shippingText').textContent = `Ajoutez ${Utils.formatPrice(needed)} pour la livraison gratuite`;
    }
}

// Ouvrir le panier
function openCart() {
    document.getElementById('cartModal').classList.add('show');
}

// Fermer le panier
function closeCart() {
    document.getElementById('cartModal').classList.remove('show');
}

// Vider le panier
function clearCart() {
    cart = [];
    Storage.set(APP_CONFIG.storageKeys.CART, cart);
    updateCart();
}

// Notification rapide
function showQuickNotification(productName) {
    const notif = document.getElementById('notification');
    document.getElementById('notifIcon').innerHTML = '<i class="fas fa-cart-plus"></i>';
    document.getElementById('notifIcon').className = 'notification-icon purchase';
    document.getElementById('notifTitle').textContent = 'Ajouté au panier !';
    document.getElementById('notifMessage').textContent = `${productName} a été ajouté à votre commande`;
    document.getElementById('notifTime').textContent = 'À l\'instant';
    
    notif.classList.add('show');
    
    setTimeout(() => {
        notif.classList.remove('show');
    }, 3000);
}
