<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

requireChef();

$pageTitle = "Espace Chef - " . SITE_NAME;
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
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/chef.css">
</head>
<body>

<div class="admin-layout">
    <!-- Sidebar -->
    <aside class="admin-sidebar">
        <div class="sidebar-header">
            <i class="fas fa-hat-chef"></i>
            <h2>Espace Chef</h2>
        </div>
        
        <nav class="sidebar-nav">
            <a href="#" class="nav-item active" data-section="dashboard">
                <i class="fas fa-home"></i> Tableau de bord
            </a>
            <a href="#" class="nav-item" data-section="pending">
                <i class="fas fa-clock"></i> 
                Commandes en attente
                <span class="badge" id="pendingCount">0</span>
            </a>
            <a href="#" class="nav-item" data-section="preparing">
                <i class="fas fa-fire"></i>
                En préparation
                <span class="badge" id="preparingCount">0</span>
            </a>
            <a href="#" class="nav-item" data-section="ready">
                <i class="fas fa-check-circle"></i>
                Prêtes
                <span class="badge" id="readyCount">0</span>
            </a>
            <a href="#" class="nav-item" data-section="history">
                <i class="fas fa-history"></i> Historique
            </a>
            <a href="../index.php" class="nav-item">
                <i class="fas fa-arrow-left"></i> Retour au site
            </a>
        </nav>
    </aside>
    
    <!-- Contenu principal -->
    <main class="admin-content">
        <div class="content-header">
            <h1 id="pageTitle">Tableau de bord</h1>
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
        
        <!-- Dashboard -->
        <div id="dashboardSection" class="content-section active">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="statPending">0</h3>
                        <p>En attente</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon preparing">
                        <i class="fas fa-fire"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="statPreparing">0</h3>
                        <p>En préparation</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon ready">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="statReady">0</h3>
                        <p>Prêtes</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <div class="stat-info">
                        <h3 id="statToday">0</h3>
                        <p>Aujourd'hui</p>
                    </div>
                </div>
            </div>
            
            <div class="recent-orders">
                <h2>Commandes récentes</h2>
                <div id="recentOrdersContainer"></div>
            </div>
        </div>
        
        <!-- Commandes en attente -->
        <div id="pendingSection" class="content-section">
            <div id="pendingOrdersContainer" class="orders-container"></div>
        </div>
        
        <!-- En préparation -->
        <div id="preparingSection" class="content-section">
            <div id="preparingOrdersContainer" class="orders-container"></div>
        </div>
        
        <!-- Prêtes -->
        <div id="readySection" class="content-section">
            <div id="readyOrdersContainer" class="orders-container"></div>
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

<!-- Modal Live Show -->
<div id="liveShowModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeLiveShowModal()">&times;</span>
        <h2>Approuver le Live Show</h2>
        <form id="liveShowForm">
            <input type="hidden" id="liveOrderId">
            <div class="form-group">
                <label>URL du Live Stream</label>
                <input type="url" id="liveUrl" class="form-control" 
                       placeholder="https://youtube.com/live/..." required>
                <small>Entrez l'URL de votre stream (YouTube, Facebook Live, etc.)</small>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="rejectLiveShow()">
                    Refuser
                </button>
                <button type="submit" class="btn btn-success">
                    Approuver
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Scripts -->
<script src="<?php echo ASSETS_URL; ?>/js/config.js"></script>
<script src="<?php echo ASSETS_URL; ?>/js/api.js"></script>
<script src="<?php echo ASSETS_URL; ?>/js/chef.js"></script>

<script>
let orders = [];
let currentSection = 'dashboard';

