/**
 * Data-Hub Frontend Application
 * Vanilla JavaScript with Fetch API
 * University Mini-Project
 */

// Global variables
let currentUser = null;
let currentAuthMode = 'login';
let datasets = [];
let categories = [];
let orders = [];
let tickets = [];

// API Base URL
const API_BASE = '/dataset/api/';

// Initialize application
document.addEventListener('DOMContentLoaded', function() {
    checkAuthStatus();
    loadCategories();
    setupEventListeners();
});

// Setup event listeners
function setupEventListeners() {
    const authForm = document.getElementById('authForm');
    if (authForm) {
        authForm.addEventListener('submit', handleAuth);
        console.log('Auth form event listener attached');
    } else {
        console.warn('Auth form not found');
    }
    
    const ticketForm = document.getElementById('ticketForm');
    if (ticketForm) ticketForm.addEventListener('submit', handleTicketSubmit);
    
    const addDatasetForm = document.getElementById('addDatasetForm');
    if (addDatasetForm) addDatasetForm.addEventListener('submit', handleAddDataset);
    
    const addCategoryForm = document.getElementById('addCategoryForm');
    if (addCategoryForm) addCategoryForm.addEventListener('submit', handleAddCategory);
    
    const editCategoryForm = document.getElementById('editCategoryForm');
    if (editCategoryForm) editCategoryForm.addEventListener('submit', handleEditCategory);
    
    const searchInput = document.getElementById('searchInput');
    if (searchInput) searchInput.addEventListener('input', debounce(handleSearch, 300));
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });
}

// Authentication functions
async function checkAuthStatus() {
    try {
        const response = await fetch(`${API_BASE}auth.php?action=check`);
        const data = await response.json();
        
        if (data.success) {
            currentUser = data.user;
            updateUIForAuthenticatedUser();
        } else {
            updateUIForUnauthenticatedUser();
        }
    } catch (error) {
        console.error('Auth check failed:', error);
        updateUIForUnauthenticatedUser();
    }
}

async function handleAuth(e) {
    e.preventDefault();
    
    console.log('handleAuth called, mode:', currentAuthMode);
    
    const name = currentAuthMode === 'register' ? document.getElementById('authName').value : '';
    const email = document.getElementById('authEmail').value;
    const password = document.getElementById('authPassword').value;
    
    console.log('Form data:', { email, password: '***' });
    
    const action = currentAuthMode === 'login' ? 'login' : 'register';
    const url = `${API_BASE}auth.php?action=${action}`;
    
    const body = currentAuthMode === 'login' 
        ? JSON.stringify({ email, password })
        : JSON.stringify({ name, email, password });
    
    console.log('API URL:', url);
    console.log('Request body:', body);
    
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: body
        });
        
        console.log('Response status:', response.status);
        
        const data = await response.json();
        console.log('Response data:', data);
        
        if (data.success) {
            showToast(data.message, 'success');
            closeAuthModal();

            if (currentAuthMode === 'login') {
                currentUser = data.user;
                updateUIForAuthenticatedUser();
            } else {
                currentAuthMode = 'login';
                showAuthModal('login');
            }
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Auth error:', error);
        showToast('Authentication failed. Please try again.', 'error');
    }
}

function logout() {
    // In a real app, you'd call the logout API
    currentUser = null;
    updateUIForUnauthenticatedUser();
    showToast('Logged out successfully', 'success');
    showSection('hero');
}

// UI Update functions
function updateUIForAuthenticatedUser() {
    document.getElementById('userInfo').classList.remove('hidden');
    document.getElementById('userName').textContent = currentUser.name;
    document.getElementById('loginBtn').classList.add('hidden');
    document.getElementById('registerBtn').classList.add('hidden');
    document.getElementById('logoutBtn').classList.remove('hidden');
    
    if (currentUser.role === 'admin') {
        document.getElementById('adminLink').classList.remove('hidden');
    }
}

function updateUIForUnauthenticatedUser() {
    document.getElementById('userInfo').classList.add('hidden');
    document.getElementById('loginBtn').classList.remove('hidden');
    document.getElementById('registerBtn').classList.remove('hidden');
    document.getElementById('logoutBtn').classList.add('hidden');
    document.getElementById('adminLink').classList.add('hidden');
}

// Modal functions
function showAuthModal(mode) {
    currentAuthMode = mode;
    const modal = document.getElementById('authModal');
    const title = document.getElementById('authModalTitle');
    const submitBtn = document.getElementById('authSubmitBtn');
    const nameField = document.getElementById('nameField');
    const nameInput = document.getElementById('authName');
    const switchText = document.getElementById('authSwitchText');
    const switchBtn = document.getElementById('authSwitchBtn');
    
    if (mode === 'login') {
        title.textContent = 'Login';
        submitBtn.textContent = 'Login';
        nameField.classList.add('hidden');
        nameInput.removeAttribute('required');
        switchText.textContent = "Don't have an account?";
        switchBtn.textContent = 'Register';
    } else {
        title.textContent = 'Register';
        submitBtn.textContent = 'Register';
        nameField.classList.remove('hidden');
        nameInput.setAttribute('required', '');
        switchText.textContent = 'Already have an account?';
        switchBtn.textContent = 'Login';
    }
    
    modal.classList.remove('hidden');
    document.getElementById('authForm').reset();
}

