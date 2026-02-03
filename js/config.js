// === CONFIG.JS - Configuration de l'application ===

const APP_CONFIG = {
    // Paramètres généraux
    appName: 'Restaurant M&S',
    version: '1.0.0',
    
    // Paramètres de livraison
    freeShippingThreshold: 40, // En DT
    deliveryFee: 8, // En DT
    deliveryTimeMin: 30, // En minutes
    deliveryTimeMax: 45, // En minutes
    
    // Paramètres de fidélité
    pointsPerOrder: 50,
    pointsForFreeDrink: 200,
    
    // Paramètres de promotion
    welcomeDiscount: 15, // En pourcentage
    welcomeCode: 'BIENVENUE15',
    
    // Timing des notifications
    notificationInterval: 60000, // 60 secondes
    notificationDuration: 7000, // 7 secondes
    stockAlertInterval: 90000, // 90 secondes
    stockAlertDuration: 10000, // 10 secondes
    
    // Google Maps
    googleMapsApiKey: 'AIzaSyC5uKcX1V3Q4q3q7q8q9q0q1q2q3q4q5q6',
    defaultLocation: {
        lat: 36.8065,
        lng: 10.1815,
        city: 'Tunis'
    },
    
    // Statuts de commande
    orderStatuses: {
        PENDING: 'En attente',
        ACCEPTED: 'Acceptée',
        PREPARING: 'En préparation',
        READY: 'Prête',
        DELIVERING: 'En livraison',
        DELIVERED: 'Livrée',
        CANCELLED: 'Annulée'
    },
    
    // Méthodes de paiement
    paymentMethods: [
        {
            id: 'cmi',
            name: 'CMI',
            icon: 'fas fa-university',
            description: 'Paiement sécurisé tunisien'
        },
        {
            id: 'edinar',
            name: 'e-Dinar',
            icon: 'fas fa-credit-card',
            description: 'Portefeuille électronique'
        },
        {
            id: 'carte',
            name: 'Carte bancaire',
            icon: 'fas fa-credit-card',
            description: 'Visa, Mastercard, Amex'
        },
        {
            id: 'livraison',
            name: 'Paiement à la livraison',
            icon: 'fas fa-money-bill-wave',
            description: 'Payez quand vous recevez'
        }
    ],
    
    // Rôles utilisateurs
    userRoles: {
        CLIENT: 'client',
        CHEF: 'chef',
        DELIVERY: 'delivery',
        ADMIN: 'admin'
    },
    
    // Paramètres de sécurité
    minPasswordLength: 6,
    sessionTimeout: 3600000, // 1 heure en millisecondes
    
    // Animations
    animationDuration: 300, // ms
    
    // LocalStorage keys
    storageKeys: {
        CART: 'restaurantCart',
        USER: 'currentUser',
        USERS: 'restaurantUsers',
        ORDERS: 'restaurantOrders',
        LOCATION: 'userLocation',
        PREFERENCES: 'userPreferences'
    }
};

// Vérifier si localStorage est disponible
const isLocalStorageAvailable = () => {
    try {
        const test = '__localStorage_test__';
        localStorage.setItem(test, test);
        localStorage.removeItem(test);
        return true;
    } catch(e) {
        return false;
    }
};

// Utilitaires de stockage
const Storage = {
    set: (key, value) => {
        if (isLocalStorageAvailable()) {
            try {
                localStorage.setItem(key, JSON.stringify(value));
                return true;
            } catch(e) {
                console.error('Erreur lors de la sauvegarde:', e);
                return false;
            }
        }
        return false;
    },
    
    get: (key, defaultValue = null) => {
        if (isLocalStorageAvailable()) {
            try {
                const item = localStorage.getItem(key);
                return item ? JSON.parse(item) : defaultValue;
            } catch(e) {
                console.error('Erreur lors de la lecture:', e);
                return defaultValue;
            }
        }
        return defaultValue;
    },
    
    remove: (key) => {
        if (isLocalStorageAvailable()) {
            try {
                localStorage.removeItem(key);
                return true;
            } catch(e) {
                console.error('Erreur lors de la suppression:', e);
                return false;
            }
        }
        return false;
    },
    
    clear: () => {
        if (isLocalStorageAvailable()) {
            try {
                localStorage.clear();
                return true;
            } catch(e) {
                console.error('Erreur lors du nettoyage:', e);
                return false;
            }
        }
        return false;
    }
};

// Utilitaires généraux
const Utils = {
    // Formater le prix
    formatPrice: (price) => {
        return parseFloat(price).toFixed(2) + ' DT';
    },
    
    // Formater la date
    formatDate: (date) => {
        const d = new Date(date);
        return d.toLocaleDateString('fr-FR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    },
    
    // Générer un ID unique
    generateId: () => {
        return 'CMD-' + Date.now().toString().slice(-6);
    },
    
    // Valider l'email
    validateEmail: (email) => {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    },
    
    // Valider le téléphone tunisien
    validatePhone: (phone) => {
        const re = /^(\+216)?[2459]\d{7}$/;
        return re.test(phone.replace(/\s/g, ''));
    },
    
    // Calculer le temps estimé
    calculateETA: (status) => {
        switch(status) {
            case 'PENDING':
            case 'ACCEPTED':
                return `${APP_CONFIG.deliveryTimeMin}-${APP_CONFIG.deliveryTimeMax} min`;
            case 'PREPARING':
                return `${APP_CONFIG.deliveryTimeMin - 10}-${APP_CONFIG.deliveryTimeMax - 10} min`;
            case 'READY':
            case 'DELIVERING':
                return '10-15 min';
            case 'DELIVERED':
                return 'Livrée';
            default:
                return 'N/A';
        }
    },
    
    // Attendre un certain temps
    sleep: (ms) => {
        return new Promise(resolve => setTimeout(resolve, ms));
    },
    
    // Débounce
    debounce: (func, wait) => {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
};

// Export pour utilisation
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { APP_CONFIG, Storage, Utils };
}