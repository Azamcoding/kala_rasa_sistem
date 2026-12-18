<?php
declare(strict_types=1);

// =====================================================
// KALA RASA COFFEE & BISTRO
// FILE: pelanggan/hapus-keranjang.php
// =====================================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/config/database.php';

// =====================================================
// KONEKSI DATABASE
// =====================================================

if (!isset($conn) && function_exists('getDatabase')) {
    $conn = getDatabase();
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    die('Koneksi database gagal.');
}

$conn->set_charset('utf8mb4');

// =====================================================
// VALIDASI LOGIN
// =====================================================

$userId = (int) ($_SESSION['user_id'] ?? 0);
$userRole = (string) ($_SESSION['role'] ?? '');

if ($userId < 1 || $userRole !== 'pelanggan') {
    header('Location: ../login.php');
    exit;
}

// =====================================================
// HANYA MENERIMA POST
// =====================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: keranjang.php');
    exit;
}

// =====================================================
// VALIDASI CSRF
// =====================================================

$token = (string) ($_POST['csrf_token'] ?? '');
$sessionToken = (string) ($_SESSION['cart_csrf'] ?? '');

if (
    $token === '' ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $token)
) {
    $_SESSION['cart_message'] = [
        'type' => 'error',
        'text' => 'Token keamanan tidak valid. Silakan coba lagi.'
    ];

    header('Location: keranjang.php');
    exit;
}

// =====================================================
// VALIDASI ID KERANJANG
// =====================================================

$cartId = filter_var(
    $_POST['cart_id'] ?? null,
    FILTER_VALIDATE_INT
);

if ($cartId === false || $cartId === null || $cartId < 1) {
    $_SESSION['cart_message'] = [
        'type' => 'error',
        'text' => 'Data keranjang tidak valid.'
    ];

    header('Location: keranjang.php');
    exit;
}

// =====================================================
// HAPUS MENU DARI KERANJANG
// =====================================================

try {

    $stmt = $conn->prepare(
        "DELETE FROM carts
         WHERE id = ? AND user_id = ?"
    );

    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan penghapusan.');
    }

    $stmt->bind_param('ii', $cartId, $userId);
    $stmt->execute();

    $berhasil = $stmt->affected_rows > 0;

    $stmt->close();

    if ($berhasil) {
        $_SESSION['cart_message'] = [
            'type' => 'success',
            'text' => 'Menu berhasil dihapus dari keranjang.'
        ];
    } else {
        $_SESSION['cart_message'] = [
            'type' => 'error',
            'text' => 'Menu tidak ditemukan di keranjang.'
        ];
    }

} catch (Throwable $e) {

    $_SESSION['cart_message'] = [
        'type' => 'error',
        'text' => 'Terjadi kesalahan saat menghapus menu.'
    ];
}

// =====================================================
// KEMBALI KE KERANJANG
// =====================================================

header('Location: keranjang.php');
exit;