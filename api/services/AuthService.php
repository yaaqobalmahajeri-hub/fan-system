<?php
/**
 * FAS System - Authentication Service
 * 
 * هذه الخدمة تتعامل مع منطق المصادقة والأمان
 */

namespace App\Services;

use App\Core\Database;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthService
{
    private $db;
    private $jwtSecret;
    private $jwtAlgorithm;
    private $jwtExpiration;
    
    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->jwtSecret = $_ENV['JWT_SECRET'] ?? 'your-secret-key';
        $this->jwtAlgorithm = $_ENV['JWT_ALGORITHM'] ?? 'HS256';
        $this->jwtExpiration = intval($_ENV['JWT_EXPIRATION'] ?? 3600);
    }
    
    /**
     * Authenticate user with username and password
     */
    public function login(string $username, string $password, bool $remember = false): array
    {
        try {
            // Find user by username or email
            $user = $this->db->fetchOne(
                "SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1",
                [$username, $username]
            );
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'اسم المستخدم أو كلمة المرور غير صحيحة'
                ];
            }
            
            // Verify password
            if (!password_verify($password, $user['password_hash'])) {
                return [
                    'success' => false,
                    'message' => 'اسم المستخدم أو كلمة المرور غير صحيحة'
                ];
            }
            
            // Check if account is locked
            if ($user['login_attempts'] >= 5 && 
                strtotime($user['locked_until']) > time()) {
                return [
                    'success' => false,
                    'message' => 'الحساب مقفل مؤقتاً. يرجى المحاولة لاحقاً'
                ];
            }
            
            // Reset failed attempts
            $this->db->update('users', 
                ['login_attempts' => 0, 'locked_until' => null],
                ['id' => $user['id']]
            );
            
            // Generate JWT token
            $token = $this->generateToken($user, $remember);
            
            // Update last login
            $this->db->update('users', 
                ['last_login' => date('Y-m-d H:i:s')],
                ['id' => $user['id']]
            );
            
            // Log successful login
            $this->logLoginAttempt($user['id'], true);
            
            return [
                'success' => true,
                'token' => $token,
                'user' => $this->formatUserData($user),
                'requires_2fa' => $user['two_factor_enabled'] && $user['two_factor_method'] !== null
            ];
            
        } catch (\Exception $e) {
            // Log error
            error_log("Login error: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'حدث خطأ في عملية تسجيل الدخول'
            ];
        }
    }
    
    /**
     * Logout user
     */
    public function logout(string $token): bool
    {
        try {
            // Decode token to get user info
            $decoded = JWT::decode($token, new Key($this->jwtSecret, $this->jwtAlgorithm));
            
            // Add token to blacklist (in real app, use Redis or database)
            $this->blacklistToken($token, $decoded->exp);
            
            return true;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Refresh authentication token
     */
    public function refreshToken(string $token): array
    {
        try {
            // Decode and verify token
            $decoded = JWT::decode($token, new Key($this->jwtSecret, $this->jwtAlgorithm));
            
            // Check if token is refreshable
            if (!isset($decoded->refresh) || !$decoded->refresh) {
                return [
                    'success' => false,
                    'message' => 'Token cannot be refreshed'
                ];
            }
            
            // Get user data
            $user = $this->db->fetchOne(
                "SELECT * FROM users WHERE id = ? AND is_active = 1",
                [$decoded->sub]
            );
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found'
                ];
            }
            
            // Generate new token
            $newToken = $this->generateToken($user, false);
            
            return [
                'success' => true,
                'token' => $newToken,
                'user' => $this->formatUserData($user)
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Invalid token'
            ];
        }
    }
    
    /**
     * Verify 2FA code
     */
    public function verify2FA(string $code, ?string $userId = null): array
    {
        try {
            // In a real implementation, this would verify:
            // - SMS code
            // - Authenticator app code (TOTP)
            // - Email code
            
            // For now, we'll simulate verification
            $validCodes = ['123456', '654321', '000000']; // Mock valid codes
            
            if (in_array($code, $validCodes)) {
                // Get user if not provided
                if (!$userId) {
                    // Get from session or current context
                    $userId = $this->getCurrentUserId();
                }
                
                $user = $this->db->fetchOne(
                    "SELECT * FROM users WHERE id = ? AND is_active = 1",
                    [$userId]
                );
                
                if ($user) {
                    // Generate final token
                    $token = $this->generateToken($user, false);
                    
                    return [
                        'success' => true,
                        'token' => $token,
                        'user' => $this->formatUserData($user)
                    ];
                }
            }
            
            return [
                'success' => false,
                'message' => 'رمز التحقق غير صحيح'
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'حدث خطأ في التحقق'
            ];
        }
    }
    
    /**
     * Generate JWT token
     */
    private function generateToken(array $user, bool $remember = false): string
    {
        $now = time();
        $expiration = $remember ? ($this->jwtExpiration * 24) : $this->jwtExpiration; // 24x longer for remember me
        
        $payload = [
            'iss' => 'fas-system', // Issuer
            'aud' => 'fas-users',  // Audience
            'iat' => $now,         // Issued at
            'nbf' => $now,         // Not before
            'exp' => $now + $expiration, // Expiration
            'sub' => $user['id'],  // Subject (user ID)
            'username' => $user['username'],
            'email' => $user['email'],
            'refresh' => true      // Allow refresh
        ];
        
        return JWT::encode($payload, $this->jwtSecret, $this->jwtAlgorithm);
    }
    
    /**
     * Validate JWT token
     */
    public function validateToken(string $token): ?array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->jwtSecret, $this->jwtAlgorithm));
            
            // Check if token is blacklisted
            if ($this->isTokenBlacklisted($token)) {
                return null;
            }
            
            return [
                'user_id' => $decoded->sub,
                'username' => $decoded->username,
                'email' => $decoded->email,
                'exp' => $decoded->exp
            ];
            
        } catch (\Exception $e) {
            return null;
        }
    }
    
    /**
     * Get user roles
     */
    public function getUserRoles(int $userId): array
    {
        $roles = $this->db->fetchAll(
            "SELECT r.name, r.display_name 
             FROM roles r 
             INNER JOIN user_roles ur ON r.id = ur.role_id 
             WHERE ur.user_id = ? AND r.is_active = 1",
            [$userId]
        );
        
        return array_column($roles, 'name');
    }
    
    /**
     * Get user permissions
     */
    public function getUserPermissions(int $userId): array
    {
        $permissions = $this->db->fetchAll(
            "SELECT DISTINCT p.name 
             FROM permissions p 
             INNER JOIN role_permissions rp ON p.id = rp.permission_id 
             INNER JOIN user_roles ur ON rp.role_id = ur.role_id 
             WHERE ur.user_id = ?",
            [$userId]
        );
        
        return array_column($permissions, 'name');
    }
    
    /**
     * Check if user has permission
     */
    public function hasPermission(int $userId, string $permission): bool
    {
        $permissions = $this->getUserPermissions($userId);
        return in_array($permission, $permissions);
    }
    
    /**
     * Check if user has role
     */
    public function hasRole(int $userId, string $role): bool
    {
        $roles = $this->getUserRoles($userId);
        return in_array($role, $roles);
    }
    
    /**
     * Log login attempt
     */
    private function logLoginAttempt(int $userId, bool $success): void
    {
        try {
            if ($success) {
                $this->db->update('users', 
                    ['login_attempts' => 0, 'locked_until' => null],
                    ['id' => $userId]
                );
            } else {
                $this->db->execute(
                    "UPDATE users SET login_attempts = login_attempts + 1, 
                     locked_until = CASE WHEN login_attempts >= 4 THEN DATE_ADD(NOW(), INTERVAL 30 MINUTE) ELSE locked_until END 
                     WHERE id = ?",
                    [$userId]
                );
            }
        } catch (\Exception $e) {
            error_log("Failed to log login attempt: " . $e->getMessage());
        }
    }
    
    /**
     * Format user data for response
     */
    private function formatUserData(array $user): array
    {
        return [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'department' => $user['department'],
            'employee_id' => $user['employee_id'],
            'phone' => $user['phone'],
            'is_active' => $user['is_active'],
            'last_login' => $user['last_login'],
            'created_at' => $user['created_at']
        ];
    }
    
    /**
     * Get current user ID from context
     */
    private function getCurrentUserId(): ?int
    {
        // In a real implementation, this would get from session or context
        return null;
    }
    
    /**
     * Blacklist token
     */
    private function blacklistToken(string $token, int $exp): void
    {
        // In a real implementation, store in Redis or database
        // For now, we'll just log it
        error_log("Token blacklisted: " . substr($token, 0, 20) . "...");
    }
    
    /**
     * Check if token is blacklisted
     */
    private function isTokenBlacklisted(string $token): bool
    {
        // In a real implementation, check Redis or database
        return false;
    }
}