// Charger les données au démarrage
document.addEventListener('DOMContentLoaded', function() {
    loadOrders();
    
    // Actualiser toutes les 10 secondes
    setInterval(loadOrders, 10000);
    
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
        
        updateStats();
        updateBadges();
        
        // Mettre à jour la section active
        if (currentSection === 'dashboard') {
            displayRecentOrders();
        } else if (currentSection === 'pending') {
            displayPendingOrders();
        } else if (currentSection === 'preparing') {
            displayPreparingOrders();
        } else if (currentSection === 'ready') {
            displayReadyOrders();
        } else if (currentSection === 'history') {
            loadHistory();
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

// Mettre à jour les statistiques
function updateStats() {
    const pending = orders.filter(o => o.status === 'pending' || o.status === 'accepted').length;
    const preparing = orders.filter(o => o.status === 'preparing').length;
    const ready = orders.filter(o => o.status === 'ready').length;
    
    const today = new Date().toDateString();
    const todayOrders = orders.filter(o => new Date(o.created_at).toDateString() === today).length;
    
    document.getElementById('statPending').textContent = pending;
    document.getElementById('statPreparing').textContent = preparing;
    document.getElementById('statReady').textContent = ready;
    document.getElementById('statToday').textContent = todayOrders;
}

// Mettre à jour les badges
function updateBadges() {
    const pending = orders.filter(o => o.status === 'pending' || o.status === 'accepted').length;
    const preparing = orders.filter(o => o.status === 'preparing').length;
    const ready = orders.filter(o => o.status === 'ready').length;
    
    document.getElementById('pendingCount').textContent = pending;
    document.getElementById('preparingCount').textContent = preparing;
    document.getElementById('readyCount').textContent = ready;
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
    if (section === 'pending') {
        displayPendingOrders();
        document.getElementById('pageTitle').textContent = 'Commandes en attente';
    } else if (section === 'preparing') {
        displayPreparingOrders();
        document.getElementById('pageTitle').textContent = 'Commandes en préparation';
    } else if (section === 'ready') {
        displayReadyOrders();
        document.getElementById('pageTitle').textContent = 'Commandes prêtes';
    } else if (section === 'history') {
        loadHistory();
        document.getElementById('pageTitle').textContent = 'Historique';
    } else {
        document.getElementById('pageTitle').textContent = 'Tableau de bord';
    }
}

// Afficher les commandes récentes
function displayRecentOrders() {
    const recent = orders.slice(0, 5);
    const container = document.getElementById('recentOrdersContainer');
    
    if (recent.length === 0) {
        container.innerHTML = '<p class="text-muted">Aucune commande récente</p>';
        return;
    }
    
    container.innerHTML = recent.map(order => createOrderCard(order, true)).join('');
}

// Afficher les commandes en attente
function displayPendingOrders() {
    const pending = orders.filter(o => o.status === 'pending' || o.status === 'accepted');
    const container = document.getElementById('pendingOrdersContainer');
    
    if (pending.length === 0) {
        container.innerHTML = '<div class="empty-state"><i class="fas fa-check-circle"></i><p>Aucune commande en attente</p></div>';
        return;
    }
    
    container.innerHTML = pending.map(order => createOrderCard(order)).join('');
}

// Afficher les commandes en préparation
function displayPreparingOrders() {
    const preparing = orders.filter(o => o.status === 'preparing');
    const container = document.getElementById('preparingOrdersContainer');
    
    if (preparing.length === 0) {
        container.innerHTML = '<div class="empty-state"><i class="fas fa-fire"></i><p>Aucune commande en préparation</p></div>';
        return;
    }
    
    container.innerHTML = preparing.map(order => createOrderCard(order)).join('');
}

// Afficher les commandes prêtes
function displayReadyOrders() {
    const ready = orders.filter(o => o.status === 'ready');
    const container = document.getElementById('readyOrdersContainer');
    
    if (ready.length === 0) {
        container.innerHTML = '<div class="empty-state"><i class="fas fa-check-double"></i><p>Aucune commande prête</p></div>';
        return;
    }
    
    container.innerHTML = ready.map(order => createOrderCard(order)).join('');
}

// Créer une carte de commande
function createOrderCard(order, compact = false) {
    const items = JSON.parse(order.items);
    const elapsed = getElapsedTime(order.created_at);
    
    return `
        <div class="chef-order-card ${order.live_show_requested ? 'live-requested' : ''}" data-order-id="${order.id}">
            <div class="order-card-header">
                <div>
                    <strong>${order.order_number}</strong>
                    <span class="order-time">${elapsed}</span>
                </div>
                <span class="order-status status-${order.status}">${getStatusLabel(order.status)}</span>
            </div>
            
            <div class="order-card-body">
                <div class="order-items-list">
                    ${items.map(item => `
                        <div class="order-item">
                            <span class="item-quantity">${item.quantity}x</span>
                            <span class="item-name">${item.name}</span>
                        </div>
                    `).join('')}
                </div>
                
                ${order.notes ? `
                    <div class="order-notes">
                        <i class="fas fa-sticky-note"></i>
                        ${order.notes}
                    </div>
                ` : ''}
                
                ${order.live_show_requested && !order.live_show_approved ? `
                    <div class="live-show-badge">
                        <i class="fas fa-video"></i>
                        Le client demande un Live Show
                    </div>
                ` : ''}
            </div>
            
            <div class="order-card-actions">
                <button class="btn btn-sm btn-outline" onclick="viewOrderDetails(${order.id})">
                    <i class="fas fa-eye"></i> Détails
                </button>
                
                ${order.status === 'pending' || order.status === 'accepted' ? `
                    <button class="btn btn-sm btn-success" onclick="startPreparing(${order.id})">
                        <i class="fas fa-fire"></i> Commencer
                    </button>
                ` : ''}
                
                ${order.status === 'preparing' ? `
                    <button class="btn btn-sm btn-primary" onclick="markAsReady(${order.id})">
                        <i class="fas fa-check"></i> Prête
                    </button>
                ` : ''}
                
                ${order.live_show_requested && !order.live_show_approved ? `
                    <button class="btn btn-sm btn-warning" onclick="openLiveShowModal(${order.id})">
                        <i class="fas fa-video"></i> Live Show
                    </button>
                ` : ''}
            </div>
        </div>
    `;
}

// Commencer la préparation
async function startPreparing(orderId) {
    try {
        await API.orders.updateStatus(orderId, 'preparing');
        showNotification('Préparation commencée', 'success');
        await loadOrders();
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur', 'error');
    }
}

// Marquer comme prête
async function markAsReady(orderId) {
    try {
        await API.orders.updateStatus(orderId, 'ready');
        showNotification('Commande prête!', 'success');
        await loadOrders();
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur', 'error');
    }
}

// Ouvrir le modal Live Show
function openLiveShowModal(orderId) {
    document.getElementById('liveOrderId').value = orderId;
    document.getElementById('liveUrl').value = '';
    document.getElementById('liveShowModal').style.display = 'block';
}

// Fermer le modal Live Show
function closeLiveShowModal() {
    document.getElementById('liveShowModal').style.display = 'none';
}

// Approuver le Live Show
document.getElementById('liveShowForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const orderId = document.getElementById('liveOrderId').value;
    const liveUrl = document.getElementById('liveUrl').value;
    
    try {
        await API.orders.approveLive(orderId, true, liveUrl);
        showNotification('Live Show approuvé!', 'success');
        closeLiveShowModal();
        await loadOrders();
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur', 'error');
    }
});

// Refuser le Live Show
async function rejectLiveShow() {
    const orderId = document.getElementById('liveOrderId').value;
    
    if (!confirm('Voulez-vous vraiment refuser la demande de Live Show?')) {
        return;
    }
    
    try {
        await API.orders.approveLive(orderId, false);
        showNotification('Demande refusée', 'info');
        closeLiveShowModal();
        await loadOrders();
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur', 'error');
    }
}

// Utilitaires
function getElapsedTime(dateStr) {
    const date = new Date(dateStr);
    const now = new Date();
    const diff = Math.floor((now - date) / 1000 / 60);
    
    if (diff < 1) return 'À l\'instant';
    if (diff === 1) return 'Il y a 1 minute';
    if (diff < 60) return `Il y a ${diff} minutes`;
    
    const hours = Math.floor(diff / 60);
    if (hours === 1) return 'Il y a 1 heure';
    return `Il y a ${hours} heures`;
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
    // Utiliser votre système de notifications
    alert(message);
}
</script>

</body>
</html>