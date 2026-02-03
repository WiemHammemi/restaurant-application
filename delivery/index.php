<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

requireDelivery();

$pageTitle = "Espace Livreur - " . SITE_NAME;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/style.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/admin.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/delivery.css">
    
    <script src="https://maps.googleapis.com/maps/api/js?key=<?php echo GOOGLE_MAPS_API_KEY; ?>&libraries=places"></script>
</head>
<body>

<div class="admin-layout">
    <!-- Sidebar -->
    <aside class="admin-sidebar">
        <div class="sidebar-header">
            <i class="fas fa-truck"></i>
            <h2>Espace Livreur</h2>
        </div>
        
        <nav class="sidebar-nav">
            <a href="#" class="nav-item active" data-section="available">
                <i class="fas fa-list"></i>
                Disponibles
                <span class="badge" id="availableCount">0</span>
            </a>
            <a href="#" class="nav-item" data-section="my-deliveries">
                <i class="fas fa-box"></i>
                Mes livraisons
                <span class="badge" id="myCount">0</span>
            </a>
            <a href="#" class="nav-item" data-section="history">
                <i class="fas fa-history"></i> Historique
            </a>
            <a href="../index.php" class="nav-item">
                <i class="fas fa-arrow-left"></i> Retour au site
            </a>
        </nav>
        
        <div class="sidebar-stats">
            <h3>Statistiques</h3>
            <div class="stat-item">
                <span>Aujourd'hui</span>
                <strong id="todayDeliveries">0</strong>
            </div>
            <div class="stat-item">
                <span>Cette semaine</span>
                <strong id="weekDeliveries">0</strong>
            </div>
            <div class="stat-item">
                <span>Ce mois</span>
                <strong id="monthDeliveries">0</strong>
            </div>
        </div>
    </aside>
    
    <!-- Contenu principal -->
    <main class="admin-content">
        <div class="content-header">
            <h1 id="pageTitle">Commandes disponibles</h1>
            <div class="header-actions">
                <span class="user-info">
                    <i class="fas fa-user"></i>
                    <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </span>
                <button class="btn btn-sm btn-outline" onclick="location.reload()">
                    <i class="fas fa-sync-alt"></i> Actualiser
                </button>
            </div>
        </div>
        
        <!-- Commandes disponibles -->
        <div id="availableSection" class="content-section active">
            <div id="availableOrdersContainer" class="orders-container"></div>
        </div>
        
        <!-- Mes livraisons -->
        <div id="my-deliveriesSection" class="content-section">
            <div id="myDeliveriesContainer" class="orders-container"></div>
        </div>
        
        <!-- Historique -->
        <div id="historySection" class="content-section">
            <div class="filters-bar">
                <select id="historyFilter" onchange="loadHistory()">
                    <option value="today">Aujourd'hui</option>
                    <option value="week">Cette semaine</option>
                    <option value="month">Ce mois</option>
                    <option value="all">Tout</option>
                </select>
            </div>
            <div id="historyContainer" class="orders-container"></div>
        </div>
    </main>
</div>

<!-- Modal Détails Commande -->
<div id="orderModal" class="modal">
    <div class="modal-content modal-large">
        <span class="close" onclick="closeOrderModal()">&times;</span>
        <div id="orderDetails"></div>
    </div>
</div>

<!-- Modal Carte -->
<div id="mapModal" class="modal">
    <div class="modal-content modal-large">
        <span class="close" onclick="closeMapModal()">&times;</span>
        <div id="map" style="height: 500px;"></div>
    </div>
</div>

<!-- Scripts -->
<script src="<?php echo ASSETS_URL; ?>/js/config.js"></script>
<script src="<?php echo ASSETS_URL; ?>/js/api.js"></script>
<script src="<?php echo ASSETS_URL; ?>/js/delivery.js"></script>

<script>
let orders = [];
let myOrders = [];
let currentSection = 'available';
let map = null;
let currentUserId = <?php echo $_SESSION['user_id']; ?>;

