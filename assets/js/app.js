/* ========================================
   Dream Flexe - Application Principale
   Gestion des données côté client
   ======================================== */

// Configuration
const STORAGE_KEYS = {
    PRODUCTS: 'dreamflex_products',
    CATEGORIES: 'dreamflex_categories',
    RESERVATIONS: 'dreamflex_reservations',
    MESSAGES: 'dreamflex_messages',
    ADMIN_PASS: 'dreamflex_admin_pass'
};

// Données initiales par défaut
const DEFAULT_CATEGORIES = [
    { id: 1, name: 'Matelas en Mousse', description: 'Matelas confortables en mousse haute densité' },
    { id: 2, name: 'Matelas Moustiquaires', description: 'Matelas spécialement adaptés aux moustiquaires' },
    { id: 3, name: 'Tissus de Matelas', description: 'Différents types de tissus premium' }
];

const DEFAULT_PRODUCTS = [
    { 
        id: 1, 
        categoryId: 1, 
        name: 'Matelas Premium Mousse 160x200', 
        price: '2500 DH', 
        description: 'Matelas mousse haute densité, confortable et durable',
        image: '[Image 1]'
    },
    { 
        id: 2, 
        categoryId: 2, 
        name: 'Matelas Moustiquaire 140x190', 
        price: '1800 DH', 
        description: 'Parfait pour l\'installation de moustiquaires',
        image: '[Image 2]'
    },
    { 
        id: 3, 
        categoryId: 3, 
        name: 'Tissu Premium Coton', 
        price: '800 DH', 
        description: 'Tissu coton haute qualité pour revêtement',
        image: '[Image 3]'
    }
];

const DEFAULT_ADMIN_PASSWORD = 'Admin@DreamFlex2024';

// ========== Initialisation des données ==========
function initializeData() {
    // Vérifier si les données existent déjà
    if (!localStorage.getItem(STORAGE_KEYS.CATEGORIES)) {
        localStorage.setItem(STORAGE_KEYS.CATEGORIES, JSON.stringify(DEFAULT_CATEGORIES));
    }
    
    if (!localStorage.getItem(STORAGE_KEYS.PRODUCTS)) {
        localStorage.setItem(STORAGE_KEYS.PRODUCTS, JSON.stringify(DEFAULT_PRODUCTS));
    }
    
    if (!localStorage.getItem(STORAGE_KEYS.RESERVATIONS)) {
        localStorage.setItem(STORAGE_KEYS.RESERVATIONS, JSON.stringify([]));
    }
    
    if (!localStorage.getItem(STORAGE_KEYS.MESSAGES)) {
        localStorage.setItem(STORAGE_KEYS.MESSAGES, JSON.stringify([]));
    }

    if (!localStorage.getItem(STORAGE_KEYS.ADMIN_PASS)) {
        localStorage.setItem(STORAGE_KEYS.ADMIN_PASS, DEFAULT_ADMIN_PASSWORD);
    }
}

// ========== Gestion des Catégories ==========
function getCategories() {
    const data = localStorage.getItem(STORAGE_KEYS.CATEGORIES);
    return data ? JSON.parse(data) : [];
}

function addCategory(name, description) {
    const categories = getCategories();
    const newId = Math.max(...categories.map(c => c.id), 0) + 1;
    const newCategory = { id: newId, name, description };
    categories.push(newCategory);
    localStorage.setItem(STORAGE_KEYS.CATEGORIES, JSON.stringify(categories));
    return newCategory;
}

function updateCategory(id, name, description) {
    const categories = getCategories();
    const category = categories.find(c => c.id == id);
    if (category) {
        category.name = name;
        category.description = description;
        localStorage.setItem(STORAGE_KEYS.CATEGORIES, JSON.stringify(categories));
        return category;
    }
    return null;
}

function deleteCategory(id) {
    let categories = getCategories();
    categories = categories.filter(c => c.id != id);
    localStorage.setItem(STORAGE_KEYS.CATEGORIES, JSON.stringify(categories));
}

// ========== Gestion des Produits ==========
function getProducts() {
    const data = localStorage.getItem(STORAGE_KEYS.PRODUCTS);
    return data ? JSON.parse(data) : [];
}

function getProductsByCategory(categoryId) {
    return getProducts().filter(p => p.categoryId == categoryId);
}