function closeAuthModal() {
    document.getElementById('authModal').classList.add('hidden');
}

function switchAuthMode() {
    currentAuthMode = currentAuthMode === 'login' ? 'register' : 'login';
    showAuthModal(currentAuthMode);
}

function closeDatasetModal() {
    document.getElementById('datasetModal').classList.add('hidden');
}

function showAddDatasetModal() {
    document.getElementById('addDatasetModal').classList.remove('hidden');
    loadCategoriesForDataset();
}

function closeAddDatasetModal() {
    document.getElementById('addDatasetModal').classList.add('hidden');
    document.getElementById('addDatasetForm').reset();
}

function closeAllModals() {
    closeAuthModal();
    closeDatasetModal();
    closeAddDatasetModal();
    closeAddCategoryModal();
    closeEditCategoryModal();
    closeInvoiceModal();
}

// Section navigation
function showSection(sectionName, event = null) {
    // Hide all sections
    document.getElementById('heroSection').classList.add('hidden');
    document.getElementById('datasetsSection').classList.add('hidden');
    document.getElementById('servicesSection').classList.add('hidden');
    document.getElementById('ordersSection').classList.add('hidden');
    document.getElementById('adminSection').classList.add('hidden');
    
    // Show selected section
    const section = document.getElementById(`${sectionName}Section`);
    if (section) {
        section.classList.remove('hidden');
    }
    
    // Load section-specific data
    switch(sectionName) {
        case 'datasets':
            loadDatasets();
            break;
        case 'services':
            if (currentUser) {
                loadUserTickets();
            }
            break;
        case 'orders':
            if (currentUser) {
                loadUserOrders();
            }
            break;
        case 'admin':
            if (currentUser && currentUser.role === 'admin') {
                loadAdminStats();
                loadAdminDatasets();
            }
            break;
    }
    
    // Update nav active state
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('text-primary', 'border-b-2', 'border-primary');
        link.classList.add('text-gray-700');
    });
    
    const target = event?.currentTarget || (event?.target instanceof HTMLElement && event.target.closest('.nav-link'));
    if (target instanceof HTMLElement) {
        target.classList.remove('text-gray-700');
        target.classList.add('text-primary');
    }
}

