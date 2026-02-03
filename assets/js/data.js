// === DATA.JS - Données des produits et villes ===

// Produits du menu
const menuProducts = [
    // ENTREES
    { id: 1, category: 'entrees', name: 'Salade Mechouia', description: 'Salade tunisienne traditionnelle', price: 10.00, icon: '🥗', viewers: 15, stock: 20 },
    { id: 2, category: 'entrees', name: 'Salade Niçoise', description: 'Thon, œufs, olives, légumes', price: 12.00, icon: '🥙', viewers: 8, stock: 15 },
    { id: 3, category: 'entrees', name: 'Brick à l\'œuf', description: 'Feuille de brick, œuf, thon', price: 6.00, icon: '🌯', viewers: 22, stock: 30 },
    { id: 4, category: 'entrees', name: 'Brick Super Chevrettes', description: 'Brick garnie de crevettes', price: 8.00, icon: '🦐', viewers: 18, stock: 25 },
    { id: 5, category: 'entrees', name: 'Seiches Sautées', description: 'Seiches fraîches sautées', price: 20.00, icon: '🦑', viewers: 12, stock: 10 },
    { id: 6, category: 'entrees', name: 'Seiches Grillées', description: 'Seiches grillées au feu de bois', price: 20.00, icon: '🔥', viewers: 10, stock: 10 },
    { id: 7, category: 'entrees', name: 'Soupe de Poisson', description: 'Soupe traditionnelle de poisson', price: 10.00, icon: '🍲', viewers: 14, stock: 20 },
    { id: 8, category: 'entrees', name: 'Thon à l\'Huile', description: 'Thon frais à l\'huile d\'olive', price: 7.00, icon: '🐟', viewers: 9, stock: 25 },

    // PÂTES
    { id: 9, category: 'pates', name: 'Spaghetti Bolognaise', description: 'Sauce rouge, viande hachée, basilic', price: 20.00, icon: '🍝', viewers: 25, stock: 30 },
    { id: 10, category: 'pates', name: 'Penne Puttanesca', description: 'Sauce rouge, thon, basilic, olives, piments', price: 17.00, icon: '🍝', viewers: 18, stock: 25 },
    { id: 11, category: 'pates', name: 'Spaghetti Frutti Di Mare', description: 'Sauce rouge, crevettes, moules, calamar', price: 29.00, icon: '🦐', viewers: 32, stock: 15 },
    { id: 12, category: 'pates', name: 'Penne Quattro Fromaggi', description: 'Sauce blanche, gruyère, emmental, roquefort', price: 26.00, icon: '🧀', viewers: 21, stock: 20 },
    { id: 13, category: 'pates', name: 'Penne Al Salmone', description: 'Sauce rouge, saumon, fromage râpé', price: 30.00, icon: '🐟', viewers: 28, stock: 12 },
    { id: 14, category: 'pates', name: 'Ravioli Viande Hachée', description: 'Sauce blanche, viande hachée, ricotta', price: 25.00, icon: '🥟', viewers: 19, stock: 18 },
    { id: 15, category: 'pates', name: 'Farfalle au Truffe', description: 'Sauce truffe, fromage truffé', price: 24.00, icon: '🍝', viewers: 15, stock: 10 },
    { id: 16, category: 'pates', name: 'Fell Tunisienne (Bnedek)', description: 'Sauce tomate, harissa, basilic', price: 12.00, icon: '🇹🇳', viewers: 30, stock: 35 },
    { id: 17, category: 'pates', name: 'Penne Sauce Blanche Fromage', description: 'Sauce blanche, gruyère râpé, tomates cerises', price: 19.00, icon: '🧀', viewers: 17, stock: 22 },
    { id: 18, category: 'pates', name: 'Tagliatelle Sauce Rosée Escalope', description: 'Sauce rosée, escalope de poulet, 4 fromages', price: 22.00, icon: '🍝', viewers: 23, stock: 20 },

    // PIZZAS
    { id: 19, category: 'pizzas', name: 'Pizza Margherita', description: 'Sauce tomate, mozzarella, basilic', price: 11.00, icon: '🍕', viewers: 35, stock: 40 },
    { id: 20, category: 'pizzas', name: 'Pizza Tonno', description: 'Sauce tomate, mozzarella, thon, olives', price: 13.00, icon: '🍕', viewers: 28, stock: 35 },
    { id: 21, category: 'pizzas', name: 'Pizza Pepperoni', description: 'Sauce tomate, mozzarella, pepperoni', price: 13.00, icon: '🍕', viewers: 32, stock: 30 },
    { id: 22, category: 'pizzas', name: 'Pizza Végétarienne', description: 'Sauce tomate, mozzarella, légumes', price: 12.00, icon: '🍕', viewers: 24, stock: 25 },
    { id: 23, category: 'pizzas', name: 'Pizza Viande Hachée', description: 'Sauce tomate, mozzarella, viande hachée', price: 17.00, icon: '🍕', viewers: 26, stock: 28 },
    { id: 24, category: 'pizzas', name: 'Pizza Pollo', description: 'Crème fraîche, mozzarella, poulet, champignons', price: 20.00, icon: '🍕', viewers: 29, stock: 22 },
    { id: 25, category: 'pizzas', name: 'Pizza Del Mare', description: 'Sauce tomate, fruits de mer', price: 25.00, icon: '🍕', viewers: 31, stock: 15 },
    { id: 26, category: 'pizzas', name: 'Pizza 4 Fromages', description: 'Sauce blanche, assortiment de fromages', price: 23.00, icon: '🍕', viewers: 27, stock: 20 },
    { id: 27, category: 'pizzas', name: 'Pizza M&S', description: 'Sauce tomate, mozzarella, thon, jambon, poulet', price: 32.00, icon: '🍕', viewers: 20, stock: 12 },

    // PLATS PRINCIPAUX
    { id: 28, category: 'plats', name: 'Le Grillé', description: 'Escalope grillée, riz, frites, légumes', price: 16.00, icon: '🍗', viewers: 22, stock: 25 },
    { id: 29, category: 'plats', name: 'Le Panée', description: 'Escalope panée, riz, frites', price: 18.00, icon: '🍗', viewers: 25, stock: 28 },
    { id: 30, category: 'plats', name: 'Emincé de Bœuf', description: 'Riz, frites, salade verte', price: 25.00, icon: '🥩', viewers: 18, stock: 15 },
    { id: 31, category: 'plats', name: 'Le Jardin', description: 'Salade de pâtes, salade niçoise, frites', price: 13.00, icon: '🥗', viewers: 15, stock: 20 },
    { id: 32, category: 'plats', name: 'El Pollo', description: 'Poulet et champignons sauce blanche', price: 20.00, icon: '🍗', viewers: 20, stock: 22 },
    { id: 33, category: 'plats', name: 'Le Marin', description: 'Filet de poisson, penne sauce rouge, frites', price: 23.00, icon: '🐟', viewers: 16, stock: 14 },
    { id: 34, category: 'plats', name: 'Le Djerbien', description: 'Riz, légumes vapeur, viande d\'agneau', price: 24.00, icon: '🍖', viewers: 14, stock: 12 },
    { id: 35, category: 'plats', name: 'Le Tunisien', description: 'Couscous, agneau, pois chiches, raisins secs', price: 26.00, icon: '🇹🇳', viewers: 30, stock: 18 },
    { id: 36, category: 'plats', name: 'L\'Italien', description: 'Lasagne bolognaise', price: 20.00, icon: '🍝', viewers: 28, stock: 20 },

    // TAPAS
    { id: 37, category: 'tapas', name: 'Assiette de Frites', description: 'Frites maison croustillantes', price: 10.00, icon: '🍟', viewers: 40, stock: 50 },
    { id: 38, category: 'tapas', name: 'Calamar Doré', description: '8 pièces, sauce tartare', price: 19.00, icon: '🦑', viewers: 22, stock: 15 },
    { id: 39, category: 'tapas', name: 'Moules', description: 'Sauce, frites', price: 22.00, icon: '🐚', viewers: 18, stock: 12 },
    { id: 40, category: 'tapas', name: 'Nuggets', description: '8 pièces de nuggets de poulet', price: 16.00, icon: '🍗', viewers: 25, stock: 30 },
    { id: 41, category: 'tapas', name: 'Mini Brochettes de Kebab', description: '5 brochettes savoureuses', price: 20.00, icon: '🍢', viewers: 19, stock: 20 },
    { id: 42, category: 'tapas', name: 'Chevrettes Panées', description: 'Environ 150 g de crevettes panées', price: 22.00, icon: '🦐', viewers: 21, stock: 15 },
    { id: 43, category: 'tapas', name: 'Camembert Pané', description: '6 pièces de camembert frit', price: 23.00, icon: '🧀', viewers: 17, stock: 18 },
    { id: 44, category: 'tapas', name: 'Mozzarella Cerise', description: '8 pièces, sauce pesto', price: 21.00, icon: '🧀', viewers: 15, stock: 16 },
    { id: 45, category: 'tapas', name: 'Planche de Fromages', description: 'Assortiment pour 2 personnes', price: 35.00, icon: '🧀', viewers: 12, stock: 10 },
    { id: 46, category: 'tapas', name: 'L\'Océan', description: 'Planche fruits de mer (2 pers.)', price: 50.00, icon: '🐙', viewers: 10, stock: 8 },

    // DESSERTS
    { id: 47, category: 'desserts', name: 'Tiramisu', description: 'Tiramisu au Nutella', price: 12.00, icon: '🍰', viewers: 35, stock: 25 },
    { id: 48, category: 'desserts', name: 'Mousse au Chocolat', description: 'Mousse légère au chocolat noir', price: 10.00, icon: '🍫', viewers: 28, stock: 30 },
    { id: 49, category: 'desserts', name: 'Crème Brûlée', description: 'Crème vanille caramélisée', price: 12.00, icon: '🍮', viewers: 25, stock: 20 },
    { id: 50, category: 'desserts', name: 'Tarte au Citron', description: 'Tarte citron meringuée', price: 13.00, icon: '🍋', viewers: 22, stock: 18 },
    { id: 51, category: 'desserts', name: 'Glaces', description: '2 boules au choix', price: 14.00, icon: '🍨', viewers: 40, stock: 50 },

    // BOISSONS
    { id: 52, category: 'boissons', name: 'Soda', description: 'Coca, Fanta, Sprite', price: 6.00, icon: '🥤', viewers: 50, stock: 100 },
    { id: 53, category: 'boissons', name: 'Eau Minérale 1L', description: 'Eau minérale naturelle', price: 4.00, icon: '💧', viewers: 45, stock: 80 },
    { id: 54, category: 'boissons', name: 'Eau Minérale 2L', description: 'Grande bouteille d\'eau', price: 7.00, icon: '💧', viewers: 30, stock: 60 },
    { id: 55, category: 'boissons', name: 'Thé à la Menthe', description: 'Thé vert à la menthe fraîche', price: 6.00, icon: '🍵', viewers: 35, stock: 50 },
    { id: 56, category: 'boissons', name: 'Jus de Saison', description: 'Jus frais de fruits de saison', price: 9.00, icon: '🧃', viewers: 28, stock: 40 }
];

