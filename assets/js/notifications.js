/* ===================================
   Restaurant M&S - Notifications System
   =================================== */

let notificationIndex = 0;
let notificationInterval = null;

// Démarrer les notifications automatiques
function startAutoNotifications() {
    // Première notification après 5 secondes
    setTimeout(showRandomNotification, 5000);

    // Notifications récurrentes toutes les 60 secondes
    notificationInterval = setInterval(showRandomNotification, 60000);
}

// Arrêter les notifications automatiques
function stopAutoNotifications() {
    if (notificationInterval) {
        clearInterval(notificationInterval);
        notificationInterval = null;
    }
}

// Afficher une notification aléatoire
function showRandomNotification() {
    const notifications = [
        {
            type: 'purchase',
            icon: 'shopping-cart',
            title: 'Nouvelle Commande',
            getMessage: () => {
                const name = tunisianNames[Math.floor(Math.random() * tunisianNames.length)];
                const city = Object.keys(tunisCities)[Math.floor(Math.random() * Object.keys(tunisCities).length)];
                const amount = (Math.floor(Math.random() * 100) + 50).toFixed(2);
                return `${name} de ${city} vient de commander pour ${amount} DT`;
            }
        },
        {
            type: 'drink',
            icon: 'wine-glass-alt',
            title: 'Boisson Gratuite',
            getMessage: () => {
                const name = tunisianNames[Math.floor(Math.random() * tunisianNames.length)];
                const city = Object.keys(tunisCities)[Math.floor(Math.random() * Object.keys(tunisCities).length)];
                return `${name} de ${city} a gagné une boisson gratuite !`;
            }
        },
        {
            type: 'discount',
            icon: 'tag',
            title: 'Promotion Active',
            getMessage: () => {
                const discount = [10, 15, 20][Math.floor(Math.random() * 3)];
                return `Profitez de ${discount}% de réduction sur votre prochaine commande !`;
            }
        },
        {
            type: 'delivery',
            icon: 'truck',
            title: 'Livraison Rapide',
            getMessage: () => {
                const time = [25, 30, 35][Math.floor(Math.random() * 3)];
                return `Commande livrée en seulement ${time} minutes ! 🚀`;
            }
        }
    ];

    const notif = notifications[notificationIndex % notifications.length];
    showNotification(notif.title, notif.getMessage(), 'info');
    notificationIndex++;
}

// Notification d'ajout au panier
function showCartNotification(productName) {
    showNotification('Ajouté au panier', productName, 'success');
}

// Notification de commande réussie
function showOrderNotification(orderId, total) {
    showNotification(
        'Commande confirmée !',
        `Commande ${orderId} - ${total.toFixed(2)} DT`,
        'success'
    );
}

// Notification de stock faible
function showStockNotification() {
    const lowStockCount = Math.floor(Math.random() * 5) + 2;
    const products = ['Pizza Margherita', 'Spaghetti Bolognaise', 'Tiramisu', 'Glaces'];
    const product = products[Math.floor(Math.random() * products.length)];

    showNotification(
        'Stock Limité',
        `Plus que ${lowStockCount} ${product} disponibles !`,
        'warning'
    );
}

// Exporter les fonctions
window.startAutoNotifications = startAutoNotifications;
window.stopAutoNotifications = stopAutoNotifications;
window.showRandomNotification = showRandomNotification;
window.showCartNotification = showCartNotification;
window.showOrderNotification = showOrderNotification;
window.showStockNotification = showStockNotification;