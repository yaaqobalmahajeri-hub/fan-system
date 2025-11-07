/**
 * FAS System - Main Application JavaScript
 * 
 * هذا هو الملف الرئيسي لتطبيق JavaScript الذي يدير التنقل والواجهات
 */

// Global Application State
const App = {
    currentUser: null,
    currentPage: 'dashboard',
    isLoading: false,
    notifications: [],
    config: {
        apiUrl: '/api',
        appName: 'نظام المحاسبة المالية المتكامل',
        version: '1.0.0',
        rtl: true
    }
};

// Initialize Application
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

/**
 * Initialize the application
 */
function initializeApp() {
    console.log('Initializing FAS System...');
    
    // Hide loading screen after a short delay
    setTimeout(() => {
        document.getElementById('loadingScreen').classList.add('hidden');
        
        // Check if user is authenticated
        if (isAuthenticated()) {
            showMainApp();
            loadCurrentUser();
            initializeNavigation();
            loadDashboard();
        } else {
            showLoginScreen();
        }
    }, 1000);
}

/**
 * Check if user is authenticated
 */
function isAuthenticated() {
    const token = localStorage.getItem('auth_token');
    return token && token !== 'undefined' && token !== 'null';
}

/**
 * Show login screen
 */
function showLoginScreen() {
    document.getElementById('loginScreen').classList.remove('hidden');
    document.getElementById('mainApp').classList.add('hidden');
}

/**
 * Show main application
 */
function showMainApp() {
    document.getElementById('loginScreen').classList.add('hidden');
    document.getElementById('mainApp').classList.remove('hidden');
}

/**
 * Load current user information
 */
async function loadCurrentUser() {
    try {
        const response = await API.get('/auth/me');
        if (response.success) {
            App.currentUser = response.data;
            updateUserInterface();
        }
    } catch (error) {
        console.error('Error loading user:', error);
        showToast('حدث خطأ في تحميل بيانات المستخدم', 'error');
    }
}

/**
 * Update user interface with user data
 */
function updateUserInterface() {
    if (App.currentUser) {
        document.getElementById('username').textContent = App.currentUser.full_name || App.currentUser.username;
        
        // Update user menu
        const userMenu = document.getElementById('userMenu');
        if (userMenu) {
            // Add user-specific menu items
        }
    }
}

/**
 * Initialize navigation
 */
function initializeNavigation() {
    // Navigation links
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const page = this.getAttribute('data-page');
            if (page) {
                navigateToPage(page);
            }
        });
    });
    
    // Sidebar links
    const sidebarLinks = document.querySelectorAll('.sidebar-link');
    sidebarLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const page = this.getAttribute('data-page');
            if (page) {
                navigateToPage(page);
            }
        });
    });
    
    // User menu toggle
    const userMenuBtn = document.getElementById('userMenuBtn');
    const userMenu = document.getElementById('userMenu');
    
    if (userMenuBtn && userMenu) {
        userMenuBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            userMenu.classList.toggle('hidden');
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!userMenu.contains(e.target) && !userMenuBtn.contains(e.target)) {
                userMenu.classList.add('hidden');
            }
        });
    }
    
    // Notification button
    const notificationBtn = document.getElementById('notificationBtn');
    if (notificationBtn) {
        notificationBtn.addEventListener('click', function() {
            showNotifications();
        });
    }
    
    // Logout button
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function() {
            logout();
        });
    }
}

/**
 * Navigate to a specific page
 */
function navigateToPage(page) {
    console.log('Navigating to page:', page);
    
    // Update current page
    App.currentPage = page;
    
    // Update URL hash
    window.location.hash = page;
    
    // Update active navigation
    updateActiveNavigation(page);
    
    // Hide all pages
    hideAllPages();
    
    // Show target page
    const targetPage = document.getElementById(page + '-page');
    if (targetPage) {
        targetPage.classList.remove('hidden');
        loadPageContent(page);
    } else {
        // If page doesn't exist, show dashboard
        navigateToPage('dashboard');
    }
}

/**
 * Update active navigation state
 */
function updateActiveNavigation(page) {
    // Remove active class from all navigation links
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
    });
    
    document.querySelectorAll('.sidebar-link').forEach(link => {
        link.classList.remove('active');
    });
    
    // Add active class to current page links
    const currentNavLink = document.querySelector(`[data-page="${page}"]`);
    if (currentNavLink) {
        currentNavLink.classList.add('active');
    }
}

/**
 * Hide all page content
 */
function hideAllPages() {
    document.querySelectorAll('.page-content').forEach(page => {
        page.classList.add('hidden');
    });
}

/**
 * Load page content based on page type
 */
