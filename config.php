<?php
define('BASE_PATH', '/Mission/');
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'employee_management');

// File upload paths
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('PHOTO_DIR', UPLOAD_DIR . 'photos/');
define('DOCUMENT_DIR', UPLOAD_DIR . 'documents/');
define('SIGNATURE_DIR', UPLOAD_DIR . 'signatures/');
define('QRCODE_DIR', __DIR__ . '/uploads/qrcodes/');
define('QRCODE_URL', '/Mission/uploads/qrcodes/'); 


// Create directories if they don't exist
if (!file_exists(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);
if (!file_exists(PHOTO_DIR)) mkdir(PHOTO_DIR, 0777, true);
if (!file_exists(DOCUMENT_DIR)) mkdir(DOCUMENT_DIR, 0777, true);
if (!file_exists(SIGNATURE_DIR)) mkdir(SIGNATURE_DIR, 0777, true);
if (!file_exists(QRCODE_DIR)) mkdir(QRCODE_DIR, 0777, true);


// Start session
session_start();

// Database connection
function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($db->connect_error) {
            die("Connection failed: " . $db->connect_error);
        }
    }
    return $db;
}

// Redirect function
function redirect($url) {
    header("Location: $url");
    exit;
}

// Authentication check
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isSuperAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'superadmin';
}

function isEmployee() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'employee';
}

function isBillingOfficer() {
    return isset($_SESSION['position']) && $_SESSION['position'] === 'billing_officer';
}
function generateEmployeeQRCode($employeeId, $employeeData) {
    if (!file_exists(QRCODE_DIR)) {
        if (!mkdir(QRCODE_DIR, 0777, true)) {
            error_log("Failed to create directory: " . QRCODE_DIR);
            return null;
        }
    }
    
    $filename = 'emp_' . $employeeId . '.png';
    $filepath = QRCODE_DIR . $filename;
    
    $qrContent = "Employee ID: EMP-" . str_pad($employeeId, 5, '0', STR_PAD_LEFT) . "\n";
    $qrContent .= "Name: {$employeeData['first_name']} {$employeeData['last_name']}\n";
    $qrContent .= "Position: " . ucwords(str_replace('_', ' ', $employeeData['position']));
    
    try {
        require_once __DIR__ . '/includes/phpqrcode/qrlib.php';
        
        QRcode::png(
            $qrContent,    
            $filepath,     
            QR_ECLEVEL_L,  
            10,            
            2             
        );
        
        return $filename;
    } catch (Exception $e) {
        error_log("QR generation failed: " . $e->getMessage());
        return null;
    }
}


?>