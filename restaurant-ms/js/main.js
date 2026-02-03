// ============================================
// FONCTIONS UTILITAIRES
// ============================================

// Formater un prix
function formatPrice(price) {
    return parseFloat(price).toFixed(2) + ' TND';
}

// Afficher une notification toast
function showToast(message, type = 'info', duration = 3000) {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    const icons = {
        success: 'fas fa-check-circle',
        error: 'fas fa-exclamation-circle',
        info: 'fas fa-info-circle',
        warning: 'fas fa-exclamation-triangle'
    };
    
    toast.innerHTML = `
        <i class="${icons[type]}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(toast);
    
    // Animation d'entrée
    setTimeout(() => toast.classList.add('show'), 10);
    
    // Supprimer après le délai
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

// Ajouter les styles pour les toasts
const toastStyles = document.createElement('style');
toastStyles.textContent = `
    .toast {
        position: fixed;
        top: 100px;
        right: -400px;
        min-width: 300px;
        padding: 1rem 1.5rem;
        background: white;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        display: flex;
        align-items: center;
        gap: 1rem;
        z-index: 10000;
        transition: right 0.3s ease;
        border-left: 4px solid;
    }
    
    .toast.show {
        right: 20px;
    }
    
    .toast-success {
        border-left-color: #27ae60;
        color: #27ae60;
    }
    
    .toast-error {
        border-left-color: #e74c3c;
        color: #e74c3c;
    }
    
    .toast-info {
        border-left-color: #3498db;
        color: #3498db;
    }
    
    .toast-warning {
        border-left-color: #f39c12;
        color: #f39c12;
    }
    
    .toast i {
        font-size: 1.5rem;
    }
    
    .toast span {
        flex: 1;
        color: #2c3e50;
    }
`;
document.head.appendChild(toastStyles);

// ============================================
// SMOOTH SCROLL
// ============================================
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// ============================================
// MOBILE MENU (si nécessaire)
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    // Code pour menu mobile si nécessaire
    
    // Animation au scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -100px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Observer les cartes de produits
    document.querySelectorAll('.product-card, .feature-card, .category-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.5s, transform 0.5s';
        observer.observe(card);
    });
});

// ============================================
// GESTION DES FORMULAIRES
// ============================================

// Validation en temps réel
function setupFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
        
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateInput(this);
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('invalid')) {
                    validateInput(this);
                }
            });
        });
        
        form.addEventListener('submit', function(e) {
            let isValid = true;
            
            inputs.forEach(input => {
                if (!validateInput(input)) {
                    isValid = false;
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                showToast('Veuillez corriger les erreurs du formulaire', 'error');
            }
        });
    });
}

function validateInput(input) {
    const value = input.value.trim();
    let isValid = true;
    let errorMessage = '';
    
    // Vérifier si vide
    if (input.hasAttribute('required') && !value) {
        isValid = false;
        errorMessage = 'Ce champ est requis';
    }
    
    // Validation email
    if (input.type === 'email' && value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            isValid = false;
            errorMessage = 'Email invalide';
        }
    }
    
    // Validation téléphone
    if (input.type === 'tel' && value) {
        const phoneRegex = /^[\d\s+()-]+$/;
        if (!phoneRegex.test(value)) {
            isValid = false;
            errorMessage = 'Numéro de téléphone invalide';
        }
    }
    
    // Longueur minimale
    if (input.hasAttribute('minlength') && value) {
        const minLength = parseInt(input.getAttribute('minlength'));
        if (value.length < minLength) {
            isValid = false;
            errorMessage = `Minimum ${minLength} caractères`;
        }
    }
    
    // Afficher/masquer l'erreur
    let errorElement = input.parentElement.querySelector('.error-message');
    
    if (!isValid) {
        input.classList.add('invalid');
        input.classList.remove('valid');
        
        if (!errorElement) {
            errorElement = document.createElement('span');
            errorElement.className = 'error-message';
            input.parentElement.appendChild(errorElement);
        }
        errorElement.textContent = errorMessage;
    } else {
        input.classList.remove('invalid');
        if (value) input.classList.add('valid');
        if (errorElement) errorElement.remove();
    }
    
    return isValid;
}

// Ajouter les styles de validation
const validationStyles = document.createElement('style');
validationStyles.textContent = `
    input.invalid,
    select.invalid,
    textarea.invalid {
        border-color: #e74c3c !important;
    }
    
    input.valid,
    select.valid,
    textarea.valid {
        border-color: #27ae60 !important;
    }
    
    .error-message {
        display: block;
        color: #e74c3c;
        font-size: 0.85rem;
        margin-top: 0.25rem;
    }
`;
document.head.appendChild(validationStyles);

// Initialiser la validation au chargement
document.addEventListener('DOMContentLoaded', setupFormValidation);