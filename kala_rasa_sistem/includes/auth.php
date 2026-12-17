<?php
declare(strict_types=1);

/**
 * KALA RASA COFFEE & BISTRO
 * FILE: includes/auth.php
 * FUNGSI: AUTENTIKASI DAN HAK AKSES
 */

// ==========================================
// 1. SESSION
// ==========================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ==========================================
// 2. BASE URL
// ==========================================

if (!defined('KALA_BASE_URL')) {
    define('KALA_BASE_URL', '/kala_rasa_sistem');
}

// ==========================================
// 3. STATUS LOGIN
// ==========================================

if (!function_exists('isLoggedIn')) {

    function isLoggedIn(): bool
    {
        return isset($_SESSION['user_id'], $_SESSION['role'])
            && is_numeric($_SESSION['user_id'])
            && (int)$_SESSION['user_id'] > 0
            && is_string($_SESSION['role'])
            && $_SESSION['role'] !== '';
    }

}

// ==========================================
// 4. DATA PENGGUNA
// ==========================================

if (!function_exists('currentUser')) {

    function currentUser(): array
    {
        return [
            'id'        => $_SESSION['user_id'] ?? null,
            'nama'      => $_SESSION['nama'] ?? '',
            'username'  => $_SESSION['username'] ?? '',
            'role'      => $_SESSION['role'] ?? '',
            'branch_id' => $_SESSION['branch_id'] ?? null
        ];
    }

}

// ==========================================
// 5. ROLE PENGGUNA
// ==========================================

if (!function_exists('currentRole')) {

    function currentRole(): string
    {
        return is_string($_SESSION['role'] ?? null)
            ? $_SESSION['role']
            : '';
    }

}

// ==========================================
// 6. REDIRECT BERDASARKAN ROLE
// ==========================================

if (!function_exists('redirectByRole')) {

    function redirectByRole(): void
    {
        $routes = [
            'super_admin'  => '/admin/dashboard.php',
            'admin'        => '/admin/dashboard.php',
            'admin_cabang' => '/admin/dashboard.php',
            'kasir'        => '/admin/kasir.php',
            'barista'      => '/admin/barista.php',
            'dapur'        => '/admin/dapur.php',
            'pelanggan'    => '/pelanggan/menu.php'
        ];

        $destination = $routes[currentRole()] ?? '/index.php';

        header(
            'Location: ' . KALA_BASE_URL . $destination,
            true,
            302
        );

        exit;
    }

}

// ==========================================
// 7. WAJIB LOGIN
// ==========================================

if (!function_exists('requireLogin')) {

    function requireLogin(): void
    {
        if (!isLoggedIn()) {

            header(
                'Location: ' . KALA_BASE_URL . '/login.php',
                true,
                302
            );

            exit;
        }
    }

}

// ==========================================
// 8. PEMBATASAN ROLE
// ==========================================

if (!function_exists('requireRole')) {

    function requireRole(array $allowedRoles): void
    {
        requireLogin();

        if (!in_array(currentRole(), $allowedRoles, true)) {

            http_response_code(403);

            exit(
                '403 - Anda tidak memiliki izin untuk mengakses halaman ini.'
            );
        }
    }

}

// ==========================================
// 9. CEK ROLE
// ==========================================

if (!function_exists('hasRole')) {

    function hasRole(string $role): bool
    {
        return isLoggedIn()
            && currentRole() === $role;
    }

}

// ==========================================
// 10. ESCAPE HTML
// ==========================================

if (!function_exists('authEscape')) {

    function authEscape(string $value): string
    {
        return htmlspecialchars(
            $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }

}

// ==========================================
// 11. CSRF TOKEN
// ==========================================

if (!function_exists('authCsrfToken')) {

    function authCsrfToken(): string
    {
        if (empty($_SESSION['auth_csrf'])) {

            $_SESSION['auth_csrf'] = bin2hex(
                random_bytes(32)
            );
        }

        return $_SESSION['auth_csrf'];
    }

}

// ==========================================
// 12. VERIFIKASI CSRF
// ==========================================

if (!function_exists('verifyAuthCsrf')) {

    function verifyAuthCsrf(?string $token): bool
    {
        return isset($_SESSION['auth_csrf'])
            && is_string($token)
            && hash_equals(
                $_SESSION['auth_csrf'],
                $token
            );
    }

}

// ==========================================
// 13. KHUSUS PENGUNJUNG
// ==========================================

if (!function_exists('guestOnly')) {

    function guestOnly(): void
    {
        if (isLoggedIn()) {
            redirectByRole();
        }
    }

}

// ==========================================
// 14. HAK AKSES ADMIN
// ==========================================

if (!function_exists('requireAdmin')) {

    function requireAdmin(): void
    {
        requireRole([
            'super_admin',
            'admin',
            'admin_cabang'
        ]);
    }

}

// ==========================================
// 15. HAK AKSES KASIR
// ==========================================

if (!function_exists('requireKasir')) {

    function requireKasir(): void
    {
        requireRole([
            'super_admin',
            'admin',
            'admin_cabang',
            'kasir'
        ]);
    }

}

// ==========================================
// 16. HAK AKSES BARISTA
// ==========================================

if (!function_exists('requireBarista')) {

    function requireBarista(): void
    {
        requireRole([
            'super_admin',
            'admin',
            'admin_cabang',
            'barista'
        ]);
    }

}

// ==========================================
// 17. HAK AKSES DAPUR
// ==========================================

if (!function_exists('requireDapur')) {

    function requireDapur(): void
    {
        requireRole([
            'super_admin',
            'admin',
            'admin_cabang',
            'dapur'
        ]);
    }

}