/**
 * Data-Hub - Gestion de l'authentification (Mise à jour)
 */

document.addEventListener('DOMContentLoaded', function() {
    const tabBtns = document.querySelectorAll('.tab-btn');
    const authForms = document.querySelectorAll('.auth-form');
    
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            tabBtns.forEach(b => b.classList.remove('active'));
            authForms.forEach(f => f.classList.remove('active'));
            
            this.classList.add('active');
            const tabName = this.getAttribute('data-tab');
            document.getElementById(`${tabName}-form`).classList.add('active');
            hideMessage();
        });
    });
    
    const loginForm = document.getElementById('login-form');
    if (loginForm) loginForm.addEventListener('submit', handleLogin);
    
    const registerForm = document.getElementById('register-form');
    if (registerForm) registerForm.addEventListener('submit', handleRegister);
    
    checkSession();
});

async function handleLogin(e) {
    e.preventDefault();
    
    const email = document.getElementById('login-email').value.trim();
    const password = document.getElementById('login-password').value;
    const btn = e.target.querySelector('button[type="submit"]');
    
    if (!validateEmail(email)) return showMessage('Format d\'email invalide', 'error');
    if (password.length < 1) return showMessage('Le mot de passe est requis', 'error');
    
    // Animation du bouton pendant le chargement
    const originalText = btn.innerHTML;
    btn.innerHTML = '<div class="spinner" style="width:20px;height:20px;border-width:2px;margin:auto;"></div>';
    btn.disabled = true;
    
    try {
        const formData = new FormData();
        formData.append('action', 'login');
        formData.append('email', email);
        formData.append('password', password);
        
        const response = await fetch('api/auth.php', { method: 'POST', body: formData });
        const data = await response.json();
        
        if (data.success) {
            showMessage('Connexion réussie ! Redirection...', 'success');
            
            // REDIRECTION CORRIGÉE ICI
            setTimeout(() => {
                if (data.user.role === 'admin') {
                    window.location.href = 'admin/dashboard.html';
                } else {
                    window.location.href = 'catalog.html'; // Redirige vers le catalogue
                }
            }, 800);
        } else {
            showMessage(data.message, 'error');
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    } catch (error) {
        showMessage('Erreur de connexion au serveur', 'error');
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}

async function handleRegister(e) {
    e.preventDefault();
    const nom = document.getElementById('register-nom').value.trim();
    const prenom = document.getElementById('register-prenom').value.trim();
    const email = document.getElementById('register-email').value.trim();
    const password = document.getElementById('register-password').value;
    const passwordConfirm = document.getElementById('register-password-confirm').value;
    
    if (nom.length < 2) return showMessage('Le nom doit contenir au moins 2 caractères', 'error');
    if (prenom.length < 2) return showMessage('Le prénom doit contenir au moins 2 caractères', 'error');
    if (!validateEmail(email)) return showMessage('Format d\'email invalide', 'error');
    if (password.length < 8) return showMessage('Le mot de passe doit contenir au moins 8 caractères', 'error');
    if (password !== passwordConfirm) return showMessage('Les mots de passe ne correspondent pas', 'error');
    
    try {
        const formData = new FormData();
        formData.append('action', 'register');
        formData.append('nom', nom);
        formData.append('prenom', prenom);
        formData.append('email', email);
        formData.append('password', password);
        formData.append('password_confirm', passwordConfirm);
        
        const response = await fetch('api/auth.php', { method: 'POST', body: formData });
        const data = await response.json();
        
        if (data.success) {
            showMessage(data.message, 'success');
            document.getElementById('register-form').reset();
            setTimeout(() => document.querySelector('[data-tab="login"]').click(), 1500);
        } else {
            showMessage(data.message, 'error');
        }
    } catch (error) {
        showMessage('Erreur de connexion au serveur', 'error');
    }
}

async function checkSession() {
    try {
        const formData = new FormData();
        formData.append('action', 'check_session');
        const response = await fetch('api/auth.php', { method: 'POST', body: formData });
        const data = await response.json();
        
        if (data.success) {
            if (data.user.role === 'admin') window.location.href = 'admin/dashboard.html';
            else window.location.href = 'catalog.html';
        }
    } catch (error) {}
}

function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function showMessage(message, type = 'info') {
    const messageDiv = document.getElementById('auth-message');
    if (messageDiv) {
        messageDiv.textContent = message;
        messageDiv.className = 'auth-message ' + type;
        messageDiv.style.display = 'block';
        setTimeout(() => hideMessage(), 5000);
    }
}

function hideMessage() {
    const messageDiv = document.getElementById('auth-message');
    if (messageDiv) messageDiv.style.display = 'none';
}