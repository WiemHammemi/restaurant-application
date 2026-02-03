
function openAdminPanel() {
    if (!isAdmin()) {
        showToast('error', 'Accès refusé', 'Vous n\'avez pas les droits d\'administration');
        return;
    }
    
    document.getElementById('mainContent').style.display = 'none';
    document.getElementById('adminPanel').style.display = 'block';
    loadAdminData();
}

function showMainContent() {
    document.getElementById('mainContent').style.display = 'block';
    document.getElementById('adminPanel').style.display = 'none';
}

function loadAdminData() {
    const orders = Storage.get(APP_CONFIG.storageKeys.ORDERS, []);
    const today = new Date().toDateString();
    const todayOrders = orders.filter(order => new Date(order.date).toDateString() === today);
    const totalRevenue = orders.reduce((sum, order) => sum + order.total, 0);
    
    document.getElementById('statOrders').textContent = todayOrders.length;
    document.getElementById('statUsers').textContent = users.length;
    document.getElementById('statRevenue').textContent = Utils.formatPrice(totalRevenue);
    
    const avgRating = 4.5 + (Math.random() * 0.5);
    document.getElementById('statRating').textContent = avgRating.toFixed(1);
    
    const ordersTable = document.getElementById('ordersTable');
    const recentOrders = orders.slice(-10).reverse();
    
    ordersTable.innerHTML = recentOrders.map(order => `
        <tr>
            <td>${order.id}</td>
            <td>${order.userName}</td>
            <td>${Utils.formatPrice(order.total)}</td>
            <td><span class="status-badge status-${getStatusClass(order.status)}">${APP_CONFIG.orderStatuses[order.status]}</span></td>
            <td>${Utils.formatDate(order.date)}</td>
            <td>
                <button class="action-btn view" onclick="viewOrderDetails('${order.id}')">
                    <i class="fas fa-eye"></i>
                </button>
                <button class="action-btn edit" onclick="updateOrderStatus('${order.id}')">
                    <i class="fas fa-edit"></i>
                </button>
            </td>
        </tr>
    `).join('');
}

function getStatusClass(status) {
    switch(status) {
        case 'DELIVERED': return 'delivered';
        case 'PENDING': case 'ACCEPTED': return 'pending';
        case 'PREPARING': case 'READY': return 'preparing';
        case 'DELIVERING': return 'enroute';
        case 'CANCELLED': return 'cancelled';
        default: return 'pending';
    }
}

function viewOrderDetails(orderId) {
    openOrderTracking(orderId);
}

function updateOrderStatus(orderId) {
    const orders = Storage.get(APP_CONFIG.storageKeys.ORDERS, []);
    const order = orders.find(o => o.id === orderId);
    
    if (!order) {
        showToast('error', 'Erreur', 'Commande introuvable');
        return;
    }
    
    const statusOptions = Object.keys(APP_CONFIG.orderStatuses).map(key => 
        `<option value="${key}" ${order.status === key ? 'selected' : ''}>${APP_CONFIG.orderStatuses[key]}</option>`
    ).join('');
    
    const modal = document.createElement('div');
    modal.className = 'modal-overlay show';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Mettre à jour le statut</h2>
                <button class="close-modal" onclick="this.closest('.modal-overlay').remove()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Commande: ${order.id}</label>
                    <input type="text" value="${order.userName}" disabled>
                </div>
                <div class="form-group">
                    <label>Nouveau statut</label>
                    <select id="newStatus">
                        ${statusOptions}
                    </select>
                </div>
                <button class="form-btn" onclick="confirmStatusUpdate('${orderId}', this)">
                    <i class="fas fa-check"></i> Mettre à jour
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
}

function confirmStatusUpdate(orderId, button) {
    const newStatus = document.getElementById('newStatus').value;
    const orders = Storage.get(APP_CONFIG.storageKeys.ORDERS, []);
    const orderIndex = orders.findIndex(o => o.id === orderId);
    
    if (orderIndex !== -1) {
        orders[orderIndex].status = newStatus;
        orders[orderIndex].statusHistory = orders[orderIndex].statusHistory || [];
        orders[orderIndex].statusHistory.push({
            status: newStatus,
            timestamp: new Date().toISOString(),
            message: APP_CONFIG.orderStatuses[newStatus]
        });
        
        Storage.set(APP_CONFIG.storageKeys.ORDERS, orders);
        
        button.closest('.modal-overlay').remove();
        loadAdminData();
        showToast('success', 'Succès', 'Statut de commande mis à jour');
    }
}