<?php
declare(strict_types=1);

/**
 * KALA RASA COFFEE & BISTRO
 * FILE: pelanggan/checkout.php
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/config/database.php';

if (!isset($conn) && function_exists('getDatabase')) {
    $conn = getDatabase();
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    die('Koneksi database tidak tersedia.');
}

$conn->set_charset('utf8mb4');

// ==========================================
// 1. CEK LOGIN
// ==========================================

$userId = (int)($_SESSION['user_id'] ?? 0);
$role = (string)($_SESSION['role'] ?? '');

if ($userId < 1 || $role !== 'pelanggan') {
    header('Location: ../login.php');
    exit;
}

// ==========================================
// 2. FUNGSI BANTUAN
// ==========================================

function checkoutEscape($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function checkoutRupiah($angka): string
{
    return 'Rp ' . number_format(
        (float)$angka,
        0,
        ',',
        '.'
    );
}

// ==========================================
// 3. TOKEN KEAMANAN
// ==========================================

if (empty($_SESSION['checkout_csrf'])) {
    $_SESSION['checkout_csrf'] = bin2hex(random_bytes(32));
}

// ==========================================
// 4. NOTIFIKASI
// ==========================================

$error = '';
$success = false;
$orderCode = '';

if (
    isset($_GET['success'], $_GET['kode'])
    && $_GET['success'] === '1'
) {
    $kode = (string)$_GET['kode'];

    $stmt = $conn->prepare("
        SELECT id
        FROM orders
        WHERE kode_pesanan = ?
          AND customer_id = ?
        LIMIT 1
    ");

    $stmt->bind_param('si', $kode, $userId);
    $stmt->execute();

    if ($stmt->get_result()->num_rows === 1) {
        $success = true;
        $orderCode = $kode;
    }

    $stmt->close();
}

// ==========================================
// 5. PROSES CHECKOUT
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals(
        (string)$_SESSION['checkout_csrf'],
        $token
    )) {
        $error = 'Token keamanan tidak valid.';
    } else {

        $tipePesanan = (string)($_POST['tipe_pesanan'] ?? '');
        $metodePembayaran = (string)($_POST['metode_pembayaran'] ?? '');
        $catatan = trim((string)($_POST['catatan'] ?? ''));

        $tipeValid = [
            'dine_in',
            'take_away'
        ];

        $metodeValid = [
            'cash',
            'qris',
            'transfer',
            'debit'
        ];

        if (!in_array($tipePesanan, $tipeValid, true)) {
            $error = 'Jenis pesanan tidak valid.';
        } elseif (!in_array($metodePembayaran, $metodeValid, true)) {
            $error = 'Metode pembayaran tidak valid.';
        } elseif (strlen($catatan) > 500) {
            $error = 'Catatan maksimal 500 karakter.';
        } else {

            try {

                $conn->begin_transaction();

                // Ambil keranjang dan kunci data menu.
                $stmt = $conn->prepare("
                    SELECT
                        c.id AS cart_id,
                        c.menu_id,
                        c.quantity,
                        m.nama_menu,
                        m.harga,
                        m.stok,
                        m.aktif
                    FROM carts c
                    INNER JOIN menus m
                        ON m.id = c.menu_id
                    WHERE c.user_id = ?
                    FOR UPDATE
                ");

                $stmt->bind_param('i', $userId);
                $stmt->execute();

                $result = $stmt->get_result();

                $items = [];
                $subtotal = 0;

                while ($row = $result->fetch_assoc()) {

                    $quantity = (int)$row['quantity'];
                    $stock = (int)$row['stok'];
                    $price = (float)$row['harga'];

                    if ((int)$row['aktif'] !== 1) {
                        throw new RuntimeException(
                            'Menu ' . $row['nama_menu'] . ' tidak tersedia.'
                        );
                    }

                    if ($quantity < 1 || $stock < $quantity) {
                        throw new RuntimeException(
                            'Stok ' . $row['nama_menu'] . ' tidak mencukupi.'
                        );
                    }

                    $row['item_subtotal'] = $price * $quantity;

                    $subtotal += $row['item_subtotal'];

                    $items[] = $row;
                }

                $stmt->close();

                if (empty($items)) {
                    throw new RuntimeException(
                        'Keranjang belanja masih kosong.'
                    );
                }

                // ==================================
                // HITUNG TOTAL
                // ==================================

                $diskon = 0;
                $pajak = 0;
                $grandTotal = $subtotal - $diskon + $pajak;

                // ==================================
                // KODE PESANAN
                // ==================================

                $orderCode = 'KR-' . date('YmdHis') . '-' .
                    strtoupper(bin2hex(random_bytes(3)));

                // ==================================
                // SIMPAN PESANAN
                // ==================================

                // CATATAN:
                // Nama kolom harus cocok dengan tabel orders
                // yang digunakan database kamu.

                $stmt = $conn->prepare("
                    INSERT INTO orders (
                        kode_pesanan,
                        customer_id,
                        branch_id,
                        table_id,
                        tipe_pesanan,
                        subtotal,
                        diskon,
                        pajak,
                        grand_total,
                        status,
                        catatan
                    )
                    VALUES (
                        ?, ?, 1, NULL, ?, ?, ?, ?, ?,
                        'pending', ?
                    )
                ");

                $stmt->bind_param(
                    'sisdddds',
                    $orderCode,
                    $userId,
                    $tipePesanan,
                    $subtotal,
                    $diskon,
                    $pajak,
                    $grandTotal,
                    $catatan
                );

                $stmt->execute();

                $orderId = $conn->insert_id;

                $stmt->close();

                // ==================================
                // SIMPAN DETAIL PESANAN
                // ==================================

                $stmtItem = $conn->prepare("
                    INSERT INTO order_items (
                        order_id,
                        menu_id,
                        nama_menu,
                        jumlah,
                        harga,
                        ukuran,
                        tingkat_gula,
                        topping,
                        subtotal,
                        catatan
                    )
                    VALUES (?, ?, ?, ?, ?, '', '', '', ?, '')
                ");

                foreach ($items as $item) {

                    $menuId = (int)$item['menu_id'];
                    $quantity = (int)$item['quantity'];
                    $namaMenu = (string)$item['nama_menu'];
                    $harga = (float)$item['harga'];
                    $itemSubtotal = (float)$item['item_subtotal'];

                    $stmtItem->bind_param(
                        'iisidd',
                        $orderId,
                        $menuId,
                        $namaMenu,
                        $quantity,
                        $harga,
                        $itemSubtotal
                    );

                    $stmtItem->execute();
                }

                $stmtItem->close();

                // ==================================
                // KURANGI STOK
                // ==================================

                $stmtStock = $conn->prepare("
                    UPDATE menus
                    SET stok = stok - ?
                    WHERE id = ?
                      AND stok >= ?
                ");

                foreach ($items as $item) {

                    $quantity = (int)$item['quantity'];
                    $menuId = (int)$item['menu_id'];

                    $stmtStock->bind_param(
                        'iii',
                        $quantity,
                        $menuId,
                        $quantity
                    );

                    $stmtStock->execute();

                    if ($stmtStock->affected_rows !== 1) {
                        throw new RuntimeException(
                            'Stok menu berubah. Silakan ulangi checkout.'
                        );
                    }
                }

                $stmtStock->close();

                // ==================================
                // SIMPAN PEMBAYARAN
                // ==================================

                $stmtPayment = $conn->prepare("
                    INSERT INTO payments (
                        order_id,
                        metode,
                        jumlah_bayar,
                        jumlah_diterima,
                        kembalian,
                        status
                    )
                    VALUES (?, ?, ?, 0, 0, 'pending')
                ");

                $stmtPayment->bind_param(
                    'isd',
                    $orderId,
                    $metodePembayaran,
                    $grandTotal
                );

                $stmtPayment->execute();
                $stmtPayment->close();

                // ==================================
                // KOSONGKAN KERANJANG
                // ==================================

                $stmtCart = $conn->prepare("
                    DELETE FROM carts
                    WHERE user_id = ?
                ");

                $stmtCart->bind_param('i', $userId);
                $stmtCart->execute();
                $stmtCart->close();

                // ==================================
                // SIMPAN TRANSAKSI
                // ==================================

                $conn->commit();

                unset($_SESSION['checkout_csrf']);

                header(
                    'Location: checkout.php?success=1&kode=' .
                    urlencode($orderCode)
                );

                exit;

            } catch (Throwable $e) {

                $conn->rollback();

                error_log(
                    'Checkout KALA RASA: ' . $e->getMessage()
                );

                $error = $e->getMessage();
            }
        }
    }
}

// ==========================================
// 6. AMBIL DATA KERANJANG
// ==========================================

$items = [];
$total = 0;
$totalItem = 0;
$keranjangValid = true;

if (!$success) {

    $stmt = $conn->prepare("
        SELECT
            c.id AS cart_id,
            c.menu_id,
            c.quantity,
            m.nama_menu,
            m.harga,
            m.gambar,
            m.stok,
            m.aktif
        FROM carts c
        INNER JOIN menus m
            ON m.id = c.menu_id
        WHERE c.user_id = ?
        ORDER BY c.id DESC
    ");

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $quantity = (int)$row['quantity'];
        $stock = (int)$row['stok'];

        $row['item_subtotal'] =
            (float)$row['harga'] * $quantity;

        $total += $row['item_subtotal'];
        $totalItem += $quantity;

        if (
            (int)$row['aktif'] !== 1
            || $stock < $quantity
            || $stock <= 0
        ) {
            $keranjangValid = false;
        }

        $items[] = $row;
    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | KALA RASA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
    :root {
        --dark: #38251e;
        --coffee: #52382c;
        --cream: #f7f1e8;
        --white: #fffdf8;
        --caramel: #c69a6b;
        --muted: #89786b;
        --border: #eee3d5;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'DM Sans', sans-serif;
        background: var(--cream);
        color: var(--dark);
        min-height: 100vh;
    }

    a {
        color: inherit;
        text-decoration: none;
    }

    .navbar {
        height: 76px;
        padding: 0 7%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--white);
        border-bottom: 1px solid var(--border);
    }

    .brand {
        font-family: 'Playfair Display', serif;
        font-size: 25px;
        font-weight: 700;
    }

    .brand span {
        display: block;
        text-align: center;
        font-family: 'DM Sans', sans-serif;
        font-size: 9px;
        letter-spacing: 4px;
        color: var(--caramel);
    }

    .back-link {
        color: var(--coffee);
        font-size: 13px;
        font-weight: 700;
    }

    .container {
        width: min(1100px, 90%);
        margin: 45px auto;
    }

    .heading {
        margin-bottom: 28px;
    }

    .eyebrow {
        color: var(--caramel);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 3px;
        margin-bottom: 10px;
    }

    h1 {
        font-family: 'Playfair Display', serif;
        font-size: clamp(30px, 4vw, 40px);
    }

    .subtitle {
        color: var(--muted);
        font-size: 13px;
        margin-top: 8px;
    }

    .layout {
        display: grid;
        grid-template-columns: 1fr 340px;
        gap: 24px;
        align-items: start;
    }

    .card {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: 17px;
        padding: 25px;
        margin-bottom: 20px;
    }

    .card h2 {
        font-family: 'Playfair Display', serif;
        font-size: 21px;
        margin-bottom: 20px;
    }

    .item {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        padding: 16px 0;
        border-bottom: 1px solid var(--border);
    }

    .item:last-child {
        border-bottom: none;
    }

    .item-name {
        font-weight: 700;
        font-size: 14px;
    }

    .item small {
        display: block;
        margin-top: 6px;
        color: var(--muted);
        font-size: 12px;
    }

    .item-price {
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
    }

    label {
        display: block;
        margin: 18px 0 8px;
        font-size: 12px;
        font-weight: 700;
    }

    select,
    textarea {
        width: 100%;
        padding: 13px;
        border: 1px solid var(--border);
        border-radius: 9px;
        background: white;
        font-family: inherit;
        font-size: 13px;
        color: var(--dark);
    }

    textarea {
        resize: vertical;
        min-height: 95px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 15px;
        color: var(--muted);
        font-size: 12px;
    }

    .summary-row strong {
        color: var(--coffee);
    }

    .summary-total {
        border-top: 1px solid var(--border);
        padding-top: 18px;
        margin-top: 18px;
        color: var(--dark);
        font-size: 15px;
        font-weight: 800;
    }

    .summary-total strong {
        font-size: 20px;
    }

    .btn {
        width: 100%;
        display: block;
        padding: 15px;
        margin-top: 22px;
        border: none;
        border-radius: 10px;
        background: var(--dark);
        color: white;
        font-family: inherit;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        text-align: center;
    }

    .btn:hover {
        background: var(--coffee);
    }

    .btn:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .alert {
        padding: 14px 17px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-size: 13px;
    }

    .alert.error {
        background: #fbe9e7;
        color: #9b342b;
    }

    .alert.success {
        background: #e7f5e9;
        color: #28633c;
    }

    .empty {
        text-align: center;
        padding: 60px 20px;
    }

    .empty i {
        font-size: 48px;
        color: var(--caramel);
        margin-bottom: 20px;
    }

    .note {
        color: var(--muted);
        font-size: 11px;
        line-height: 1.7;
        margin-top: 17px;
    }

    .footer {
        text-align: center;
        color: var(--muted);
        font-size: 11px;
        padding: 25px;
    }

    @media(max-width: 800px) {
        .layout {
            grid-template-columns: 1fr;
        }
    }

    @media(max-width: 520px) {
        .navbar {
            padding: 0 5%;
        }

        .container {
            width: 92%;
            margin: 30px auto;
        }

        .card {
            padding: 19px;
        }
    }
    </style>

</head>

<body>

    <header class="navbar">

        <a href="../index.php" class="brand">
            KALA RASA
            <span>COFFEE & BISTRO</span>
        </a>

        <a href="keranjang.php" class="back-link">
            <i class="fa-solid fa-arrow-left"></i>
            Kembali ke Keranjang
        </a>

    </header>

    <main class="container">

        <div class="heading">
            <div class="eyebrow">PESANAN ANDA</div>
            <h1>Checkout</h1>
            <p class="subtitle">
                Periksa pesanan dan lengkapi informasi pembayaran.
            </p>
        </div>

        <?php if ($error !== ''): ?>

        <div class="alert error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= checkoutEscape($error); ?>
        </div>

        <?php endif; ?>

        <?php if ($success): ?>

        <section class="card empty">

            <i class="fa-solid fa-circle-check"></i>

            <h2>Pesanan Berhasil Dibuat!</h2>

            <div class="alert success">
                Pesanan kamu sudah tersimpan di sistem KALA RASA.
            </div>

            <p>Kode pesanan:</p>

            <h2><?= checkoutEscape($orderCode); ?></h2>

            <p class="note">
                Simpan kode pesanan untuk memeriksa status pesanan.
                Status pembayaran saat ini masih menunggu konfirmasi.
            </p>

            <a href="menu.php" class="btn">
                Kembali ke Menu
            </a>

        </section>

        <?php elseif (empty($items)): ?>

        <section class="card empty">

            <i class="fa-solid fa-basket-shopping"></i>

            <h2>Keranjang Masih Kosong</h2>

            <p class="subtitle">
                Silakan pilih menu terlebih dahulu.
            </p>

            <a href="menu.php" class="btn">
                Lihat Menu
            </a>

        </section>

        <?php else: ?>

        <div class="layout">

            <div>

                <section class="card">

                    <h2>Ringkasan Pesanan</h2>

                    <?php foreach ($items as $item): ?>

                    <div class="item">

                        <div>
                            <div class="item-name">
                                <?= checkoutEscape($item['nama_menu']); ?>
                            </div>

                            <small>
                                <?= (int)$item['quantity']; ?>
                                ×
                                <?= checkoutRupiah($item['harga']); ?>
                            </small>
                        </div>

                        <div class="item-price">
                            <?= checkoutRupiah($item['item_subtotal']); ?>
                        </div>

                    </div>

                    <?php endforeach; ?>

                </section>

                <section class="card">

                    <h2>Informasi Pesanan</h2>

                    <form method="POST">

                        <input type="hidden" name="csrf_token"
                            value="<?= checkoutEscape($_SESSION['checkout_csrf']); ?>">

                        <label for="tipe_pesanan">
                            Jenis Pesanan
                        </label>

                        <select name="tipe_pesanan" id="tipe_pesanan" required>
                            <option value="take_away">
                                Take Away
                            </option>

                            <option value="dine_in">
                                Dine In
                            </option>
                        </select>

                        <label for="metode_pembayaran">
                            Metode Pembayaran
                        </label>

                        <select name="metode_pembayaran" id="metode_pembayaran" required>
                            <option value="">
                                Pilih Metode Pembayaran
                            </option>

                            <option value="cash">
                                Tunai
                            </option>

                            <option value="qris">
                                QRIS
                            </option>

                            <option value="transfer">
                                Transfer Bank
                            </option>

                            <option value="debit">
                                Kartu Debit
                            </option>

                        </select>

                        <label for="catatan">
                            Catatan Pesanan
                        </label>

                        <textarea name="catatan" id="catatan" maxlength="500"
                            placeholder="Contoh: Tidak menggunakan sedotan."></textarea>

                        <button type="submit" class="btn" <?= !$keranjangValid ? 'disabled' : ''; ?>>
                            <i class="fa-solid fa-check"></i>
                            Buat Pesanan Sekarang
                        </button>

                    </form>

                </section>

            </div>

            <aside class="card">

                <h2>Total Pembayaran</h2>

                <div class="summary-row">
                    <span>Jenis Menu</span>
                    <strong><?= count($items); ?> menu</strong>
                </div>

                <div class="summary-row">
                    <span>Total Porsi</span>
                    <strong><?= $totalItem; ?> porsi</strong>
                </div>

                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= checkoutRupiah($total); ?></strong>
                </div>

                <div class="summary-row">
                    <span>Diskon</span>
                    <strong><?= checkoutRupiah(0); ?></strong>
                </div>

                <div class="summary-row">
                    <span>Pajak</span>
                    <strong><?= checkoutRupiah(0); ?></strong>
                </div>

                <div class="summary-row summary-total">
                    <span>Total</span>
                    <strong><?= checkoutRupiah($total); ?></strong>
                </div>

                <p class="note">
                    Total akan disimpan ke sistem ketika pesanan berhasil dibuat.
                    Pembayaran belum dikonfirmasi secara otomatis.
                </p>

            </aside>

        </div>

        <?php endif; ?>

    </main>

    <footer class="footer">
        © <?= date('Y'); ?> KALA RASA Coffee & Bistro.
        All Rights Reserved.
    </footer>

</body>

</html>