function addProduct(categoryId, name, price, description, image) {
    const products = getProducts();
    const newId = Math.max(...products.map(p => p.id), 0) + 1;
    const newProduct = { id: newId, categoryId, name, price, description, image };
    products.push(newProduct);
    localStorage.setItem(STORAGE_KEYS.PRODUCTS, JSON.stringify(products));
    return newProduct;
}

function updateProduct(id, categoryId, name, price, description, image) {
    const products = getProducts();
    const product = products.find(p => p.id == id);
    if (product) {
        product.categoryId = categoryId;
        product.name = name;
        product.price = price;
        product.description = description;
        product.image = image;
        localStorage.setItem(STORAGE_KEYS.PRODUCTS, JSON.stringify(products));
        return product;
    }
    return null;
}

function deleteProduct(id) {
    let products = getProducts();
    products = products.filter(p => p.id != id);
    localStorage.setItem(STORAGE_KEYS.PRODUCTS, JSON.stringify(products));
}

function getProductById(id) {
    return getProducts().find(p => p.id == id);
}

// ========== Gestion des Réservations ==========
function getReservations() {
    const data = localStorage.getItem(STORAGE_KEYS.RESERVATIONS);
    return data ? JSON.parse(data) : [];
}

function addReservation(name, email, phone, message, date) {
    const reservations = getReservations();
    const newId = Math.max(...reservations.map(r => r.id), 0) + 1;
    const newReservation = {
        id: newId,
        name,
        email,
        phone,
        message,
        date,
        timestamp: new Date().toISOString(),
        status: 'En attente'
    };
    reservations.push(newReservation);
    localStorage.setItem(STORAGE_KEYS.RESERVATIONS, JSON.stringify(reservations));
    return newReservation;
}

function updateReservationStatus(id, status) {
    const reservations = getReservations();
    const reservation = reservations.find(r => r.id == id);
    if (reservation) {
        reservation.status = status;
        localStorage.setItem(STORAGE_KEYS.RESERVATIONS, JSON.stringify(reservations));
        return reservation;
    }
    return null;
}

function deleteReservation(id) {
    let reservations = getReservations();
    reservations = reservations.filter(r => r.id != id);
    localStorage.setItem(STORAGE_KEYS.RESERVATIONS, JSON.stringify(reservations));
}

// ========== Gestion des Messages de Contact ==========
function getMessages() {
    const data = localStorage.getItem(STORAGE_KEYS.MESSAGES);
    return data ? JSON.parse(data) : [];
}

function addMessage(name, email, subject, message) {
    const messages = getMessages();
    const newId = Math.max(...messages.map(m => m.id), 0) + 1;
    const newMessage = {
        id: newId,
        name,
        email,
        subject,
        message,
        timestamp: new Date().toISOString(),
        status: 'Non lu'
    };
    messages.push(newMessage);
    localStorage.setItem(STORAGE_KEYS.MESSAGES, JSON.stringify(messages));
    return newMessage;
}

function deleteMessage(id) {
    let messages = getMessages();
    messages = messages.filter(m => m.id != id);
    localStorage.setItem(STORAGE_KEYS.MESSAGES, JSON.stringify(messages));
}

// ========== Gestion des Infos Magasin ==========
const STORE_INFO = {
    name: 'Dream Flexe',
    address: 'Rue de la Qualité, Quartier Premium',
    city: 'Rabat, Maroc',
    phone: '+212 5XX-XXXXXX',
    email: 'contact@dreamflex.ma',
    hours: {
        weekday: '09:00 - 18:00',
        weekend: '10:00 - 16:00'
    },
    description: 'Spécialiste premium de matelas en mousse, matelas pour moustiquaires et tissus de qualité.'
};

// ========== Initialiser au chargement ==========
document.addEventListener('DOMContentLoaded', initializeData);

// ========== Utilitaires ==========
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    return new Date(dateString).toLocaleDateString('fr-FR', options);
}

function showNotification(message, type = 'success') {
    // Simple notification système
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.textContent = message;
    alert.style.position = 'fixed';
    alert.style.top = '20px';
    alert.style.right = '20px';
    alert.style.zIndex = '3000';
    alert.style.minWidth = '300px';
    
    document.body.appendChild(alert);
    
    setTimeout(() => {
        alert.remove();
    }, 3000);
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validatePhone(phone) {
    const re = /^[0-9\s\-\+()]*$/;
    return re.test(phone);
}