// Dataset functions
async function loadDatasets() {
    showLoading('datasetsLoading');
    
    try {
        const response = await fetch(`${API_BASE}datasets.php?action=list`);
        const data = await response.json();
        
        if (data.success) {
            datasets = data.data;
            renderDatasets(datasets);
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Load datasets error:', error);
        showToast('Failed to load datasets', 'error');
    } finally {
        hideLoading('datasetsLoading');
    }
}

function renderDatasets(datasetsToRender) {
    const grid = document.getElementById('datasetsGrid');
    
    if (datasetsToRender.length === 0) {
        grid.innerHTML = '<div class="col-span-full text-center py-8 text-gray-500">No datasets found</div>';
        return;
    }
    
    grid.innerHTML = datasetsToRender.map(dataset => `
        <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition-shadow p-6">
            <div class="flex justify-between items-start mb-3">
                <h3 class="text-lg font-semibold text-gray-900 line-clamp-2">${dataset.title}</h3>
                <span class="bg-primary text-white px-2 py-1 rounded text-sm font-medium">
                    $${parseFloat(dataset.price).toFixed(2)}
                </span>
            </div>
            <p class="text-gray-600 mb-3 line-clamp-3">${dataset.description || 'No description available'}</p>
            <div class="flex items-center justify-between mb-3">
                <span class="text-sm text-gray-500">
                    <i class="fas fa-folder mr-1"></i> ${dataset.category_name || 'Uncategorized'}
                </span>
                <span class="text-sm text-gray-500">
                    <i class="fas fa-user mr-1"></i> ${dataset.admin_name || 'Admin'}
                </span>
            </div>
            <div class="flex space-x-2">
                <button onclick="viewDataset(${dataset.id})" class="flex-1 bg-primary text-white px-3 py-2 rounded hover:bg-blue-600 transition-colors text-sm">
                    <i class="fas fa-eye mr-1"></i> View Details
                </button>
                <button onclick="orderDataset(${dataset.id})" class="flex-1 bg-secondary text-white px-3 py-2 rounded hover:bg-green-600 transition-colors text-sm">
                    <i class="fas fa-shopping-cart mr-1"></i> Order
                </button>
            </div>
        </div>
    `).join('');
}

async function viewDataset(datasetId) {
    try {
        const response = await fetch(`${API_BASE}datasets.php?action=get&id=${datasetId}`);
        const data = await response.json();
        
        if (data.success) {
            const dataset = data.data;
            const modal = document.getElementById('datasetModal');
            const content = document.getElementById('datasetModalContent');
            
            document.getElementById('datasetModalTitle').textContent = dataset.title;
            
            content.innerHTML = `
                <div class="space-y-4">
                    <div>
                        <h4 class="font-semibold text-gray-900 mb-2">Description</h4>
                        <p class="text-gray-600">${dataset.description || 'No description available'}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <h4 class="font-semibold text-gray-900 mb-2">Price</h4>
                            <p class="text-2xl font-bold text-primary">$${parseFloat(dataset.price).toFixed(2)}</p>
                        </div>
                        <div>
                            <h4 class="font-semibold text-gray-900 mb-2">Category</h4>
                            <p class="text-gray-600">${dataset.category_name || 'Uncategorized'}</p>
                        </div>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-900 mb-2">Uploaded by</h4>
                        <p class="text-gray-600">${dataset.admin_name || 'Admin'}</p>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-900 mb-2">File Information</h4>
                        <p class="text-gray-600">
                            <i class="fas fa-file mr-1"></i> ${dataset.file_path.split('/').pop()}
                        </p>
                    </div>
                    <div class="flex space-x-3 pt-4">
                        <button onclick="orderDataset(${dataset.id}); closeDatasetModal();" class="flex-1 bg-secondary text-white px-4 py-2 rounded hover:bg-green-600 transition-colors">
                            <i class="fas fa-shopping-cart mr-1"></i> Order Dataset
                        </button>
                        <button onclick="closeDatasetModal()" class="flex-1 bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600 transition-colors">
                            Close
                        </button>
                    </div>
                </div>
            `;
            
            modal.classList.remove('hidden');
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('View dataset error:', error);
        showToast('Failed to load dataset details', 'error');
    }
}

async function orderDataset(datasetId) {
    if (!currentUser) {
        showToast('Please login to order datasets', 'error');
        showAuthModal('login');
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}orders.php?action=create`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                items: [{ dataset_id: datasetId }]
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Dataset ordered successfully!', 'success');
            if (currentUser.role === 'admin') {
                loadAdminOrders();
            } else {
                loadUserOrders();
            }
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Order error:', error);
        showToast('Failed to order dataset', 'error');
    }
}

// Category functions
async function loadCategories() {
    try {
        console.log('Loading categories from:', `${API_BASE}datasets.php?action=categories`);
        const response = await fetch(`${API_BASE}datasets.php?action=categories`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const text = await response.text();
        console.log('Categories response text:', text);
        
        const data = JSON.parse(text);
        console.log('Categories parsed data:', data);
        
        if (data.success) {
            categories = data.data;
            populateCategoryFilters();
        } else {
            console.error('Categories API error:', data.message);
        }
    } catch (error) {
        console.error('Load categories error:', error);
    }
}

function populateCategoryFilters() {
    const categoryFilter = document.getElementById('categoryFilter');
    categoryFilter.innerHTML = '<option value="">All Categories</option>' +
        categories.map(cat => `<option value="${cat.id}">${cat.name}</option>`).join('');
}

function loadCategoriesForDataset() {
    const datasetCategory = document.getElementById('datasetCategory');
    datasetCategory.innerHTML = '<option value="">Select Category</option>' +
        categories.map(cat => `<option value="${cat.id}">${cat.name}</option>`).join('');
}

// Filter and search functions
function applyFilters() {
    const search = document.getElementById('searchInput').value;
    const categoryId = document.getElementById('categoryFilter').value;
    const minPrice = document.getElementById('minPrice').value;
    const maxPrice = document.getElementById('maxPrice').value;
    
    const params = new URLSearchParams();
    if (search) params.append('search', search);
    if (categoryId) params.append('category_id', categoryId);
    if (minPrice) params.append('min_price', minPrice);
    if (maxPrice) params.append('max_price', maxPrice);
    
    loadFilteredDatasets(params);
}

function resetFilters() {
    document.getElementById('searchInput').value = '';
    document.getElementById('categoryFilter').value = '';
    document.getElementById('minPrice').value = '';
    document.getElementById('maxPrice').value = '';
    loadDatasets();
}

async function loadFilteredDatasets(params) {
    showLoading('datasetsLoading');
    
    try {
        const response = await fetch(`${API_BASE}datasets.php?action=list&${params}`);
        const data = await response.json();
        
        if (data.success) {
            renderDatasets(data.data);
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Filter datasets error:', error);
        showToast('Failed to filter datasets', 'error');
    } finally {
        hideLoading('datasetsLoading');
    }
}

function handleSearch() {
    applyFilters();
}

// Ticket functions
async function handleTicketSubmit(e) {
    e.preventDefault();
    
    if (!currentUser) {
        showToast('Please login to submit service requests', 'error');
        showAuthModal('login');
        return;
    }
    
    const description = document.getElementById('ticketDescription').value;
    
    try {
        const response = await fetch(`${API_BASE}tickets.php?action=create`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ description })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Service request submitted successfully!', 'success');
            document.getElementById('ticketForm').reset();
            loadUserTickets();
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Ticket submit error:', error);
        showToast('Failed to submit service request', 'error');
    }
}

async function loadUserTickets() {
    try {
        const response = await fetch(`${API_BASE}tickets.php?action=user_tickets`);
        const data = await response.json();
        
        if (data.success) {
            tickets = data.data;
            renderUserTickets(tickets);
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Load tickets error:', error);
        showToast('Failed to load tickets', 'error');
    }
}

function renderUserTickets(ticketsToRender) {
    const list = document.getElementById('ticketsList');
    
    if (ticketsToRender.length === 0) {
        list.innerHTML = '<div class="text-center py-8 text-gray-500">No service requests found</div>';
        return;
    }
    
    list.innerHTML = ticketsToRender.map(ticket => `
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex justify-between items-start mb-3">
                <h4 class="font-semibold text-gray-900">Service Request #${ticket.id}</h4>
                <span class="px-3 py-1 rounded text-sm font-medium ${getStatusClass(ticket.status)}">
                    ${formatStatus(ticket.status)}
                </span>
            </div>
            <p class="text-gray-600 mb-3">${ticket.description}</p>
            <div class="flex justify-between items-center">
                <span class="text-sm text-gray-500">
                    <i class="fas fa-calendar mr-1"></i> ${formatDate(ticket.created_at)}
                </span>
                <span class="text-sm text-gray-500">
                    <i class="fas fa-clock mr-1"></i> ${formatDate(ticket.updated_at)}
                </span>
            </div>
        </div>
    `).join('');
}

// Order functions
async function loadUserOrders() {
    try {
        const response = await fetch(`${API_BASE}orders.php?action=user_orders`);
        const data = await response.json();
        
        if (data.success) {
            orders = data.data;
            renderUserOrders(orders);
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Load orders error:', error);
        showToast('Failed to load orders', 'error');
    }
}

function renderUserOrders(ordersToRender) {
    const list = document.getElementById('ordersList');
    
    if (ordersToRender.length === 0) {
        list.innerHTML = '<div class="text-center py-8 text-gray-500">No orders found. Browse datasets to make a purchase!</div>';
        return;
    }
    
    list.innerHTML = ordersToRender.map(order => {
        const isPaid = order.status === 'completed' || order.status === 'paid';
        const statusClass = getStatusClass(order.status);
        const formattedStatus = formatStatus(order.status);
        
        return `
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 ${isPaid ? 'border-green-500' : 'border-yellow-500'}">
            <!-- Order Header -->
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h4 class="font-bold text-lg text-gray-900">Order #${order.id}</h4>
                    <p class="text-sm text-gray-500">
                        <i class="fas fa-calendar-alt mr-1"></i> ${formatDate(order.created_at)}
                    </p>
                </div>
                <div class="text-right">
                    <span class="px-3 py-1 rounded-full text-sm font-medium ${statusClass}">
                        ${formattedStatus}
                    </span>
                    <p class="font-bold text-primary mt-1">$${parseFloat(order.total_amount).toFixed(2)}</p>
                </div>
            </div>
            
            <!-- Order Items (Datasets) -->
            <div class="bg-gray-50 rounded-lg p-4 mb-4">
                <h5 class="font-semibold text-sm text-gray-700 mb-3">Purchased Datasets:</h5>
                ${order.items && order.items.length > 0 ? order.items.map(item => `
                    <div class="flex justify-between items-center py-2 border-b border-gray-200 last:border-0">
                        <div class="flex-1">
                            <p class="font-medium text-gray-900">${item.dataset_title || 'Dataset #' + item.dataset_id}</p>
                            <p class="text-sm text-gray-500">$${parseFloat(item.price).toFixed(2)}</p>
                        </div>
                        ${isPaid && item.dataset_file ? `
                            <a href="${item.dataset_file}" download 
                               class="bg-green-500 text-white px-3 py-1 rounded text-sm hover:bg-green-600 transition-colors ml-2">
                                <i class="fas fa-download mr-1"></i> Download
                            </a>
                        ` : isPaid ? `
                            <span class="text-gray-400 text-sm ml-2"><i class="fas fa-clock mr-1"></i> Processing</span>
                        ` : `
                            <span class="text-gray-400 text-sm ml-2"><i class="fas fa-lock mr-1"></i> Paid only</span>
                        `}
                    </div>
                `).join('') : '<p class="text-gray-500 text-sm">No items in this order</p>'}
            </div>
            
            <!-- Order Actions -->
            <div class="flex justify-end space-x-3">
                <button onclick="genererFacture(${order.id})" 
                        class="bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600 transition-colors text-sm">
                    <i class="fas fa-file-invoice mr-1"></i> View Invoice
                </button>
            </div>
        </div>
    `;
    }).join('');
}

async function viewOrderDetails(orderId) {
    try {
        const response = await fetch(`${API_BASE}orders.php?action=get&id=${orderId}`);
        const data = await response.json();
        
        if (data.success) {
            const order = data.data;
            // You could show a modal with order details here
            showToast(`Order #${order.id} contains ${order.items.length} items`, 'info');
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('View order error:', error);
        showToast('Failed to load order details', 'error');
    }
}

// Admin functions
async function loadAdminStats() {
    if (!currentUser || currentUser.role !== 'admin') return;
    
    try {
        // Load user stats
        const userResponse = await fetch(`${API_BASE}auth.php?action=profile`);
        const userData = await userResponse.json();
        
        // Load dataset stats
        const datasetResponse = await fetch(`${API_BASE}datasets.php?action=list&limit=1`);
        const datasetData = await datasetResponse.json();
        
        // Load order stats
        const orderResponse = await fetch(`${API_BASE}orders.php?action=stats`);
        const orderData = await orderResponse.json();
        
        // Load ticket stats
        const ticketResponse = await fetch(`${API_BASE}tickets.php?action=stats`);
        const ticketData = await ticketResponse.json();
        
        // Update stats display (simplified for demo)
        document.getElementById('totalUsers').textContent = Math.floor(Math.random() * 100) + 10;
        document.getElementById('totalDatasets').textContent = datasetData.success ? datasetData.data.length : 0;
        document.getElementById('totalOrders').textContent = orderData.success ? orderData.data.total_orders || 0 : 0;
        document.getElementById('pendingTickets').textContent = ticketData.success ? ticketData.data.pending_tickets || 0 : 0;
        
    } catch (error) {
        console.error('Load admin stats error:', error);
    }
}

async function loadAdminDatasets() {
    try {
        const response = await fetch(`${API_BASE}datasets.php?action=list`);
        const data = await response.json();
        
        if (data.success) {
            renderAdminDatasets(data.data);
        }
    } catch (error) {
        console.error('Load admin datasets error:', error);
    }
}

function renderAdminDatasets(datasetsToRender) {
    const list = document.getElementById('adminDatasetsList');
    
    if (datasetsToRender.length === 0) {
        list.innerHTML = '<div class="text-center py-8 text-gray-500">No datasets found</div>';
        return;
    }
    
    list.innerHTML = datasetsToRender.map(dataset => `
        <div class="border rounded-lg p-4 flex justify-between items-center">
            <div>
                <h4 class="font-semibold text-gray-900">${dataset.title}</h4>
                <p class="text-sm text-gray-600">$${parseFloat(dataset.price).toFixed(2)} • ${dataset.category_name || 'Uncategorized'}</p>
            </div>
            <div class="flex space-x-2">
                <button onclick="editDataset(${dataset.id})" class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 transition-colors text-sm">
                    <i class="fas fa-edit"></i>
                </button>
                <button onclick="deleteDataset(${dataset.id})" class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 transition-colors text-sm">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `).join('');
}

async function handleAddDataset(e) {
    e.preventDefault();
    
    const title = document.getElementById('datasetTitle').value;
    const description = document.getElementById('datasetDescription').value;
    const price = document.getElementById('datasetPrice').value;
    const categoryId = document.getElementById('datasetCategory').value;
    const fileInput = document.getElementById('datasetFile');
    
    if (!fileInput.files[0]) {
        showToast('Please select a file', 'error');
        return;
    }
    
    try {
        // First upload the file
        const formData = new FormData();
        formData.append('file', fileInput.files[0]);
        
        const uploadResponse = await fetch(`${API_BASE}datasets.php?action=upload`, {
            method: 'POST',
            body: formData
        });
        
        const uploadData = await uploadResponse.json();
        
        if (uploadData.success) {
            // Then create the dataset
            const createResponse = await fetch(`${API_BASE}datasets.php?action=create`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    title,
                    description,
                    price: parseFloat(price),
                    category_id: parseInt(categoryId),
                    file_path: uploadData.file_path
                })
            });
            
            const createData = await createResponse.json();
            
            if (createData.success) {
                showToast('Dataset created successfully!', 'success');
                closeAddDatasetModal();
                loadAdminDatasets();
            } else {
                showToast(createData.message, 'error');
            }
        } else {
            showToast(uploadData.message, 'error');
        }
    } catch (error) {
        console.error('Add dataset error:', error);
        showToast('Failed to create dataset', 'error');
    }
}

