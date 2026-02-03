<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$pageTitle = "Mes Commandes - " . SITE_NAME;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/style.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/header.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/orders.css">
</head>
<body>

<!-- Header -->
<?php include __DIR__ . '/includes/header.php'; ?>

<section class="orders-section">
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-receipt"></i> Mes Commandes</h1>
            <p>Suivez l'état de vos commandes en temps réel</p>
        </div>
        
        <!-- Filtres -->
        <div class="orders-filters">
            <button class="filter-btn active" data-status="all" onclick="filterOrders('all')">
                <i class="fas fa-list"></i> Toutes
            </button>
            <button class="filter-btn" data-status="pending" onclick="filterOrders('pending')">
                <i class="fas fa-clock"></i> En attente
            </button>
            <button class="filter-btn" data-status="preparing" onclick="filterOrders('preparing')">
                <i class="fas fa-fire"></i> En préparation
            </button>
            <button class="filter-btn" data-status="on_route" onclick="filterOrders('on_route')">
                <i class="fas fa-truck"></i> En livraison
            </button>
            <button class="filter-btn" data-status="delivered" onclick="filterOrders('delivered')">
                <i class="fas fa-check-circle"></i> Livrées
            </button>
        </div>
        
        <!-- Liste des commandes -->
        <!-- <div id="ordersContainer" class="orders-container">
            <div class="loading-spinner">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Chargement de vos commandes...</p>
            </div>
        </div> -->
        
        <!-- Message si aucune commande -->
        <div id="noOrders" class="no-orders" style="display: none;">
            <i class="fas fa-shopping-bag"></i>
            <h3>Aucune commande</h3>
            <p>Vous n'avez pas encore passé de commande</p>
            <a href="menu.php" class="btn btn-primary">
                <i class="fas fa-utensils"></i> Commander maintenant
            </a>
        </div>
    </div>
</section>

<!-- Modal Détails Commande -->
<div id="orderModal" class="modal">
    <div class="modal-content modal-large">
        <span class="close" onclick="closeOrderModal()">&times;</span>
        <div id="orderDetails" class="order-details-modal">
            <!-- Contenu chargé dynamiquement -->
        </div>
    </div>
</div>

<!-- Modal Tracking -->
<div id="trackingModal" class="modal">
    <div class="modal-content modal-large">
        <span class="close" onclick="closeTrackingModal()">&times;</span>
        <div id="trackingDetails" class="tracking-details-modal">
            <!-- Contenu chargé dynamiquement -->
        </div>
    </div>
</div>

<!-- Footer -->
<?php include __DIR__ . '/includes/footer.php'; ?>

<!-- Scripts -->
<script src="<?php echo ASSETS_URL; ?>/js/config.js"></script>
<script src="<?php echo ASSETS_URL; ?>/js/api.js"></script>
<script src="<?php echo ASSETS_URL; ?>/js/auth.js"></script>
<script src="<?php echo ASSETS_URL; ?>/js/orders-customer.js"></script>

<script>
let allOrders = [];
let currentFilter = 'all';

// Charger les commandes au démarrage
document.addEventListener('DOMContentLoaded', async function() {
    await checkAuthStatus();
    await loadOrders();
    
    // Actualiser toutes les 30 secondes
    setInterval(loadOrders, 30000);
});

// Charger les commandes
async function loadOrders() {
    const container = document.getElementById('ordersContainer');
    const noOrders = document.getElementById('noOrders');
    
    try {
        const response = await API.orders.getMyOrders(50);
        allOrders = response.data.orders;
        
        if (allOrders.length === 0) {
            container.style.display = 'none';
            noOrders.style.display = 'block';
            return;
        }
        
        container.style.display = 'block';
        noOrders.style.display = 'none';
        displayOrders(allOrders);
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur lors du chargement des commandes', 'error');
    }
}

