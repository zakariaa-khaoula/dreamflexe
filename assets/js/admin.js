/* ========================================
   Dream Flexe - Admin JavaScript
   Gestion de l'espace administrateur
   ======================================== */

// ========== Authentification Admin ==========
class AdminAuth {
    static STORAGE_KEY = 'dreamflex_admin_session';
    
    static login(password) {
        const adminPassword = localStorage.getItem('dreamflex_admin_pass') || 'Admin@DreamFlex2024';
        if (password === adminPassword) {
            const session = {
                authenticated: true,
                timestamp: Date.now()
            };
            sessionStorage.setItem(this.STORAGE_KEY, JSON.stringify(session));
            return true;
        }
        return false;
    }
    
    static logout() {
        sessionStorage.removeItem(this.STORAGE_KEY);
    }
    
    static isAuthenticated() {
        const session = sessionStorage.getItem(this.STORAGE_KEY);
        return session ? JSON.parse(session).authenticated : false;
    }
    
    static checkAuth() {
        if (!this.isAuthenticated()) {
            window.location.href = 'login.html';
            return false;
        }
        return true;
    }
}

// ========== Navigation Admin ==========
function setupAdminNav() {
    const navLinks = document.querySelectorAll('.admin-nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', function() {
            navLinks.forEach(l => l.classList.remove('active'));
            this.classList.add('active');
        });
    });
}

function setActiveNav(linkId) {
    const navLinks = document.querySelectorAll('.admin-nav-link');
    navLinks.forEach(l => l.classList.remove('active'));
    const activeLink = document.getElementById(linkId);
    if (activeLink) activeLink.classList.add('active');
}