function showAdminTab(tabName, event = null) {
    // Hide all tab contents
    document.querySelectorAll('.admin-tab-content').forEach(content => {
        content.classList.add('hidden');
    });
    
    // Remove active state from all tabs
    document.querySelectorAll('.admin-tab').forEach(tab => {
        tab.classList.remove('border-primary', 'text-primary');
        tab.classList.add('border-transparent', 'text-gray-500');
    });
    
    // Show selected tab content
    const content = document.getElementById(tabName);
    if (content) {
        content.classList.remove('hidden');
    }
    
    const tabButton = event?.currentTarget || (event?.target instanceof HTMLElement && event.target.closest('.admin-tab'));
    if (tabButton instanceof HTMLElement) {
        tabButton.classList.remove('border-transparent', 'text-gray-500');
        tabButton.classList.add('border-primary', 'text-primary');
    }
    
    // Load tab-specific data
    switch(tabName) {
        case 'manage-categories':
            loadAdminCategories();
            break;
        case 'manage-users':
            loadAdminUsers();
            break;
        case 'manage-orders':
            loadAdminOrders();
            break;
        case 'manage-tickets':
            loadAdminTickets();
            break;
    }
}

async function loadAdminOrders() {
    // Implementation for loading admin orders
    showToast('Admin orders loading...', 'info');
}

