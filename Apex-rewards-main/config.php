<?php
// =============================================================================
// ApexRewards - Configuration, Authentication, DB Helpers & Security
// Assignment: Customer Loyalty Rewards System
// =============================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// -----------------------------------------------------------------------------
// 1. Database Configuration (Local XAMPP Environment)
// -----------------------------------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'apex_rewards_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// -----------------------------------------------------------------------------
// 2. Application Constants
// -----------------------------------------------------------------------------
define('APP_NAME', 'ApexRewards');
define('APP_TAGLINE', 'Direct-to-Consumer Physical Box Loyalty & Anti-Fraud Platform');

// Determine dynamic base URL to avoid routing mismatches
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl = rtrim($protocol . $host . $scriptDir, '/') . '/';
define('BASE_URL', $baseUrl);

// -----------------------------------------------------------------------------
// 3. PDO Database Connection Handler
// -----------------------------------------------------------------------------
try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}

/**
 * Returns active database PDO instance
 */
function db() {
    global $pdo;
    return $pdo;
}

// -----------------------------------------------------------------------------
// 4. Navigation & Redirect Helper
// -----------------------------------------------------------------------------

/**
 * Redirects user to a given path and terminates execution
 */
function redirect($path) {
    if (preg_match('#^https?://#i', $path)) {
        header("Location: {$path}");
    } else {
        header("Location: " . ltrim($path, '/'));
    }
    exit;
}

// -----------------------------------------------------------------------------
// 5. Authentication & User Helpers
// -----------------------------------------------------------------------------

/**
 * Returns currently authenticated user record from DB or null
 */
function current_user() {
    global $pdo;
    
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT id, full_name, email, role, points_balance, created_at FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();
        return $user ?: null;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Enforce authenticated access
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        set_flash('error', 'Please log in to access this page.');
        redirect('login.php');
    }
}

/**
 * Enforce administrator/factory owner privileges
 */
function require_admin() {
    require_login();
    $user = current_user();
    if (!$user || $user['role'] !== 'admin') {
        set_flash('error', 'Access restricted to factory administrators only.');
        redirect('dashboard.php?error=unauthorized');
    }
}

// -----------------------------------------------------------------------------
// 6. Session Flash Message Handlers
// -----------------------------------------------------------------------------

/**
 * Set one-time flash message in session
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Read and clear flash message
 */
function take_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// -----------------------------------------------------------------------------
// 7. Security, Anti-Fraud & Formatting Utility Functions
// -----------------------------------------------------------------------------

/**
 * XSS sanitization helper
 */
function sanitize($data) {
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Escape helper alias
 */
function e($data) {
    return sanitize($data);
}

/**
 * Deterministic hash generator for scratch voucher verification
 */
function hash_voucher_code($code) {
    return hash('sha256', strtoupper(trim((string)$code)));
}

/**
 * Mask code format for privacy display (e.g., APEX-****-9901)
 */
function mask_voucher_code($code) {
    $clean = trim((string)$code);
    if (strlen($clean) <= 8) {
        return '****' . substr($clean, -4);
    }
    return substr($clean, 0, 4) . '-****-' . substr($clean, -4);
}