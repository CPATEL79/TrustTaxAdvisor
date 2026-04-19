<?php
/**
 * Database Configuration
 * Update these settings based on your cPanel MySQL database
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');
define('DB_CHARSET', 'utf8mb4');

/**
 * 🏢 FIRM CONFIGURATION - Trust Tax Advisor
 */
define('FIRM_NAME', 'Trust Tax Advisor');
define('FIRM_ADDRESS', '426-A Vihav Trade Center, Vadodara, Gujarat 391410');
define('FIRM_PHONE', '+91 94285 15638');
define('FIRM_EMAIL', 'hello@trusttaxadvisor.com');
define('FIRM_GSTIN', '24ABCDE1234F1Z5'); // Update with actual GSTIN
define('FIRM_PAN', 'ABCDE1234F');       // Update with actual PAN

/**
 * Application Settings
 */
define('APP_NAME', 'CA/CS Service Management System');
define('BASE_URL', 'http://localhost/'); // Change to your domain
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB

/**
 * Security Settings
 */
define('HASH_COST', 10); // For password_hash
define('SESSION_LIFETIME', 3600); // 1 hour

/**
 * Create Database Connection
 */
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

/**
 * Helper Functions
 */

// Start secure session
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// CSRF Token Generation
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// CSRF Token Verification
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check user role
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../index.php');
        exit;
    }
}

// Redirect if not authorized
function requireRole($allowedRoles) {
    requireLogin();
    if (!in_array($_SESSION['user_role'], (array)$allowedRoles)) {
        header('Location: ../unauthorized.php');
        exit;
    }
}

// Sanitize input
function clean($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Validate PAN (Indian Permanent Account Number)
function validatePAN($pan) {
    $pattern = '/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/';
    return preg_match($pattern, strtoupper($pan));
}

// Validate GSTIN
function validateGSTIN($gstin) {
    $pattern = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/';
    return preg_match($pattern, strtoupper($gstin));
}

// Calculate GST
function calculateGST($amount, $rate, $isInterState = false) {
    $gstAmount = ($amount * $rate) / 100;
    
    if ($isInterState) {
        // IGST
        return ['cgst' => 0, 'sgst' => 0, 'igst' => $gstAmount, 'total' => $gstAmount];
    } else {
        // CGST + SGST (split equally)
        $halfGST = $gstAmount / 2;
        return ['cgst' => $halfGST, 'sgst' => $halfGST, 'igst' => 0, 'total' => $gstAmount];
    }
}

// Format currency
function formatCurrency($amount) {
    return '₹ ' . number_format($amount, 2);
}

// Generate Invoice Number
function generateInvoiceNumber($pdo) {
    $year = date('Y');
    $month = date('m');
    $prefix = 'INV-' . $year . $month . '-';
    
    $stmt = $pdo->prepare("SELECT invoice_number FROM invoices WHERE invoice_number LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    
    if ($last) {
        $num = intval(substr($last, -4)) + 1;
    } else {
        $num = 1;
    }
    
    return $prefix . str_pad($num, 4, '0', STR_PAD_LEFT);
}

// Send Email (SMTP)
function sendEmail($to, $subject, $body) {
    // Use PHPMailer or native mail() based on server config
    // For cPanel, native mail() usually works with proper DNS
    $headers = "From: no-reply@" . $_SERVER['HTTP_HOST'] . "\r\n";
    $headers .= "Reply-To: no-reply@" . $_SERVER['HTTP_HOST'] . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $body, $headers);
}

// Log activity
function logActivity($pdo, $userId, $action, $details = '') {
    // Optional: Create an activity_logs table for audit trail
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())");
    try {
        $stmt->execute([$userId, $action, $details]);
    } catch (Exception $e) {
        // Silently fail if table doesn't exist yet
    }
}

?>
