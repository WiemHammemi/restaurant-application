/* ===================================
   Restaurant M&S - Order Tracking
   =================================== */

const TrackingManager = {
    openModal: function (orderId) {
        let modal = document.getElementById('trackingModal');

        if (!modal) {
            modal = this.createModal();
            document.body.appendChild(modal);
        }

        this.updateTracking(orderId);

        setTimeout(() => {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }, 10);
    },

    createModal: function () {
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        overlay.id = 'trackingModal';
        overlay.innerHTML = `
            <div class="modal">
                <div class="modal-header">
                    <h2><i class="fas fa-route"></i> Suivi de commande</h2>
                    <button class="modal-close" onclick="TrackingManager.closeModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body" id="trackingBody">
                    <!-- Le contenu sera inséré ici -->
                </div>
            </div>
        `;

        return overlay;
    },

    updateTracking: function (orderId) {
        const orders = JSON.parse(localStorage.getItem('ms_orders')) || [];
        const order = orders.find(o => o.id === orderId);

        if (!order) {
            this.showNotFound();
            return;
        }

        const trackingBody = document.getElementById('trackingBody');
        if (!trackingBody) return;

        // Déterminer les étapes selon le statut
        const steps = this.getOrderSteps(order.status);

        trackingBody.innerHTML = `
            <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: var(--radius-md); margin-bottom: 2rem;">
                <h3>Commande ${order.id}</h3>
                <p><strong>Date:</strong> ${new Date(order.date).toLocaleString('fr-FR')}</p>
                <p><strong>Total:</strong> ${order.total.toFixed(2)} DT</p>
                <p><strong>Paiement:</strong> ${this.getPaymentMethodName(order.paymentMethod)}</p>
            </div>
            
            <div class="tracking-steps">
                ${steps.map((step, index) => `
                    <div class="tracking-step ${step.completed ? 'completed' : ''} ${step.active ? 'active' : ''}">
                        <div class="step-icon">
                            <i class="fas fa-${step.icon}"></i>
                        </div>
                        <div class="step-content">
                            <div class="step-title">${step.title}</div>
                            <div class="step-time">${step.time}</div>
                        </div>
                    </div>
                `).join('')}
            </div>
            
            <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: var(--radius-md); margin-top: 2rem;">
                <h4><i class="fas fa-map-marker-alt"></i> Adresse de livraison</h4>
                <p>${order.location.deliveryName} - ${order.location.deliveryPhone}</p>
                <p>${order.location.address}, ${order.location.city}</p>
            </div>
            
            <button onclick="TrackingManager.closeModal()" class="btn btn-primary" style="width: 100%; margin-top: 1.5rem;">
                Fermer
            </button>
        `;
    },

    getOrderSteps: function (status) {
        const allSteps = [
            {
                id: 'confirmed',
                icon: 'check-circle',
                title: 'Commande confirmée',
                time: 'Il y a quelques instants',
                completed: true,
                active: false
            },
            {
                id: 'preparing',
                icon: 'utensils',
                title: 'En préparation',
                time: 'Environ 15 minutes',
                completed: status !== 'En attente',
                active: status === 'En préparation'
            },
            {
                id: 'ready',
                icon: 'box',
                title: 'Prête pour livraison',
                time: 'Bientôt',
                completed: status === 'En livraison' || status === 'Livrée',
                active: status === 'Prête'
            },
            {
                id: 'delivering',
                icon: 'truck',
                title: 'En cours de livraison',
                time: '10-15 minutes',
                completed: status === 'Livrée',
                active: status === 'En livraison'
            },
            {
                id: 'delivered',
                icon: 'home',
                title: 'Livrée',
                time: 'Profitez !',
                completed: status === 'Livrée',
                active: status === 'Livrée'
            }
        ];

        return allSteps;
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

    showNotFound: function () {
        const trackingBody = document.getElementById('trackingBody');
        if (!trackingBody) return;

        trackingBody.innerHTML = `
            <div style="text-align: center; padding: 3rem;">
                <div style="font-size: 5rem; color: var(--text-light); margin-bottom: 1rem;">
                    <i class="fas fa-search"></i>
                </div>
                <h3>Commande introuvable</h3>
                <p style="color: var(--text-secondary);">Vérifiez le numéro de commande</p>
            </div>
        `;
    },

    closeModal: function () {
        const modal = document.getElementById('trackingModal');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
            setTimeout(() => modal.remove(), 300);
        }
    }
};

// Exporter
window.TrackingManager = TrackingManager;
window.openTracking = (orderId) => TrackingManager.openModal(orderId);

// Styles CSS
const style = document.createElement('style');
style.textContent = `
    .tracking-steps {
        position: relative;
        padding: 1rem 0;
    }
    
    .tracking-steps::before {
        content: '';
        position: absolute;
        left: 24px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: var(--bg-secondary);
    }
    
    .tracking-step {
        position: relative;
        display: flex;
        align-items: flex-start;
        gap: 1.5rem;
        padding: 1.5rem 0;
    }
    
    .step-icon {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: var(--bg-secondary);
        color: var(--text-light);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        position: relative;
        z-index: 1;
        flex-shrink: 0;
        transition: all var(--transition-normal);
    }
    
    .tracking-step.completed .step-icon {
        background: var(--success-color);
        color: white;
    }
    
    .tracking-step.active .step-icon {
        background: var(--primary-color);
        color: white;
        animation: pulse 2s infinite;
    }
    
    .step-content {
        flex: 1;
    }
    
    .step-title {
        font-weight: 600;
        font-size: 1.125rem;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }
    
    .step-time {
        color: var(--text-secondary);
        font-size: 0.9rem;
    }
    
    .tracking-step.active .step-title {
        color: var(--primary-color);
    }
`;
document.head.appendChild(style);