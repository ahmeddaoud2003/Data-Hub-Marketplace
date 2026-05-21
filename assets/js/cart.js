/**
 * Data-Hub - Gestion du panier
 */

document.addEventListener('DOMContentLoaded', function() {
    loadCart();

    const logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) logoutBtn.addEventListener('click', handleLogout);

    const checkoutBtn = document.getElementById('checkout-btn');
    if (checkoutBtn) checkoutBtn.addEventListener('click', handleCheckout);
});

function loadCart() {
    const container = document.getElementById('cart-items-container');
    const checkoutBtn = document.getElementById('checkout-btn');
    const cart = getCart();

    if (cart.length === 0) {
        if(container) container.innerHTML = `
            <div class="empty-cart">
                <h3>Votre panier est vide</h3>
                <p>Découvrez notre catalogue de datasets IA</p>
                <a href="catalog.html" class="btn btn-primary" style="text-decoration:none; display:inline-block; margin-top:16px;">Parcourir le catalogue</a>
            </div>
        `;
        if(checkoutBtn) checkoutBtn.disabled = true;
        updateSummary(0);
        return;
    }

    if(container) {
        container.innerHTML = cart.map(item => createCartItem(item)).join('');
        container.querySelectorAll('.quantity-btn').forEach(btn => btn.addEventListener('click', handleQuantityChange));
        container.querySelectorAll('.btn-remove').forEach(btn => btn.addEventListener('click', handleRemoveItem));
    }

    if(checkoutBtn) checkoutBtn.disabled = false;
    updateSummary(calculateTotal());
}

function createCartItem(item) {
    return `
        <div class="cart-item" data-id="${item.id}">
            <img src="assets/images/dataset.jpg" alt="${item.titre}" class="cart-item-thumbnail" onerror="this.style.display='none'">
            <div class="cart-item-details">
                <h3 class="cart-item-title">${item.titre}</h3>
                <p class="cart-item-category">Dataset IA</p>
                <div class="cart-item-price">${formatPrice(item.prix)} DT</div>
            </div>
            <div class="cart-item-actions">
                <div class="quantity-control">
                    <button class="quantity-btn" data-action="decrease">-</button>
                    <span class="quantity-display">${item.quantite}</span>
                    <button class="quantity-btn" data-action="increase">+</button>
                </div>
                <button class="btn-remove" data-id="${item.id}">Supprimer</button>
            </div>
        </div>
    `;
}

function handleQuantityChange(e) {
    const cartItem = e.target.closest('.cart-item');
    const datasetId = parseInt(cartItem.dataset.id);
    const action = e.target.dataset.action;
    const cart = getCart();
    const itemIndex = cart.findIndex(item => item.id === datasetId);
    if (itemIndex === -1) return;
    if (action === 'increase') {
        cart[itemIndex].quantite++;
    } else if (action === 'decrease') {
        if (cart[itemIndex].quantite > 1) {
            cart[itemIndex].quantite--;
        } else {
            cart.splice(itemIndex, 1);
        }
    }
    saveCart(cart);
    loadCart();
}

function handleRemoveItem(e) {
    const datasetId = parseInt(e.target.dataset.id);
    const cart = getCart();
    const itemIndex = cart.findIndex(item => item.id === datasetId);
    if (itemIndex !== -1) {
        cart.splice(itemIndex, 1);
        saveCart(cart);
        loadCart();
    }
}

function calculateTotal() {
    return getCart().reduce((total, item) => total + (item.prix * item.quantite), 0);
}

function updateSummary(subtotal) {
    const tax = subtotal * 0.20;
    const total = subtotal + tax;
    const subtotalEl = document.getElementById('subtotal');
    const taxEl = document.getElementById('tax');
    const totalEl = document.getElementById('total');
    if(subtotalEl) subtotalEl.textContent = formatPrice(subtotal) + ' DT';
    if(taxEl) taxEl.textContent = formatPrice(tax) + ' DT';
    if(totalEl) totalEl.textContent = formatPrice(total) + ' DT';
}

async function handleCheckout() {
    try {
        const formData = new FormData();
        formData.append('action', 'check_session');
        const response = await fetch('api/auth.php', { method: 'POST', body: formData });
        const data = await response.json();
        if (!data.success) {
            showMessage('Vous devez être connecté pour valider votre commande', 'error');
            setTimeout(() => { window.location.replace('login.html'); }, 2000);
            return;
        }
    } catch (error) {
        showMessage('Erreur de vérification de session', 'error');
        return;
    }

    const address = prompt('Entrez votre adresse de facturation :');
    if (!address || address.trim() === '') {
        showMessage('Adresse de facturation requise', 'error');
        return;
    }

    const cart = getCart();
    const subtotal = calculateTotal();
    const tax = subtotal * 0.20;
    const total = subtotal + tax;

    try {
        const formData = new FormData();
        formData.append('action', 'create');
        formData.append('adresse_facturation', address.trim());
        formData.append('total_prix', total.toFixed(2));
        cart.forEach((item, index) => {
            formData.append(`items[${index}][dataset_id]`, item.id);
            formData.append(`items[${index}][quantite]`, item.quantite);
            formData.append(`items[${index}][prix_unitaire]`, item.prix);
        });

        const response = await fetch('api/orders.php', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            showMessage('Commande validée avec succès !', 'success');
            localStorage.removeItem('datahub_cart');
            setTimeout(() => { window.location.replace('profile.html'); }, 2000);
        } else {
            showMessage(data.message || 'Erreur lors de la validation', 'error');
        }
    } catch (error) {
        showMessage('Erreur de connexion au serveur', 'error');
    }
}

async function handleLogout(e) {
    e.preventDefault();
    const formData = new FormData();
    formData.append('action', 'logout');
    await fetch('api/auth.php', { method: 'POST', body: formData });
    window.location.replace('login.html');
}

function getCart() {
    const cart = localStorage.getItem('datahub_cart');
    return cart ? JSON.parse(cart) : [];
}

function saveCart(cart) {
    localStorage.setItem('datahub_cart', JSON.stringify(cart));
}

function formatPrice(price) {
    return parseFloat(price).toFixed(2);
}

function showMessage(message, type = 'info') {
    const messageDiv = document.getElementById('message');
    if (messageDiv) {
        messageDiv.textContent = message;
        messageDiv.className = 'message ' + type;
        messageDiv.style.display = 'block';
        setTimeout(() => { messageDiv.style.display = 'none'; }, 5000);
    }
}