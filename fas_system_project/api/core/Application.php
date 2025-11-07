<?php
/**
 * FAS System - Core Application Class
 * 
 * هذه هي الفئة الرئيسية للتطبيق التي تتعامل مع الطلبات الواردة
 */

namespace App\Core;

class Application
{
    private $router;
    private $request;
    private $response;
    private $middleware;
    
    public function __construct()
    {
        $this->request = new Request();
        $this->response = new Response();
        $this->router = new Router();
        $this->middleware = [];
        
        $this->initializeRoutes();
        $this->initializeMiddleware();
    }
    
    /**
     * Initialize application routes
     */
    private function initializeRoutes()
    {
        // Authentication routes
        $this->router->post('/api/auth/login', 'AuthController@login');
        $this->router->post('/api/auth/logout', 'AuthController@logout');
        $this->router->post('/api/auth/refresh', 'AuthController@refresh');
        $this->router->post('/api/auth/otp/verify', 'AuthController@verifyOtp');
        
        // Journal routes
        $this->router->get('/api/journals', 'JournalController@index');
        $this->router->get('/api/journals/{id}', 'JournalController@show');
        $this->router->post('/api/journals', 'JournalController@store');
        $this->router->put('/api/journals/{id}', 'JournalController@update');
        $this->router->delete('/api/journals/{id}', 'JournalController@destroy');
        $this->router->post('/api/journals/{id}/approve', 'JournalController@approve');
        $this->router->post('/api/journals/{id}/reject', 'JournalController@reject');
        
        // Report routes
        $this->router->get('/api/reports/trial-balance', 'ReportController@trialBalance');
        $this->router->get('/api/reports/balance-sheet', 'ReportController@balanceSheet');
        $this->router->get('/api/reports/income-statement', 'ReportController@incomeStatement');
        $this->router->get('/api/reports/cash-flow', 'ReportController@cashFlow');
        
        // AI routes
        $this->router->post('/api/ai/suggest-accounts', 'AiController@suggestAccounts');
        $this->router->post('/api/ai/anomaly-detect', 'AiController@detectAnomalies');
        $this->router->post('/api/ai/forecast', 'AiController@forecast');
        
        // XBRL routes
        $this->router->get('/api/xbrl/reports', 'XbrlController@index');
        $this->router->post('/api/xbrl/reports', 'XbrlController@store');
        $this->router->get('/api/xbrl/reports/{id}', 'XbrlController@show');
        $this->router->post('/api/xbrl/reports/{id}/generate', 'XbrlController@generate');
        $this->router->post('/api/xbrl/reports/{id}/dispatch', 'XbrlController@dispatch');
        
        // Admin routes
        $this->router->get('/api/admin/users', 'AdminController@users');
        $this->router->post('/api/admin/users', 'AdminController@createUser');
        $this->router->get('/api/admin/audit-log', 'AdminController@auditLog');
        $this->router->get('/api/admin/dashboard', 'AdminController@dashboard');
        
        // Bank reconciliation routes
        $this->router->get('/api/bank/statements', 'BankController@statements');
        $this->router->post('/api/bank/statement/import', 'BankController@importStatement');
        $this->router->post('/api/bank/reconcile/run', 'BankController@runReconciliation');
        $this->router->get('/api/bank/match', 'BankController@matches');
        
        // Accounts Payable routes
        $this->router->get('/api/ap/invoices', 'ApController@invoices');
        $this->router->post('/api/ap/invoices', 'ApController@createInvoice');
        $this->router->post('/api/ap/match', 'ApController@matchInvoice');
        $this->router->post('/api/ap/post', 'ApController@postInvoice');
        
        // Accounts Receivable routes
        $this->router->get('/api/ar/contracts', 'ArController@contracts');
        $this->router->post('/api/ar/contracts', 'ArController@createContract');
        $this->router->post('/api/ar/billing', 'ArController@runBilling');
        $this->router->get('/api/revrec/schedule', 'ArController@revenueSchedule');
        
        // Fixed Assets routes
        $this->router->get('/api/fa/assets', 'FaController@assets');
        $this->router->post('/api/fa/assets', 'FaController@createAsset');
        $this->router->post('/api/fa/depr/simulate', 'FaController@simulateDepreciation');
        $this->router->post('/api/fa/capitalize', 'FaController@capitalizeAsset');
        
        // Expense Management routes
        $this->router->get('/api/expenses/reports', 'ExpenseController@reports');
        $this->router->post('/api/expenses/reports', 'ExpenseController@createReport');
        $this->router->post('/api/expenses/approve', 'ExpenseController@approveReport');
        
        // Trade Finance routes
        $this->router->get('/api/trade/lg', 'TradeController@lettersOfGuarantee');
        $this->router->get('/api/trade/lc', 'TradeController@lettersOfCredit');
        $this->router->post('/api/trade/lg', 'TradeController@createLG');
        $this->router->post('/api/trade/lc', 'TradeController@createLC');
        $this->router->post('/api/trade/close', 'TradeController@closeTrade');
        
        // Cash Journal routes
        $this->router->get('/api/cash/journal', 'CashController@journal');
        $this->router->post('/api/cash/post', 'CashController@postEntry');
        
        // Blockchain verification
        $this->router->get('/api/blockchain/verify', 'BlockchainController@verify');
        
        // Notification routes
        $this->router->get('/api/notifications', 'NotificationController@index');
        $this->router->put('/api/notifications/{id}/read', 'NotificationController@markAsRead');
        
        // Closing routes
        $this->router->get('/api/closing/runs', 'ClosingController@runs');
        $this->router->post('/api/closing/execute', 'ClosingController@execute');
        $this->router->get('/api/closing/tasks', 'ClosingController@tasks');
        $this->router->get('/api/closing/errors', 'ClosingController@errors');
    }
    