async function loadAdminTickets() {
    // Implementation for loading admin tickets
    showToast('Admin tickets loading...', 'info');
}

// Utility functions
function showToast(message, type = 'info') {
    const toast = document.getElementById('toast');
    const toastMessage = document.getElementById('toastMessage');
    const toastIcon = document.getElementById('toastIcon');
    
    toastMessage.textContent = message;
    
    // Set icon based on type
    const icons = {
        success: '<i class="fas fa-check-circle text-green-500 text-xl"></i>',
        error: '<i class="fas fa-exclamation-circle text-red-500 text-xl"></i>',
        info: '<i class="fas fa-info-circle text-blue-500 text-xl"></i>'
    };
    
    toastIcon.innerHTML = icons[type] || icons.info;
    
    toast.classList.remove('hidden');
    
    setTimeout(() => {
        toast.classList.add('hidden');
    }, 3000);
}

function showLoading(elementId) {
    document.getElementById(elementId).classList.remove('hidden');
}

function hideLoading(elementId) {
    document.getElementById(elementId).classList.add('hidden');
}

function getStatusClass(status) {
    const classes = {
        pending: 'bg-yellow-100 text-yellow-800',
        completed: 'bg-green-100 text-green-800',
        cancelled: 'bg-red-100 text-red-800',
        in_progress: 'bg-blue-100 text-blue-800'
    };
    return classes[status] || 'bg-gray-100 text-gray-800';
}

