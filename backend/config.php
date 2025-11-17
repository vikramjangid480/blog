<?php
/**
 * Database Configuration
 * Production-ready configuration with environment variables
 */

class DatabaseConfig {
    private $host = 'localhost';
    private $db_name = 'boganto_blog';
    private $username = 'root';
    private $password = 'Vj2004@jangid';
    public $conn;

    public function __construct() {
        // Load from environment variables (use getenv or $_ENV)
        $this->host = getenv('DB_HOST') ?: $_ENV['DB_HOST'] ?? 'localhost';
        $this->db_name = getenv('DB_NAME') ?: $_ENV['DB_NAME'] ?? 'boganto_blog';
        $this->username = getenv('DB_USER') ?: $_ENV['DB_USER'] ?? 'root';
        $this->password = getenv('DB_PASSWORD') ?: $_ENV['DB_PASSWORD'] ?? '';
        $this->port = getenv('DB_PORT') ?: $_ENV['DB_PORT'] ?? 3306;
    }

    public function getConnection() {
        $this->conn = null;
        
        try {
            // Build DSN string with proper parameters
            $dsn = "mysql:host=" . $this->host . 
                   ";port=" . $this->port . 
                   ";dbname=" . $this->db_name . 
                   ";charset=utf8mb4";

            $this->conn = new PDO(
                $dsn,
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
                ]
            );
        } catch(PDOException $exception) {
            // Log error securely (don't expose details in production)
            error_log("Database connection error: " . $exception->getMessage());
            
            // Return meaningful error only in development
            $appEnv = getenv('APP_ENV') ?: $_ENV['APP_ENV'] ?? 'production';
            if ($appEnv === 'development') {
                sendResponse(['error' => 'Database connection failed: ' . $exception->getMessage()], 500);
            } else {
                sendResponse(['error' => 'Database connection failed'], 500);
            }
        }
        
        return $this->conn;
    }

    /**
     * Test connection without throwing errors
     */
    public function testConnection() {
        try {
            $this->getConnection();
            return true;
        } catch (Exception $e) {
            error_log("Connection test failed: " . $e->getMessage());
            return false;
        }
    }
}


/**
 * CORS Configuration
 * Should use environment variables for allowed origins
 */
function setupCORS() {
    $allowedOrigins = explode(',', getenv('ALLOWED_ORIGINS') ?: $_ENV['ALLOWED_ORIGINS'] ?? 'https://boganto.com');
    
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $origin = filter_var($origin, FILTER_SANITIZE_URL);
    
    // Check if origin is allowed
    $isAllowed = false;
    foreach ($allowedOrigins as $allowedOrigin) {
        $allowedOrigin = trim($allowedOrigin);
        if ($allowedOrigin === $origin || $allowedOrigin === '*') {
            $isAllowed = true;
            break;
        }
    }
    
    if ($isAllowed) {
        header("Access-Control-Allow-Origin: $origin");
    } else {
        // Default to main domain if origin not allowed
        header("Access-Control-Allow-Origin: " . trim($allowedOrigins[0]));
    }
    
    header("Access-Control-Allow-Credentials: true");
    header("Content-Type: application/json; charset=UTF-8");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Max-Age: 3600");
    header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");
}

// Setup CORS for all requests
setupCORS();

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

/**
 * Input Sanitization
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Generate URL-friendly slug
 */
function generateSlug($string) {
    $string = mb_strtolower($string, 'UTF-8');
    $string = preg_replace('/[^a-z0-9]+/', '-', $string);
    $string = trim($string, '-');
    return $string;
}

/**
 * Validate email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * File upload handler with proper security
 * @param array $file - $_FILES array element
 * @param string $subfolder - Subfolder in uploads directory
 * @return string|false - File path or false on failure
 */
function uploadFile($file, $subfolder = '') {
    $upload_dir = __DIR__ . '/../uploads/';
    
    // Create subfolder if specified
    if ($subfolder) {
        $subfolder = preg_replace('/[^a-z0-9-_]/i', '', $subfolder); // Sanitize subfolder name
        $upload_dir .= $subfolder . '/';
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                error_log("Failed to create upload directory: $upload_dir");
                return false;
            }
        }
    }
    
    // Check for upload errors
    if (!isset($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        error_log('File upload error: ' . ($file['error'] ?? 'Unknown'));
        return false;
    }
    
    // Validate file type using MIME type detection
    $allowedMimeTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedMimeTypes)) {
        error_log('Invalid file type detected: ' . $mimeType);
        return false;
    }
    
    // Validate file size (5MB max)
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        error_log('File too large: ' . $file['size'] . ' bytes');
        return false;
    }
    
    // Generate unique filename (prevent directory traversal)
    $originalName = basename($file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filePath = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        error_log("Failed to move uploaded file to: $filePath");
        return false;
    }
    
    // Set proper permissions
    chmod($filePath, 0644);
    
    return '/uploads/' . ($subfolder ? $subfolder . '/' : '') . $filename;
}

/**
 * Convert relative image paths to full URLs
 */
function getFullImageUrl($imagePath) {
    if (!$imagePath) {
        return null;
    }
    
    // If it's already a full URL, return as-is
    if (strpos($imagePath, 'http') === 0) {
        return $imagePath;
    }
    
    // Get base URL from environment or use default
    $baseUrl = getenv('APP_URL') ?: $_ENV['APP_URL'] ?? 'https://boganto.com';
    $baseUrl = rtrim($baseUrl, '/');
    
    // If it's a relative path to uploads, convert to full URL
    if (strpos($imagePath, '/uploads/') === 0) {
        return $baseUrl . $imagePath;
    }
    
    // If it's just a filename, assume it's in uploads
    if (strpos($imagePath, '/') === false) {
        return $baseUrl . '/uploads/' . $imagePath;
    }
    
    return $imagePath;
}

/**
 * Send standardized JSON response
 */
function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

/**
 * Log security events (create logs directory if needed)
 */
function logSecurityEvent($event, $details = []) {
    $logsDir = __DIR__ . '/../logs';
    if (!is_dir($logsDir)) {
        mkdir($logsDir, 0755, true);
    }
    
    $logMessage = sprintf(
        "[%s] %s | IP: %s | User-Agent: %s | Details: %s\n",
        date('Y-m-d H:i:s'),
        $event,
        $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 100),
        json_encode($details)
    );
    
    error_log($logMessage, 3, $logsDir . '/security.log');
}
?>