    /**
     * Initialize middleware stack
     */
    private function initializeMiddleware()
    {
        // CORS middleware should be first
        $this->middleware[] = new \App\Middleware\CorsMiddleware();
        
        // Rate limiting middleware
        $this->middleware[] = new \App\Middleware\RateLimitMiddleware();
        
        // CSRF protection for state-changing operations
        if (in_array($this->request->method(), ['POST', 'PUT', 'DELETE'])) {
            $this->middleware[] = new \App\Middleware\CsrfMiddleware();
        }
        
        // Authentication middleware for protected routes
        if ($this->isProtectedRoute()) {
            $this->middleware[] = new \App\Middleware\AuthMiddleware();
        }
        
        // Audit logging middleware
        $this->middleware[] = new \App\Middleware\AuditMiddleware();
    }
    
    /**
     * Check if current route requires authentication
     */
    private function isProtectedRoute(): bool
    {
        $path = $this->request->path();
        
        // Public routes that don't require authentication
        $publicRoutes = [
            '/api/auth/login',
            '/api/auth/refresh',
        ];
        
        return !in_array($path, $publicRoutes);
    }
    
    /**
     * Handle incoming request
     */
    public function handleRequest()
    {
        try {
            // Run middleware stack
            foreach ($this->middleware as $middleware) {
                $result = $middleware->handle($this->request);
                if ($result !== true) {
                    return $this->response->json([
                        'error' => 'Middleware failed',
                        'message' => $result
                    ], 403);
                }
            }
            
            // Route the request
            $response = $this->router->dispatch($this->request);
            
            return $response;
            
        } catch (\Exception $e) {
            // Handle exceptions
            $statusCode = $e->getCode() ?: 500;
            $message = $e->getMessage();
            
            // Log error
            error_log("Application error: $message in " . $e->getFile() . ':' . $e->getLine());
            
            return $this->response->json([
                'error' => 'Application error',
                'message' => $message,
                'code' => $statusCode
            ], $statusCode);
        }
    }
}