// ========== Gestion des Produits ==========
function displayProducts() {
    const products = getProducts();
    const categories = getCategories();
    const tbody = document.getElementById('productsTableBody');
    
    if (!tbody) return;

    updateCategorySelect();
    tbody.innerHTML = '';
    
    products.forEach(product => {
        const category = categories.find(c => c.id == product.categoryId);
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>#${product.id}</td>
            <td>${product.name}</td>
            <td>${category ? category.name : 'N/A'}</td>
            <td>${product.price}</td>
            <td>${product.description.substring(0, 30)}...</td>
            <td>
                <button class="btn-edit btn-small" onclick="editProduct(${product.id})">Modifier</button>
                <button class="btn-delete btn-small" onclick="deleteProductConfirm(${product.id})">Supprimer</button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function editProduct(productId) {
    const product = getProductById(productId);
    if (!product) return;

    updateCategorySelect();
    
    const form = document.getElementById('productForm');
    document.getElementById('productId').value = product.id;
    document.getElementById('productCategory').value = product.categoryId;
    document.getElementById('productName').value = product.name;
    document.getElementById('productPrice').value = product.price;
    document.getElementById('productDescription').value = product.description;
    document.getElementById('productImage').value = product.image;
    
    document.getElementById('productFormTitle').textContent = 'Modifier le Produit';
    document.getElementById('productFormBtn').textContent = 'Mettre à jour';
    openModal('productModal');
}

function deleteProductConfirm(productId) {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce produit ?')) {
        deleteProduct(productId);
        showNotification('Produit supprimé avec succès', 'success');
        displayProducts();
    }
}

function openProductForm() {
    updateCategorySelect();
    document.getElementById('productForm').reset();
    document.getElementById('productId').value = '';
    document.getElementById('productFormTitle').textContent = 'Ajouter un Produit';
    document.getElementById('productFormBtn').textContent = 'Ajouter';
    openModal('productModal');
}

// ========== Gestion des Catégories ==========
function displayCategories() {
    const categories = getCategories();
    const tbody = document.getElementById('categoriesTableBody');
    
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    categories.forEach(category => {
        const productCount = getProductsByCategory(category.id).length;
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>#${category.id}</td>
            <td>${category.name}</td>
            <td>${category.description}</td>
            <td>${productCount}</td>
            <td>
                <button class="btn-edit btn-small" onclick="editCategory(${category.id})">Modifier</button>
                <button class="btn-delete btn-small" onclick="deleteCategoryConfirm(${category.id})">Supprimer</button>
            </td>
        `;
        tbody.appendChild(row);
    });
    
    updateCategorySelect();
}

function editCategory(categoryId) {
    const category = getCategories().find(c => c.id == categoryId);
    if (!category) return;
    
    document.getElementById('categoryId').value = category.id;
    document.getElementById('categoryName').value = category.name;
    document.getElementById('categoryDescription').value = category.description;
    
    document.getElementById('categoryFormTitle').textContent = 'Modifier la Catégorie';
    document.getElementById('categoryFormBtn').textContent = 'Mettre à jour';
    openModal('categoryModal');
}

function deleteCategoryConfirm(categoryId) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette catégorie ?')) {
        deleteCategory(categoryId);
        showNotification('Catégorie supprimée avec succès', 'success');
        displayCategories();
    }
}

function openCategoryForm() {
    document.getElementById('categoryForm').reset();
    document.getElementById('categoryId').value = '';
    document.getElementById('categoryFormTitle').textContent = 'Ajouter une Catégorie';
    document.getElementById('categoryFormBtn').textContent = 'Ajouter';
    openModal('categoryModal');
}

function updateCategorySelect() {
    const categories = getCategories();
    const select = document.getElementById('productCategory');
    if (!select) return;

    const currentValue = select.value;
    select.innerHTML = '<option value="">-- Sélectionner une catégorie --</option>';
    categories.forEach(category => {
        const option = document.createElement('option');
        option.value = category.id;
        option.textContent = category.name;
        select.appendChild(option);
    });

    if (currentValue) {
        select.value = currentValue;
    }
}

// ========== Gestion des Réservations ==========
function displayReservations() {
    const reservations = getReservations();
    const tbody = document.getElementById('reservationsTableBody');
    
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    reservations.forEach(reservation => {
        const row = document.createElement('tr');
        const statusColor = reservation.status === 'Confirmé' ? '#2ecc71' : 
                          reservation.status === 'Rejeté' ? '#e74c3c' : '#f39c12';
        
        row.innerHTML = `
            <td>#${reservation.id}</td>
            <td>${reservation.name}</td>
            <td>${reservation.email}</td>
            <td>${reservation.phone}</td>
            <td>${reservation.message.substring(0, 30)}...</td>
            <td>${formatDate(reservation.timestamp)}</td>
            <td>
                <select class="status-select" onchange="updateStatus(${reservation.id}, this.value)" style="background-color: var(--secondary-dark); color: white; border: 1px solid var(--border-color); padding: 0.3rem;">
                    <option value="En attente" ${reservation.status === 'En attente' ? 'selected' : ''}>En attente</option>
                    <option value="Confirmé" ${reservation.status === 'Confirmé' ? 'selected' : ''}>Confirmé</option>
                    <option value="Rejeté" ${reservation.status === 'Rejeté' ? 'selected' : ''}>Rejeté</option>
                </select>
            </td>
            <td>
                <button class="btn-view btn-small" onclick="viewReservation(${reservation.id})">Voir</button>
                <button class="btn-delete btn-small" onclick="deleteReservationConfirm(${reservation.id})">Supprimer</button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function viewReservation(reservationId) {
    const reservation = getReservations().find(r => r.id == reservationId);
    if (!reservation) return;
    
    const details = `
Nom: ${reservation.name}
Email: ${reservation.email}
Téléphone: ${reservation.phone}
Date: ${formatDate(reservation.timestamp)}
Statut: ${reservation.status}

Message:
${reservation.message}
    `;
    
    alert(details);
}

function updateStatus(reservationId, status) {
    updateReservationStatus(reservationId, status);
    showNotification('Statut mis à jour', 'success');
    displayReservations();
}

function deleteReservationConfirm(reservationId) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette réservation ?')) {
        deleteReservation(reservationId);
        showNotification('Réservation supprimée', 'success');
        displayReservations();
    }
}

// ========== Modales ==========
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
    }
}

// Fermer le modal en cliquant sur le X
document.addEventListener('DOMContentLoaded', function() {
    window.addEventListener('storage', function(event) {
        if (event.key === 'dreamflex_categories' && document.getElementById('productCategory')) {
            updateCategorySelect();
        }
    });

    const closeButtons = document.querySelectorAll('.modal-close');
    closeButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.classList.remove('active');
            }
        });
    });
    
    // Fermer le modal en cliquant en dehors
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
            }
        });
    });
});

// ========== Dashboard ==========
function updateDashboard() {
    const products = getProducts();
    const reservations = getReservations();
    const categories = getCategories();
    
    const statsElements = {
        'stat-products': products.length,
        'stat-categories': categories.length,
        'stat-reservations': reservations.length,
        'stat-pending': reservations.filter(r => r.status === 'En attente').length
    };
    
    Object.entries(statsElements).forEach(([id, value]) => {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = value;
        }
    });
}

// ========== Logout ==========
function adminLogout() {
    AdminAuth.logout();
    window.location.href = 'login.html';
}

// ========== Initialisation ==========
document.addEventListener('DOMContentLoaded', function() {
    setupAdminNav();

    if (document.getElementById('productCategory')) {
        updateCategorySelect();
    }
    
    // Afficher les données si les sections existent
    if (document.getElementById('productsTableBody')) {
        displayProducts();
    }
    if (document.getElementById('categoriesTableBody')) {
        displayCategories();
    }
    if (document.getElementById('reservationsTableBody')) {
        displayReservations();
    }
    if (document.getElementById('stat-products')) {
        updateDashboard();
    }
});
