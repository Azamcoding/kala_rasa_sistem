<?php
declare(strict_types=1);

/**
 * KALA RASA COFFEE & BISTRO
 * FILE: pelanggan/tambah-keranjang.php
 * FUNGSI: Proses tambah menu ke keranjang pelanggan.
 */

// =====================================================
// 1. SESSION DAN FILE UTAMA
// =====================================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

// =====================================================
// 2. FUNGSI RESPONS JSON
// =====================================================

function kirimRespons(
    bool $success,
    string $message,
    array $data = [],
    int $statusCode = 200
): void {
    http_response_code($statusCode);

    echo json_encode(
        array_merge([
            'success' => $success,
            'message' => $message
        ], $data),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// =====================================================
// 3. VALIDASI LOGIN PELANGGAN
// =====================================================

if (
    !isset($_SESSION['user_id']) ||
    (int) $_SESSION['user_id'] < 1 ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'pelanggan'
) {
    kirimRespons(
        false,
        'Silakan login sebagai pelanggan terlebih dahulu.',
        [],
        401
    );
}

$userId = (int) $_SESSION['user_id'];

// =====================================================
// 4. VALIDASI METODE REQUEST
// =====================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimRespons(
        false,
        'Metode permintaan tidak diizinkan.',
        [],
        405
    );
}

// =====================================================
// 5. VALIDASI CSRF
// =====================================================

$csrfToken = (string) ($_POST['csrf_token'] ?? '');
$sessionToken = (string) ($_SESSION['menu_cart_csrf'] ?? '');

if (
    $csrfToken === '' ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $csrfToken)
) {
    kirimRespons(
        false,
        'Token keamanan tidak valid. Silakan muat ulang halaman.',
        [],
        403
    );
}

// =====================================================
// 6. VALIDASI MENU DAN JUMLAH
// =====================================================

$menuId = filter_var(
    $_POST['menu_id'] ?? null,
    FILTER_VALIDATE_INT
);

$jumlah = filter_var(
    $_POST['jumlah'] ?? 1,
    FILTER_VALIDATE_INT
);

if ($menuId === false || $menuId === null || $menuId < 1) {
    kirimRespons(false, 'Menu tidak valid.');
}

if ($jumlah === false || $jumlah === null || $jumlah < 1) {
    kirimRespons(false, 'Jumlah menu tidak valid.');
}

// Batasi jumlah permintaan dalam satu kali penambahan.
if ($jumlah > 99) {
    kirimRespons(false, 'Jumlah maksimal penambahan adalah 99.');
}

// =====================================================
// 7. KONEKSI DATABASE
// =====================================================

if (!isset($conn) && function_exists('getDatabase')) {
    $conn = getDatabase();
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    kirimRespons(
        false,
        'Koneksi database tidak tersedia.',
        [],
        500
    );
}

// =====================================================
// 8. PROSES TAMBAH KERANJANG
// =====================================================

try {
    $conn->begin_transaction();

    // -------------------------------------------------
    // 8.1 Ambil informasi menu dan kunci barisnya.
    // -------------------------------------------------

    $stmt = $conn->prepare(
        "SELECT id, nama_menu, harga, stok
         FROM menus
         WHERE id = ?
           AND aktif = 1
         FOR UPDATE"
    );

    $stmt->bind_param('i', $menuId);
    $stmt->execute();

    $result = $stmt->get_result();
    $menu = $result->fetch_assoc();

    $stmt->close();

    if (!$menu) {
        $conn->rollback();

        kirimRespons(
            false,
            'Menu tidak ditemukan atau sedang tidak tersedia.'
        );
    }

    $stok = (int) $menu['stok'];

    if ($stok < 1) {
        $conn->rollback();

        kirimRespons(
            false,
            'Maaf, stok menu sedang habis.'
        );
    }

    // -------------------------------------------------
    // 8.2 Periksa menu di keranjang pelanggan.
    // -------------------------------------------------

    $stmt = $conn->prepare(
        "SELECT id, quantity
         FROM carts
         WHERE user_id = ?
           AND menu_id = ?
         FOR UPDATE"
    );

    $stmt->bind_param('ii', $userId, $menuId);
    $stmt->execute();

    $cartItem = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    // -------------------------------------------------
    // 8.3 Hitung jumlah baru.
    // -------------------------------------------------

    $jumlahLama = $cartItem
        ? (int) $cartItem['quantity']
        : 0;

    $jumlahBaru = $jumlahLama + $jumlah;

    if ($jumlahBaru > $stok) {
        $conn->rollback();

        kirimRespons(
            false,
            'Jumlah melebihi stok yang tersedia. Stok tersedia: ' . $stok
        );
    }

    // -------------------------------------------------
    // 8.4 Update atau insert keranjang.
    // -------------------------------------------------

    if ($cartItem) {
        $cartId = (int) $cartItem['id'];

        $stmt = $conn->prepare(
            "UPDATE carts
             SET quantity = ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ?
               AND user_id = ?"
        );

        $stmt->bind_param(
            'iii',
            $jumlahBaru,
            $cartId,
            $userId
        );

    } else {
        $stmt = $conn->prepare(
            "INSERT INTO carts (
                user_id,
                menu_id,
                quantity
            ) VALUES (?, ?, ?)"
        );

        $stmt->bind_param(
            'iii',
            $userId,
            $menuId,
            $jumlah
        );
    }

    $stmt->execute();
    $stmt->close();

    // -------------------------------------------------
    // 8.5 Hitung total item dalam keranjang.
    // -------------------------------------------------

    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(quantity), 0) AS total
         FROM carts
         WHERE user_id = ?"
    );

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $cartCount = (int) $stmt
        ->get_result()
        ->fetch_assoc()['total'];

    $stmt->close();

    // -------------------------------------------------
    // 8.6 Simpan transaksi.
    // -------------------------------------------------

    $conn->commit();

    kirimRespons(
        true,
        $menu['nama_menu'] . ' berhasil ditambahkan ke keranjang.',
        [
            'cart_count' => $cartCount,
            'menu_id' => $menuId,
            'quantity' => $jumlahBaru,
            'harga' => (float) $menu['harga']
        ]
    );

} catch (Throwable $e) {

    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        error_log(
            'Rollback keranjang: ' . $rollbackError->getMessage()
        );
    }

    error_log(
        'Tambah keranjang: ' . $e->getMessage()
    );

    kirimRespons(
        false,
        'Terjadi kesalahan saat menambahkan menu. Silakan coba kembali.',
        [],
        500
    );
}