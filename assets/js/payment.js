/* ===================================
   Restaurant M&S - Payment Processing
   =================================== */

let selectedPaymentMethod = null;

// Gestionnaire de paiement
const PaymentManager = {
    openModal: function () {
        if (AppState.cart.length === 0) {
            showNotification('Panier vide', 'Ajoutez des produits avant de commander', 'warning');
            return;
        }

        if (!AppState.isAuthenticated) {
            showNotification('Connexion requise', 'Veuillez vous connecter pour continuer', 'info');
            openLoginModal();
            return;
        }

        if (!AppState.location.deliveryName || !AppState.location.deliveryPhone) {
            showNotification('Adresse requise', 'Veuillez configurer votre adresse de livraison', 'info');
            openLocationModal();
            return;
        }

        closeCart();

        let modal = document.getElementById('paymentModal');

        if (!modal) {
            modal = this.createModal();
            document.body.appendChild(modal);
        }

        this.updateModal();

        setTimeout(() => {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }, 10);
    },

    createModal: function () {
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        overlay.id = 'paymentModal';
        overlay.innerHTML = `
            <div class="modal">
                <div class="modal-header">
                    <h2><i class="fas fa-credit-card"></i> Paiement</h2>
                    <button class="modal-close" onclick="PaymentManager.closeModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body" id="paymentBody">
                    <!-- Le contenu sera inséré ici -->
                </div>
            </div>
        `;

        return overlay;
    },

    updateModal: function () {
        const subtotal = AppState.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const shipping = subtotal >= CONFIG.deliveryMinOrder ? 0 : CONFIG.deliveryFee;
        const freeDrink = subtotal >= 200;
        const discount = freeDrink ? 6 : 0;
        const total = subtotal + shipping - discount;

        const paymentBody = document.getElementById('paymentBody');
        if (!paymentBody) return;

        paymentBody.innerHTML = `
            <div style="margin-bottom: 20px; background: var(--bg-secondary); padding: 1.5rem; border-radius: var(--radius-md);">
                <h3><i class="fas fa-truck"></i> Livraison à:</h3>
                <p><strong>${AppState.location.deliveryName}</strong> - ${AppState.location.deliveryPhone}</p>
                <p><i class="fas fa-map-marker-alt"></i> ${AppState.location.city}</p>
                <p>${AppState.location.address || 'Adresse non spécifiée'}</p>
                ${AppState.location.instructions ? `<p><i class="fas fa-sticky-note"></i> ${AppState.location.instructions}</p>` : ''}
                <button onclick="openLocationModal()" class="btn btn-sm btn-outline" style="margin-top: 0.5rem;">
                    <i class="fas fa-edit"></i> Modifier l'adresse
                </button>
            </div>
            
            <div style="background: var(--bg-secondary); border-radius: var(--radius-md); padding: 1.5rem; margin-bottom: 20px;">
                <h3>Résumé de votre commande</h3>
                <div style="max-height: 200px; overflow-y: auto; margin: 1rem 0;">
                    ${AppState.cart.map(item => `
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px dashed #ddd;">
                            <span>${item.icon} ${item.name} (x${item.quantity})</span>
                            <span><strong>${(item.price * item.quantity).toFixed(2)} DT</strong></span>
                        </div>
                    `).join('')}
                </div>
                
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px dashed #ddd;">
                    <span>Sous-total</span>
                    <span><strong>${subtotal.toFixed(2)} DT</strong></span>
                </div>
                
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px dashed #ddd;">
                    <span>Livraison</span>
                    <span><strong>${shipping === 0 ? 'GRATUITE' : shipping.toFixed(2) + ' DT'}</strong></span>
                </div>
                
                ${freeDrink ? `
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px dashed #ddd; color: var(--success-color);">
                    <span><i class="fas fa-gift"></i> Boisson gratuite incluse</span>
                    <span><strong>-${discount.toFixed(2)} DT</strong></span>
                </div>
                ` : ''}
                
                <div style="display: flex; justify-content: space-between; margin-top: 15px; padding-top: 15px; border-top: 2px solid var(--primary-color); font-weight: bold; font-size: 1.25rem; color: var(--text-primary);">
                    <span>TOTAL À PAYER</span>
                    <span style="color: var(--primary-color);">${total.toFixed(2)} DT</span>
                </div>
            </div>
            
            <h3><i class="fas fa-credit-card"></i> Méthode de paiement</h3>
            
            <div class="payment-methods">
                <div class="payment-method" onclick="PaymentManager.selectMethod('cmi')" data-method="cmi">
                    <div class="payment-method-icon"><i class="fas fa-university"></i></div>
                    <div>
                        <strong>CMI</strong>
                        <div style="font-size: 12px; color: #666;">Paiement sécurisé tunisien</div>
                    </div>
                </div>
                
                <div class="payment-method" onclick="PaymentManager.selectMethod('edinar')" data-method="edinar">
                    <div class="payment-method-icon"><i class="fas fa-wallet"></i></div>
                    <div>
                        <strong>e-Dinar</strong>
                        <div style="font-size: 12px; color: #666;">Portefeuille électronique</div>
                    </div>
                </div>
                
                <div class="payment-method" onclick="PaymentManager.selectMethod('carte')" data-method="carte">
                    <div class="payment-method-icon"><i class="fas fa-credit-card"></i></div>
                    <div>
                        <strong>Carte bancaire</strong>
                        <div style="font-size: 12px; color: #666;">Visa, Mastercard</div>
                    </div>
                </div>
                
                <div class="payment-method" onclick="PaymentManager.selectMethod('livraison')" data-method="livraison">
                    <div class="payment-method-icon"><i class="fas fa-money-bill-wave"></i></div>
                    <div>
                        <strong>Paiement à la livraison</strong>
                        <div style="font-size: 12px; color: #666;">Payez en espèces</div>
                    </div>
                </div>
            </div>
            
            <button class="btn btn-primary" onclick="PaymentManager.processPayment()" id="payButton" style="width: 100%; margin-top: 1.5rem;" disabled>
                <i class="fas fa-check-circle"></i> Confirmer la commande - ${total.toFixed(2)} DT
            </button>
            
            <div style="text-align: center; margin-top: 20px; color: #666; font-size: 12px;">
                <i class="fas fa-shield-alt"></i> Paiement 100% sécurisé · Vos données sont protégées
            </div>
        `;

        selectedPaymentMethod = null;
    },

    selectMethod: function (method) {
        selectedPaymentMethod = method;

        document.querySelectorAll('.payment-method').forEach(el => {
            el.classList.remove('selected');
        });

        const selectedEl = document.querySelector(`[data-method="${method}"]`);
        if (selectedEl) {
            selectedEl.classList.add('selected');
        }

        document.getElementById('payButton').disabled = false;
    },

    processPayment: function () {
        if (!selectedPaymentMethod) {
            showNotification('Erreur', 'Veuillez choisir une méthode de paiement', 'error');
            return;
        }

        const payButton = document.getElementById('payButton');
        const originalText = payButton.innerHTML;

        payButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement en cours...';
        payButton.disabled = true;

        setTimeout(() => {
            this.completeOrder();
        }, 2000);
    },

    completeOrder: function () {
        const subtotal = AppState.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const shipping = subtotal >= CONFIG.deliveryMinOrder ? 0 : CONFIG.deliveryFee;
        const freeDrink = subtotal >= 200;
        const discount = freeDrink ? 6 : 0;
        const total = subtotal + shipping - discount;

        // Créer la commande
        const order = {
            id: 'CMD-' + Date.now().toString().slice(-6),
            userId: AppState.user?.id || 'guest',
            userName: AppState.user?.name || AppState.location.deliveryName,
            items: [...AppState.cart],
            subtotal: subtotal,
            shipping: shipping,
            discount: discount,
            total: total,
            paymentMethod: selectedPaymentMethod,
            location: { ...AppState.location },
            status: 'En préparation',
            date: new Date().toISOString()
        };

        // Sauvegarder la commande
        let orders = JSON.parse(localStorage.getItem('ms_orders')) || [];
        orders.push(order);
        localStorage.setItem('ms_orders', JSON.stringify(orders));

        // Afficher le succès
        this.showSuccess(order);

        // Vider le panier
        AppState.cart = [];
        saveCartToStorage();
        updateCartDisplay();

        // Notification
        showOrderNotification(order.id, total);
    },

    showSuccess: function (order) {
        const paymentBody = document.getElementById('paymentBody');
        if (!paymentBody) return;

        paymentBody.innerHTML = `
            <div style="text-align: center; padding: 40px 20px;">
                <div style="font-size: 80px; color: var(--success-color); margin-bottom: 20px; animation: scaleIn 0.5s ease-out;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h2 style="color: var(--success-color); margin-bottom: 1rem;">Commande Confirmée !</h2>
                <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">Votre commande a été validée avec succès.</p>
                <p style="font-size: 1.25rem; font-weight: 700; color: var(--primary-color); margin-bottom: 2rem;">
                    Numéro: ${order.id}
                </p>
                
                <div style="background: var(--bg-secondary); border-radius: var(--radius-md); padding: 1.5rem; margin: 20px 0; text-align: left;">
                    <p style="margin-bottom: 1rem;"><i class="fas fa-receipt"></i> <strong>Résumé:</strong></p>
                    <p>• Montant: ${order.total.toFixed(2)} DT</p>
                    <p>• Livraison: ${order.shipping === 0 ? 'GRATUITE' : order.shipping + ' DT'}</p>
                    <p>• Paiement: ${this.getPaymentMethodName(order.paymentMethod)}</p>
                    ${order.discount > 0 ? `<p>• Réduction: -${order.discount.toFixed(2)} DT</p>` : ''}
                </div>
                
                <div style="background: var(--bg-secondary); border-radius: var(--radius-md); padding: 1.5rem; margin: 20px 0; text-align: left;">
                    <p style="margin-bottom: 1rem;"><i class="fas fa-truck"></i> <strong>Livraison:</strong></p>
                    <p>${order.location.deliveryName} - ${order.location.deliveryPhone}</p>
                    <p>${order.location.address}, ${order.location.city}</p>
                    <p><strong>Estimation: 30-45 minutes</strong></p>
                </div>
                
                <button onclick="PaymentManager.closeAndReturn()" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-home"></i> Retour au menu
                </button>
            </div>
        `;
    },

    getPaymentMethodName: function (method) {
        const methods = {
            'cmi': 'CMI',
            'edinar': 'e-Dinar',
            'carte': 'Carte bancaire',
            'livraison': 'À la livraison'
        };
        return methods[method] || method;
    },

    closeAndReturn: function () {
        this.closeModal();
        showNotification('Merci !', 'Votre commande sera livrée dans 30-45 minutes', 'success');
    },

    closeModal: function () {
        const modal = document.getElementById('paymentModal');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
            setTimeout(() => modal.remove(), 300);
        }
        selectedPaymentMethod = null;
    }
};

// Exporter pour utilisation globale
window.PaymentManager = PaymentManager;
window.proceedToCheckout = () => PaymentManager.openModal();

// Ajouter les styles CSS
const style = document.createElement('style');
style.textContent = `
    .payment-methods {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        margin: 1rem 0;
    }
    
    .payment-method {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.25rem;
        background: var(--bg-secondary);
        border: 2px solid transparent;
        border-radius: var(--radius-md);
        cursor: pointer;
        transition: all var(--transition-normal);
    }
    
    .payment-method:hover {
        border-color: var(--primary-light);
        background: var(--bg-primary);
        transform: translateX(4px);
    }
    
    .payment-method.selected {
        border-color: var(--primary-color);
        background: var(--bg-primary);
        box-shadow: 0 4px 12px rgba(212, 175, 55, 0.2);
    }
    
    .payment-method-icon {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: var(--primary-light);
        color: var(--primary-color);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
    }
    
    .payment-method.selected .payment-method-icon {
        background: var(--primary-color);
        color: white;
    }
    
    @keyframes scaleIn {
        from {
            transform: scale(0);
            opacity: 0;
        }
        to {
            transform: scale(1);
            opacity: 1;
        }
    }
`;
document.head.appendChild(style);