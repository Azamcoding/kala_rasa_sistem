<?php
declare(strict_types=1);

/**
 * KALA RASA COFFEE & BISTRO
 * FILE: pelanggan/keranjang.php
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

// ================================================
// 1. CEK LOGIN DAN ROLE PELANGGAN
// ================================================

$userId = (int) ($_SESSION['user_id'] ?? 0);

if ($userId < 1) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'pelanggan') {
    header('Location: ../index.php');
    exit;
}

$conn->set_charset('utf8mb4');

// ================================================
// 2. FUNGSI BANTUAN
// ================================================

function cartEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function cartRupiah($angka): string
{
    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
}

function cartImage(array $item): string
{
    $gambar = trim((string) ($item['gambar'] ?? ''));

    if ($gambar !== '' && preg_match('~^https?://~i', $gambar)) {
        return $gambar;
    }

    if ($gambar !== '') {
        $gambar = ltrim($gambar, '/');

        if (str_starts_with($gambar, 'assets/')) {
            return '../' . $gambar;
        }

        return '../assets/images/' . $gambar;
    }

    return 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=400&q=80';
}

// ================================================
// 3. TOKEN KEAMANAN
// ================================================

if (empty($_SESSION['cart_csrf'])) {
    $_SESSION['cart_csrf'] = bin2hex(random_bytes(32));
}

// ================================================
// 4. NOTIFIKASI
// ================================================

$pesan = '';
$jenisPesan = 'success';

if (isset($_SESSION['cart_flash'])) {
    $pesan = (string) ($_SESSION['cart_flash']['message'] ?? '');
    $jenisPesan = (string) ($_SESSION['cart_flash']['type'] ?? 'success');

    unset($_SESSION['cart_flash']);
}

// ================================================
// 5. PROSES UPDATE DAN HAPUS
// ================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = (string) ($_POST['csrf_token'] ?? '');

    if (
        !isset($_SESSION['cart_csrf'])
        || !hash_equals((string) $_SESSION['cart_csrf'], $token)
    ) {
        $_SESSION['cart_flash'] = [
            'message' => 'Permintaan tidak valid.',
            'type' => 'error'
        ];

        header('Location: keranjang.php');
        exit;
    }

    $aksi = (string) ($_POST['aksi'] ?? '');
    $cartId = filter_input(INPUT_POST, 'cart_id', FILTER_VALIDATE_INT);

    try {

        if (!$cartId || $cartId < 1) {
            throw new RuntimeException('Data keranjang tidak valid.');
        }

        // ----------------------------------------
        // HAPUS MENU
        // ----------------------------------------

        if ($aksi === 'hapus') {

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

            $_SESSION['cart_flash'] = [
                'message' => $berhasil
                    ? 'Menu berhasil dihapus dari keranjang.'
                    : 'Menu tidak ditemukan.',
                'type' => $berhasil ? 'success' : 'error'
            ];

        // ----------------------------------------
        // UPDATE JUMLAH
        // ----------------------------------------

        } elseif ($aksi === 'update') {

            $jumlah = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

            if (!$jumlah || $jumlah < 1) {
                throw new RuntimeException('Jumlah minimal 1.');
            }

            $conn->begin_transaction();
            $transaksiAktif = true;

            try {

                $check = $conn->prepare(
                    "SELECT c.menu_id, m.stok, m.aktif
                     FROM carts c
                     INNER JOIN menus m ON m.id = c.menu_id
                     WHERE c.id = ? AND c.user_id = ?
                     FOR UPDATE"
                );

                if (!$check) {
                    throw new RuntimeException('Gagal memeriksa menu.');
                }

                $check->bind_param('ii', $cartId, $userId);
                $check->execute();

                $data = $check->get_result()->fetch_assoc();
                $check->close();

                if (!$data || (int) $data['aktif'] !== 1) {
                    throw new RuntimeException('Menu sudah tidak tersedia.');
                }

                $stok = max(0, (int) $data['stok']);

                if ($jumlah > $stok || $stok <= 0) {
                    throw new RuntimeException(
                        'Stok tidak mencukupi. Stok tersedia: ' . $stok
                    );
                }

                $update = $conn->prepare(
                    "UPDATE carts
                     SET quantity = ?
                     WHERE id = ? AND user_id = ?"
                );

                if (!$update) {
                    throw new RuntimeException('Gagal memperbarui keranjang.');
                }

                $update->bind_param('iii', $jumlah, $cartId, $userId);
                $update->execute();
                $update->close();

                $conn->commit();
                $transaksiAktif = false;

                $_SESSION['cart_flash'] = [
                    'message' => 'Jumlah pesanan berhasil diperbarui.',
                    'type' => 'success'
                ];

            } catch (Throwable $e) {

                if ($transaksiAktif) {
                    $conn->rollback();
                }

                throw $e;
            }

        } else {
            throw new RuntimeException('Aksi tidak dikenal.');
        }

    } catch (Throwable $e) {

        $_SESSION['cart_flash'] = [
            'message' => $e->getMessage(),
            'type' => 'error'
        ];
    }

    header('Location: keranjang.php');
    exit;
}

// ================================================
// 6. AMBIL DATA KERANJANG
// ================================================

$stmt = $conn->prepare(
    "SELECT
        c.id AS cart_id,
        c.menu_id,
        c.quantity,
        m.nama_menu,
        m.kategori,
        m.harga,
        m.gambar,
        m.stok,
        m.aktif
     FROM carts c
     INNER JOIN menus m ON m.id = c.menu_id
     WHERE c.user_id = ?
     ORDER BY c.created_at DESC"
);

if (!$stmt) {
    die('Query keranjang gagal: ' . cartEscape($conn->error));
}

$stmt->bind_param('i', $userId);
$stmt->execute();

$result = $stmt->get_result();
$items = [];

while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

$stmt->close();

// ================================================
// 7. HITUNG TOTAL DAN VALIDASI STOK
// ================================================

$totalBelanja = 0;
$totalItem = 0;
$keranjangValid = !empty($items);

foreach ($items as $item) {

    $jumlah = (int) $item['quantity'];
    $harga = (float) $item['harga'];
    $stok = max(0, (int) $item['stok']);
    $aktif = (int) $item['aktif'] === 1;

    $totalItem += $jumlah;
    $totalBelanja += $harga * $jumlah;

    if (!$aktif || $stok <= 0 || $jumlah > $stok) {
        $keranjangValid = false;
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#302019">

    <title>Keranjang Belanja - KALA RASA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
    :root {
        --dark: #302019;
        --coffee: #52382c;
        --coffee-light: #72513e;
        --cream: #f8f5ef;
        --white: #ffffff;
        --caramel: #bd9163;
        --muted: #8b8178;
        --border: #eee8df;
        --danger: #b94b43;
        --success: #34734b;
        --shadow: 0 8px 30px rgba(48, 32, 25, .055);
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
        text-decoration: none;
        color: inherit;
    }

    button,
    input {
        font: inherit;
    }

    /* NAVBAR */
    .navbar {
        width: 100%;
        min-height: 76px;
        background: var(--white);
        border-bottom: 1px solid var(--border);
        padding: 14px 5%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
    }

    .brand {
        font-family: 'Playfair Display', serif;
        font-size: 25px;
        font-weight: 700;
        color: var(--coffee);
        flex-shrink: 0;
    }

    .brand span {
        display: block;
        text-align: center;
        font-family: 'DM Sans', sans-serif;
        font-size: 9px;
        letter-spacing: 4px;
        color: var(--caramel);
    }

    .header-actions {
        display: flex;
        align-items: center;
        gap: 22px;
    }

    .back-link {
        font-size: 13px;
        font-weight: 700;
        color: var(--coffee);
        white-space: nowrap;
        transition: .2s ease;
    }

    .back-link:hover {
        color: var(--caramel);
    }

    .container {
        width: min(1100px, 92%);
        margin: 42px auto;
    }

    /* HEADER */
    .heading {
        margin-bottom: 28px;
    }

    .eyebrow {
        font-size: 11px;
        letter-spacing: 3px;
        font-weight: 800;
        color: var(--caramel);
        margin-bottom: 10px;
    }

    h1 {
        font-family: 'Playfair Display', serif;
        font-size: clamp(28px, 4vw, 36px);
        color: var(--dark);
    }

    .subtitle {
        color: var(--muted);
        font-size: 13px;
        margin-top: 8px;
        line-height: 1.7;
    }

    /* NOTIFICATION */
    .message {
        padding: 14px 17px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-size: 13px;
    }

    .message.success {
        background: #edf7ef;
        color: var(--success);
        border: 1px solid #d7eadb;
    }

    .message.error {
        background: #fff0ef;
        color: var(--danger);
        border: 1px solid #f2d6d3;
    }

    /* MAIN LAYOUT */
    .layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 320px;
        gap: 24px;
        align-items: start;
    }

    .panel {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: 18px;
        box-shadow: var(--shadow);
        overflow: hidden;
    }

    .panel-heading {
        padding: 22px 25px;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }

    .panel-heading h2 {
        display: flex;
        align-items: center;
        gap: 11px;
        font-size: 16px;
        font-weight: 700;
    }

    /* ICON KERANJANG KECIL */
    .cart-heading-icon {
        width: 30px;
        height: 30px;
        display: inline-flex;
        justify-content: center;
        align-items: center;
        border-radius: 9px;
        background: #f4ede4;
        color: var(--coffee);
        font-size: 13px;
        flex-shrink: 0;
    }

    .count {
        font-size: 11px;
        color: var(--muted);
        white-space: nowrap;
    }

    /* ITEM */
    .item {
        display: grid;
        grid-template-columns: 100px minmax(0, 1fr);
        gap: 18px;
        padding: 20px 25px;
        border-bottom: 1px solid var(--border);
    }

    .item:last-child {
        border-bottom: none;
    }

    .item-image {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 13px;
        background: var(--cream);
    }

    .category {
        color: var(--caramel);
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 6px;
    }

    .item-name {
        font-family: 'Playfair Display', serif;
        font-size: 19px;
        margin-bottom: 7px;
        color: var(--dark);
    }

    .item-price {
        color: var(--coffee);
        font-size: 13px;
        font-weight: 700;
    }

    .stock {
        font-size: 11px;
        color: var(--muted);
        margin-top: 8px;
    }

    .stock.warning {
        color: #a66d20;
    }

    .stock.danger {
        color: var(--danger);
    }

    /* ITEM ACTIONS */
    .actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 15px;
    }

    .quantity-form {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .quantity-input {
        width: 65px;
        padding: 9px;
        border: 1px solid var(--border);
        border-radius: 8px;
        text-align: center;
        outline: none;
        background: white;
        color: var(--dark);
    }

    .quantity-input:focus {
        border-color: var(--caramel);
    }

    .update-button {
        padding: 10px 13px;
        background: var(--coffee);
        color: white;
        border: 0;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        transition: .2s ease;
    }

    .update-button:hover {
        background: var(--coffee-light);
    }

    .delete-button {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 0;
        background: #fff0ef;
        color: var(--danger);
        padding: 10px 12px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        transition: .2s ease;
    }

    .delete-button:hover {
        background: #fbe0de;
    }

    .detail-link {
        display: inline-block;
        margin-top: 13px;
        color: var(--coffee);
        font-size: 11px;
        font-weight: 700;
    }

    .detail-link:hover {
        color: var(--caramel);
    }

    /* SUMMARY */
    .summary {
        padding: 24px;
        position: sticky;
        top: 25px;
    }

    .summary h2 {
        font-family: 'Playfair Display', serif;
        font-size: 21px;
        margin-bottom: 22px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 15px;
        font-size: 13px;
        color: var(--muted);
    }

    .summary-row strong {
        color: var(--dark);
        font-weight: 600;
    }

    .total {
        border-top: 1px solid var(--border);
        padding-top: 18px;
        margin-top: 18px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }

    .total span {
        font-size: 13px;
        font-weight: 700;
    }

    .total strong {
        color: var(--coffee);
        font-size: 19px;
    }

    /* CHECKOUT */
    .checkout {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 10px;
        width: 100%;
        margin-top: 22px;
        padding: 14px;
        border-radius: 11px;
        background: var(--coffee);
        color: white;
        font-size: 12px;
        font-weight: 700;
        transition: .2s ease;
    }

    .checkout:hover {
        background: var(--coffee-light);
        transform: translateY(-1px);
    }

    .checkout.disabled {
        background: #aaa;
        pointer-events: none;
    }

    .continue {
        display: block;
        text-align: center;
        color: var(--muted);
        font-size: 12px;
        font-weight: 600;
        margin-top: 16px;
        transition: .2s ease;
    }

    .continue:hover {
        color: var(--coffee);
    }

    /* EMPTY CART */
    .empty {
        background: var(--white);
        border-radius: 18px;
        text-align: center;
        padding: 65px 20px;
        border: 1px solid var(--border);
        box-shadow: var(--shadow);
    }

    .empty-icon {
        width: 58px;
        height: 58px;
        margin: 0 auto 18px;
        display: flex;
        justify-content: center;
        align-items: center;
        border-radius: 17px;
        background: #f4ede4;
        color: var(--coffee);
    }

    .empty-icon i {
        font-size: 23px;
        margin: 0;
    }

    .empty h2 {
        font-family: 'Playfair Display', serif;
        font-size: 21px;
        margin-bottom: 10px;
    }

    .empty p {
        color: var(--muted);
        font-size: 13px;
        margin-bottom: 24px;
        line-height: 1.7;
    }

    .empty-button {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        padding: 13px 21px;
        border-radius: 10px;
        background: var(--coffee);
        color: white;
        font-size: 12px;
        font-weight: 700;
        transition: .2s ease;
    }

    .empty-button:hover {
        background: var(--coffee-light);
        transform: translateY(-1px);
    }

    /* FOOTER */
    .footer {
        text-align: center;
        padding: 25px 15px;
        color: var(--muted);
        font-size: 12px;
    }

    /* TABLET */
    @media(max-width: 850px) {
        .layout {
            grid-template-columns: 1fr;
        }

        .summary {
            position: static;
        }
    }

    /* MOBILE */
    @media(max-width: 520px) {
        .navbar {
            padding: 14px 4%;
            min-height: auto;
            flex-wrap: wrap;
        }

        .brand {
            font-size: 21px;
        }

        .header-actions {
            width: 100%;
            justify-content: space-between;
            gap: 10px;
        }

        .back-link {
            font-size: 11px;
        }

        .container {
            width: 92%;
            margin: 27px auto;
        }

        .heading {
            margin-bottom: 22px;
        }

        .panel-heading {
            padding: 18px 15px;
        }

        .panel-heading h2 {
            font-size: 14px;
        }

        .item {
            grid-template-columns: 78px minmax(0, 1fr);
            gap: 12px;
            padding: 18px 14px;
        }

        .item-image {
            width: 78px;
            height: 85px;
        }

        .item-name {
            font-size: 16px;
        }

        .item-price {
            font-size: 12px;
        }

        .actions {
            align-items: flex-start;
        }

        .quantity-input {
            width: 48px;
        }

        .update-button,
        .delete-button {
            padding: 9px 10px;
            font-size: 10px;
        }

        .summary {
            padding: 20px;
        }

        .empty {
            padding: 45px 15px;
        }
    }

    @media(max-width: 360px) {
        .item {
            grid-template-columns: 65px minmax(0, 1fr);
        }

        .item-image {
            width: 65px;
            height: 72px;
        }

        .actions {
            flex-direction: column;
            align-items: flex-start;
        }

        .header-actions {
            flex-wrap: wrap;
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

        <div class="header-actions">

            <a href="pesanan-saya.php" class="back-link">
                <i class="fa-solid fa-receipt"></i>
                Pesanan Saya
            </a>

            <a href="menu.php" class="back-link">
                <i class="fa-solid fa-arrow-left"></i>
                Kembali ke Menu
            </a>

        </div>

    </header>

    <main class="container">

        <div class="heading">
            <div class="eyebrow">PESANAN ANDA</div>
            <h1>Keranjang Belanja</h1>

            <p class="subtitle">
                Periksa kembali pilihan menu sebelum melanjutkan pesanan.
            </p>
        </div>

        <?php if ($pesan !== ''): ?>
        <div class="message <?= cartEscape($jenisPesan); ?>">
            <?= cartEscape($pesan); ?>
        </div>
        <?php endif; ?>

        <?php if (empty($items)): ?>

        <section class="empty">
            <div class="empty-icon">
                <i class="fa-solid fa-basket-shopping"></i>
            </div>

            <h2>Keranjang Masih Kosong</h2>

            <p>
                Yuk, pilih menu favoritmu dari KALA RASA.
            </p>

            <a href="menu.php" class="empty-button">
                <i class="fa-solid fa-utensils"></i>
                Lihat Semua Menu
            </a>
        </section>

        <?php else: ?>

        <section class="layout">

            <!-- DAFTAR KERANJANG -->

            <div class="panel">

                <div class="panel-heading">

                    <h2>
                        <i class="fa-solid fa-basket-shopping cart-heading-icon"></i>
                        Daftar Pesanan
                    </h2>

                    <span class="count">
                        <?= count($items); ?> jenis menu
                    </span>

                </div>

                <?php foreach ($items as $item): ?>

                <?php
                        $cartId = (int) $item['cart_id'];
                        $menuId = (int) $item['menu_id'];
                        $quantity = (int) $item['quantity'];
                        $harga = (float) $item['harga'];
                        $stok = max(0, (int) $item['stok']);
                        $aktif = (int) $item['aktif'] === 1;
                        $subtotal = $harga * $quantity;

                        $bermasalah = !$aktif || $stok <= 0 || $quantity > $stok;
                        ?>

                <article class="item">

                    <img class="item-image" src="<?= cartEscape(cartImage($item)); ?>"
                        alt="<?= cartEscape($item['nama_menu']); ?>"
                        onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=400&q=80';">

                    <div>

                        <div class="category">
                            <?= cartEscape($item['kategori']); ?>
                        </div>

                        <h3 class="item-name">
                            <?= cartEscape($item['nama_menu']); ?>
                        </h3>

                        <div class="item-price">
                            <?= cartRupiah($harga); ?>
                        </div>

                        <?php if (!$aktif): ?>

                        <div class="stock danger">
                            Menu sudah tidak aktif.
                        </div>

                        <?php elseif ($stok <= 0): ?>

                        <div class="stock danger">
                            Stok menu habis.
                        </div>

                        <?php elseif ($quantity > $stok): ?>

                        <div class="stock warning">
                            Stok hanya tersisa <?= $stok; ?> porsi.
                        </div>

                        <?php else: ?>

                        <div class="stock">
                            Stok tersedia: <?= $stok; ?> porsi
                        </div>

                        <?php endif; ?>

                        <div class="actions">

                            <form method="POST" class="quantity-form">

                                <input type="hidden" name="csrf_token"
                                    value="<?= cartEscape($_SESSION['cart_csrf']); ?>">

                                <input type="hidden" name="aksi" value="update">

                                <input type="hidden" name="cart_id" value="<?= $cartId; ?>">

                                <input type="number" name="quantity" class="quantity-input" min="1"
                                    max="<?= max(1, $stok); ?>" value="<?= $quantity; ?>" required>

                                <button type="submit" class="update-button">
                                    Update
                                </button>

                            </form>

                            <form method="POST" onsubmit="return confirm('Hapus menu ini dari keranjang?');">

                                <input type="hidden" name="csrf_token"
                                    value="<?= cartEscape($_SESSION['cart_csrf']); ?>">

                                <input type="hidden" name="aksi" value="hapus">

                                <input type="hidden" name="cart_id" value="<?= $cartId; ?>">

                                <button type="submit" class="delete-button">
                                    <i class="fa-solid fa-trash"></i>
                                    Hapus
                                </button>

                            </form>

                        </div>

                        <a href="detail-menu.php?id=<?= $menuId; ?>" class="detail-link">
                            <i class="fa-solid fa-eye"></i>
                            Lihat Detail Menu
                        </a>

                        <div class="item-price" style="margin-top:10px;">
                            Subtotal: <?= cartRupiah($subtotal); ?>
                        </div>

                    </div>

                </article>

                <?php endforeach; ?>

            </div>

            <!-- RINGKASAN PESANAN -->

            <aside class="panel summary">

                <h2>Ringkasan Pesanan</h2>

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
                    <strong><?= cartRupiah($totalBelanja); ?></strong>
                </div>

                <div class="total">
                    <span>Total Belanja</span>
                    <strong><?= cartRupiah($totalBelanja); ?></strong>
                </div>

                <?php if ($keranjangValid): ?>

                <a href="checkout.php" class="checkout">
                    Lanjut ke Checkout
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

                <?php else: ?>

                <div class="checkout disabled">
                    Periksa Ketersediaan Menu
                </div>

                <p class="stock danger" style="margin-top:12px;line-height:1.6;">
                    Ada menu yang stoknya tidak mencukupi atau sudah tidak aktif.
                    Perbarui atau hapus menu tersebut sebelum checkout.
                </p>

                <?php endif; ?>

                <a href="menu.php" class="continue">
                    <i class="fa-solid fa-arrow-left"></i>
                    Lanjut Belanja
                </a>

            </aside>

        </section>

        <?php endif; ?>

    </main>

    <footer class="footer">
        &copy; <?= date('Y'); ?> KALA RASA Coffee & Bistro.
        All Rights Reserved.
    </footer>

</body>

</html>