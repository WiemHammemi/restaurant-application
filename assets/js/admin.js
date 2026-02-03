/* ===================================
   Restaurant M&S - Admin Panel
   =================================== */

const AdminManager = {
    // Ouvrir le panel admin
    openPanel: function () {
        if (!AppState.user || !AppState.user.isAdmin) {
            showNotification('Accès refusé', 'Vous n\'avez pas les permissions administrateur', 'error');
            return;
        }

        let panel = document.getElementById('adminPanel');

        if (!panel) {
            panel = this.createPanel();
            document.body.appendChild(panel);
        }

        this.loadData();

        setTimeout(() => {
            panel.classList.add('active');
        }, 10);
    },

    createPanel: function () {
        const panel = document.createElement('div');
        panel.id = 'adminPanel';
        panel.className = 'admin-panel';
        panel.innerHTML = `
            <div class="admin-container">
                <div class="admin-header">
                    <h1><i class="fas fa-cog"></i> Administration</h1>
                    <button onclick="AdminManager.closePanel()" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Fermer
                    </button>
                </div>
                
                <div class="admin-stats" id="adminStats">
                    <!-- Les stats seront insérées ici -->
                </div>
                
                <div class="admin-content">
                    <h2>Dernières commandes</h2>
                    <div class="admin-table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Client</th>
                                    <th>Montant</th>
                                    <th>Statut</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="ordersTable">
                                <!-- Les commandes seront insérées ici -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        `;

        return panel;
    },

    loadData: function () {
        this.loadStats();
        this.loadOrders();
    },

    loadStats: function () {
        const orders = JSON.parse(localStorage.getItem('ms_orders')) || [];
        const users = JSON.parse(localStorage.getItem('ms_users')) || [];

        const today = new Date().toDateString();
        const todayOrders = orders.filter(order =>
            new Date(order.date).toDateString() === today
        );

        const totalRevenue = orders.reduce((sum, order) => sum + order.total, 0);
        const todayRevenue = todayOrders.reduce((sum, order) => sum + order.total, 0);

        const avgOrder = orders.length > 0 ? totalRevenue / orders.length : 0;

        const statsContainer = document.getElementById('adminStats');
        if (!statsContainer) return;

        statsContainer.innerHTML = `
            <div class="stat-card orders">
                <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                <div>
                    <div class="stat-value">${todayOrders.length}</div>
                    <div class="stat-label">Commandes aujourd'hui</div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i>
                        <span class="stat-trend-value">+12%</span>
                        <span class="stat-trend-label">vs hier</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card revenue">
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                <div>
                    <div class="stat-value">${totalRevenue.toFixed(2)} DT</div>
                    <div class="stat-label">Chiffre d'affaires total</div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i>
                        <span class="stat-trend-value">+${todayRevenue.toFixed(2)} DT</span>
                        <span class="stat-trend-label">aujourd'hui</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card users">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div>
                    <div class="stat-value">${users.length}</div>
                    <div class="stat-label">Utilisateurs inscrits</div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i>
                        <span class="stat-trend-value">+5</span>
                        <span class="stat-trend-label">cette semaine</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card products">
                <div class="stat-icon"><i class="fas fa-utensils"></i></div>
                <div>
                    <div class="stat-value">${avgOrder.toFixed(2)} DT</div>
                    <div class="stat-label">Panier moyen</div>
                    <div class="stat-trend">
                        <span class="stat-trend-label">${orders.length} commandes</span>
                    </div>
                </div>
            </div>
        `;
    },

    loadOrders: function () {
        const orders = JSON.parse(localStorage.getItem('ms_orders')) || [];
        const recentOrders = orders.slice(-10).reverse();

        const ordersTable = document.getElementById('ordersTable');
        if (!ordersTable) return;

        if (recentOrders.length === 0) {
            ordersTable.innerHTML = `
                <tr>
                    <td colspan="6" style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                        <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; display: block; opacity: 0.3;"></i>
                        Aucune commande pour le moment
                    </td>
                </tr>
            `;
            return;
        }

        ordersTable.innerHTML = recentOrders.map(order => `
            <tr>
                <td><strong>${order.id}</strong></td>
                <td>${order.userName}</td>
                <td><strong>${order.total.toFixed(2)} DT</strong></td>
                <td>${this.getStatusBadge(order.status)}</td>
                <td>${new Date(order.date).toLocaleString('fr-FR')}</td>
                <td>
                    <div class="action-buttons">
                        <button class="action-btn view" onclick="AdminManager.viewOrder('${order.id}')" title="Voir">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="action-btn edit" onclick="AdminManager.updateStatus('${order.id}')" title="Modifier">
                            <i class="fas fa-edit"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    },

    getStatusBadge: function (status) {
        const statusMap = {
            'En attente': 'pending',
            'En préparation': 'preparing',
            'Prête': 'ready',
            'En livraison': 'confirmed',
            'Livrée': 'delivered',
            'Annulée': 'cancelled'
        };

        const badgeClass = statusMap[status] || 'pending';
        return `<span class="status-badge status-${badgeClass}">${status}</span>`;
    },

    viewOrder: function (orderId) {
        const orders = JSON.parse(localStorage.getItem('ms_orders')) || [];
        const order = orders.find(o => o.id === orderId);

        if (!order) {
            showNotification('Erreur', 'Commande introuvable', 'error');
            return;
        }

        TrackingManager.openModal(orderId);
    },

    updateStatus: function (orderId) {
        const orders = JSON.parse(localStorage.getItem('ms_orders')) || [];
        const orderIndex = orders.findIndex(o => o.id === orderId);

        if (orderIndex === -1) {
            showNotification('Erreur', 'Commande introuvable', 'error');
            return;
        }

        const statuses = ['En attente', 'En préparation', 'Prête', 'En livraison', 'Livrée'];
        const currentStatus = orders[orderIndex].status;
        const currentIndex = statuses.indexOf(currentStatus);

        if (currentIndex < statuses.length - 1) {
            orders[orderIndex].status = statuses[currentIndex + 1];
            localStorage.setItem('ms_orders', JSON.stringify(orders));
            this.loadOrders();
            showNotification('Statut mis à jour', `Commande ${orderId} → ${orders[orderIndex].status}`, 'success');
        } else {
            showNotification('Info', 'Cette commande est déjà livrée', 'info');
        }
    },

    closePanel: function () {
        const panel = document.getElementById('adminPanel');
        if (panel) {
            panel.classList.remove('active');
            setTimeout(() => panel.remove(), 300);
        }
    }
};

// Exporter
window.AdminManager = AdminManager;
window.openAdminPanel = () => AdminManager.openPanel();

// Styles CSS
const style = document.createElement('style');
style.textContent = `
    .admin-panel {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: var(--bg-primary);
        z-index: 9999;
        overflow-y: auto;
        opacity: 0;
        transform: translateY(20px);
        transition: all var(--transition-normal);
    }
    
    .admin-panel.active {
        opacity: 1;
        transform: translateY(0);
    }
    
    .admin-container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 2rem;
    }
    
    .admin-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid var(--bg-secondary);
    }
    
    .admin-header h1 {
        margin: 0;
        color: var(--text-primary);
    }
    
    .admin-content {
        margin-top: 2rem;
    }
    
    .admin-content h2 {
        margin-bottom: 1.5rem;
        color: var(--text-primary);
    }
`;
document.head.appendChild(style);