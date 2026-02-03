
let currentUser = null;
let users = [];

// Initialisation de l'authentification
function initAuth() {
    users = Storage.get(APP_CONFIG.storageKeys.USERS, []);
    currentUser = Storage.get(APP_CONFIG.storageKeys.USER, null);
    updateAuthUI();
}

// Mettre à jour l'interface utilisateur
function updateAuthUI() {
    const authButtons = document.getElementById('authButtons');
    const userProfile = document.getElementById('userProfile');
    const adminBtn = document.getElementById('adminBtn');
    
    if (currentUser) {
        authButtons.style.display = 'none';
        userProfile.style.display = 'flex';
        document.getElementById('userName').textContent = currentUser.name;
        document.getElementById('userPoints').textContent = currentUser.points + ' points';
        document.getElementById('userAvatar').textContent = currentUser.name.charAt(0).toUpperCase();
        
        if (currentUser.role === APP_CONFIG.userRoles.ADMIN || currentUser.isAdmin) {
            adminBtn.style.display = 'block';
        } else {
            adminBtn.style.display = 'none';
        }
    } else {
        authButtons.style.display = 'block';
        userProfile.style.display = 'none';
        adminBtn.style.display = 'none';
    }
}

// Ouvrir le modal de connexion
function openLoginModal(isLogin = false) {
    document.getElementById('authModal').classList.add('show');
    
    if (isLogin) {
        showLoginForm();
    } else {
        showRegisterForm();
    }
}

// Afficher le formulaire de connexion
function showLoginForm() {
    document.getElementById('authModalTitle').textContent = 'Connexion';
    document.getElementById('authModalBody').innerHTML = `
        <div class="form-group">
            <label><i class="fas fa-envelope"></i> Email</label>
            <input type="email" id="loginEmail" placeholder="votre@email.com" required>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-lock"></i> Mot de passe</label>
            <input type="password" id="loginPassword" placeholder="Votre mot de passe" required>
        </div>
        
        <button class="form-btn" onclick="login()">
            <i class="fas fa-sign-in-alt"></i> Se connecter
        </button>
        
        <div class="switch-form">
            Pas encore de compte? <a onclick="showRegisterForm()">Créer un compte</a>
        </div>
    `;
}

// Afficher le formulaire d'inscription
function showRegisterForm() {
    document.getElementById('authModalTitle').textContent = 'Créer un compte';
    document.getElementById('authModalBody').innerHTML = `
        <div class="form-group">
            <label><i class="fas fa-user"></i> Nom complet</label>
            <input type="text" id="registerName" placeholder="Votre nom et prénom" required>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-envelope"></i> Email</label>
            <input type="email" id="registerEmail" placeholder="votre@email.com" required>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Mot de passe</label>
                <input type="password" id="registerPassword" placeholder="Min. 6 caractères" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Confirmer</label>
                <input type="password" id="registerConfirm" placeholder="Retapez le mot de passe" required>
            </div>
        </div>
        
        <div class="form-group">
            <label><i class="fas fa-phone"></i> Téléphone</label>
            <input type="tel" id="registerPhone" placeholder="+216 XX XXX XXX" required>
        </div>
        
        <button class="form-btn" onclick="register()">
            <i class="fas fa-user-plus"></i> Créer mon compte
        </button>
        
        <div class="switch-form">
            Déjà un compte? <a onclick="showLoginForm()">Se connecter</a>
        </div>
    `;
}

// S'inscrire
function register() {
    const name = document.getElementById('registerName').value.trim();
    const email = document.getElementById('registerEmail').value.trim();
    const password = document.getElementById('registerPassword').value;
    const confirm = document.getElementById('registerConfirm').value;
    const phone = document.getElementById('registerPhone').value.trim();
    
    // Validation
    if (!name || !email || !password || !confirm) {
        showToast('error', 'Erreur', 'Veuillez remplir tous les champs obligatoires');
        return;
    }
    
    if (!Utils.validateEmail(email)) {
        showToast('error', 'Erreur', 'Email invalide');
        return;
    }
    
    if (password !== confirm) {
        showToast('error', 'Erreur', 'Les mots de passe ne correspondent pas');
        return;
    }
    
    if (password.length < APP_CONFIG.minPasswordLength) {
        showToast('error', 'Erreur', `Le mot de passe doit contenir au moins ${APP_CONFIG.minPasswordLength} caractères`);
        return;
    }
    
    if (users.find(u => u.email === email)) {
        showToast('error', 'Erreur', 'Un compte avec cet email existe déjà');
        return;
    }
    
    // Créer le nouvel utilisateur
    const newUser = {
        id: Date.now(),
        name: name,
        email: email,
        password: password,
        phone: phone,
        points: APP_CONFIG.pointsPerOrder,
        joinDate: new Date().toISOString(),
        orders: 0,
        role: users.length === 0 ? APP_CONFIG.userRoles.ADMIN : APP_CONFIG.userRoles.CLIENT,
        isAdmin: users.length === 0
    };
    
    users.push(newUser);
    Storage.set(APP_CONFIG.storageKeys.USERS, users);
    
    currentUser = newUser;
    Storage.set(APP_CONFIG.storageKeys.USER, newUser);
    
    updateAuthUI();
    closeAuthModal();
    
    showToast('success', 'Bienvenue!', `${name}, vous avez reçu ${APP_CONFIG.pointsPerOrder} points de bienvenue!`);
}

// Se connecter
function login() {
    const email = document.getElementById('loginEmail').value.trim();
    const password = document.getElementById('loginPassword').value;
    
    if (!email || !password) {
        showToast('error', 'Erreur', 'Veuillez remplir tous les champs');
        return;
    }
    
    const user = users.find(u => u.email === email && u.password === password);
    
    if (user) {
        currentUser = user;
        Storage.set(APP_CONFIG.storageKeys.USER, user);
        updateAuthUI();
        closeAuthModal();
        showToast('success', 'Connexion réussie', `Bienvenue de retour ${user.name}!`);
    } else {
        showToast('error', 'Erreur', 'Email ou mot de passe incorrect');
    }
}

// Se déconnecter
function logout() {
    currentUser = null;
    Storage.remove(APP_CONFIG.storageKeys.USER);
    updateAuthUI();
    showToast('info', 'Déconnexion', 'Vous êtes déconnecté');
    
    // Retourner au contenu principal
    if (document.getElementById('adminPanel').style.display !== 'none') {
        showMainContent();
    }
}

// Fermer le modal d'authentification
function closeAuthModal() {
    document.getElementById('authModal').classList.remove('show');
}

// Vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return currentUser !== null;
}

// Vérifier si l'utilisateur est admin
function isAdmin() {
    return currentUser && (currentUser.role === APP_CONFIG.userRoles.ADMIN || currentUser.isAdmin);
}