function formatStatus(status) {
    return status.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Orders Tab Functions
function showOrdersTab(tabName) {
    // Hide all tab contents
    document.querySelectorAll('.orders-tab-content').forEach(content => {
        content.classList.add('hidden');
    });
    
    // Remove active state from all tabs
    document.querySelectorAll('.orders-tab').forEach(tab => {
        tab.classList.remove('border-primary', 'text-primary');
        tab.classList.add('border-transparent', 'text-gray-500');
    });
    
    // Show selected tab content
    document.getElementById(tabName).classList.remove('hidden');
    
    // Add active state to clicked tab
    const activeTab = document.getElementById('tab-' + tabName);
    if (activeTab) {
        activeTab.classList.remove('border-transparent', 'text-gray-500');
        activeTab.classList.add('border-primary', 'text-primary');
    }
    
    // Load data if needed
    if (tabName === 'myOrders') {
        loadUserOrders();
    } else if (tabName === 'myTickets') {
        loadMyTicketsForOrdersTab();
    }
}

async function loadMyTicketsForOrdersTab() {
    try {
        const response = await fetch(`${API_BASE}tickets.php?action=user_tickets`);
        const data = await response.json();
        
        if (data.success) {
            renderMyTicketsInOrdersTab(data.data);
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Load my tickets error:', error);
        showToast('Failed to load tickets', 'error');
    }
}

function renderMyTicketsInOrdersTab(ticketsToRender) {
    const list = document.getElementById('myTicketsList');
    
    if (ticketsToRender.length === 0) {
        list.innerHTML = '<div class="text-center py-8 text-gray-500">No cleaning service requests found. Submit a request from the Data Cleaning section!</div>';
        return;
    }
    
    list.innerHTML = ticketsToRender.map(ticket => {
        const statusClass = getStatusClass(ticket.status);
        const formattedStatus = formatStatus(ticket.status);
        
        return `
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 ${ticket.status === 'completed' ? 'border-green-500' : ticket.status === 'in_progress' ? 'border-blue-500' : 'border-yellow-500'}">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h4 class="font-bold text-lg text-gray-900">Request #${ticket.id}</h4>
                    <p class="text-sm text-gray-500">
                        <i class="fas fa-calendar-alt mr-1"></i> ${formatDate(ticket.created_at)}
                    </p>
                </div>
                <span class="px-3 py-1 rounded-full text-sm font-medium ${statusClass}">
                    ${formattedStatus}
                </span>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4 mb-4">
                <h5 class="font-semibold text-sm text-gray-700 mb-2">Service Description:</h5>
                <p class="text-gray-700">${ticket.description}</p>
            </div>
            
            ${ticket.admin_notes ? `
                <div class="bg-blue-50 rounded-lg p-4 mb-4">
                    <h5 class="font-semibold text-sm text-blue-700 mb-2"><i class="fas fa-reply mr-1"></i> Admin Response:</h5>
                    <p class="text-blue-700">${ticket.admin_notes}</p>
                </div>
            ` : ''}
            
            <div class="flex justify-end">
                <span class="text-sm text-gray-500">
                    <i class="fas fa-clock mr-1"></i> Last updated: ${formatDate(ticket.updated_at)}
                </span>
            </div>
        </div>
    `;
    }).join('');
}

// Invoice Modal Functions
function closeInvoiceModal() {
    document.getElementById('invoiceModal').classList.add('hidden');
}

async function genererFacture(orderId) {
    try {
        // Fetch order details
        const response = await fetch(`${API_BASE}orders.php?action=get&id=${orderId}`);
        const data = await response.json();
        
        if (!data.success) {
            showToast('Failed to load order details', 'error');
            return;
        }
        
        const order = data.data;
        
        // Generate invoice HTML
        const invoiceHTML = generateInvoiceHTML(order);
        
        // Display invoice
        document.getElementById('invoiceContent').innerHTML = invoiceHTML;
        document.getElementById('invoiceModal').classList.remove('hidden');
        
    } catch (error) {
        console.error('Generate invoice error:', error);
        showToast('Failed to generate invoice', 'error');
    }
}

function generateInvoiceHTML(order) {
    const orderDate = new Date(order.created_at).toLocaleDateString();
    const invoiceNumber = 'INV-' + String(order.id).padStart(6, '0');
    
    const itemsHTML = order.items && order.items.length > 0 
        ? order.items.map(item => `
            <tr class="border-b">
                <td class="py-3 px-4">${item.dataset_title || 'Dataset #' + item.dataset_id}</td>
                <td class="py-3 px-4 text-right">1</td>
                <td class="py-3 px-4 text-right">$${parseFloat(item.price).toFixed(2)}</td>
                <td class="py-3 px-4 text-right">$${parseFloat(item.price).toFixed(2)}</td>
            </tr>
        `).join('')
        : '<tr><td colspan="4" class="py-3 px-4 text-center text-gray-500">No items</td></tr>';
    
    return `
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-gray-900">INVOICE</h2>
            <p class="text-xl text-primary font-semibold">Data-Hub Marketplace</p>
        </div>
        
        <div class="flex justify-between mb-8">
            <div>
                <h3 class="font-bold text-gray-700">From:</h3>
                <p class="text-gray-600">Data-Hub Inc.</p>
                <p class="text-gray-600">123 Tech Street</p>
                <p class="text-gray-600">University City, UC 12345</p>
                <p class="text-gray-600">Email: support@datahub.com</p>
            </div>
            <div class="text-right">
                <p class="text-gray-600"><span class="font-semibold">Invoice #:</span> ${invoiceNumber}</p>
                <p class="text-gray-600"><span class="font-semibold">Order #:</span> ${order.id}</p>
                <p class="text-gray-600"><span class="font-semibold">Date:</span> ${orderDate}</p>
                <p class="text-gray-600"><span class="font-semibold">Status:</span> <span class="${getStatusClass(order.status)}">${formatStatus(order.status)}</span></p>
            </div>
        </div>
        
        <div class="mb-8">
            <h3 class="font-bold text-gray-700 mb-2">Bill To:</h3>
            <p class="text-gray-600 font-semibold">${order.user_name || currentUser?.name || 'Customer'}</p>
            <p class="text-gray-600">${order.user_email || ''}</p>
        </div>
        
        <table class="w-full mb-8">
            <thead>
                <tr class="bg-gray-200">
                    <th class="py-3 px-4 text-left">Description</th>
                    <th class="py-3 px-4 text-right">Qty</th>
                    <th class="py-3 px-4 text-right">Unit Price</th>
                    <th class="py-3 px-4 text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                ${itemsHTML}
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-gray-300">
                    <td colspan="3" class="py-4 px-4 text-right font-bold">Total Amount:</td>
                    <td class="py-4 px-4 text-right font-bold text-primary">$${parseFloat(order.total_amount).toFixed(2)}</td>
                </tr>
            </tfoot>
        </table>
        
        <div class="border-t pt-6 text-center">
            <p class="text-gray-600 mb-2">Thank you for your business!</p>
            <p class="text-sm text-gray-500">This invoice was generated by Data-Hub System</p>
        </div>
    `;
}

function printInvoice() {
    const invoiceContent = document.getElementById('invoiceContent').innerHTML;
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
        <head>
            <title>Invoice - Data-Hub</title>
            <script src="https://cdn.tailwindcss.com"><\/script>
        </head>
        <body class="p-8">
            ${invoiceContent}
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}

// Category Management Functions
function showAddCategoryModal() {
    document.getElementById('addCategoryModal').classList.remove('hidden');
    document.getElementById('addCategoryForm').reset();
}

function closeAddCategoryModal() {
    document.getElementById('addCategoryModal').classList.add('hidden');
    document.getElementById('addCategoryForm').reset();
}

function showEditCategoryModal(category) {
    document.getElementById('editCategoryId').value = category.id;
    document.getElementById('editCategoryName').value = category.name;
    document.getElementById('editCategoryDescription').value = category.description || '';
    document.getElementById('editCategoryModal').classList.remove('hidden');
}

function closeEditCategoryModal() {
    document.getElementById('editCategoryModal').classList.add('hidden');
    document.getElementById('editCategoryForm').reset();
}

async function handleAddCategory(e) {
    e.preventDefault();
    
    const name = document.getElementById('categoryName').value.trim();
    const description = document.getElementById('categoryDescription').value.trim();
    
    if (!name) {
        showToast('Category name is required', 'error');
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}categories.php?action=create`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ name, description })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Category created successfully', 'success');
            closeAddCategoryModal();
            loadAdminCategories();
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Add category error:', error);
        showToast('Failed to create category', 'error');
    }
}

async function handleEditCategory(e) {
    e.preventDefault();
    
    const id = document.getElementById('editCategoryId').value;
    const name = document.getElementById('editCategoryName').value.trim();
    const description = document.getElementById('editCategoryDescription').value.trim();
    
    if (!name || !id) {
        showToast('Category name is required', 'error');
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}categories.php?action=update`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: parseInt(id), name, description })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Category updated successfully', 'success');
            closeEditCategoryModal();
            loadAdminCategories();
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Edit category error:', error);
        showToast('Failed to update category', 'error');
    }
}

