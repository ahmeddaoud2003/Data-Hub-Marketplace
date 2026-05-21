/**
 * Data-Hub - Catalogue Logic
 */

let currentPage = 1;
let totalPages = 1;
let selectedCategories = [];
let maxPrice = 1000;
let searchQuery = '';

document.addEventListener('DOMContentLoaded', function() {
    loadCategories();
    loadDatasets();

    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                searchQuery = this.value.trim();
                currentPage = 1;
                loadDatasets();
            }, 300);
        });
    }

    const priceSlider = document.getElementById('price-slider');
    if (priceSlider) {
        priceSlider.addEventListener('input', function() {
            maxPrice = parseInt(this.value);
            document.getElementById('price-max-display').textContent = maxPrice + ' DT';
            currentPage = 1;
            loadDatasets();
        });
    }

    const resetBtn = document.getElementById('reset-filters');
    if (resetBtn) resetBtn.addEventListener('click', resetFilters);

    const prevBtn = document.getElementById('prev-page');
    const nextBtn = document.getElementById('next-page');
    
    if (prevBtn) prevBtn.addEventListener('click', () => { if (currentPage > 1) { currentPage--; loadDatasets(); } });
    if (nextBtn) nextBtn.addEventListener('click', () => { if (currentPage < totalPages) { currentPage++; loadDatasets(); } });
});

async function loadCategories() {
    const container = document.getElementById('categories-container');
    try {
        const formData = new FormData();
        formData.append('action', 'get_categories');
        const response = await fetch('api/datasets.php', { method: 'POST', body: formData });
        const data = await response.json();
        
        if (data.success) {
            container.innerHTML = data.categories.map(cat => `
                <label class="category-checkbox">
                    <input type="checkbox" value="${cat.categorie}">
                    ${cat.categorie}
                    <span class="category-count">${cat.count}</span>
                </label>
            `).join('');
            
            container.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
                checkbox.addEventListener('change', () => {
                    const checkboxes = document.querySelectorAll('#categories-container input[type="checkbox"]:checked');
                    selectedCategories = Array.from(checkboxes).map(cb => cb.value);
                    currentPage = 1;
                    loadDatasets();
                });
            });
        }
    } catch (error) {
        container.innerHTML = '<p style="color:red; font-size:12px;">Erreur de chargement</p>';
    }
}

async function loadDatasets() {
    const container = document.getElementById('datasets-grid');
    const pagination = document.getElementById('pagination');
    container.innerHTML = '<div class="loader"><div class="spinner"></div></div>';
    
    try {
        const formData = new FormData();
        formData.append('action', 'get_all');
        formData.append('page', currentPage);
        formData.append('limit', 9);
        if (selectedCategories.length > 0) formData.append('categorie', selectedCategories[0]);
        if (searchQuery) formData.append('search', searchQuery);
        if (maxPrice > 0) formData.append('prix_max', maxPrice);
        
        const response = await fetch('api/datasets.php', { method: 'POST', body: formData });
        const data = await response.json();
        
        if (data.success) {
            currentPage = data.pagination.page;
            totalPages = data.pagination.total_pages;
            
            if (data.datasets.length === 0) {
                container.innerHTML = `<div style="grid-column: 1/-1; text-align:center; padding:40px; background:var(--bg-glass); border-radius:var(--radius-lg);">
                    <h3 style="margin-bottom:10px;">Aucun dataset trouvé 🥲</h3>
                    <p style="color:var(--text-secondary); margin-bottom:20px;">Modifiez vos filtres ou la barre de recherche.</p>
                    <button onclick="resetFilters()" class="btn btn-primary">Réinitialiser les filtres</button>
                </div>`;
                pagination.style.display = 'none';
                return;
            }
            
            container.innerHTML = data.datasets.map(dataset => createDatasetCard(dataset)).join('');
            
            document.getElementById('current-page').textContent = currentPage;
            document.getElementById('total-pages').textContent = totalPages;
            document.getElementById('prev-page').disabled = currentPage === 1;
            document.getElementById('next-page').disabled = currentPage === totalPages;
            pagination.style.display = 'flex';
        } else {
            container.innerHTML = `<p style="grid-column:1/-1; color:red;">${data.message}</p>`;
            pagination.style.display = 'none';
        }
    } catch (error) {
        container.innerHTML = `<p style="grid-column:1/-1; color:red;">Erreur lors du chargement avec le serveur.</p>`;
    }
}

