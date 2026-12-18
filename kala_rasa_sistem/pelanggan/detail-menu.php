<?php
declare(strict_types=1);

/**
 * KALA RASA COFFEE & BISTRO
 * FILE: pelanggan/detail-menu.php
 */

// ==========================================
// 1. SESSION DAN FILE UTAMA
// ==========================================

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/config/database.php';

$conn = getDatabase();

// ==========================================
// 2. FUNGSI BANTUAN
// ==========================================

function detailEscape($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function detailRupiah($angka): string
{
    return 'Rp ' . number_format(
        (float)$angka,
        0,
        ',',
        '.'
    );
}

function detailImage(array $menu): string
{
    $gambar = trim((string)($menu['gambar'] ?? ''));

    if ($gambar !== '' && preg_match('~^https?://~i', $gambar)) {
        return $gambar;
    }

    if ($gambar !== '') {

        $gambar = ltrim($gambar, '/');

        if (
            str_starts_with($gambar, 'assets/') ||
            str_starts_with($gambar, 'uploads/')
        ) {
            return '../' . $gambar;
        }

        return '../assets/images/' . $gambar;
    }

    $nama = strtolower((string)($menu['nama_menu'] ?? ''));

    if (str_contains($nama, 'matcha')) {
        return 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=1000&q=85';
    }

    if (str_contains($nama, 'croissant')) {
        return 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=1000&q=85';
    }

    if (str_contains($nama, 'chocolate')) {
        return 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=1000&q=85';
    }

    return 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=1000&q=85';
}

// ==========================================
// 3. IDENTITAS PENGGUNA
// ==========================================

$userId = isLoggedIn()
    ? (int)$_SESSION['user_id']
    : 0;

// ==========================================
// 4. AMBIL ID MENU
// ==========================================

$idMenu = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$idMenu || $idMenu < 1) {

    header('Location: menu.php');
    exit;
}

// ==========================================
// 5. AMBIL DATA MENU
// ==========================================

