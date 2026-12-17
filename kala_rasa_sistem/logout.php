<?php
declare(strict_types=1);

/**
 * ==========================================
 * KALA RASA COFFEE & BISTRO
 * FILE: logout.php
 * ==========================================
 */

// ==========================================
// 1. MEMULAI SESSION
// ==========================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ==========================================
// 2. MENGHAPUS SELURUH DATA SESSION
// ==========================================

$_SESSION = [];

// ==========================================
// 3. MENGHAPUS COOKIE SESSION
// ==========================================

if (ini_get('session.use_cookies')) {

    $cookieParams = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires'  => time() - 42000,
            'path'     => $cookieParams['path'],
            'domain'   => $cookieParams['domain'],
            'secure'   => $cookieParams['secure'],
            'httponly' => $cookieParams['httponly'],
            'samesite' => $cookieParams['samesite'] ?? 'Lax'
        ]
    );
}

// ==========================================
// 4. MENGHANCURKAN SESSION
// ==========================================

session_destroy();

// ==========================================
// 5. MENGARAHKAN KE HALAMAN LOGIN
// ==========================================

header('Location: login.php?logout=success');
exit;