
let selectedPaymentMethod = null;

function openPayment() {
    if (cart.length === 0) {
        showToast('warning', 'Panier vide', 'Ajoutez des plats avant de commander');
        return;
    }
    
    if (!isLoggedIn()) {
        showToast('warning', 'Connexion requise', 'Veuillez vous connecter pour commander');
        openLoginModal(true);
        return;
    }
    
    if (!userLocation.deliveryName || !userLocation.deliveryPhone) {
        showToast('warning', 'Adresse requise', 'Veuillez configurer votre adresse de livraison');
        openLocationModal();
        return;
    }
    
    closeCart();
    
    const totals = updateCart();
    const freeDrink = totals.subtotal >= APP_CONFIG.pointsForFreeDrink;
    
    document.getElementById('paymentModal').classList.add('show');
    
    document.getElementById('paymentBody').innerHTML = `
        <div style="margin-bottom: 20px;">
            <h3><i class="fas fa-truck"></i> Livraison à:</h3>
            <p><strong>${userLocation.deliveryName}</strong> - ${userLocation.deliveryPhone}</p>
            <p><i class="fas fa-map-marker-alt"></i> ${userLocation.city}</p>
            <p>${userLocation.address || 'Adresse non spécifiée'}</p>
            ${userLocation.instructions ? `<p><i class="fas fa-sticky-note"></i> ${userLocation.instructions}</p>` : ''}
            <button onclick="openLocationModal()" style="background: none; border: none; color: #4facfe; cursor: pointer; font-size: 14px; margin-top: 5px;">
                <i class="fas fa-edit"></i> Modifier l'adresse
            </button>
        </div>
        
        <div style="background: #f8f9fa; border-radius: 10px; padding: 15px; margin-bottom: 20px;">
            <h3>Résumé de votre commande</h3>
            ${cart.map(item => `
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px dashed #ddd;">
                    <span>${item.name} (x${item.quantity})</span>
                    <span><strong>${Utils.formatPrice(item.price * item.quantity)}</strong></span>
                </div>
            `).join('')}
            
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px dashed #ddd;">
                <span>Livraison</span>
                <span><strong>${totals.shipping === 0 ? 'GRATUITE' : Utils.formatPrice(totals.shipping)}</strong></span>
            </div>
            
            ${freeDrink ? `
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px dashed #ddd;">
                <span><i class="fas fa-gift"></i> Boisson gratuite incluse</span>
                <span><strong>-6.00 DT</strong></span>
            </div>
            ` : ''}
            
            <div style="display: flex; justify-content: space-between; margin-top: 15px; padding-top: 15px; border-top: 2px solid #4facfe; font-weight: bold; font-size: 20px; color: #333;">
                <span>TOTAL À PAYER</span>
                <span>${Utils.formatPrice(freeDrink ? totals.total - 6 : totals.total)}</span>
            </div>
        </div>
        
        <h3><i class="fas fa-credit-card"></i> Choisissez votre méthode de paiement</h3>
        
        ${APP_CONFIG.paymentMethods.map(method => `
            <div class="payment-method" onclick="selectPayment('${method.id}')">
                <div class="payment-method-icon"><i class="${method.icon}"></i></div>
                <div>
                    <strong>${method.name}</strong>
                    <div style="font-size: 12px; color: #666;">${method.description}</div>
                </div>
            </div>
        `).join('')}
        
        <button class="form-btn" onclick="processPayment()" id="payButton" disabled>
            <i class="fas fa-check-circle"></i> Confirmer la commande - ${Utils.formatPrice(freeDrink ? totals.total - 6 : totals.total)}
        </button>
        
        <div style="text-align: center; margin-top: 20px; color: #666; font-size: 12px;">
            <i class="fas fa-shield-alt"></i> Paiement 100% sécurisé · Vos données sont protégées
        </div>
    `;
    
    selectedPaymentMethod = null;
}

function selectPayment(method) {
    selectedPaymentMethod = method;
    
    document.querySelectorAll('.payment-method').forEach(el => {
        el.classList.remove('selected');
    });
    
    event.currentTarget.classList.add('selected');
    document.getElementById('payButton').disabled = false;
}

