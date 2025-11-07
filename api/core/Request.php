<?php
/**
 * FAS System - HTTP Request Class
 * 
 * هذه الفئة تتعامل مع الطلبات HTTP الواردة
 */

namespace App\Core;

class Request
{
    private $method;
    private $uri;
    private $headers;
    private $body;
    private $query;
    private $params;
    private $cookies;
    private $files;
    
    public function __construct()
    {
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->uri = $_SERVER['REQUEST_URI'] ?? '/';
        $this->headers = $this->extractHeaders();
        $this->body = $this->extractBody();
        $this->query = $_GET;
        $this->params = [];
        $this->cookies = $_COOKIE;
        $this->files = $_FILES;
    }
    
    /**
     * Extract headers from the request
     */
    private function extractHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $headerName = str_replace('HTTP_', '', $key);
                $headerName = str_replace('_', '-', $headerName);
                $headers[$headerName] = $value;
            }
        }
        return $headers;
    }
    
    /**
     * Extract request body
     */
    private function extractBody()
    {
        $input = file_get_contents('php://input');
        
        if (empty($input)) {
            return [];
        }
        
        $contentType = $this->header('Content-Type');
        
        if (strpos($contentType, 'application/json') !== false) {
            $decoded = json_decode($input, true);
            return $decoded ?: [];
        } elseif (strpos($contentType, 'application/x-www-form-urlencoded') !== false) {
            parse_str($input, $data);
            return $data;
        } elseif (strpos($contentType, 'multipart/form-data') !== false) {
            return $_POST;
        }
        
        return [];
    }
    
    /**
     * Get HTTP method
     */
    public function method(): string
    {
        return $this->method;
    }
    
    /**
     * Get request URI
     */
    public function uri(): string
    {
        return parse_url($this->uri, PHP_URL_PATH);
    }
    
    /**
     * Get full URL
     */
    public function url(): string
    {
        $scheme = $_SERVER['REQUEST_SCHEME'] ?? 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . $this->uri;
    }
    
    /**
     * Get request path
     */
    public function path(): string
    {
        return $this->uri();
    }
    
    /**
     * Get a header value
     */
    public function header(string $name, $default = null)
    {
        $name = strtoupper(str_replace('-', '_', $name));
        return $this->headers[$name] ?? $default;
    }
    
    /**
     * Get all headers
     */
    public function headers(): array
    {
        return $this->headers;
    }
    
    /**
     * Get authorization token
     */
    public function bearerToken(): ?string
    {
        $auth = $this->header('Authorization');
        if ($auth && strpos($auth, 'Bearer ') === 0) {
            return substr($auth, 7);
        }
        return null;
    }
    
    /**
     * Get request body
     */
    public function body(): array
    {
        return $this->body;
    }
    
    /**
     * Get a value from request body
     */
    public function input(string $key, $default = null)
    {
        return $this->body[$key] ?? $default;
    }
    
    /**
     * Get all input data
     */
    public function all(): array
    {
        return $this->body;
    }
    
    /**
     * Get query parameters
     */
    public function query(string $key, $default = null)
    {
        return $this->query[$key] ?? $default;
    }
    
    /**
     * Get all query parameters
     */
    public function allQuery(): array
    {
        return $this->query;
    }
    
    /**
     * Set route parameters
     */
    public function setParams(array $params)
    {
        $this->params = $params;
    }
    
    /**
     * Get route parameter
     */
    public function param(string $key, $default = null)
    {
        return $this->params[$key] ?? $default;
    }
    
    /**
     * Get all route parameters
     */
    public function params(): array
    {
        return $this->params;
    }
    
    /**
     * Get cookie value
     */
    public function cookie(string $key, $default = null)
    {
        return $this->cookies[$key] ?? $default;
    }
    
    /**
     * Get all cookies
     */
    public function cookies(): array
    {
        return $this->cookies;
    }
    
    /**
     * Get uploaded file
     */
    public function file(string $key)
    {
        return $this->files[$key] ?? null;
    }
    
    /**
     * Get all uploaded files
     */
    public function files(): array
    {
        return $this->files;
    }
    
    /**
     * Check if request is AJAX
     */
    public function isAjax(): bool
    {
        return $this->header('X-Requested-With') === 'XMLHttpRequest';
    }
    
    /**
     * Check if request is JSON
     */
    public function isJson(): bool
    {
        $contentType = $this->header('Content-Type');
        return strpos($contentType, 'application/json') !== false;
    }
    
    /**
     * Get client IP address
     */
    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    /**
     * Get user agent
     */
    public function userAgent(): string
    {
        return $this->header('User-Agent', '');
    }
    
    /**
     * Get referrer
     */
    public function referrer(): ?string
    {
        return $this->header('Referer');
    }
    
    /**
     * Check if request is secure (HTTPS)
     */
    public function isSecure(): bool
    {
        return isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }
    
    /**
     * Get request scheme
     */
    public function scheme(): string
    {
        return $this->isSecure() ? 'https' : 'http';
    }
    
    /**
     * Get host
     */
    public function host(): string
    {
        return $_SERVER['HTTP_HOST'] ?? 'localhost';
    }
    
    /**
     * Get port
     */
    public function port(): int
    {
        return $_SERVER['SERVER_PORT'] ?? 80;
    }
    
    /**
     * Validate required fields
     */
    public function validate(array $rules): array
    {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $value = $this->input($field);
            
            // Required validation
            if (strpos($rule, 'required') !== false && empty($value)) {
                $errors[$field] = "الحقل $field مطلوب";
                continue;
            }
            
            // Skip other validations if field is empty and not required
            if (empty($value) && strpos($rule, 'required') === false) {
                continue;
            }
            
            // Email validation
            if (strpos($rule, 'email') !== false && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$field] = "الحقل $field يجب أن يكون بريد إلكتروني صحيح";
            }
            
            // Numeric validation
            if (strpos($rule, 'numeric') !== false && !is_numeric($value)) {
                $errors[$field] = "الحقل $field يجب أن يكون رقمياً";
            }
            
            // Min length validation
            if (preg_match('/min:(\d+)/', $rule, $matches)) {
                $minLength = (int)$matches[1];
                if (strlen($value) < $minLength) {
                    $errors[$field] = "الحقل $field يجب أن لا يقل عن $minLength أحرف";
                }
            }
            
            // Max length validation
            if (preg_match('/max:(\d+)/', $rule, $matches)) {
                $maxLength = (int)$matches[1];
                if (strlen($value) > $maxLength) {
                    $errors[$field] = "الحقل $field يجب أن لا يزيد عن $maxLength أحرف";
                }
            }
        }
        
        return $errors;
    }
}