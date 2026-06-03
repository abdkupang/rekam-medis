<?php
// ============================================
// Authentication & Session Management
// ============================================

session_start();

/**
 * Cek apakah user sudah login
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Cek role user
 */
function checkRole($allowedRoles) {
    if (!isLoggedIn()) {
        redirect('../login');
    }
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        redirect('../login');
    }
}

/**
 * Redirect ke halaman tertentu
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Mendapatkan nama user yang login
 */
function getUserName() {
    return $_SESSION['username'] ?? 'User';
}

/**
 * Mendapatkan role user yang login
 */
function getUserRole() {
    return $_SESSION['role'] ?? '';
}

/**
 * Mendapatkan ID referensi user
 */
function getUserRefId() {
    return $_SESSION['id_referensi'] ?? null;
}

/**
 * Flash message helper
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Generate nomor RM otomatis
 */
function generateNoRM($conn) {
    $year = date('Y');
    $result = $conn->query("SELECT MAX(no_rm) as last_rm FROM rekam_medis WHERE no_rm LIKE 'RM-$year-%'");
    $row = $result->fetch_assoc();
    
    if ($row['last_rm']) {
        $lastNum = intval(substr($row['last_rm'], -4));
        $newNum = $lastNum + 1;
    } else {
        $newNum = 1;
    }
    
    return 'RM-' . $year . '-' . str_pad($newNum, 4, '0', STR_PAD_LEFT);
}

/**
 * Sanitize input
 */
function sanitize($conn, $data) {
    return $conn->real_escape_string(htmlspecialchars(trim($data)));
}