// Villes du Grand Tunis avec coordonnées
const tunisCities = {
    'Tunis': { lat: 36.8065, lng: 10.1815, zone: 'Centre', deliveryFee: 8 },
    'Ariana': { lat: 36.8665, lng: 10.1647, zone: 'Nord', deliveryFee: 8 },
    'La Marsa': { lat: 36.8762, lng: 10.3243, zone: 'Nord', deliveryFee: 10 },
    'Sidi Bou Said': { lat: 36.8693, lng: 10.3416, zone: 'Nord', deliveryFee: 10 },
    'Carthage': { lat: 36.8529, lng: 10.3239, zone: 'Nord', deliveryFee: 10 },
    'Le Bardo': { lat: 36.8094, lng: 10.1346, zone: 'Ouest', deliveryFee: 8 },
    'La Goulette': { lat: 36.8185, lng: 10.3052, zone: 'Est', deliveryFee: 9 },
    'El Menzah': { lat: 36.8375, lng: 10.1586, zone: 'Centre', deliveryFee: 8 },
    'Ennasr': { lat: 36.8500, lng: 10.1833, zone: 'Centre', deliveryFee: 8 },
    'El Manar': { lat: 36.8425, lng: 10.1928, zone: 'Centre', deliveryFee: 8 }
};