// Charger les données au démarrage
document.addEventListener('DOMContentLoaded', function() {
    loadOrders();
    
    // Actualiser toutes les 15 secondes
    setInterval(loadOrders, 15000);
    
    // Navigation
    document.querySelectorAll('.nav-item[data-section]').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            showSection(this.dataset.section);
        });
    });
});

// Charger les commandes
async function loadOrders() {
    try {
        const response = await API.orders.getAll('', 100);
        orders = response.data.orders;
        
        // Séparer mes livraisons des disponibles
        myOrders = orders.filter(o => 
            o.delivery_person_id == currentUserId && 
            ['picked_up', 'on_route'].includes(o.status)
        );
        
        const available = orders.filter(o => 
            o.status === 'ready' && !o.delivery_person_id
        );
        
        updateBadges(available.length, myOrders.length);
        updateStats();
        
        // Mettre à jour la section active
        if (currentSection === 'available') {
            displayAvailableOrders(available);
        } else if (currentSection === 'my-deliveries') {
            displayMyDeliveries();
        } else if (currentSection === 'history') {
            loadHistory();
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

// Mettre à jour les badges
function updateBadges(availableCount, myCount) {
    document.getElementById('availableCount').textContent = availableCount;
    document.getElementById('myCount').textContent = myCount;
}

// Mettre à jour les statistiques
function updateStats() {
    const delivered = orders.filter(o => 
        o.delivery_person_id == currentUserId && 
        o.status === 'delivered'
    );
    
    const today = new Date().toDateString();
    const todayCount = delivered.filter(o => 
        new Date(o.delivered_at).toDateString() === today
    ).length;
    
    document.getElementById('todayDeliveries').textContent = todayCount;
    
    // Stats semaine et mois à implémenter selon vos besoins
    document.getElementById('weekDeliveries').textContent = delivered.length;
    document.getElementById('monthDeliveries').textContent = delivered.length;
}

// Afficher une section
function showSection(section) {
    currentSection = section;
    
    // Mettre à jour la navigation
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
    });
    document.querySelector(`[data-section="${section}"]`)?.classList.add('active');
    
    // Mettre à jour le contenu
    document.querySelectorAll('.content-section').forEach(sec => {
        sec.classList.remove('active');
    });
    document.getElementById(`${section}Section`)?.classList.add('active');
    
    // Charger les données
    if (section === 'available') {
        const available = orders.filter(o => o.status === 'ready' && !o.delivery_person_id);
        displayAvailableOrders(available);
        document.getElementById('pageTitle').textContent = 'Commandes disponibles';
    } else if (section === 'my-deliveries') {
        displayMyDeliveries();
        document.getElementById('pageTitle').textContent = 'Mes livraisons';
    } else if (section === 'history') {
        loadHistory();
        document.getElementById('pageTitle').textContent = 'Historique';
    }
}

// Afficher les commandes disponibles
function displayAvailableOrders(availableOrders) {
    const container = document.getElementById('availableOrdersContainer');
    
    if (availableOrders.length === 0) {
        container.innerHTML = '<div class="empty-state"><i class="fas fa-box-open"></i><p>Aucune commande disponible</p></div>';
        return;
    }
    
    container.innerHTML = availableOrders.map(order => createDeliveryCard(order, 'available')).join('');
}

// Afficher mes livraisons
function displayMyDeliveries() {
    const container = document.getElementById('myDeliveriesContainer');
    
    if (myOrders.length === 0) {
        container.innerHTML = '<div class="empty-state"><i class="fas fa-truck"></i><p>Aucune livraison en cours</p></div>';
        return;
    }
    
    container.innerHTML = myOrders.map(order => createDeliveryCard(order, 'mine')).join('');
}

// Créer une carte de livraison
function createDeliveryCard(order, type) {
    const items = JSON.parse(order.items);
    
    return `
        <div class="delivery-card" data-order-id="${order.id}">
            <div class="delivery-header">
                <div>
                    <strong>${order.order_number}</strong>
                    <span class="delivery-time">${formatDate(order.created_at)}</span>
                </div>
                <span class="order-status status-${order.status}">${getStatusLabel(order.status)}</span>
            </div>
            
            <div class="delivery-info">
                <div class="delivery-address">
                    <i class="fas fa-map-marker-alt"></i>
                    <div>
                        <strong>${order.delivery_name}</strong>
                        <p>${order.delivery_address}</p>
                        <p><i class="fas fa-phone"></i> ${order.delivery_phone}</p>
                    </div>
                </div>
                
                <div class="delivery-items">
                    <strong>${items.length} article(s)</strong>
                    <span class="delivery-total">${formatPrice(order.total_amount)}</span>
                </div>
            </div>
            
            <div class="delivery-actions">
                <button class="btn btn-sm btn-outline" onclick="viewOrderDetails(${order.id})">
                    <i class="fas fa-eye"></i> Détails
                </button>
                
                <button class="btn btn-sm btn-outline" onclick="showOnMap(${order.id})">
                    <i class="fas fa-map"></i> Carte
                </button>
                
                ${type === 'available' ? `
                    <button class="btn btn-sm btn-success" onclick="pickUpOrder(${order.id})">
                        <i class="fas fa-hand-holding"></i> Prendre
                    </button>
                ` : ''}
                
                ${type === 'mine' && order.status === 'picked_up' ? `
                    <button class="btn btn-sm btn-primary" onclick="startDelivery(${order.id})">
                        <i class="fas fa-truck"></i> En route
                    </button>
                ` : ''}
                
                ${type === 'mine' && order.status === 'on_route' ? `
                    <button class="btn btn-sm btn-success" onclick="completeDelivery(${order.id})">
                        <i class="fas fa-check"></i> Livré
                    </button>
                ` : ''}
            </div>
        </div>
    `;
}

// Prendre une commande
async function pickUpOrder(orderId) {
    if (!confirm('Voulez-vous prendre cette commande?')) {
        return;
    }
    
    try {
        await API.orders.updateStatus(orderId, 'picked_up');
        showNotification('Commande prise en charge!', 'success');
        await loadOrders();
        showSection('my-deliveries');
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur', 'error');
    }
}

// Commencer la livraison
async function startDelivery(orderId) {
    try {
        await API.orders.updateStatus(orderId, 'on_route');
        showNotification('Livraison commencée!', 'success');
        await loadOrders();
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur', 'error');
    }
}

// Terminer la livraison
async function completeDelivery(orderId) {
    if (!confirm('Confirmer la livraison?')) {
        return;
    }
    
    try {
        await API.orders.updateStatus(orderId, 'delivered');
        showNotification('Livraison terminée!', 'success');
        await loadOrders();
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur', 'error');
    }
}

// Afficher sur la carte
function showOnMap(orderId) {
    const order = orders.find(o => o.id === orderId);
    if (!order) return;
    
    document.getElementById('mapModal').style.display = 'block';
    
    // Initialiser la carte
    setTimeout(() => {
        if (!map) {
            map = new google.maps.Map(document.getElementById('map'), {
                zoom: 15,
                center: { lat: 36.8065, lng: 10.1815 } // Tunis par défaut
            });
        }
        
        // Géocoder l'adresse
        const geocoder = new google.maps.Geocoder();
        geocoder.geocode({ address: order.delivery_address }, (results, status) => {
            if (status === 'OK') {
                map.setCenter(results[0].geometry.location);
                new google.maps.Marker({
                    map: map,
                    position: results[0].geometry.location,
                    title: order.delivery_name
                });
            }
        });
    }, 300);
}

// Fermer les modals
function closeOrderModal() {
    document.getElementById('orderModal').style.display = 'none';
}

function closeMapModal() {
    document.getElementById('mapModal').style.display = 'none';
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

function showNotification(message, type = 'info') {
    alert(message);
}
</script>

</body>
</html>