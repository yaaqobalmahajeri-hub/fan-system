/**
 * FAS System - Dashboard Module
 * 
 * هذه الوحدة تتعامل مع لوحة التحكم والإحصائيات
 */

class DashboardManager {
    constructor() {
        this.charts = {};
        this.refreshInterval = null;
        this.updateInterval = 30000; // 30 seconds
        
        this.initialize();
    }

    /**
     * Initialize dashboard manager
     */
    initialize() {
        this.setupEventListeners();
        this.startAutoRefresh();
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Refresh button
        const refreshBtn = document.getElementById('refreshDashboard');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => {
                this.refreshDashboard();
            });
        }

        // Period selector
        const periodSelector = document.getElementById('dashboardPeriod');
        if (periodSelector) {
            periodSelector.addEventListener('change', (e) => {
                this.changePeriod(e.target.value);
            });
        }
    }

    /**
     * Load dashboard data
     */
    async loadDashboard() {
        try {
            this.showLoading(true);
            
            // Load all dashboard components
            await Promise.all([
                this.loadKPIs(),
                this.loadChart(),
                this.loadRecentActivities(),
                this.loadNotifications()
            ]);
            
        } catch (error) {
            console.error('Dashboard load error:', error);
            showToast('حدث خطأ في تحميل لوحة التحكم', 'error');
        } finally {
            this.showLoading(false);
        }
    }

    /**
     * Load KPI cards data
     */
    async loadKPIs() {
        try {
            const response = await DashboardAPI.getStats();
            
            if (response.success) {
                const stats = response.data;
                
                // Update KPI cards
                this.updateKPICard('totalJournals', stats.total_journals || 0);
                this.updateKPICard('approvedJournals', stats.approved_journals || 0);
                this.updateKPICard('pendingJournals', stats.pending_journals || 0);
                this.updateKPICard('anomaliesCount', stats.anomalies_count || 0);
                
                // Add animations
                this.animateKPICards();
            }
            
        } catch (error) {
            console.error('KPI load error:', error);
            throw error;
        }
    }

    /**
     * Update KPI card
     */
    updateKPICard(elementId, value) {
        const element = document.getElementById(elementId);
        if (element) {
            // Animate number change
            this.animateNumber(element, value);
        }
    }

    /**
     * Animate number change
     */
    animateNumber(element, targetValue) {
        const startValue = parseInt(element.textContent) || 0;
        const duration = 1000;
        const startTime = Date.now();
        
        const animate = () => {
            const elapsed = Date.now() - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            // Easing function
            const easeOut = 1 - Math.pow(1 - progress, 3);
            const currentValue = Math.floor(startValue + (targetValue - startValue) * easeOut);
            
            element.textContent = currentValue.toLocaleString('ar-SA');
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            }
        };
        
        requestAnimationFrame(animate);
    }

    /**
     * Animate KPI cards
     */
    animateKPICards() {
        const cards = document.querySelectorAll('.kpi-card');
        cards.forEach((card, index) => {
            setTimeout(() => {
                card.classList.add('fade-in');
            }, index * 100);
        });
    }

    /**
     * Load financial chart
     */
    async loadChart() {
        try {
            const response = await DashboardAPI.getChartData('financial-summary');
            
            if (response.success && response.data) {
                this.renderFinancialChart(response.data);
            }
            
        } catch (error) {
            console.error('Chart load error:', error);
        }
    }

    /**
     * Render financial chart
     */
    renderFinancialChart(data) {
        const ctx = document.getElementById('financialChart');
        if (!ctx) return;

        // Destroy existing chart
        if (this.charts.financial) {
            this.charts.financial.destroy();
        }

        // Prepare data
        const labels = data.labels || [];
        const datasets = [
            {
                label: 'الإيرادات',
                data: data.revenue || [],
                backgroundColor: 'rgba(34, 197, 94, 0.2)',
                borderColor: 'rgba(34, 197, 94, 1)',
                borderWidth: 2,
                fill: true
            },
            {
                label: 'المصروفات',
                data: data.expenses || [],
                backgroundColor: 'rgba(239, 68, 68, 0.2)',
                borderColor: 'rgba(239, 68, 68, 1)',
                borderWidth: 2,
                fill: true
            },
            {
                label: 'الأرباح',
                data: data.profit || [],
                backgroundColor: 'rgba(59, 130, 246, 0.2)',
                borderColor: 'rgba(59, 130, 246, 1)',
                borderWidth: 2,
                fill: true
            }
        ];

        // Create chart
        this.charts.financial = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += formatCurrency(context.parsed.y);
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        display: true,
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        display: true,
                        grid: {
                            borderDash: [2, 2]
                        },
                        ticks: {
                            callback: function(value) {
                                return formatCurrency(value);
                            }
                        }
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                }
            }
        });
    }

    /**
     * Load recent activities
     */
    async loadRecentActivities() {
        try {
            const response = await DashboardAPI.getRecentActivities();
            
            if (response.success && response.data) {
                this.renderRecentActivities(response.data);
            }
            
        } catch (error) {
            console.error('Activities load error:', error);
        }
    }

    /**
     * Render recent activities
     */
    renderRecentActivities(activities) {
        const container = document.getElementById('recentActivities');
        if (!container) return;

        if (!activities || activities.length === 0) {
            container.innerHTML = `
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-info-circle text-2xl mb-2"></i>
                    <p>لا توجد أنشطة حديثة</p>
                </div>
            `;
            return;
        }

        const html = activities.map(activity => `
            <div class="flex items-start space-x-3 p-3 hover:bg-gray-50 rounded-lg transition-colors">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 rounded-full ${this.getActivityIconColor(activity.type)} flex items-center justify-center">
                        <i class="fas ${this.getActivityIcon(activity.type)} text-white text-sm"></i>
                    </div>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900">${activity.title}</p>
                    <p class="text-sm text-gray-500">${activity.description}</p>
                    <p class="text-xs text-gray-400 mt-1">${formatDate(activity.created_at, 'time')}</p>
                </div>
                ${activity.action_url ? `
                    <div class="flex-shrink-0">
                        <a href="${activity.action_url}" class="text-blue-600 hover:text-blue-800 text-sm">
                            عرض <i class="fas fa-arrow-left text-xs"></i>
                        </a>
                    </div>
                ` : ''}
            </div>
        `).join('');

        container.innerHTML = html;
    }

    /**
     * Get activity icon
     */
    getActivityIcon(type) {
        const icons = {
            'journal_created': 'fa-file-invoice',
            'journal_approved': 'fa-check-circle',
            'journal_rejected': 'fa-times-circle',
            'report_generated': 'fa-chart-bar',
            'user_login': 'fa-sign-in-alt',
            'user_logout': 'fa-sign-out-alt',
            'anomaly_detected': 'fa-exclamation-triangle',
            'backup_created': 'fa-database',
            'xbrl_submitted': 'fa-file-alt'
        };
        
        return icons[type] || 'fa-info-circle';
    }

    /**
     * Get activity icon color
     */
    getActivityIconColor(type) {
        const colors = {
            'journal_created': 'bg-blue-500',
            'journal_approved': 'bg-green-500',
            'journal_rejected': 'bg-red-500',
            'report_generated': 'bg-purple-500',
            'user_login': 'bg-gray-500',
            'user_logout': 'bg-gray-500',
            'anomaly_detected': 'bg-yellow-500',
            'backup_created': 'bg-indigo-500',
            'xbrl_submitted': 'bg-teal-500'
        };
        
        return colors[type] || 'bg-gray-500';
    }

    /**
     * Load notifications
     */
    async loadNotifications() {
        try {
            const response = await DashboardAPI.getNotifications();
            
            if (response.success && response.data) {
                this.updateNotificationCount(response.data.length);
                App.notifications = response.data;
            }
            
        } catch (error) {
            console.error('Notifications load error:', error);
        }
    }

    /**
     * Update notification count
     */
    updateNotificationCount(count) {
        const countElement = document.getElementById('notificationCount');
        if (countElement) {
            if (count > 0) {
                countElement.textContent = count > 99 ? '99+' : count;
                countElement.classList.remove('hidden');
            } else {
                countElement.classList.add('hidden');
            }
        }
    }

    /**
     * Show notifications dropdown
     */
    showNotifications() {
        // Create notifications dropdown
        const dropdown = document.createElement('div');
        dropdown.className = 'absolute top-12 left-0 w-80 bg-white rounded-lg shadow-lg border border-gray-200 z-50';
        dropdown.innerHTML = `
            <div class="p-4 border-b border-gray-200">
                <h5 class="font-semibold text-gray-900">الإشعارات</h5>
            </div>
            <div class="max-h-96 overflow-y-auto">
                ${this.renderNotifications()}
            </div>
            <div class="p-3 border-t border-gray-200">
                <a href="#notifications" class="text-sm text-blue-600 hover:text-blue-800">
                    عرض جميع الإشعارات
                </a>
            </div>
        `;

        // Add to DOM
        const notificationBtn = document.getElementById('notificationBtn');
        if (notificationBtn) {
            notificationBtn.parentNode.appendChild(dropdown);
            
            // Remove after 5 seconds
            setTimeout(() => {
                if (dropdown.parentNode) {
                    dropdown.parentNode.removeChild(dropdown);
                }
            }, 5000);
        }
    }

    /**
     * Render notifications
     */
    renderNotifications() {
        if (!App.notifications || App.notifications.length === 0) {
            return `
                <div class="p-4 text-center text-gray-500">
                    <i class="fas fa-bell-slash text-2xl mb-2"></i>
                    <p>لا توجد إشعارات جديدة</p>
                </div>
            `;
        }

        return App.notifications.map(notification => `
            <div class="p-3 border-b border-gray-100 hover:bg-gray-50 transition-colors">
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0">
                        <div class="w-2 h-2 rounded-full ${this.getNotificationColor(notification.type)} mt-2"></div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900">${notification.title}</p>
                        <p class="text-sm text-gray-600">${notification.message}</p>
                        <p class="text-xs text-gray-400 mt-1">${formatDate(notification.created_at, 'time')}</p>
                    </div>
                    ${notification.action_url ? `
                        <div class="flex-shrink-0">
                            <a href="${notification.action_url}" class="text-blue-600 hover:text-blue-800 text-xs">
                                <i class="fas fa-arrow-left"></i>
                            </a>
                        </div>
                    ` : ''}
                </div>
            </div>
        `).join('');
    }

    /**
     * Get notification color
     */
    getNotificationColor(type) {
        const colors = {
            'info': 'bg-blue-500',
            'success': 'bg-green-500',
            'warning': 'bg-yellow-500',
            'error': 'bg-red-500'
        };
        
        return colors[type] || 'bg-gray-500';
    }

    /**
     * Refresh dashboard
     */
    async refreshDashboard() {
        try {
            this.showLoading(true);
            await this.loadDashboard();
            showToast('تم تحديث لوحة التحكم', 'success');
        } catch (error) {
            console.error('Refresh error:', error);
            showToast('حدث خطأ في التحديث', 'error');
        } finally {
            this.showLoading(false);
        }
    }

    /**
     * Change dashboard period
     */
    async changePeriod(period) {
        try {
            this.showLoading(true);
            
            // Load data for the selected period
            const params = { period };
            await Promise.all([
                this.loadKPIs(),
                this.loadChart(),
                this.loadRecentActivities()
            ]);
            
        } catch (error) {
            console.error('Period change error:', error);
            showToast('حدث خطأ في تحميل البيانات', 'error');
        } finally {
            this.showLoading(false);
        }
    }

    /**
     * Show/hide loading state
     */
    showLoading(show) {
        const loadingOverlay = document.getElementById('dashboardLoading');
        if (loadingOverlay) {
            if (show) {
                loadingOverlay.classList.remove('hidden');
            } else {
                loadingOverlay.classList.add('hidden');
            }
        }
    }

    /**
     * Start auto refresh
     */
    startAutoRefresh() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
        }
        
        this.refreshInterval = setInterval(() => {
            if (App.currentPage === 'dashboard' && !App.isLoading) {
                this.refreshDashboard();
            }
        }, this.updateInterval);
    }

    /**
     * Stop auto refresh
     */
    stopAutoRefresh() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
    }

    /**
     * Destroy dashboard
     */
    destroy() {
        this.stopAutoRefresh();
        
        // Destroy charts
        Object.values(this.charts).forEach(chart => {
            if (chart && typeof chart.destroy === 'function') {
                chart.destroy();
            }
        });
        
        this.charts = {};
    }
}

// Create global dashboard manager instance
const DashboardManager = new DashboardManager();

/**
 * Load dashboard page
 */
async function loadDashboard() {
    await DashboardManager.loadDashboard();
}

// Export for use in other modules
window.DashboardManager = DashboardManager;