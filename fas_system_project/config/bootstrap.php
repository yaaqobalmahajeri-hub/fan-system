<?php
/**
 * FAS System - Bootstrap Configuration
 * 
 * هذا الملف يقوم بتحميل الإعدادات الأساسية والمكتبات المطلوبة
 */

// Define application paths
define('APP_ROOT', dirname(__DIR__));
define('API_PATH', APP_ROOT . '/api');
define('CONFIG_PATH', APP_ROOT . '/config');
define('PUBLIC_PATH', APP_ROOT . '/public');
define('STORAGE_PATH', APP_ROOT . '/storage');

// Load environment variables
if (file_exists(APP_ROOT . '/.env')) {
    $lines = file(APP_ROOT . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
    }
}

// Set default timezone
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Asia/Riyadh');

// Load composer autoloader
if (file_exists(APP_ROOT . '/vendor/autoload.php')) {
    require_once APP_ROOT . '/vendor/autoload.php';
}

// Load core classes
require_once API_PATH . '/core/Application.php';
require_once API_PATH . '/core/Database.php';
require_once API_PATH . '/core/Request.php';
require_once API_PATH . '/core/Response.php';
require_once API_PATH . '/core/Router.php';

// Load middleware
require_once API_PATH . '/middleware/AuthMiddleware.php';
require_once API_PATH . '/middleware/CorsMiddleware.php';
require_once API_PATH . '/middleware/CsrfMiddleware.php';
require_once API_PATH . '/middleware/RateLimitMiddleware.php';
require_once API_PATH . '/middleware/AuditMiddleware.php';

// Load services
require_once API_PATH . '/services/AuthService.php';
require_once API_PATH . '/services/JournalService.php';
require_once API_PATH . '/services/ReportService.php';
require_once API_PATH . '/services/AiService.php';
require_once API_PATH . '/services/XbrlService.php';
require_once API_PATH . '/services/BlockchainService.php';
require_once API_PATH . '/services/LoggerService.php';

// Load models
require_once API_PATH . '/models/User.php';
require_once API_PATH . '/models/Journal.php';
require_once API_PATH . '/models/Account.php';
require_once API_PATH . '/models/AuditLog.php';

// Load controllers
require_once API_PATH . '/controllers/AuthController.php';
require_once API_PATH . '/controllers/JournalController.php';
require_once API_PATH . '/controllers/ReportController.php';
require_once API_PATH . '/controllers/AiController.php';
require_once API_PATH . '/controllers/XbrlController.php';
require_once API_PATH . '/controllers/AdminController.php';

// Initialize error reporting
if ($_ENV['APP_DEBUG'] ?? false) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// Set session configuration
ini_set('session.gc_maxlifetime', $_ENV['SESSION_LIFETIME'] ?? 1440);
ini_set('session.cookie_lifetime', $_ENV['SESSION_LIFETIME'] ?? 1440);
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}