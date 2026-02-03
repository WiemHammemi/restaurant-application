<header class="main-header">
    <div class="header-container">
        <div class="logo">
            <a href="<?php echo SITE_URL; ?>/index.php">
                <i class="fas fa-utensils"></i>
                <span><?php echo SITE_NAME; ?></span>
            </a>
        </div>
        
        <nav class="main-nav">
            <a href="<?php echo SITE_URL; ?>/index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">Accueil</a>
            <a href="<?php echo SITE_URL; ?>/menu.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'menu.php' ? 'active' : ''; ?>">Menu</a>
            <a href="#" class="nav-link">Promotions</a>
            <a href="#" class="nav-link">Contact</a>
        </nav>
        
        <div class="header-actions">
            <div class="location-info" onclick="openLocationModal()">
                <i class="fas fa-map-marker-alt"></i>
                <span id="currentLocation">Tunis</span>
            </div>
            
            <?php if (isLoggedIn()): ?>
                <div class="user-menu">
                    <div class="user-avatar" onclick="toggleUserMenu()">
                        <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                    </div>
                    <div class="user-dropdown" id="userDropdown">
                        <a href="<?php echo SITE_URL; ?>/profile.php">
                            <i class="fas fa-user"></i> Mon Profil
                        </a>
                        <a href="<?php echo SITE_URL; ?>/orders.php">
                            <i class="fas fa-receipt"></i> Mes Commandes
                        </a>
                        <?php if (isAdmin()): ?>
                            <a href="<?php echo SITE_URL; ?>/admin/">
                                <i class="fas fa-cog"></i> Administration
                            </a>
                        <?php endif; ?>
                        <?php if (isChef()): ?>
                            <a href="<?php echo SITE_URL; ?>/chef/">
                                <i class="fas fa-hat-chef"></i> Espace Chef
                            </a>
                        <?php endif; ?>
                        <?php if (isDelivery()): ?>
                            <a href="<?php echo SITE_URL; ?>/delivery/">
                                <i class="fas fa-truck"></i> Livraisons
                            </a>
                        <?php endif; ?>
                        <a href="#" onclick="logout()">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <button class="btn btn-primary" onclick="openLoginModal()">
                    <i class="fas fa-user"></i> Connexion
                </button>
            <?php endif; ?>
            
            <button class="cart-btn" onclick="openCart()">
                <i class="fas fa-shopping-cart"></i>
                <span class="cart-badge" id="cartCount">0</span>
            </button>
        </div>
    </div>
</header>

<!-- Modal Connexion/Inscription -->
<!-- <div id="authModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeAuthModal()">&times;</span>
        
        <div id="loginForm" class="auth-form active">
            <h2>Connexion</h2>
            <form onsubmit="handleLogin(event)">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" name="password" required class="form-control">
                </div>
                <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
            </form>
            <p class="auth-switch">
                Pas encore de compte? 
                <a href="#" onclick="showRegisterForm()">S'inscrire</a>
            </p>
        </div>
        
        <div id="registerForm" class="auth-form">
            <h2>Inscription</h2>
            <form onsubmit="handleRegister(event)">
                <div class="form-group">
                    <label>Nom complet</label>
                    <input type="text" name="name" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="tel" name="phone" class="form-control">
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" name="password" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Confirmer le mot de passe</label>
                    <input type="password" name="confirm" required class="form-control">
                </div>
                <button type="submit" class="btn btn-primary btn-block">S'inscrire</button>
            </form>
            <p class="auth-switch">
                Déjà un compte? 
                <a href="#" onclick="showLoginForm()">Se connecter</a>
            </p>
        </div>
    </div>
</div> -->

<!-- Panier -->
<!-- <div id="cartSidebar" class="cart-sidebar">
    <div class="cart-header">
        <h2><i class="fas fa-shopping-cart"></i> Mon Panier</h2>
        <button class="close-cart" onclick="closeCart()">&times;</button>
    </div>
    
    <div id="cartItems" class="cart-items">
    </div>
    
    <div class="cart-footer">
        <div class="cart-summary">
            <div class="summary-row">
                <span>Sous-total</span>
                <span id="cartSubtotal">0.00 DT</span>
            </div>
            <div class="summary-row">
                <span>Livraison</span>
                <span id="cartShipping">0.00 DT</span>
            </div>
            <div class="summary-row total">
                <span><strong>Total</strong></span>
                <span id="cartTotal"><strong>0.00 DT</strong></span>
            </div>
        </div>
        <button class="btn btn-primary btn-block" onclick="proceedToCheckout()">
            <i class="fas fa-credit-card"></i> Commander
        </button>
    </div>
</div> -->

<div class="cart-overlay" id="cartOverlay" onclick="closeCart()"></div>