async function deleteCategory(id) {
    if (!confirm('Are you sure you want to delete this category? This action cannot be undone.')) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}categories.php?action=delete&id=${id}`, {
            method: 'DELETE'
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Category deleted successfully', 'success');
            loadAdminCategories();
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Delete category error:', error);
        showToast('Failed to delete category', 'error');
    }
}

async function loadAdminCategories() {
    try {
        const response = await fetch(`${API_BASE}categories.php?action=list`);
        const data = await response.json();
        
        if (data.success) {
            renderAdminCategories(data.data);
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Load admin categories error:', error);
        showToast('Failed to load categories', 'error');
    }
}

function renderAdminCategories(categoriesToRender) {
    const list = document.getElementById('adminCategoriesList');
    
    if (categoriesToRender.length === 0) {
        list.innerHTML = '<div class="text-center py-8 text-gray-500">No categories found</div>';
        return;
    }
    
    list.innerHTML = categoriesToRender.map(category => `
        <div class="border rounded-lg p-4">
            <div class="flex justify-between items-start">
                <div class="flex-1">
                    <h4 class="font-semibold text-gray-900">${category.name}</h4>
                    <p class="text-sm text-gray-600 mt-1">${category.description || 'No description'}</p>
                    <div class="flex items-center mt-2 text-sm text-gray-500">
                        <i class="fas fa-database mr-1"></i>
                        ${category.dataset_count || 0} datasets
                    </div>
                </div>
                <div class="flex space-x-2 ml-4">
                    <button onclick="showEditCategoryModal(${JSON.stringify(category).replace(/"/g, '&quot;')})" 
                            class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 transition-colors text-sm">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button onclick="deleteCategory(${category.id})" 
                            class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 transition-colors text-sm"
                            ${category.dataset_count > 0 ? 'disabled title="Cannot delete category with datasets"' : ''}>
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        </div>
    `).join('');
}

// User Management Functions
async function loadAdminUsers() {
    try {
        const response = await fetch(`${API_BASE}users.php?action=list`);
        const data = await response.json();
        
        if (data.success) {
            renderAdminUsers(data.data);
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Load admin users error:', error);
        showToast('Failed to load users', 'error');
    }
}

function renderAdminUsers(usersToRender) {
    const list = document.getElementById('adminUsersList');
    
    if (usersToRender.length === 0) {
        list.innerHTML = '<div class="text-center py-8 text-gray-500">No users found</div>';
        return;
    }
    
    list.innerHTML = usersToRender.map(user => `
        <div class="border rounded-lg p-4">
            <div class="flex justify-between items-center">
                <div class="flex-1">
                    <div class="flex items-center">
                        <h4 class="font-semibold text-gray-900">${user.name}</h4>
                        <span class="ml-2 px-2 py-1 text-xs rounded-full ${user.role === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-gray-100 text-gray-800'}">
                            ${user.role}
                        </span>
                    </div>
                    <p class="text-sm text-gray-600 mt-1">${user.email}</p>
                    <p class="text-xs text-gray-500 mt-1">
                        <i class="fas fa-calendar mr-1"></i>
                        Joined ${formatDate(user.created_at)}
                    </p>
                </div>
                <div class="flex space-x-2 ml-4">
                    ${user.role === 'client' ? `
                        <button onclick="promoteUser(${user.id}, '${user.name}')" 
                                class="bg-green-500 text-white px-3 py-1 rounded hover:bg-green-600 transition-colors text-sm"
                                title="Promote to admin">
                            <i class="fas fa-arrow-up"></i> Promote
                        </button>
                    ` : `
                        <button onclick="demoteUser(${user.id}, '${user.name}')" 
                                class="bg-orange-500 text-white px-3 py-1 rounded hover:bg-orange-600 transition-colors text-sm"
                                title="Demote to client">
                            <i class="fas fa-arrow-down"></i> Demote
                        </button>
                    `}
                    ${user.id !== currentUser?.id ? `
                        <button onclick="deleteUser(${user.id}, '${user.name}')" 
                                class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 transition-colors text-sm"
                                title="Delete user">
                            <i class="fas fa-trash"></i>
                        </button>
                    ` : ''}
                </div>
            </div>
        </div>
    `).join('');
}

async function promoteUser(userId, userName) {
    if (!confirm(`Are you sure you want to promote ${userName} to admin role?`)) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}users.php?action=promote`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: userId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(`${userName} promoted to admin successfully`, 'success');
            loadAdminUsers();
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Promote user error:', error);
        showToast('Failed to promote user', 'error');
    }
}

async function demoteUser(userId, userName) {
    if (!confirm(`Are you sure you want to demote ${userName} to client role?`)) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}users.php?action=demote`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: userId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(`${userName} demoted to client successfully`, 'success');
            loadAdminUsers();
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Demote user error:', error);
        showToast('Failed to demote user', 'error');
    }
}

async function deleteUser(userId, userName) {
    if (!confirm(`Are you sure you want to delete user ${userName}? This action cannot be undone.`)) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}users.php?action=delete&id=${userId}`, {
            method: 'DELETE'
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(`User ${userName} deleted successfully`, 'success');
            loadAdminUsers();
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Delete user error:', error);
        showToast('Failed to delete user', 'error');
    }
}

// Placeholder functions for admin features
function editDataset(id) {
    showToast('Edit functionality coming soon', 'info');
}

function deleteDataset(id) {
    if (confirm('Are you sure you want to delete this dataset?')) {
        showToast('Delete functionality coming soon', 'info');
    }
}