async function processPayment() {
    if (!selectedPaymentMethod) {
        showToast('error', 'Erreur', 'Veuillez choisir une méthode de paiement');
        return;
    }
    
    const payButton = document.getElementById('payButton');
    const originalText = payButton.innerHTML;
    
    payButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement en cours...';
    payButton.disabled = true;
    
    await Utils.sleep(3000);
    
    const totals = updateCart();
    const freeDrink = totals.subtotal >= APP_CONFIG.pointsForFreeDrink;
    const finalAmount = freeDrink ? totals.total - 6 : totals.total;
    
    const order = {
        id: Utils.generateId(),
        userId: currentUser.id,
        userName: currentUser.name,
        items: [...cart],
        subtotal: totals.subtotal,
        shipping: totals.shipping,
        discount: freeDrink ? 6 : 0,
        total: finalAmount,
        paymentMethod: selectedPaymentMethod,
        location: userLocation,
        status: 'PENDING',
        statusHistory: [
            { status: 'PENDING', timestamp: new Date().toISOString(), message: 'Commande reçue' }
        ],
        date: new Date().toISOString()
    };
    
    let orders = Storage.get(APP_CONFIG.storageKeys.ORDERS, []);
    orders.push(order);
    Storage.set(APP_CONFIG.storageKeys.ORDERS, orders);
    
    currentUser.points += APP_CONFIG.pointsPerOrder;
    currentUser.orders = (currentUser.orders || 0) + 1;
    
    const userIndex = users.findIndex(u => u.id === currentUser.id);
    if (userIndex !== -1) {
        users[userIndex] = currentUser;
        Storage.set(APP_CONFIG.storageKeys.USERS, users);
        Storage.set(APP_CONFIG.storageKeys.USER, currentUser);
    }
    
    updateAuthUI();
    
    document.getElementById('paymentBody').innerHTML = `
        <div style="text-align: center; padding: 40px 20px;">
            <div style="font-size: 80px; color: #4CAF50; margin-bottom: 20px;">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2 style="color: #4CAF50;">Commande Confirmée !</h2>
            <p>Votre commande a été validée avec succès.</p>
            <p><strong>Numéro de commande: ${order.id}</strong></p>
            
            <div style="background: #f0f9f0; border-radius: 10px; padding: 15px; margin: 20px 0;">
                <p><i class="fas fa-gift"></i> <strong>Résumé:</strong></p>
                <p>• Montant: ${Utils.formatPrice(finalAmount)}</p>
                <p>• Livraison: ${order.shipping === 0 ? 'GRATUITE' : Utils.formatPrice(order.shipping)}</p>
                <p>• Paiement: ${order.paymentMethod === 'livraison' ? 'À la livraison' : order.paymentMethod}</p>
                <p>• +${APP_CONFIG.pointsPerOrder} points fidélité (Total: ${currentUser.points} points)</p>
            </div>
            
            <div style="background: #e7f5ff; border-radius: 10px; padding: 15px; margin: 20px 0;">
                <p><i class="fas fa-truck"></i> <strong>Informations de livraison:</strong></p>
                <p>${userLocation.deliveryName} - ${userLocation.deliveryPhone}</p>
                <p>${userLocation.address}, ${userLocation.city}</p>
                <p><strong>Estimation: ${APP_CONFIG.deliveryTimeMin}-${APP_CONFIG.deliveryTimeMax} minutes</strong></p>
            </div>
            
            <button onclick="openOrderTracking('${order.id}')" class="form-btn" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); margin-bottom: 10px;">
                <i class="fas fa-map-marker-alt"></i> Suivre ma commande
            </button>
            
            <button onclick="closePaymentAndThank()" class="form-btn">
                <i class="fas fa-home"></i> Retour au menu
            </button>
        </div>
    `;
    
    clearCart();
    showPaymentNotification();
}

function closePayment() {
    document.getElementById('paymentModal').classList.remove('show');
}

function closePaymentAndThank() {
    closePayment();
    showToast('success', 'Merci!', 'Votre commande sera livrée dans 30-45 minutes');
}

function showPaymentNotification() {
    const name = tunisianNames[Math.floor(Math.random() * tunisianNames.length)];
    const city = Object.keys(tunisCities)[Math.floor(Math.random() * Object.keys(tunisCities).length)];
    const amount = Math.floor(Math.random() * 100) + 50;
    
    document.getElementById('notifIcon').innerHTML = '<i class="fas fa-credit-card"></i>';
    document.getElementById('notifIcon').className = 'notification-icon invoice';
    document.getElementById('notifTitle').textContent = 'Nouvelle commande !';
    document.getElementById('notifMessage').textContent = 
        `${name} de ${city} vient de commander pour ${amount} DT`;
    document.getElementById('notifTime').textContent = 'À l\'instant';
    
    document.getElementById('notification').classList.add('show');
    
    setTimeout(() => {
        document.getElementById('notification').classList.remove('show');
    }, 5000);
}