// Afficher les commandes
function displayOrders(orders) {
    const container = document.getElementById('ordersContainer');
    
    // Filtrer si nécessaire
    let filteredOrders = orders;
    if (currentFilter !== 'all') {
        filteredOrders = orders.filter(order => order.status === currentFilter);
    }
    
    if (filteredOrders.length === 0) {
        container.innerHTML = `
            <div class="no-results">
                <i class="fas fa-info-circle"></i>
                <p>Aucune commande dans cette catégorie</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = filteredOrders.map(order => `
        <div class="order-card" data-order-id="${order.id}">
            <div class="order-header">
                <div class="order-number">
                    <strong>${order.order_number}</strong>
                    <span class="order-date">${formatDate(order.created_at)}</span>
                </div>
                <span class="order-status status-${order.status}">${getStatusLabel(order.status)}</span>
            </div>
            
            <div class="order-body">
                <div class="order-items">
                    <p><strong>${order.items_count}</strong> article(s)</p>
                    <p class="order-address">
                        <i class="fas fa-map-marker-alt"></i>
                        ${order.delivery_address}
                    </p>
                </div>
                
                <div class="order-total">
                    <strong>${formatPrice(order.total_amount)}</strong>
                </div>
            </div>
            
            <div class="order-footer">
                <button class="btn btn-sm btn-outline" onclick="showOrderDetails(${order.id})">
                    <i class="fas fa-eye"></i> Détails
                </button>
                <button class="btn btn-sm btn-primary" onclick="showTracking(${order.id})">
                    <i class="fas fa-route"></i> Suivre
                </button>
                ${order.status === 'preparing' && !order.live_show_requested ? `
                    <button class="btn btn-sm btn-success" onclick="requestLiveShow(${order.id})">
                        <i class="fas fa-video"></i> Live Show
                    </button>
                ` : ''}
                ${order.live_show_approved && order.live_show_url ? `
                    <a href="${order.live_show_url}" target="_blank" class="btn btn-sm btn-success">
                        <i class="fas fa-play"></i> Voir Live
                    </a>
                ` : ''}
            </div>
        </div>
    `).join('');
}

// Filtrer les commandes
function filterOrders(status) {
    currentFilter = status;
    
    // Mettre à jour l'interface
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    document.querySelector(`[data-status="${status}"]`).classList.add('active');
    
    displayOrders(allOrders);
}

// Afficher les détails d'une commande
async function showOrderDetails(orderId) {
    try {
        const response = await API.orders.getById(orderId);
        const order = response.data.order;
        const items = JSON.parse(order.items);
        
        document.getElementById('orderDetails').innerHTML = `
            <div class="order-detail-header">
                <h2>Commande ${order.order_number}</h2>
                <span class="order-status status-${order.status}">${getStatusLabel(order.status)}</span>
            </div>
            
            <div class="order-detail-info">
                <div class="info-section">
                    <h3><i class="fas fa-calendar"></i> Date</h3>
                    <p>${formatDate(order.created_at)}</p>
                </div>
                
                <div class="info-section">
                    <h3><i class="fas fa-map-marker-alt"></i> Adresse de livraison</h3>
                    <p><strong>${order.delivery_name}</strong></p>
                    <p>${order.delivery_address}</p>
                    <p>${order.delivery_phone}</p>
                </div>
                
                <div class="info-section">
                    <h3><i class="fas fa-credit-card"></i> Paiement</h3>
                    <p>${order.payment_method}</p>
                </div>
            </div>
            
            <div class="order-detail-items">
                <h3>Articles commandés</h3>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Prix unitaire</th>
                            <th>Quantité</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${items.map(item => `
                            <tr>
                                <td>${item.name}</td>
                                <td>${formatPrice(item.price)}</td>
                                <td>${item.quantity}</td>
                                <td>${formatPrice(item.price * item.quantity)}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
            
            <div class="order-detail-summary">
                <div class="summary-row">
                    <span>Sous-total</span>
                    <span>${formatPrice(order.subtotal)}</span>
                </div>
                <div class="summary-row">
                    <span>Frais de livraison</span>
                    <span>${formatPrice(order.shipping_cost)}</span>
                </div>
                ${order.discount > 0 ? `
                    <div class="summary-row discount">
                        <span>Réduction</span>
                        <span>-${formatPrice(order.discount)}</span>
                    </div>
                ` : ''}
                <div class="summary-row total">
                    <span><strong>Total</strong></span>
                    <span><strong>${formatPrice(order.total_amount)}</strong></span>
                </div>
            </div>
        `;
        
        document.getElementById('orderModal').style.display = 'block';
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur lors du chargement des détails', 'error');
    }
}

// Afficher le suivi
async function showTracking(orderId) {
    try {
        const response = await API.orders.getTracking(orderId);
        const order = response.data.order;
        const tracking = response.data.tracking;
        
        document.getElementById('trackingDetails').innerHTML = `
            <div class="tracking-header">
                <h2>Suivi de commande ${order.order_number}</h2>
                <span class="order-status status-${order.status}">${getStatusLabel(order.status)}</span>
            </div>
            
            <div class="tracking-timeline">
                ${tracking.map(event => `
                    <div class="tracking-event">
                        <div class="event-icon">
                            <i class="fas ${getStatusIcon(event.status)}"></i>
                        </div>
                        <div class="event-content">
                            <h4>${getStatusLabel(event.status)}</h4>
                            <p class="event-time">${formatDate(event.created_at)}</p>
                            ${event.notes ? `<p class="event-notes">${event.notes}</p>` : ''}
                            ${event.user_name ? `<p class="event-user">Par: ${event.user_name}</p>` : ''}
                        </div>
                    </div>
                `).join('')}
            </div>
            
            ${order.estimated_delivery_time ? `
                <div class="estimated-time">
                    <i class="fas fa-clock"></i>
                    <strong>Livraison estimée:</strong>
                    ${formatDate(order.estimated_delivery_time)}
                </div>
            ` : ''}
        `;
        
        document.getElementById('trackingModal').style.display = 'block';
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur lors du chargement du suivi', 'error');
    }
}

// Demander un live show
async function requestLiveShow(orderId) {
    if (!confirm('Voulez-vous demander à voir la préparation de votre commande en direct?')) {
        return;
    }
    
    try {
        await API.orders.requestLive(orderId);
        showNotification('Demande envoyée au chef!', 'success');
        await loadOrders();
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur lors de la demande', 'error');
    }
}

// Fermer les modals
function closeOrderModal() {
    document.getElementById('orderModal').style.display = 'none';
}

function closeTrackingModal() {
    document.getElementById('trackingModal').style.display = 'none';
}

// Utilitaires
function formatPrice(price) {
    return new Intl.NumberFormat('fr-TN', {
        style: 'decimal',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(price) + ' DT';
}

function formatDate(dateStr) {
    const date = new Date(dateStr);
    return date.toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function getStatusLabel(status) {
    const labels = {
        'pending': 'En attente',
        'accepted': 'Acceptée',
        'preparing': 'En préparation',
        'ready': 'Prête',
        'picked_up': 'Récupérée',
        'on_route': 'En route',
        'delivered': 'Livrée',
        'cancelled': 'Annulée'
    };
    return labels[status] || status;
}

function getStatusIcon(status) {
    const icons = {
        'pending': 'fa-clock',
        'accepted': 'fa-check',
        'preparing': 'fa-fire',
        'ready': 'fa-check-circle',
        'picked_up': 'fa-box',
        'on_route': 'fa-truck',
        'delivered': 'fa-check-double',
        'cancelled': 'fa-times-circle'
    };
    return icons[status] || 'fa-info-circle';
}
</script>

</body>
</html>