$stmt = $conn->prepare("
    SELECT
        id,
        nama_menu,
        kategori,
        deskripsi,
        harga,
        gambar,
        stok,
        aktif
    FROM menus
    WHERE id = ?
      AND aktif = 1
    LIMIT 1
");

$stmt->bind_param('i', $idMenu);
$stmt->execute();

$menu = $stmt->get_result()->fetch_assoc();

$stmt->close();

// ==========================================
// 6. INFORMASI MENU
// ==========================================

$stok = $menu
    ? max(0, (int)$menu['stok'])
    : 0;

$tersedia = $stok > 0;

$deskripsi = trim((string)($menu['deskripsi'] ?? ''));

if ($deskripsi === '') {
    $deskripsi = 'Nikmati sajian pilihan KALA RASA Coffee & Bistro.';
}

function detailStockStatus(int $stok): array
{
    if ($stok <= 0) {
        return [
            'Stok Habis',
            'empty'
        ];
    }

    if ($stok <= 5) {
        return [
            'Stok Menipis',
            'low'
        ];
    }

    return [
        'Tersedia',
        'available'
    ];
}

[$statusStok, $classStok] = detailStockStatus($stok);

// ==========================================
// 7. CSRF TOKEN
// ==========================================

if (empty($_SESSION['cart_csrf'])) {
    $_SESSION['cart_csrf'] = bin2hex(random_bytes(32));
}

// ==========================================
// 8. NOTIFIKASI
// ==========================================

$pesan = '';
$jenisPesan = 'error';

if (isset($_GET['added']) && $_GET['added'] === '1') {
    $pesan = 'Menu berhasil ditambahkan ke keranjang!';
    $jenisPesan = 'success';
}

// ==========================================
// 9. PROSES TAMBAH KERANJANG
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['tambah_keranjang'])
    && $menu
) {

    $jumlah = filter_input(
        INPUT_POST,
        'jumlah',
        FILTER_VALIDATE_INT
    );

    $csrfToken = $_POST['csrf_token'] ?? '';

    $transaksiAktif = false;

    try {

        // Wajib login untuk menambahkan keranjang.
        if ($userId < 1) {
            throw new RuntimeException(
                'Silakan login terlebih dahulu untuk memesan.'
            );
        }

        // Periksa CSRF.
        if (
            !is_string($csrfToken)
            || !hash_equals(
                (string)$_SESSION['cart_csrf'],
                $csrfToken
            )
        ) {
            throw new RuntimeException(
                'Permintaan tidak valid. Silakan muat ulang halaman.'
            );
        }

        // Validasi jumlah.
        if (!$jumlah || $jumlah < 1) {
            throw new RuntimeException(
                'Jumlah pesanan tidak valid.'
            );
        }

        // ==================================
        // MULAI TRANSAKSI
        // ==================================

        $conn->begin_transaction();
        $transaksiAktif = true;

        // Kunci data menu untuk pemeriksaan stok.
        $lock = $conn->prepare("
            SELECT stok
            FROM menus
            WHERE id = ?
              AND aktif = 1
            FOR UPDATE
        ");

        $lock->bind_param('i', $idMenu);
        $lock->execute();

        $stokData = $lock->get_result()->fetch_assoc();

        $lock->close();

        if (!$stokData) {
            throw new RuntimeException(
                'Menu sudah tidak tersedia.'
            );
        }

        $stokSekarang = max(
            0,
            (int)$stokData['stok']
        );

        if ($stokSekarang <= 0) {
            throw new RuntimeException(
                'Maaf, stok menu sudah habis.'
            );
        }

        // ==================================
        // PERIKSA KERANJANG
        // ==================================

        $check = $conn->prepare("
            SELECT id, quantity
            FROM carts
            WHERE user_id = ?
              AND menu_id = ?
            LIMIT 1
            FOR UPDATE
        ");

        $check->bind_param(
            'ii',
            $userId,
            $idMenu
        );

        $check->execute();

        $cartData = $check->get_result()->fetch_assoc();

        $check->close();

        $jumlahLama = (int)($cartData['quantity'] ?? 0);

        if ($jumlahLama < 0 || $jumlahLama > $stokSekarang) {
            throw new RuntimeException(
                'Jumlah keranjang tidak sesuai dengan stok yang tersedia.'
            );
        }

        if ($jumlah > ($stokSekarang - $jumlahLama)) {
            throw new RuntimeException(
                'Stok tidak mencukupi. Stok tersedia: '
                . $stokSekarang
                . ' porsi. Jumlah dalam keranjang: '
                . $jumlahLama
                . ' porsi.'
            );
        }

        $jumlahBaru = $jumlahLama + $jumlah;

        // ==================================
        // UPDATE ATAU INSERT KERANJANG
        // ==================================

        if ($cartData) {

            // Menu sudah ada di keranjang.
            // Cukup perbarui jumlahnya.

            $cartId = (int)$cartData['id'];

            $update = $conn->prepare("
                UPDATE carts
                SET quantity = ?
                WHERE id = ?
                  AND user_id = ?
            ");

            $update->bind_param(
                'iii',
                $jumlahBaru,
                $cartId,
                $userId
            );

            $update->execute();
            $update->close();

        } else {

            // Menu belum ada di keranjang.
            // Masukkan sebagai data baru.

            $insert = $conn->prepare("
                INSERT INTO carts
                    (user_id, menu_id, quantity)
                VALUES (?, ?, ?)
            ");

            $insert->bind_param(
                'iii',
                $userId,
                $idMenu,
                $jumlah
            );

            $insert->execute();
            $insert->close();
        }

        // ==================================
        // SELESAIKAN TRANSAKSI
        // ==================================

        $conn->commit();
        $transaksiAktif = false;

        // Redirect untuk mencegah POST berulang.
        header(
            'Location: detail-menu.php?id='
            . $idMenu
            . '&added=1'
        );

        exit;

    } catch (RuntimeException $e) {

        if ($transaksiAktif) {
            $conn->rollback();
        }

        $pesan = $e->getMessage();
        $jenisPesan = 'error';

    } catch (Throwable $e) {

        if ($transaksiAktif) {
            $conn->rollback();
        }

        error_log(
            'KALA RASA CART ERROR: ' . $e->getMessage()
        );

        $pesan = 'Terjadi kesalahan saat menambahkan keranjang. Silakan coba lagi.';
        $jenisPesan = 'error';
    }
}

// ==========================================
// 10. HITUNG JUMLAH KERANJANG
// ==========================================

$totalItemKeranjang = 0;

if ($userId > 0) {

    $cartCount = $conn->prepare("
        SELECT COALESCE(SUM(quantity), 0) AS total
        FROM carts
        WHERE user_id = ?
    ");

    $cartCount->bind_param('i', $userId);
    $cartCount->execute();

    $countData = $cartCount->get_result()->fetch_assoc();

    $totalItemKeranjang = (int)($countData['total'] ?? 0);

    $cartCount->close();
}

// ==========================================
// 11. STATUS STOK
// ==========================================

if ($menu) {

    $stockData = $conn->prepare("
        SELECT stok
        FROM menus
        WHERE id = ?
        LIMIT 1
    ");

    $stockData->bind_param('i', $idMenu);
    $stockData->execute();

    $latestStock = $stockData->get_result()->fetch_assoc();

    $stockData->close();

    if ($latestStock) {
        $stok = max(0, (int)$latestStock['stok']);
    }

    $tersedia = $stok > 0;

    [$statusStok, $classStok] = detailStockStatus($stok);
}

// ==========================================
// 12. JUDUL HALAMAN
// ==========================================

$judulHalaman = $menu
    ? (string)$menu['nama_menu']
    : 'Menu Tidak Ditemukan';

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#38251e">

    <title><?= detailEscape($judulHalaman); ?> - KALA RASA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
    :root {
        --dark: #38251e;
        --coffee: #52382c;
        --cream: #f7f1e8;
        --white: #fffdf8;
        --caramel: #c69a6b;
        --text: #392920;
        --muted: #89786b;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'DM Sans', sans-serif;
        background: var(--cream);
        color: var(--text);
        min-height: 100vh;
    }

    a {
        text-decoration: none;
        color: inherit;
    }

    .navbar {
        min-height: 76px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding: 12px 7%;
        background: var(--white);
        border-bottom: 1px solid #eee5da;
    }

    .brand {
        font-family: 'Playfair Display', serif;
        font-size: 25px;
        font-weight: 700;
        color: var(--dark);
    }

    .brand span {
        display: block;
        font-family: 'DM Sans', sans-serif;
        font-size: 9px;
        letter-spacing: 4px;
        color: var(--caramel);
        text-align: center;
    }

    .nav-actions {
        display: flex;
        align-items: center;
        gap: 22px;
    }

    .back-link,
    .cart-link {
        display: flex;
        align-items: center;
        gap: 9px;
        color: var(--coffee);
        font-size: 13px;
        font-weight: 700;
    }

    .back-link:hover,
    .cart-link:hover {
        color: var(--caramel);
    }

    .cart-count {
        min-width: 19px;
        height: 19px;
        padding: 0 5px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--caramel);
        color: white;
        border-radius: 20px;
        font-size: 10px;
    }

    .container {
        width: min(1100px, 90%);
        margin: 55px auto;
    }

    .breadcrumb {
        color: var(--muted);
        font-size: 12px;
        margin-bottom: 25px;
    }

    .breadcrumb a:hover {
        color: var(--caramel);
    }

    .detail-card {
        display: grid;
        grid-template-columns: 1.05fr .95fr;
        background: var(--white);
        border-radius: 25px;
        overflow: hidden;
        box-shadow: 0 18px 55px rgba(56, 37, 30, .09);
    }

    .image-wrapper {
        min-height: 480px;
        background: #e9dfd2;
    }

    .image-wrapper img {
        width: 100%;
        height: 100%;
        min-height: 480px;
        object-fit: cover;
        display: block;
    }

    .detail-content {
        padding: 50px 42px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .eyebrow {
        color: var(--caramel);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 3px;
        margin-bottom: 17px;
    }

    h1 {
        font-family: 'Playfair Display', serif;
        font-size: clamp(30px, 4vw, 43px);
        color: var(--dark);
        margin-bottom: 18px;
    }

    .category {
        background: var(--cream);
        color: var(--coffee);
        padding: 9px 15px;
        border-radius: 30px;
        width: fit-content;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 22px;
    }

    .description {
        color: var(--muted);
        font-size: 14px;
        line-height: 1.9;
        margin-bottom: 25px;
        white-space: pre-line;
    }

    .stock-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: var(--cream);
        border: 1px solid #eee3d5;
        border-radius: 12px;
        padding: 16px 17px;
        margin-bottom: 24px;
    }

    .stock-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .stock-icon {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: #fffdf8;
        color: var(--caramel);
    }

    .stock-info {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .stock-label {
        color: var(--coffee);
        font-size: 12px;
        font-weight: 700;
    }

    .stock-number {
        color: var(--muted);
        font-size: 11px;
    }

    .stock-value {
        font-weight: 800;
        font-size: 11px;
        padding: 8px 11px;
        border-radius: 30px;
        white-space: nowrap;
    }

    .stock-value.available {
        color: #28633c;
        background: #e1f3e5;
    }

    .stock-value.low {
        color: #95621d;
        background: #fff0ce;
    }

    .stock-value.empty {
        color: #a53e34;
        background: #fbe5e2;
    }

    .price-label {
        color: var(--muted);
        font-size: 12px;
        margin-bottom: 6px;
    }

    .price {
        color: var(--coffee);
        font-size: 29px;
        font-weight: 800;
        margin-bottom: 24px;
    }

    .quantity-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 9px;
    }

    .quantity-input {
        width: 110px;
        padding: 12px;
        border: 1px solid #e5d8c9;
        border-radius: 9px;
        background: white;
        color: var(--dark);
        font-family: inherit;
        font-size: 15px;
        margin-bottom: 20px;
    }

    .quantity-input:focus {
        outline: 2px solid var(--caramel);
        border-color: var(--caramel);
    }

    .order-button {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        background: var(--dark);
        color: white;
        padding: 16px 22px;
        border: 0;
        border-radius: 12px;
        font-family: inherit;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        transition: .3s;
    }

    .order-button:hover:not(:disabled) {
        background: var(--caramel);
        color: var(--dark);
        transform: translateY(-2px);
    }

    .order-button:disabled {
        background: #aaa;
        cursor: not-allowed;
    }

    .message {
        padding: 14px 16px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-size: 13px;
        line-height: 1.6;
    }

    .message.success {
        color: #28633c;
        background: #e7f5e9;
    }

    .message.error {
        color: #9b342b;
        background: #fbe9e7;
    }

    .cart-success-link {
        display: inline-block;
        color: #28633c;
        font-size: 12px;
        font-weight: 800;
        margin-top: 10px;
        text-decoration: underline;
    }

    .login-link {
        display: inline-block;
        color: #9b342b;
        font-weight: 700;
        margin-top: 8px;
    }

    .note {
        text-align: center;
        color: var(--muted);
        font-size: 11px;
        margin-top: 15px;
        line-height: 1.7;
    }

    .not-found {
        text-align: center;
        padding: 90px 20px;
        background: var(--white);
        border-radius: 22px;
    }

    .not-found i {
        font-size: 45px;
        color: var(--caramel);
        margin-bottom: 20px;
    }

    .not-found h2 {
        font-family: 'Playfair Display', serif;
        margin-bottom: 12px;
    }

    .not-found p {
        color: var(--muted);
        margin-bottom: 25px;
    }

    .not-found .order-button {
        width: fit-content;
        margin: auto;
        padding: 14px 22px;
    }

    .footer {
        text-align: center;
        padding: 25px;
        color: var(--muted);
        font-size: 11px;
    }

    @media(max-width:760px) {
        .navbar {
            min-height: 68px;
            padding: 12px 5%;
        }

        .brand {
            font-size: 21px;
        }

        .nav-actions {
            gap: 13px;
        }

        .back-link,
        .cart-link {
            font-size: 11px;
        }

        .container {
            width: 92%;
            margin: 30px auto;
        }

        .detail-card {
            grid-template-columns: 1fr;
        }

        .image-wrapper,
        .image-wrapper img {
            height: 290px;
            min-height: 290px;
        }

        .detail-content {
            padding: 35px 25px;
        }
    }

    @media(max-width:420px) {
        .navbar {
            align-items: flex-start;
        }

        .nav-actions {
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
        }
    }

    @media(max-width:380px) {
        .stock-box {
            flex-direction: column;
            align-items: flex-start;
        }
    }

    @media(prefers-reduced-motion:reduce) {

        *,
        *::before,
        *::after {
            animation-duration: .01ms !important;
            transition-duration: .01ms !important;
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

        <div class="nav-actions">

            <a href="menu.php" class="back-link">
                <i class="fa-solid fa-arrow-left"></i>
                Kembali ke Menu
            </a>

            <a href="keranjang.php" class="cart-link">
                <i class="fa-solid fa-cart-shopping"></i>
                Keranjang

                <span class="cart-count">
                    <?= $totalItemKeranjang; ?>
                </span>
            </a>

        </div>

    </header>

    <main class="container">

        <div class="breadcrumb">
            <a href="../index.php">Beranda</a>
            &nbsp; › &nbsp;
            <a href="menu.php">Menu</a>
            &nbsp; › &nbsp;
            Detail Menu
        </div>

        <?php if (!$menu): ?>

        <section class="not-found">

            <i class="fa-solid fa-mug-hot"></i>

            <h2>Menu Tidak Ditemukan</h2>

            <p>
                Menu tidak tersedia atau sudah tidak aktif.
            </p>

            <a href="menu.php" class="order-button">
                Lihat Semua Menu
            </a>

        </section>

        <?php else: ?>

        <section class="detail-card">

            <div class="image-wrapper">

                <img src="<?= detailEscape(detailImage($menu)); ?>" alt="<?= detailEscape($menu['nama_menu']); ?>"
                    onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=1000&q=85';">

            </div>

            <div class="detail-content">

                <div class="eyebrow">
                    Pilihan Spesial Kami
                </div>

                <h1>
                    <?= detailEscape($menu['nama_menu']); ?>
                </h1>

                <div class="category">
                    <i class="fa-solid fa-utensils"></i>
                    <?= detailEscape($menu['kategori']); ?>
                </div>

                <p class="description">
                    <?= detailEscape($deskripsi); ?>
                </p>

                <div class="stock-box">

                    <div class="stock-left">

                        <div class="stock-icon">
                            <i class="fa-solid fa-box-open"></i>
                        </div>

                        <div class="stock-info">

                            <span class="stock-label">
                                Ketersediaan Menu
                            </span>

                            <span class="stock-number">
                                <?php if ($stok > 0): ?>
                                Tersisa <?= $stok; ?> porsi
                                <?php else: ?>
                                Menu sedang tidak tersedia
                                <?php endif; ?>
                            </span>

                        </div>

                    </div>

                    <span class="stock-value <?= detailEscape($classStok); ?>">
                        <?= detailEscape($statusStok); ?>
                    </span>

                </div>

                <div class="price-label">
                    Harga Menu
                </div>

                <div class="price">
                    <?= detailRupiah($menu['harga']); ?>
                </div>

                <?php if ($pesan !== ''): ?>

                <div class="message <?= detailEscape($jenisPesan); ?>">

                    <?= detailEscape($pesan); ?>

                    <?php if ($jenisPesan === 'success'): ?>

                    <br>

                    <a href="keranjang.php" class="cart-success-link">
                        Lihat Keranjang
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                    <?php elseif ($userId < 1): ?>

                    <br>

                    <a href="../login.php" class="login-link">
                        Login sekarang
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                    <?php endif; ?>

                </div>

                <?php endif; ?>

                <form method="POST" action="detail-menu.php?id=<?= (int)$idMenu; ?>">

                    <input type="hidden" name="csrf_token" value="<?= detailEscape($_SESSION['cart_csrf']); ?>">

                    <label class="quantity-label" for="jumlah">
                        Jumlah Pesanan
                    </label>

                    <input class="quantity-input" type="number" name="jumlah" id="jumlah" min="1" max="<?= $stok; ?>"
                        value="1" required <?= !$tersedia ? 'disabled' : ''; ?>>

                    <button type="submit" name="tambah_keranjang" value="1" class="order-button"
                        <?= !$tersedia ? 'disabled' : ''; ?>>

                        <i class="fa-solid fa-cart-plus"></i>

                        <?= $tersedia
                            ? 'Tambah ke Keranjang'
                            : 'Stok Habis'; ?>

                    </button>

                </form>

                <p class="note">
                    Dibuat dengan pilihan bahan berkualitas
                    dari KALA RASA Coffee & Bistro.
                </p>

            </div>

        </section>

        <?php endif; ?>

    </main>

    <footer class="footer">
        © <?= date('Y'); ?> KALA RASA Coffee & Bistro.
        All Rights Reserved.
    </footer>

</body>

</html>