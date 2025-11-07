/**
 * FAS System - API Service
 * 
 * هذه الخدمة تتعامل مع جميع الاتصالات مع واجهة API
 */

class APIService {
    constructor() {
        this.baseURL = App.config.apiUrl || '/api';
        this.headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        };
    }

    /**
     * Set authentication token
     */
    setAuthToken(token) {
        if (token) {
            this.headers['Authorization'] = `Bearer ${token}`;
        } else {
            delete this.headers['Authorization'];
        }
    }

    /**
     * Make API request
     */
    async request(method, endpoint, data = null, options = {}) {
        const url = `${this.baseURL}${endpoint}`;
        
        const config = {
            method: method,
            headers: { ...this.headers, ...options.headers }
        };

        if (data) {
            if (data instanceof FormData) {
                delete config.headers['Content-Type'];
                config.body = data;
            } else {
                config.body = JSON.stringify(data);
            }
        }

        try {
            const response = await fetch(url, config);
            
            if (!response.ok) {
                const errorData = await response.json();
                throw new APIError(
                    errorData.message || `HTTP ${response.status}`,
                    response.status,
                    errorData
                );
            }

            const result = await response.json();
            return result;

        } catch (error) {
            if (error instanceof APIError) {
                throw error;
            }
            
            // Network or other errors
            throw new APIError(
                'فشل الاتصال بالخادم',
                0,
                { networkError: true, originalError: error.message }
            );
        }
    }

    /**
     * GET request
     */
    async get(endpoint, params = {}) {
        const queryString = new URLSearchParams(params).toString();
        const url = queryString ? `${endpoint}?${queryString}` : endpoint;
        return this.request('GET', url);
    }

    /**
     * POST request
     */
    async post(endpoint, data) {
        return this.request('POST', endpoint, data);
    }

    /**
     * PUT request
     */
    async put(endpoint, data) {
        return this.request('PUT', endpoint, data);
    }

    /**
     * DELETE request
     */
    async delete(endpoint) {
        return this.request('DELETE', endpoint);
    }

    /**
     * PATCH request
     */
    async patch(endpoint, data) {
        return this.request('PATCH', endpoint, data);
    }

    /**
     * Upload file
     */
    async upload(endpoint, file, additionalData = {}) {
        const formData = new FormData();
        formData.append('file', file);
        
        Object.keys(additionalData).forEach(key => {
            formData.append(key, additionalData[key]);
        });

        return this.request('POST', endpoint, formData);
    }
}

/**
 * Custom API Error class
 */
class APIError extends Error {
    constructor(message, status, data = {}) {
        super(message);
        this.name = 'APIError';
        this.status = status;
        this.data = data;
    }
}

// Create API instance
const API = new APIService();

// Set auth token from localStorage if available
const authToken = localStorage.getItem('auth_token');
if (authToken) {
    API.setAuthToken(authToken);
}

/**
 * Authentication API methods
 */
const AuthAPI = {
    async login(credentials) {
        const response = await API.post('/auth/login', credentials);
        if (response.success && response.data.token) {
            localStorage.setItem('auth_token', response.data.token);
            API.setAuthToken(response.data.token);
        }
        return response;
    },

    async logout() {
        try {
            await API.post('/auth/logout');
        } catch (error) {
            console.error('Logout error:', error);
        } finally {
            localStorage.removeItem('auth_token');
            API.setAuthToken(null);
        }
    },

    async refreshToken() {
        const response = await API.post('/auth/refresh');
        if (response.success && response.data.token) {
            localStorage.setItem('auth_token', response.data.token);
            API.setAuthToken(response.data.token);
        }
        return response;
    },

    async verifyOtp(code) {
        return API.post('/auth/otp/verify', { code });
    },

    async getCurrentUser() {
        return API.get('/auth/me');
    }
};

/**
 * Journal API methods
 */
const JournalAPI = {
    async getAll(params = {}) {
        return API.get('/journals', params);
    },

    async getById(id) {
        return API.get(`/journals/${id}`);
    },

    async create(data) {
        return API.post('/journals', data);
    },

    async update(id, data) {
        return API.put(`/journals/${id}`, data);
    },

    async delete(id) {
        return API.delete(`/journals/${id}`);
    },

    async approve(id, otp = null) {
        const data = otp ? { otp } : {};
        return API.post(`/journals/${id}/approve`, data);
    },

    async reject(id, reason) {
        return API.post(`/journals/${id}/reject`, { reason });
    },

    async getPendingApproval() {
        return API.get('/journals', { status: 'pending' });
    }
};

/**
 * Report API methods
 */
const ReportAPI = {
    async getTrialBalance(params = {}) {
        return API.get('/reports/trial-balance', params);
    },

    async getBalanceSheet(params = {}) {
        return API.get('/reports/balance-sheet', params);
    },

    async getIncomeStatement(params = {}) {
        return API.get('/reports/income-statement', params);
    },

    async getCashFlow(params = {}) {
        return API.get('/reports/cash-flow', params);
    }
};

/**
 * AI API methods
 */
const AIAPI = {
    async suggestAccounts(description) {
        return API.post('/ai/suggest-accounts', { description });
    },

    async detectAnomalies(data) {
        return API.post('/ai/anomaly-detect', data);
    },

    async forecast(data) {
        return API.post('/ai/forecast', data);
    }
};