async function loadPageContent(page) {
    App.isLoading = true;
    
    try {
        switch (page) {
            case 'dashboard':
                await loadDashboard();
                break;
            case 'journal-create':
                await loadJournalCreate();
                break;
            case 'journal-list':
                await loadJournalList();
                break;
            case 'reports':
                await loadReports();
                break;
            case 'xbrl':
                await loadXbrlReports();
                break;
            default:
                console.log('Loading default page content');
        }
    } catch (error) {
        console.error('Error loading page content:', error);
        showToast('حدث خطأ في تحميل الصفحة', 'error');
    } finally {
        App.isLoading = false;
    }
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info', duration = 5000) {
    const toastContainer = document.getElementById('toastContainer');
    if (!toastContainer) return;
    
    const toastId = 'toast-' + Date.now();
    const toast = document.createElement('div');
    toast.id = toastId;
    toast.className = `toast toast-${type}`;
    
    const iconMap = {
        success: 'fas fa-check-circle',
        error: 'fas fa-exclamation-circle',
        warning: 'fas fa-exclamation-triangle',
        info: 'fas fa-info-circle'
    };
    
    toast.innerHTML = `
        <div class="toast-header">
            <i class="${iconMap[type]} mr-2"></i>
            <strong class="mr-auto">${type === 'success' ? 'نجاح' : type === 'error' ? 'خطأ' : type === 'warning' ? 'تحذير' : 'معلومة'}</strong>
            <button type="button" class="ml-2 mb-1 close-toast" data-toast="${toastId}">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="toast-body">${message}</div>
    `;
    
    toastContainer.appendChild(toast);
    
    // Add close event listener
    const closeBtn = toast.querySelector('.close-toast');
    closeBtn.addEventListener('click', () => {
        removeToast(toastId);
    });
    
    // Auto remove after duration
    setTimeout(() => {
        removeToast(toastId);
    }, duration);
    
    return toastId;
}

/**
 * Remove toast notification
 */
function removeToast(toastId) {
    const toast = document.getElementById(toastId);
    if (toast) {
        toast.classList.add('fade-out');
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }
}

/**
 * Show loading state
 */
function showLoading(element, message = 'جاري التحميل...') {
    if (typeof element === 'string') {
        element = document.getElementById(element);
    }
    
    if (element) {
        element.innerHTML = `
            <div class="flex items-center justify-center py-8">
                <div class="spinner spinner-lg mr-3"></div>
                <span class="text-gray-600">${message}</span>
            </div>
        `;
    }
}

/**
 * Hide loading state
 */
function hideLoading(element) {
    if (typeof element === 'string') {
        element = document.getElementById(element);
    }
    
    if (element) {
        element.innerHTML = '';
    }
}

/**
 * Format currency
 */
function formatCurrency(amount, currency = 'SAR') {
    return new Intl.NumberFormat('ar-SA', {
        style: 'currency',
        currency: currency,
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(amount);
}

/**
 * Format date
 */
function formatDate(date, format = 'short') {
    const options = {
        short: { year: 'numeric', month: '2-digit', day: '2-digit' },
        long: { year: 'numeric', month: 'long', day: 'numeric' },
        time: { hour: '2-digit', minute: '2-digit' }
    };
    
    return new Date(date).toLocaleDateString('ar-SA', options[format]);
}

/**
 * Generate unique ID
 */
function generateId() {
    return Date.now().toString(36) + Math.random().toString(36).substr(2);
}

/**
 * Debounce function
 */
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

/**
 * Handle window resize
 */
window.addEventListener('resize', debounce(() => {
    // Handle responsive adjustments
    const sidebar = document.getElementById('sidebar');
    if (window.innerWidth < 768) {
        sidebar.classList.add('hidden');
    } else {
        sidebar.classList.remove('hidden');
    }
}, 250));

/**
 * Handle hash change
 */
window.addEventListener('hashchange', () => {
    const hash = window.location.hash.substring(1);
    if (hash && hash !== App.currentPage) {
        navigateToPage(hash);
    }
});

/**
 * Handle page visibility change
 */
document.addEventListener('visibilitychange', () => {
    if (!document.hidden && isAuthenticated()) {
        // Refresh data when page becomes visible
        loadNotifications();
    }
});

/**
 * Global error handler
 */
window.addEventListener('error', (event) => {
    console.error('Global error:', event.error);
    showToast('حدث خطأ غير متوقع', 'error');
});

/**
 * Global unhandled promise rejection handler
 */
window.addEventListener('unhandledrejection', (event) => {
    console.error('Unhandled promise rejection:', event.reason);
    showToast('حدث خطأ في المعالجة', 'error');
});

// Export for use in other modules
window.App = App;