
<?php

// Mulai session
session_start();

// ==========================================
// 1. MENGHAPUS SELURUH DATA SESSION
// ==========================================

$_SESSION = [];

// ==========================================
// 2. MENGHAPUS COOKIE SESSION
// ==========================================

if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]
    );
}

// ==========================================
// 3. MENGHANCURKAN SESSION
// ==========================================

session_destroy();

// ==========================================
// 4. MENGARAHKAN KE LOGIN
// ==========================================

header("Location: login.php");
exit;

?>