// Noms tunisiens pour les notifications
const tunisianNames = [
    'Mohamed Ben Ali', 'Fatma Trabelsi', 'Ahmed Gharbi', 'Salma Hamdi',
    'Youssef Bouazizi', 'Amira Jlassi', 'Karim Sahli', 'Leila Ferchichi',
    'Mehdi Khemiri', 'Nour Ayari', 'Rami Cherif', 'Marwa Belgacem',
    'Firas Mansouri', 'Sarra Mabrouk', 'Bilel Oueslati', 'Ines Tounsi',
    'Hassen Hamza', 'Rim Dridi', 'Tarek Mejri', 'Sana Ben Salem'
];

// Messages de notifications
const notificationMessages = [
    {
        type: 'drink',
        icon: '<i class="fas fa-wine-glass-alt"></i>',
        title: 'Boisson Gratuite!',
        messages: [
            '{name} de {city} a gagné une boisson gratuite!',
            '{name} de {city} boisson offerte après 2 commandes!'
        ]
    },
    {
        type: 'invoice',
        icon: '<i class="fas fa-gift"></i>',
        title: 'Facture Gratuite!',
        messages: [
            '{name} de {city} facture totale gratuite!',
            '{name} de {city} gagne une commande gratuite!'
        ]
    },
    {
        type: 'purchase',
        icon: '<i class="fas fa-shopping-cart"></i>',
        title: 'Nouvelle Commande',
        messages: [
            '{name} de {city} vient de commander pour {amount} DT',
            '{name} de {city} a passé une commande il y a 5 min'
        ]
    }
];

// Export des données
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { menuProducts, tunisCities, tunisianNames, notificationMessages };
}