/**
 * XBRL API methods
 */
const XBRLAPI = {
    async getAllReports(params = {}) {
        return API.get('/xbrl/reports', params);
    },

    async getReportById(id) {
        return API.get(`/xbrl/reports/${id}`);
    },

    async createReport(data) {
        return API.post('/xbrl/reports', data);
    },

    async generateReport(id) {
        return API.post(`/xbrl/reports/${id}/generate`);
    },

    async dispatchReport(id) {
        return API.post(`/xbrl/reports/${id}/dispatch`);
    },

    async getTaxonomies() {
        return API.get('/xbrl/taxonomies');
    }
};

/**
 * Dashboard API methods
 */
const DashboardAPI = {
    async getStats() {
        return API.get('/dashboard/stats');
    },

    async getRecentActivities() {
        return API.get('/dashboard/activities');
    },

    async getNotifications() {
        return API.get('/notifications');
    },

    async getChartData(type, params = {}) {
        return API.get(`/dashboard/charts/${type}`, params);
    }
};

/**
 * Bank API methods
 */
const BankAPI = {
    async getStatements(params = {}) {
        return API.get('/bank/statements', params);
    },

    async importStatement(data) {
        return API.post('/bank/statement/import', data);
    },

    async runReconciliation(data) {
        return API.post('/bank/reconcile/run', data);
    },

    async getMatches(params = {}) {
        return API.get('/bank/match', params);
    }
};

/**
 * Accounts Payable API methods
 */
const APAPI = {
    async getInvoices(params = {}) {
        return API.get('/ap/invoices', params);
    },

    async createInvoice(data) {
        return API.post('/ap/invoices', data);
    },

    async matchInvoice(data) {
        return API.post('/ap/match', data);
    },

    async postInvoice(id) {
        return API.post(`/ap/post`, { invoice_id: id });
    }
};

/**
 * Accounts Receivable API methods
 */
const ARAPI = {
    async getContracts(params = {}) {
        return API.get('/ar/contracts', params);
    },

    async createContract(data) {
        return API.post('/ar/contracts', data);
    },

    async runBilling(data) {
        return API.post('/ar/billing', data);
    },

    async getRevenueSchedule(params = {}) {
        return API.get('/revrec/schedule', params);
    }
};

/**
 * Fixed Assets API methods
 */
const FixedAssetAPI = {
    async getAssets(params = {}) {
        return API.get('/fa/assets', params);
    },

    async createAsset(data) {
        return API.post('/fa/assets', data);
    },

    async simulateDepreciation(data) {
        return API.post('/fa/depr/simulate', data);
    },

    async capitalizeAsset(id) {
        return API.post('/fa/capitalize', { asset_id: id });
    }
};

/**
 * Admin API methods
 */
const AdminAPI = {
    async getUsers(params = {}) {
        return API.get('/admin/users', params);
    },

    async createUser(data) {
        return API.post('/admin/users', data);
    },

    async getAuditLog(params = {}) {
        return API.get('/admin/audit-log', params);
    },

    async getDashboardStats() {
        return API.get('/admin/dashboard');
    }
};

// Response interceptor for token refresh
let isRefreshing = false;
let failedQueue = [];

const processQueue = (error, token = null) => {
    failedQueue.forEach(prom => {
        if (error) {
            prom.reject(error);
        } else {
            prom.resolve(token);
        }
    });
    
    failedQueue = [];
};

// Add response interceptor
const originalRequest = API.request.bind(API);

API.request = async function(method, endpoint, data, options = {}) {
    try {
        return await originalRequest(method, endpoint, data, options);
    } catch (error) {
        if (error.status === 401 && !isRefreshing) {
            if (!isRefreshing) {
                isRefreshing = true;
                
                try {
                    const refreshResponse = await AuthAPI.refreshToken();
                    if (refreshResponse.success) {
                        const newToken = refreshResponse.data.token;
                        processQueue(null, newToken);
                        
                        // Retry original request with new token
                        return await originalRequest(method, endpoint, data, options);
                    }
                } catch (refreshError) {
                    processQueue(refreshError, null);
                    // Redirect to login
                    localStorage.removeItem('auth_token');
                    API.setAuthToken(null);
                    window.location.href = '/';
                    throw refreshError;
                } finally {
                    isRefreshing = false;
                }
            }
            
            // Queue the request while refreshing
            return new Promise((resolve, reject) => {
                failedQueue.push({ resolve, reject });
            }).then(() => {
                return originalRequest(method, endpoint, data, options);
            }).catch(err => {
                throw err;
            });
        }
        
        throw error;
    }
};

// Export API services
window.API = API;
window.AuthAPI = AuthAPI;
window.JournalAPI = JournalAPI;
window.ReportAPI = ReportAPI;
window.AIAPI = AIAPI;
window.XBRLAPI = XBRLAPI;
window.DashboardAPI = DashboardAPI;
window.BankAPI = BankAPI;
window.APAPI = APAPI;
window.ARAPI = ARAPI;
window.FixedAssetAPI = FixedAssetAPI;
window.AdminAPI = AdminAPI;