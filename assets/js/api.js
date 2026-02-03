/**
 * Module de gestion des appels API
 * Restaurant M&S
 */

const API = {
    baseURL: '/restaurant-application/api',
    
    /**
     * Effectuer une requête API
     */
    async request(endpoint, options = {}) {
        const url = `${this.baseURL}${endpoint}`;
        const config = {
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            },
            ...options
        };
        
        try {
            const response = await fetch(url, config);
            const data = await response.json();
            
            if (!response.ok) {
                throw new Error(data.message || 'Une erreur est survenue');
            }
            
            return data;
        } catch (error) {
            console.error('Erreur API:', error);
            throw error;
        }
    },
    
    /**
     * Authentification
     */
    auth: {
        async register(userData) {
            return await API.request('/auth.php?action=register', {
                method: 'POST',
                body: JSON.stringify(userData)
            });
        },
        
        async login(email, password) {
            return await API.request('/auth.php?action=login', {
                method: 'POST',
                body: JSON.stringify({ email, password })
            });
        },
        
        async logout() {
            return await API.request('/auth.php?action=logout', {
                method: 'GET'
            });
        },
        
        async check() {
            return await API.request('/auth.php?action=check', {
                method: 'GET'
            });
        },
        
        async getProfile() {
            return await API.request('/auth.php?action=profile', {
                method: 'GET'
            });
        }
    },
    
    /**
     * Produits
     */
    products: {
        async getAll(category = null) {
            const endpoint = category 
                ? `/products.php?action=list&category=${category}`
                : '/products.php?action=list';
            return await API.request(endpoint, { method: 'GET' });
        },
        
        async getById(productId) {
            return await API.request(`/products.php?action=get&id=${productId}`, {
                method: 'GET'
            });
        },
        
        async getCategories() {
            return await API.request('/products.php?action=categories', {
                method: 'GET'
            });
        },
        
        async getPopular() {
            return await API.request('/products.php?action=popular', {
                method: 'GET'
            });
        },
        
        async search(query) {
            return await API.request(`/products.php?action=search&q=${encodeURIComponent(query)}`, {
                method: 'GET'
            });
        }
    },
    
    /**
     * Panier
     */
    cart: {
        async get() {
            return await API.request('/cart.php?action=get', {
                method: 'GET'
            });
        },
        
        async add(productId, quantity = 1) {
            return await API.request('/cart.php?action=add', {
                method: 'POST',
                body: JSON.stringify({ product_id: productId, quantity })
            });
        },
        
        async update(productId, quantity) {
            return await API.request('/cart.php?action=update', {
                method: 'POST',
                body: JSON.stringify({ product_id: productId, quantity })
            });
        },
        
        async remove(productId) {
            return await API.request('/cart.php?action=remove', {
                method: 'POST',
                body: JSON.stringify({ product_id: productId })
            });
        },
        
        async clear() {
            return await API.request('/cart.php?action=clear', {
                method: 'POST'
            });
        },
        
        async getSummary(city = 'Tunis Centre') {
            return await API.request('/cart.php?action=summary', {
                method: 'POST',
                body: JSON.stringify({ city })
            });
        }
    },
    
    /**
     * Commandes
     */
    orders: {
        async create(orderData) {
            return await API.request('/orders.php?action=create', {
                method: 'POST',
                body: JSON.stringify(orderData)
            });
        },
        
        async getById(orderId) {
            return await API.request(`/orders.php?action=get&id=${orderId}`, {
                method: 'GET'
            });
        },
        
        async getMyOrders(limit = 10) {
            return await API.request(`/orders.php?action=my-orders&limit=${limit}`, {
                method: 'GET'
            });
        },
        
        async getAll(status = '', limit = 50) {
            const endpoint = status 
                ? `/orders.php?action=list&status=${status}&limit=${limit}`
                : `/orders.php?action=list&limit=${limit}`;
            return await API.request(endpoint, { method: 'GET' });
        },
        
        async updateStatus(orderId, status) {
            return await API.request('/orders.php?action=update-status', {
                method: 'POST',
                body: JSON.stringify({ order_id: orderId, status })
            });
        },
        
        async getTracking(orderId) {
            return await API.request(`/orders.php?action=tracking&id=${orderId}`, {
                method: 'GET'
            });
        },
        
        async requestLive(orderId) {
            return await API.request('/orders.php?action=request-live', {
                method: 'POST',
                body: JSON.stringify({ order_id: orderId })
            });
        },
        
        async approveLive(orderId, approved, liveUrl = '') {
            return await API.request('/orders.php?action=approve-live', {
                method: 'POST',
                body: JSON.stringify({ order_id: orderId, approved, live_url: liveUrl })
            });
        }
    }
};

// Exporter pour utilisation globale
window.API = API;