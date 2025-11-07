<?php
/**
 * FAS System - HTTP Response Class
 * 
 * هذه الفئة تتعامل مع الردود HTTP الصادرة
 */

namespace App\Core;

class Response
{
    private $headers = [];
    private $statusCode = 200;
    private $content;
    
    /**
     * Set response header
     */
    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }
    
    /**
     * Set multiple headers
     */
    public function headers(array $headers): self
    {
        $this->headers = array_merge($this->headers, $headers);
        return $this;
    }
    
    /**
     * Set HTTP status code
     */
    public function status(int $code): self
    {
        $this->statusCode = $code;
        return $this;
    }
    
    /**
     * Send headers
     */
    private function sendHeaders()
    {
        // Send status header
        http_response_code($this->statusCode);
        
        // Send custom headers
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }
    }
    
    /**
     * Send JSON response
     */
    public function json(array $data, int $statusCode = 200): string
    {
        $this->statusCode = $statusCode;
        $this->header('Content-Type', 'application/json; charset=utf-8');
        
        $this->sendHeaders();
        
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        
        if ($json === false) {
            $this->statusCode = 500;
            http_response_code(500);
            return json_encode([
                'error' => 'JSON encoding failed',
                'message' => 'فشل في تحويل البيانات إلى JSON'
            ]);
        }
        
        return $json;
    }
    
    /**
     * Send success response
     */
    public function success(array $data = [], string $message = 'Success'): string
    {
        return $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], 200);
    }
    
    /**
     * Send error response
     */
    public function error(string $message, int $statusCode = 400, array $data = []): string
    {
        return $this->json([
            'success' => false,
            'error' => $message,
            'data' => $data
        ], $statusCode);
    }
    
    /**
     * Send created response (201)
     */
    public function created(array $data = [], string $message = 'Resource created successfully'): string
    {
        return $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], 201);
    }
    
    /**
     * Send updated response (200)
     */
    public function updated(array $data = [], string $message = 'Resource updated successfully'): string
    {
        return $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], 200);
    }
    
    /**
     * Send deleted response (204)
     */
    public function deleted(string $message = 'Resource deleted successfully'): string
    {
        $this->statusCode = 204;
        $this->sendHeaders();
        return $this->json([
            'success' => true,
            'message' => $message
        ], 204);
    }
    
    /**
     * Send unauthorized response (401)
     */
    public function unauthorized(string $message = 'Unauthorized access'): string
    {
        return $this->error($message, 401);
    }
    
    /**
     * Send forbidden response (403)
     */
    public function forbidden(string $message = 'Forbidden access'): string
    {
        return $this->error($message, 403);
    }
    
    /**
     * Send not found response (404)
     */
    public function notFound(string $message = 'Resource not found'): string
    {
        return $this->error($message, 404);
    }
    
    /**
     * Send validation error response (422)
     */
    public function validationError(array $errors, string $message = 'Validation failed'): string
    {
        return $this->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], 422);
    }
    
    /**
     * Send server error response (500)
     */
    public function serverError(string $message = 'Internal server error'): string
    {
        return $this->error($message, 500);
    }
    
    /**
     * Send paginated response
     */
    public function paginate(array $data, int $page, int $limit, int $total): string
    {
        $totalPages = ceil($total / $limit);
        
        return $this->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1
            ]
        ]);
    }
    
    /**
     * Send download response
     */
    public function download(string $filePath, string $fileName = null): void
    {
        if (!file_exists($filePath)) {
            $this->notFound('File not found');
            return;
        }
        
        if ($fileName === null) {
            $fileName = basename($filePath);
        }
        
        $this->header('Content-Type', 'application/octet-stream');
        $this->header('Content-Disposition', "attachment; filename=\"$fileName\"");
        $this->header('Content-Length', filesize($filePath));
        $this->header('Cache-Control', 'no-cache, must-revalidate');
        
        $this->sendHeaders();
        readfile($filePath);
        exit;
    }
    
    /**
     * Send redirect response
     */
    public function redirect(string $url, int $statusCode = 302): void
    {
        $this->statusCode = $statusCode;
        $this->header('Location', $url);
        $this->sendHeaders();
        exit;
    }
    
    /**
     * Send raw response
     */
    public function raw(string $content, string $contentType = 'text/plain'): string
    {
        $this->header('Content-Type', $contentType);
        $this->sendHeaders();
        return $content;
    }
    
    /**
     * Get current status code
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
    
    /**
     * Get all headers
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }
}