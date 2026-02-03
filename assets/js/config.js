/* ===================================
   Restaurant M&S - Configuration
   =================================== */

// Configuration de l'application
window.APP_CONFIG = {
    // URLs
    baseUrl: window.location.origin,
    apiUrl: '/api',
    assetsUrl: '/assets',
    uploadUrl: '/uploads',

    // Paramètres de livraison
    delivery: {
        minOrder: 40,
        fee: 7,
        freeThreshold: 40,
        estimatedTime: '30-45 min'
    },

    // Paramètres de paiement
    payment: {
        methods: ['cash', 'card', 'online'],
        taxRate: 0.07
    },

    // Paramètres de notification
    notifications: {
        duration: 5000,
        position: 'top-right'
    },

    // Paramètres de localisation
    location: {
        defaultLat: 36.8065,
        defaultLng: 10.1815,
        defaultAddress: 'Tunis, Tunisia',
        radius: 10 // km
    },

    // Paramètres d'animation
    animation: {
        duration: 300,
        easing: 'ease'
    },

    // Limites
    limits: {
        maxCartItems: 50,
        maxQuantityPerItem: 10,
        minOrderValue: 10
    },

    // Messages
    messages: {
        cartEmpty: 'Votre panier est vide',
        loginRequired: 'Veuillez vous connecter pour continuer',
        orderSuccess: 'Commande passée avec succès',
        orderError: 'Erreur lors de la commande',
        networkError: 'Erreur de connexion'
    },

    // Google Maps
    googleMaps: {
        apiKey: 'YOUR_API_KEY', // À remplacer par votre clé API
        defaultZoom: 15,
        mapStyle: 'roadmap'
    },

    // Debug
    debug: window.location.hostname === 'localhost'
};

// Fonction utilitaire pour logger en mode debug
window.debugLog = function (...args) {
    if (window.APP_CONFIG.debug) {
        console.log('[M&S Debug]', ...args);
    }
};

// Fonction pour obtenir la configuration
window.getConfig = function (key) {
    const keys = key.split('.');
    let value = window.APP_CONFIG;

    for (const k of keys) {
        if (value && typeof value === 'object' && k in value) {
            value = value[k];
        } else {
            return undefined;
        }
    }

    return value;
};