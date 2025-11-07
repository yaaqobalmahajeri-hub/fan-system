<?php
/**
 * FAS System - Authentication Controller
 * 
 * هذا المتحكم يتعامل مع عمليات المصادقة والأمان
 */

namespace App\Controllers;

use App\Core\Request;
use App\Services\AuthService;
use App\Services\LoggerService;

class AuthController
{
    private $authService;
    private $logger;
    
    public function __construct()
    {
        $this->authService = new AuthService();
        $this->logger = new LoggerService();
    }
    
    /**
     * User login
     */
    public function login(Request $request)
    {
        try {
            $credentials = $request->body();
            
            // Validate input
            $errors = $this->validateLoginInput($credentials);
            if (!empty($errors)) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات الدخول غير صحيحة',
                    'errors' => $errors
                ], 422);
            }
            
            // Attempt login
            $result = $this->authService->login(
                $credentials['username'],
                $credentials['password'],
                $credentials['remember'] ?? false
            );
            
            if ($result['success']) {
                // Log successful login
                $this->logger->info('User logged in successfully', [
                    'username' => $credentials['username'],
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent()
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'تم تسجيل الدخول بنجاح',
                    'data' => [
                        'token' => $result['token'],
                        'user' => $result['user'],
                        'requires_2fa' => $result['requires_2fa'] ?? false
                    ]
                ]);
            } else {
                // Log failed login attempt
                $this->logger->warning('Failed login attempt', [
                    'username' => $credentials['username'],
                    'ip' => $request->ip(),
                    'reason' => $result['message']
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'فشل تسجيل الدخول'
                ], 401);
            }
            
        } catch (\Exception $e) {
            $this->logger->error('Login error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في تسجيل الدخول'
            ], 500);
        }
    }
    
    /**
     * User logout
     */
    public function logout(Request $request)
    {
        try {
            $token = $request->bearerToken();
            
            if ($token) {
                $this->authService->logout($token);
                
                $this->logger->info('User logged out', [
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent()
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'تم تسجيل الخروج بنجاح'
            ]);
            
        } catch (\Exception $e) {
            $this->logger->error('Logout error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في تسجيل الخروج'
            ], 500);
        }
    }
    
    /**
     * Refresh authentication token
     */
    public function refresh(Request $request)
    {
        try {
            $token = $request->bearerToken();
            
            if (!$token) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token required'
                ], 401);
            }
            
            $result = $this->authService->refreshToken($token);
            
            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم تحديث التوكن بنجاح',
                    'data' => [
                        'token' => $result['token'],
                        'user' => $result['user']
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'فشل تحديث التوكن'
                ], 401);
            }
            
        } catch (\Exception $e) {
            $this->logger->error('Token refresh error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في تحديث التوكن'
            ], 500);
        }
    }
    
    /**
     * Verify 2FA code
     */
    public function verifyOtp(Request $request)
    {
        try {
            $data = $request->body();
            
            // Validate input
            if (empty($data['code'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'رمز التحقق مطلوب'
                ], 422);
            }
            
            $result = $this->authService->verify2FA($data['code']);
            
            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم التحقق بنجاح',
                    'data' => [
                        'token' => $result['token'],
                        'user' => $result['user']
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'فشل التحقق'
                ], 401);
            }
            
        } catch (\Exception $e) {
            $this->logger->error('2FA verification error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في التحقق'
            ], 500);
        }
    }
    
    /**
     * Get current user information
     */
    public function me(Request $request)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح بالوصول'
                ], 401);
            }
            
            // Get user roles and permissions
            $roles = $this->authService->getUserRoles($user['id']);
            $permissions = $this->authService->getUserPermissions($user['id']);
            
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'full_name' => $user['full_name'],
                    'department' => $user['department'],
                    'roles' => $roles,
                    'permissions' => $permissions,
                    'last_login' => $user['last_login'],
                    'created_at' => $user['created_at']
                ]
            ]);
            
        } catch (\Exception $e) {
            $this->logger->error('Get user info error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في الحصول على معلومات المستخدم'
            ], 500);
        }
    }
    
    /**
     * Validate login input
     */
    private function validateLoginInput(array $data): array
    {
        $errors = [];
        
        if (empty($data['username'])) {
            $errors['username'] = 'اسم المستخدم مطلوب';
        }
        
        if (empty($data['password'])) {
            $errors['password'] = 'كلمة المرور مطلوبة';
        }
        
        return $errors;
    }
}

// Helper function for response
function response()
{
    return new ResponseHelper();
}

class ResponseHelper
{
    public function json(array $data, int $status = 200)
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}