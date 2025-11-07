/**
 * FAS System - Authentication Module
 * 
 * هذه الوحدة تتعامل مع عمليات المصادقة والأمان
 */

class AuthManager {
    constructor() {
        this.token = localStorage.getItem('auth_token');
        this.user = null;
        this.isAuthenticated = !!this.token;
        
        this.initialize();
    }

    /**
     * Initialize authentication manager
     */
    initialize() {
        this.setupEventListeners();
        this.checkAuthStatus();
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Login form
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', this.handleLogin.bind(this));
        }

        // Logout button
        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', this.handleLogout.bind(this));
        }

        // Remember me checkbox
        const rememberMe = document.getElementById('remember-me');
        if (rememberMe) {
            rememberMe.addEventListener('change', this.handleRememberMe.bind(this));
        }
    }

    /**
     * Handle login form submission
     */
    async handleLogin(event) {
        event.preventDefault();
        
        const formData = new FormData(event.target);
        const credentials = {
            username: formData.get('username'),
            password: formData.get('password'),
            remember: formData.get('remember-me') === 'on'
        };

        // Validate input
        if (!credentials.username || !credentials.password) {
            showToast('يرجى إدخال اسم المستخدم وكلمة المرور', 'error');
            return;
        }

        try {
            this.showLoginLoading(true);
            
            // Call login API
            const response = await AuthAPI.login(credentials);
            
            if (response.success) {
                this.token = response.data.token;
                this.user = response.data.user;
                this.isAuthenticated = true;
                
                // Store token
                if (credentials.remember) {
                    localStorage.setItem('auth_token', this.token);
                    localStorage.setItem('auth_user', JSON.stringify(this.user));
                } else {
                    sessionStorage.setItem('auth_token', this.token);
                    sessionStorage.setItem('auth_user', JSON.stringify(this.user));
                }

                // Update API headers
                API.setAuthToken(this.token);

                // Show success message
                showToast('تم تسجيل الدخول بنجاح', 'success');

                // Redirect to dashboard
                setTimeout(() => {
                    this.showLoginScreen(false);
                    this.showMainApp(true);
                    navigateToPage('dashboard');
                }, 1000);

            } else {
                showToast(response.message || 'فشل تسجيل الدخول', 'error');
            }

        } catch (error) {
            console.error('Login error:', error);
            showToast('حدث خطأ في تسجيل الدخول', 'error');
        } finally {
            this.showLoginLoading(false);
        }
    }

    /**
     * Handle logout
     */
    async handleLogout() {
        try {
            // Call logout API
            await AuthAPI.logout();
            
            // Clear authentication data
            this.clearAuthData();
            
            // Show login screen
            this.showMainApp(false);
            this.showLoginScreen(true);
            
            showToast('تم تسجيل الخروج بنجاح', 'success');
            
        } catch (error) {
            console.error('Logout error:', error);
            // Still clear data even if API call fails
            this.clearAuthData();
            this.showMainApp(false);
            this.showLoginScreen(true);
        }
    }

    /**
     * Clear authentication data
     */
    clearAuthData() {
        this.token = null;
        this.user = null;
        this.isAuthenticated = false;
        
        localStorage.removeItem('auth_token');
        localStorage.removeItem('auth_user');
        sessionStorage.removeItem('auth_token');
        sessionStorage.removeItem('auth_user');
        
        API.setAuthToken(null);
    }

    /**
     * Check authentication status
     */
    async checkAuthStatus() {
        try {
            // Try to get token from storage
            this.token = localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token');
            const userData = localStorage.getItem('auth_user') || sessionStorage.getItem('auth_user');
            
            if (this.token) {
                API.setAuthToken(this.token);
                
                if (userData) {
                    this.user = JSON.parse(userData);
                }
                
                // Verify token with server
                const response = await AuthAPI.getCurrentUser();
                
                if (response.success) {
                    this.user = response.data;
                    this.isAuthenticated = true;
                    
                    // Update stored user data
                    if (localStorage.getItem('auth_token')) {
                        localStorage.setItem('auth_user', JSON.stringify(this.user));
                    } else {
                        sessionStorage.setItem('auth_user', JSON.stringify(this.user));
                    }
                    
                    return true;
                } else {
                    // Token is invalid
                    this.clearAuthData();
                    return false;
                }
            }
            
            return false;
            
        } catch (error) {
            console.error('Auth check error:', error);
            this.clearAuthData();
            return false;
        }
    }

    /**
     * Refresh authentication token
     */
    async refreshToken() {
        try {
            const response = await AuthAPI.refreshToken();
            
            if (response.success && response.data.token) {
                this.token = response.data.token;
                
                // Update storage
                if (localStorage.getItem('auth_token')) {
                    localStorage.setItem('auth_token', this.token);
                } else {
                    sessionStorage.setItem('auth_token', this.token);
                }
                
                API.setAuthToken(this.token);
                return true;
            }
            
            return false;
            
        } catch (error) {
            console.error('Token refresh error:', error);
            return false;
        }
    }

    /**
     * Verify 2FA code
     */
    async verify2FA(code) {
        try {
            const response = await AuthAPI.verifyOtp(code);
            
            if (response.success) {
                showToast('تم التحقق بنجاح', 'success');
                return true;
            } else {
                showToast(response.message || 'فشل التحقق', 'error');
                return false;
            }
            
        } catch (error) {
            console.error('2FA verification error:', error);
            showToast('حدث خطأ في التحقق', 'error');
            return false;
        }
    }

    /**
     * Show/hide login loading state
     */
    showLoginLoading(show) {
        const loginBtn = document.querySelector('#loginForm button[type="submit"]');
        if (loginBtn) {
            if (show) {
                loginBtn.disabled = true;
                loginBtn.innerHTML = `
                    <div class="spinner mr-2"></div>
                    جاري التحقق...
                `;
            } else {
                loginBtn.disabled = false;
                loginBtn.innerHTML = `
                    <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                        <i class="fas fa-sign-in-alt text-blue-500 group-hover:text-blue-400"></i>
                    </span>
                    تسجيل الدخول
                `;
            }
        }
    }

    /**
     * Show/hide login screen
     */
    showLoginScreen(show) {
        const loginScreen = document.getElementById('loginScreen');
        if (loginScreen) {
            if (show) {
                loginScreen.classList.remove('hidden');
            } else {
                loginScreen.classList.add('hidden');
            }
        }
    }

    /**
     * Show/hide main application
     */
    showMainApp(show) {
        const mainApp = document.getElementById('mainApp');
        if (mainApp) {
            if (show) {
                mainApp.classList.remove('hidden');
            } else {
                mainApp.classList.add('hidden');
            }
        }
    }

    /**
     * Handle remember me checkbox
     */
    handleRememberMe(event) {
        // This is handled in the login method
        console.log('Remember me:', event.target.checked);
    }

    /**
     * Get current user
     */
    getCurrentUser() {
        return this.user;
    }

    /**
     * Check if user has permission
     */
    hasPermission(permission) {
        if (!this.user || !this.user.permissions) {
            return false;
        }
        
        return this.user.permissions.includes(permission);
    }

    /**
     * Check if user has role
     */
    hasRole(role) {
        if (!this.user || !this.user.roles) {
            return false;
        }
        
        return this.user.roles.includes(role);
    }

    /**
     * Update user interface with user data
     */
    updateUI() {
        if (this.user) {
            // Update username display
            const usernameElements = document.querySelectorAll('#username');
            usernameElements.forEach(el => {
                el.textContent = this.user.full_name || this.user.username;
            });

            // Update user avatar if exists
            const avatarElements = document.querySelectorAll('.user-avatar');
            avatarElements.forEach(el => {
                if (this.user.avatar) {
                    el.src = this.user.avatar;
                }
            });

            // Show/hide menu items based on permissions
            this.updateMenuPermissions();
        }
    }

    /**
     * Update menu based on user permissions
     */
    updateMenuPermissions() {
        // Hide/show navigation items based on user permissions
        const menuItems = document.querySelectorAll('[data-permission]');
        menuItems.forEach(item => {
            const requiredPermission = item.getAttribute('data-permission');
            if (requiredPermission && !this.hasPermission(requiredPermission)) {
                item.style.display = 'none';
            } else {
                item.style.display = '';
            }
        });
    }

    /**
     * Show 2FA modal if required
     */
    show2FAModal() {
        // Create and show 2FA verification modal
        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-dialog">
                <div class="modal-header">
                    <h5 class="modal-title">التحقق بخطوتين</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <p>يرجى إدخال رمز التحقق المرسل إلى جهازك</p>
                    <div class="form-group">
                        <label for="otpCode">رمز التحقق</label>
                        <input type="text" id="otpCode" class="form-control" maxlength="6" pattern="[0-9]*" inputmode="numeric">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                    <button type="button" id="verifyOtpBtn" class="btn btn-primary">تحقق</button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        // Add event listeners
        const verifyBtn = modal.querySelector('#verifyOtpBtn');
        const otpInput = modal.querySelector('#otpCode');
        const closeBtn = modal.querySelector('.close');

        verifyBtn.addEventListener('click', async () => {
            const code = otpInput.value.trim();
            if (code.length === 6) {
                const verified = await this.verify2FA(code);
                if (verified) {
                    document.body.removeChild(modal);
                }
            } else {
                showToast('يرجى إدخال رمز تحقق صحيح', 'error');
            }
        });

        closeBtn.addEventListener('click', () => {
            document.body.removeChild(modal);
        });

        otpInput.addEventListener('input', (e) => {
            e.target.value = e.target.value.replace(/[^0-9]/g, '');
        });

        otpInput.focus();
    }

    /**
     * Get authentication headers
     */
    getAuthHeaders() {
        if (this.token) {
            return {
                'Authorization': `Bearer ${this.token}`
            };
        }
        return {};
    }

    /**
     * Check if token is about to expire
     */
    isTokenExpiring() {
        if (!this.token) return true;
        
        try {
            // Decode JWT token (simplified version)
            const payload = JSON.parse(atob(this.token.split('.')[1]));
            const exp = payload.exp;
            const now = Math.floor(Date.now() / 1000);
            
            // Check if token expires in less than 5 minutes
            return (exp - now) < 300;
        } catch (error) {
            return true;
        }
    }
}

// Create global auth manager instance
const AuthManager = new AuthManager();

// Export for use in other modules
window.AuthManager = AuthManager;