function createDatasetCard(dataset) {
    // ✅ All datasets use the same default image: assets/images/dataset.jpg
    const thumbnailUrl = 'assets/images/dataset.jpg';
    
    const cart = JSON.parse(localStorage.getItem('datahub_cart') || '[]');
    const isInCart = cart.some(item => item.id == dataset.id);
    
    return `
        <div class="dataset-card">
            <img src="${thumbnailUrl}" alt="${dataset.titre}" class="dataset-thumbnail" onerror="this.style.display='none'">
            <div class="dataset-content">
                <span class="dataset-category">${dataset.categorie}</span>
                <h3 class="dataset-title">${dataset.titre}</h3>
                <p class="dataset-description">${dataset.description}</p>
                <div class="dataset-meta">
                    <span style="background:var(--bg-secondary); padding:4px 8px; border-radius:6px;">📊 ${Number(dataset.nb_lignes).toLocaleString('fr-FR')} lignes</span>
                    <span style="background:var(--bg-secondary); padding:4px 8px; border-radius:6px;">💾 ${dataset.taille_mo} Mo</span>
                </div>
                <div class="dataset-footer">
                    <div class="dataset-price">${parseFloat(dataset.prix).toFixed(2)} DT</div>
                    <button class="${isInCart ? 'btn btn-secondary' : 'btn btn-primary'}" 
                        onclick="addToCart(${dataset.id}, '${dataset.titre.replace(/'/g, "\\'")}', ${dataset.prix})"
                        ${isInCart ? 'disabled' : ''} style="padding: 10px 16px;">
                        ${isInCart ? '✓ Ajouté' : '➕ Panier'}
                    </button>
                </div>
            </div>
        </div>
    `;
}

function addToCart(datasetId, titre, prix) {
    const cart = JSON.parse(localStorage.getItem('datahub_cart') || '[]');
    if (cart.some(item => item.id == datasetId)) return;
    
    cart.push({ id: datasetId, titre: titre, prix: parseFloat(prix), quantite: 1 });
    localStorage.setItem('datahub_cart', JSON.stringify(cart));
    
    // Update badge
    if (typeof updateCartBadge === 'function') updateCartBadge();
    
    loadDatasets(); // Refresh buttons
    
    // Toast notification
    const toast = document.createElement('div');
    toast.style.cssText = `position:fixed; bottom:30px; right:30px; background:var(--success-color); color:white; padding:16px 24px; border-radius:12px; box-shadow:var(--shadow-lg); z-index:1000; font-weight:600; transform:translateY(100px); opacity:0; transition:all 0.4s cubic-bezier(0.4, 0, 0.2, 1);`;
    toast.innerHTML = `🛍️ Dataset ajouté au panier !`;
    document.body.appendChild(toast);
    
    setTimeout(() => { toast.style.transform = 'translateY(0)'; toast.style.opacity = '1'; }, 10);
    setTimeout(() => { toast.style.transform = 'translateY(100px)'; toast.style.opacity = '0'; }, 3000);
    setTimeout(() => { toast.remove(); }, 3500);
}

function resetFilters() {
    selectedCategories = []; maxPrice = 1000; searchQuery = ''; currentPage = 1;
    document.getElementById('search-input').value = '';
    document.getElementById('price-slider').value = 1000;
    document.getElementById('price-max-display').textContent = '1000 DT';
    document.querySelectorAll('#categories-container input[type="checkbox"]').forEach(cb => cb.checked = false);
    loadDatasets();
}