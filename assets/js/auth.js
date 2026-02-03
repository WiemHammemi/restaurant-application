/* ===================================
   Restaurant M&S - Authentification
   =================================== */

// Gestionnaire d'authentification
const AuthManager = {
    // Ouvrir le modal de connexion/inscription
    openLoginModal: function () {
        const modal = this.createAuthModal();
        document.body.appendChild(modal);

        setTimeout(() => {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }, 10);
    },

    // Créer le modal d'authentification
    createAuthModal: function () {
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        overlay.innerHTML = `
            <div class="modal">
                <div class="modal-header">
                    <h2><i class="fas fa-user-circle"></i> Connexion</h2>
                    <button class="modal-close" onclick="AuthManager.closeModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="auth-tabs">
                        <button class="auth-tab active" onclick="AuthManager.switchTab('login')">
                            Connexion
                        </button>
                        <button class="auth-tab" onclick="AuthManager.switchTab('register')">
                            Inscription
                        </button>
                    </div>
                    
                    <!-- Formulaire de connexion -->
                    <div class="auth-content active" id="loginForm">
                        <form onsubmit="AuthManager.handleLogin(event)">
                            <div class="form-group">
                                <label class="form-label">Email ou Téléphone</label>
                                <input type="text" class="form-input" name="identifier" 
                                       placeholder="exemple@email.com ou 20123456" required>
                            </div>
                            <div class="form-group password-toggle">
                                <label class="form-label">Mot de passe</label>
                                <input type="password" class="form-input" name="password" 
                                       placeholder="••••••••" id="loginPassword" required>
                                <button type="button" class="password-toggle-btn" 
                                        onclick="AuthManager.togglePassword('loginPassword')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-group">
                                <div class="form-checkbox">
                                    <input type="checkbox" id="rememberMe" name="remember">
                                    <label for="rememberMe">Se souvenir de moi</label>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary" style="width: 100%;">
                                <i class="fas fa-sign-in-alt"></i> Se connecter
                            </button>
                            <p style="text-align: center; margin-top: 1rem; color: var(--text-secondary);">
                                <a href="#" class="form-link" onclick="AuthManager.showForgotPassword(event)">
                                    Mot de passe oublié ?
                                </a>
                            </p>
                        </form>
                    </div>
                    
                    <!-- Formulaire d'inscription -->
                    <div class="auth-content" id="registerForm">
                        <form onsubmit="AuthManager.handleRegister(event)">
                            <div class="form-group">
                                <label class="form-label">Nom complet</label>
                                <input type="text" class="form-input" name="name" 
                                       placeholder="Ahmed Ben Ali" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-input" name="email" 
                                       placeholder="exemple@email.com" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Téléphone</label>
                                <input type="tel" class="form-input" name="phone" 
                                       placeholder="20 123 456" required>
                            </div>
                            <div class="form-group password-toggle">
                                <label class="form-label">Mot de passe</label>
                                <input type="password" class="form-input" name="password" 
                                       placeholder="••••••••" id="registerPassword" required>
                                <button type="button" class="password-toggle-btn" 
                                        onclick="AuthManager.togglePassword('registerPassword')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-group password-toggle">
                                <label class="form-label">Confirmer le mot de passe</label>
                                <input type="password" class="form-input" name="password_confirm" 
                                       placeholder="••••••••" id="registerPasswordConfirm" required>
                                <button type="button" class="password-toggle-btn" 
                                        onclick="AuthManager.togglePassword('registerPasswordConfirm')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-group">
                                <div class="form-checkbox">
                                    <input type="checkbox" id="acceptTerms" name="terms" required>
                                    <label for="acceptTerms">
                                        J'accepte les <a href="#" class="form-link">conditions d'utilisation</a>
                                    </label>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary" style="width: 100%;">
                                <i class="fas fa-user-plus"></i> S'inscrire
                            </button>
                        </form>
                    </div>
                    
                    <!-- Connexion sociale -->
                    <div class="social-login">
                        <div class="social-login-title">Ou continuer avec</div>
                        <div class="social-buttons">
                            <button class="social-btn google" onclick="AuthManager.socialLogin('google')">
                                <i class="fab fa-google"></i>
                                Continuer avec Google
                            </button>
                            <button class="social-btn facebook" onclick="AuthManager.socialLogin('facebook')">
                                <i class="fab fa-facebook"></i>
                                Continuer avec Facebook
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        return overlay;
    },

    // Basculer entre les onglets
    switchTab: function (tab) {
        const tabs = document.querySelectorAll('.auth-tab');
        const contents = document.querySelectorAll('.auth-content');

        tabs.forEach(t => t.classList.remove('active'));
        contents.forEach(c => c.classList.remove('active'));

        if (tab === 'login') {
            tabs[0].classList.add('active');
            document.getElementById('loginForm').classList.add('active');
        } else {
            tabs[1].classList.add('active');
            document.getElementById('registerForm').classList.add('active');
        }
    },

    // Basculer la visibilité du mot de passe
    togglePassword: function (inputId) {
        const input = document.getElementById(inputId);
        const btn = input.nextElementSibling;
        const icon = btn.querySelector('i');

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    },

    // Gérer la connexion
    handleLogin: async function (event) {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);

        try {
            const response = await fetch('/api/auth/login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                showNotification('Connexion réussie', 'Bienvenue !', 'success');
                this.closeModal();
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showNotification('Erreur', result.message || 'Identifiants incorrects', 'error');
            }
        } catch (error) {
            console.error('Login error:', error);
            showNotification('Erreur', 'Erreur de connexion au serveur', 'error');
        }
    },

    // Gérer l'inscription
    handleRegister: async function (event) {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);

        // Vérifier la correspondance des mots de passe
        if (data.password !== data.password_confirm) {
            showNotification('Erreur', 'Les mots de passe ne correspondent pas', 'error');
            return;
        }

        try {
            const response = await fetch('/api/auth/register.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                showNotification('Inscription réussie', 'Votre compte a été créé !', 'success');
                this.closeModal();
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showNotification('Erreur', result.message || 'Erreur lors de l\'inscription', 'error');
            }
        } catch (error) {
            console.error('Register error:', error);
            showNotification('Erreur', 'Erreur de connexion au serveur', 'error');
        }
    },

    // Connexion sociale
    socialLogin: function (provider) {
        showNotification('En développement', `La connexion via ${provider} sera bientôt disponible`, 'info');
    },

    // Mot de passe oublié
    showForgotPassword: function (event) {
        event.preventDefault();
        showNotification('En développement', 'La réinitialisation du mot de passe sera bientôt disponible', 'info');
    },

    // Fermer le modal
    closeModal: function () {
        const modal = document.querySelector('.modal-overlay');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
            setTimeout(() => modal.remove(), 300);
        }
    }
};

// Exporter pour utilisation globale
window.AuthManager = AuthManager;
window.openLoginModal = () => AuthManager.openLoginModal();