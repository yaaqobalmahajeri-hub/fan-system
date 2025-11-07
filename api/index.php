<?php
/**
 * FAS System - API Entry Point
 * 
 * هذا الملف هو نقطة الدخول الرئيسية لواجهة API
 * يقوم بتحميل المكونات الأساسية وتوجيه الطلبات
 */

// Set content type and headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Load environment configuration
require_once __DIR__ . '/../config/bootstrap.php';

// Error handling
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    throw new ErrorException($errstr, $errno, 0, $errfile, $errline);
});

// Global exception handler
set_exception_handler(function($exception) {
    $logger = new \App\Services\LoggerService();
    $logger->error('Unhandled exception: ' . $exception->getMessage(), [
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString()
    ]);
    
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal Server Error',
        'message' => 'حدث خطأ داخلي في النظام',
        'code' => 500
    ]);
});

try {
    // Initialize the application
    $app = new \App\Core\Application();
    
    // Handle the request
    $response = $app->handleRequest();
    
    // Send response
    echo $response;
    
} catch (\Exception $e) {
    // Log the error
    $logger = new \App\Services\LoggerService();
    $logger->error('Application error: ' . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);
    
    // Return error response
    http_response_code(500);
    echo json_encode([
        'error' => 'Application Error',
        'message' => 'حدث خطأ في تطبيق',
        'code' => 500
    ]);
}