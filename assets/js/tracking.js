
function openOrderTracking(orderId) {
    const orders = Storage.get(APP_CONFIG.storageKeys.ORDERS, []);
    const order = orders.find(o => o.id === orderId);
    
    if (!order) {
        showToast('error', 'Erreur', 'Commande introuvable');
        return;
    }
    
    document.getElementById('trackingModal').classList.add('show');
    
    const statusSteps = [
        { key: 'PENDING', label: 'Commande reçue', icon: 'fa-receipt' },
        { key: 'ACCEPTED', label: 'Acceptée par le restaurant', icon: 'fa-check' },
        { key: 'PREPARING', label: 'En préparation', icon: 'fa-fire' },
        { key: 'READY', label: 'Commande prête', icon: 'fa-box' },
        { key: 'DELIVERING', label: 'En livraison', icon: 'fa-shipping-fast' },
        { key: 'DELIVERED', label: 'Livrée', icon: 'fa-check-circle' }
    ];
    
    const currentStatusIndex = statusSteps.findIndex(s => s.key === order.status);
    
    document.getElementById('trackingBody').innerHTML = `
        <div class="tracking-status">
            <h3>Commande ${order.id}</h3>
            <p>Status: <strong>${APP_CONFIG.orderStatuses[order.status]}</strong></p>
            <p>Estimation: <strong>${Utils.calculateETA(order.status)}</strong></p>
        </div>
        
        <div class="tracking-steps">
            ${statusSteps.map((step, index) => `
                <div class="tracking-step ${index <= currentStatusIndex ? 'completed' : ''} ${index === currentStatusIndex ? 'active' : ''}">
                    <div class="tracking-step-icon">
                        <i class="fas ${step.icon}"></i>
                    </div>
                    <div class="tracking-step-content">
                        <div class="tracking-step-title">${step.label}</div>
                        <div class="tracking-step-time">${index <= currentStatusIndex ? Utils.formatDate(order.date) : 'En attente'}</div>
                    </div>
                </div>
            `).join('')}
        </div>
        
        <div style="margin-top: 30px;">
            <h3><i class="fas fa-map-marker-alt"></i> Localisation de livraison</h3>
            <div class="map-container" style="height: 300px;">
                <div id="trackingMap"></div>
            </div>
            <p style="margin-top: 10px; color: #666;">
                <i class="fas fa-home"></i> ${order.location.address}, ${order.location.city}
            </p>
        </div>
        
        <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 10px;">
            <h4><i class="fas fa-box"></i> Détails de la commande</h4>
            ${order.items.map(item => `
                <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #ddd;">
                    <span>${item.name} x${item.quantity}</span>
                    <span>${Utils.formatPrice(item.price * item.quantity)}</span>
                </div>
            `).join('')}
            <div style="display: flex; justify-content: space-between; padding-top: 10px; font-weight: bold; font-size: 16px;">
                <span>Total</span>
                <span>${Utils.formatPrice(order.total)}</span>
            </div>
        </div>
        
        <button class="form-btn" onclick="closeTracking()">
            <i class="fas fa-arrow-left"></i> Retour
        </button>
    `;
    
    // Initialiser la carte de suivi
    if (typeof google !== 'undefined' && google.maps) {
        setTimeout(() => {
            const trackingMap = new google.maps.Map(document.getElementById('trackingMap'), {
                center: { lat: order.location.lat, lng: order.location.lng },
                zoom: 15
            });
            
            new google.maps.Marker({
                position: { lat: order.location.lat, lng: order.location.lng },
                map: trackingMap,
                title: 'Votre localisation'
            });
        }, 500);
    }
}

function closeTracking() {
    document.getElementById('trackingModal').classList.remove('show');
}