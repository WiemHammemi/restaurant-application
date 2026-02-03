
let currentNotificationIndex = 0;

function initNotifications() {
    // Démarrer les notifications sociales
    setTimeout(showNotification, 5000);
    setInterval(showNotification, APP_CONFIG.notificationInterval);
    
    // Démarrer les alertes de stock
    setTimeout(showStockAlert, 15000);
    setInterval(showStockAlert, APP_CONFIG.stockAlertInterval);
}

function showNotification() {
    const notif = notificationMessages[currentNotificationIndex % notificationMessages.length];
    const name = tunisianNames[Math.floor(Math.random() * tunisianNames.length)];
    const city = Object.keys(tunisCities)[Math.floor(Math.random() * Object.keys(tunisCities).length)];
    const amount = Math.floor(Math.random() * 100) + 50;
    
    const msg = notif.messages[Math.floor(Math.random() * notif.messages.length)]
        .replace('{name}', name)
        .replace('{city}', city)
        .replace('{amount}', amount);
    
    document.getElementById('notifIcon').innerHTML = notif.icon;
    document.getElementById('notifIcon').className = 'notification-icon ' + notif.type;
    document.getElementById('notifTitle').textContent = notif.title;
    document.getElementById('notifMessage').textContent = msg;
    document.getElementById('notifTime').textContent = 'À l\'instant';
    
    document.getElementById('notification').classList.add('show');
    
    setTimeout(() => {
        document.getElementById('notification').classList.remove('show');
    }, APP_CONFIG.notificationDuration);
    
    currentNotificationIndex++;
}

function hideNotification() {
    document.getElementById('notification').classList.remove('show');
}

function showStockAlert() {
    const lowStockProducts = menuProducts.filter(p => p.stock && p.stock < 10);
    
    if (lowStockProducts.length > 0) {
        const product = lowStockProducts[Math.floor(Math.random() * lowStockProducts.length)];
        document.getElementById('stockNumber').textContent = product.stock;
        document.getElementById('stockAlert').classList.add('show');
        
        setTimeout(() => {
            document.getElementById('stockAlert').classList.remove('show');
        }, APP_CONFIG.stockAlertDuration);
    }
}