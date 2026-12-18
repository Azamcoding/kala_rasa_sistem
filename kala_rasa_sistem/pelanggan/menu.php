<?php
declare(strict_types=1);

// =====================================================
// KALA RASA COFFEE & BISTRO
// FILE: pelanggan/menu.php
// MENU + DETAIL POPUP + KERANJANG
// =====================================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/config/database.php';

if (!isset($conn) && function_exists('getDatabase')) {
    $conn = getDatabase();
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    die('Koneksi database gagal. Periksa config/database.php.');
}

$conn->set_charset('utf8mb4');

// =====================================================
// IDENTITAS PENGGUNA
// =====================================================

$userId = (int) ($_SESSION['user_id'] ?? 0);
$userRole = (string) ($_SESSION['role'] ?? '');

$isCustomer = $userId > 0 && $userRole === 'pelanggan';

// =====================================================
// FUNGSI BANTUAN
// =====================================================

function krMenuEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function krMenuRupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function krMenuImage(array $menu): string
{
    $gambar = trim((string) ($menu['gambar'] ?? ''));

    if ($gambar !== '') {
        if (preg_match('~^https?://~i', $gambar)) {
            return $gambar;
        }

        $gambar = ltrim($gambar, '/');

        if (
            str_starts_with($gambar, 'assets/') ||
            str_starts_with($gambar, 'uploads/')
        ) {
            return '../' . $gambar;
        }

        return '../assets/images/' . rawurlencode(basename($gambar));
    }

    $nama = strtolower((string) ($menu['nama_menu'] ?? ''));

    $gambarMenu = [
        'matcha' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=900&q=85',
        'croissant' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=900&q=85',
        'rice bowl' => 'https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=900&q=85',
        'chicken' => 'https://images.unsplash.com/photo-1532550907401-a500c9a57435?auto=format&fit=crop&w=900&q=85',
        'chocolate' => 'https://images.unsplash.com/photo-1542990253-0bccd828d307?auto=format&fit=crop&w=900&q=85',
        'latte' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=900&q=85',
        'caramel' => 'https://images.unsplash.com/photo-1570968915860-54d5c301fa9f?auto=format&fit=crop&w=900&q=85',
        'coffee' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=900&q=85',
        'kopi' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=900&q=85',
        'juice' => 'https://images.unsplash.com/photo-1600271886742-f049cd451bba?auto=format&fit=crop&w=900&q=85',
        'dessert' => 'https://images.unsplash.com/photo-1551024506-0bccd828d307?auto=format&fit=crop&w=900&q=85',
        'tea' => 'https://images.unsplash.com/photo-1544787219-7f47ccb76574?auto=format&fit=crop&w=900&q=85'
    ];

    foreach ($gambarMenu as $kata => $url) {
        if (strpos($nama, $kata) !== false) {
            return $url;
        }
    }

    return 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=85';
}

// =====================================================
// CSRF
// =====================================================

if (empty($_SESSION['menu_cart_csrf'])) {
    $_SESSION['menu_cart_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = (string) $_SESSION['menu_cart_csrf'];

// =====================================================
// 1. HITUNG KERANJANG
// =====================================================

$jumlahKeranjang = 0;

if ($isCustomer) {

    $stmtCount = $conn->prepare(
        "SELECT COALESCE(SUM(quantity), 0) AS total
         FROM carts
         WHERE user_id = ?"
    );

    if ($stmtCount) {
        $stmtCount->bind_param('i', $userId);
        $stmtCount->execute();

        $countData = $stmtCount->get_result()->fetch_assoc();
        $jumlahKeranjang = (int) ($countData['total'] ?? 0);

        $stmtCount->close();
    }
}

// =====================================================
// 2. AMBIL DATA MENU
// =====================================================

$menus = [];
$categories = [];
$menuError = '';

try {

    $result = $conn->query(
        "SELECT
            id,
            nama_menu,
            kategori,
            deskripsi,
            harga,
            gambar,
            stok
         FROM menus
         WHERE aktif = 1
           AND stok > 0
         ORDER BY nama_menu ASC"
    );

    if (!$result) {
        throw new RuntimeException('Gagal mengambil data menu.');
    }

    while ($row = $result->fetch_assoc()) {
        $menus[] = $row;

        $kategori = trim((string) ($row['kategori'] ?? ''));

        if (
            $kategori !== '' &&
            !in_array($kategori, $categories, true)
        ) {
            $categories[] = $kategori;
        }
    }

    $result->free();

    sort($categories);

} catch (Throwable $e) {

    error_log('KALA RASA MENU LOAD: ' . $e->getMessage());

    $menuError = 'Data menu gagal dimuat. Periksa tabel menus.';
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Menu KALA RASA Coffee & Bistro">
    <meta name="csrf-token" content="<?= krMenuEscape($csrfToken); ?>">

    <title>Menu | KALA RASA Coffee & Bistro</title>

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
        --coffee-light: #79563f;
        --cream: #f7f1e8;
        --white: #fffdf8;
        --caramel: #c69a6b;
        --gold: #dfb98e;
        --text: #392920;
        --muted: #89786b;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    html {
        scroll-behavior: smooth;
    }

    body {
        font-family: 'DM Sans', sans-serif;
        background: var(--cream);
        color: var(--text);
    }

    body.modal-open {
        overflow: hidden;
    }

    a {
        text-decoration: none;
    }

    /* NAVBAR */

    .navbar {
        width: 100%;
        min-height: 78px;
        padding: 0 7%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        position: fixed;
        top: 0;
        left: 0;
        z-index: 1000;
        background: rgba(56, 37, 30, .88);
        backdrop-filter: blur(12px);
        border-bottom: 1px solid rgba(255, 255, 255, .12);
    }

    .brand {
        color: #f0c99f;
        font-family: 'Playfair Display', serif;
        font-size: 23px;
        font-weight: 700;
        letter-spacing: 2px;
    }

    .navbar-right {
        display: flex;
        align-items: center;
        gap: 18px;
    }

    .back-home {
        color: #fff8ef;
        font-size: 13px;
        font-weight: 600;
    }

    .back-home:hover {
        color: var(--gold);
    }

    .cart-button {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 11px 19px;
        background: linear-gradient(135deg, #edc99e, #c99b6b);
        color: var(--dark);
        border-radius: 25px;
        font-size: 12px;
        font-weight: 700;
    }

    .cart-count {
        min-width: 21px;
        height: 21px;
        padding: 0 5px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: var(--dark);
        color: white;
        border-radius: 50%;
        font-size: 10px;
    }

    /* HERO */

    .menu-hero {
        min-height: 390px;
        padding: 125px 20px 65px;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: white;
        background:
            linear-gradient(rgba(40, 25, 18, .55), rgba(40, 25, 18, .75)),
            url('https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=1600&q=85') center/cover no-repeat;
    }

    .menu-hero small {
        display: block;
        color: var(--gold);
        letter-spacing: 5px;
        font-weight: 700;
        font-size: 11px;
        margin-bottom: 15px;
    }

    .menu-hero h1 {
        font-family: 'Playfair Display', serif;
        font-size: clamp(35px, 5vw, 55px);
        margin-bottom: 12px;
    }

    .menu-hero p {
        color: #eee1d3;
        font-size: 14px;
        line-height: 1.8;
    }

    /* MENU */

    .menu-section {
        max-width: 1250px;
        margin: auto;
        padding: 65px 25px 90px;
    }

    .section-heading {
        text-align: center;
        margin-bottom: 35px;
    }

    .section-heading small {
        color: #a9784b;
        font-size: 11px;
        letter-spacing: 4px;
        font-weight: 700;
    }

    .section-heading h2 {
        font-family: 'Playfair Display', serif;
        color: var(--dark);
        font-size: 35px;
        margin-top: 10px;
    }

    .section-heading p {
        color: var(--muted);
        font-size: 13px;
        margin-top: 10px;
    }

    /* SEARCH */

    .search-container {
        max-width: 550px;
        margin: 0 auto 30px;
        position: relative;
    }

    .search-container i {
        position: absolute;
        left: 20px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--muted);
    }

    .search-container input {
        width: 100%;
        padding: 15px 20px 15px 50px;
        border: 1px solid #e4d5c3;
        border-radius: 30px;
        outline: none;
        background: var(--white);
        font-family: inherit;
        font-size: 13px;
    }

    .search-container input:focus {
        border-color: var(--caramel);
        box-shadow: 0 0 0 3px rgba(198, 154, 107, .12);
    }

    /* CATEGORY */

    .category-list {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 10px;
        margin-bottom: 40px;
    }

    .category-btn {
        padding: 11px 22px;
        border: 1px solid #dfcfbc;
        background: var(--white);
        color: var(--coffee);
        border-radius: 25px;
        cursor: pointer;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        transition: .3s;
    }

    .category-btn:hover,
    .category-btn.active {
        background: var(--dark);
        border-color: var(--dark);
        color: white;
    }

    /* MENU GRID */

    .menu-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 27px;
    }

    .menu-card {
        background: var(--white);
        border: 1px solid #eee2d2;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 7px 25px rgba(62, 40, 28, .06);
        transition: .3s;
    }

    .menu-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 15px 30px rgba(62, 40, 28, .13);
    }

    .menu-image {
        width: 100%;
        height: 225px;
        background: #e9dccb;
        overflow: hidden;
    }

    .menu-image img {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: cover;
        transition: transform .5s;
    }

    .menu-card:hover .menu-image img {
        transform: scale(1.06);
    }

    .menu-info {
        padding: 22px;
    }

    .menu-category {
        display: inline-block;
        padding: 6px 12px;
        background: #f0e3d3;
        color: #92633d;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        margin-bottom: 12px;
    }

    .menu-info h3 {
        font-family: 'Playfair Display', serif;
        color: var(--dark);
        font-size: 20px;
        margin-bottom: 9px;
        overflow-wrap: anywhere;
    }

    .menu-description {
        min-height: 38px;
        color: var(--muted);
        font-size: 12px;
        line-height: 1.6;
        margin-bottom: 15px;
    }

    .menu-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        border-top: 1px solid #eee5da;
        padding-top: 15px;
    }

    .menu-price {
        color: #a46d3d;
        font-size: 16px;
        font-weight: 700;
    }

    .detail-button {
        padding: 10px 15px;
        border: 0;
        border-radius: 22px;
        background: var(--dark);
        color: white;
        font-family: inherit;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        transition: .3s;
    }

    .detail-button:hover {
        background: var(--caramel);
        color: var(--dark);
    }

    /* EMPTY STATE */

    .empty-data {
        grid-column: 1 / -1;
        text-align: center;
        padding: 50px 20px;
        background: var(--white);
        border: 1px dashed #d8c4aa;
        border-radius: 15px;
        color: var(--muted);
    }

    .empty-data i {
        font-size: 35px;
        color: var(--caramel);
        margin-bottom: 15px;
    }

    .empty-data h3 {
        font-family: 'Playfair Display', serif;
        color: var(--dark);
        margin-bottom: 10px;
    }

    /* MODAL DETAIL */

    .modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 1500;
        background: rgba(25, 16, 12, .72);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        overflow-y: auto;
    }

    .modal-overlay.show {
        display: flex;
    }

    .detail-modal {
        width: min(850px, 100%);
        max-height: 90vh;
        overflow-y: auto;
        position: relative;
        display: grid;
        grid-template-columns: 1fr 1fr;
        background: var(--white);
        border-radius: 22px;
        overflow: hidden;
        box-shadow: 0 25px 80px rgba(0, 0, 0, .3);
        animation: modalIn .25s ease;
    }

    @keyframes modalIn {
        from {
            opacity: 0;
            transform: translateY(15px) scale(.98);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .modal-close {
        position: absolute;
        top: 14px;
        right: 14px;
        z-index: 2;
        width: 37px;
        height: 37px;
        border: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, .95);
        color: var(--dark);
        cursor: pointer;
        font-size: 15px;
    }

    .modal-image {
        min-height: 440px;
        background: #e9dccb;
    }

    .modal-image img {
        width: 100%;
        height: 100%;
        min-height: 440px;
        object-fit: cover;
        display: block;
    }

    .modal-content {
        padding: 42px 35px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .modal-eyebrow {
        color: var(--caramel);
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 3px;
        margin-bottom: 12px;
    }

    .modal-content h2 {
        color: var(--dark);
        font-family: 'Playfair Display', serif;
        font-size: 31px;
        margin-bottom: 12px;
    }

    .modal-category {
        width: fit-content;
        padding: 7px 13px;
        background: var(--cream);
        color: var(--coffee);
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        margin-bottom: 17px;
    }

    .modal-description {
        color: var(--muted);
        font-size: 13px;
        line-height: 1.8;
        margin-bottom: 20px;
        white-space: pre-line;
    }

    .modal-stock {
        padding: 13px 15px;
        background: var(--cream);
        border-radius: 10px;
        color: var(--coffee);
        font-size: 12px;
        margin-bottom: 20px;
    }

    .modal-price-label {
        color: var(--muted);
        font-size: 11px;
    }

    .modal-price {
        color: #a46d3d;
        font-size: 25px;
        font-weight: 800;
        margin: 5px 0 20px;
    }

    .quantity-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .quantity-control {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
    }

    .quantity-control button {
        width: 35px;
        height: 35px;
        border: 1px solid #e4d5c3;
        border-radius: 8px;
        background: var(--cream);
        color: var(--dark);
        cursor: pointer;
        font-size: 14px;
    }

    .quantity-control input {
        width: 65px;
        height: 35px;
        border: 1px solid #e4d5c3;
        border-radius: 8px;
        text-align: center;
        font-family: inherit;
        font-size: 14px;
    }

    .add-modal-button {
        width: 100%;
        padding: 15px;
        border: 0;
        border-radius: 10px;
        background: var(--dark);
        color: white;
        font-family: inherit;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        transition: .3s;
    }

    .add-modal-button:hover:not(:disabled) {
        background: var(--caramel);
        color: var(--dark);
    }

    .add-modal-button:disabled {
        opacity: .55;
        cursor: not-allowed;
    }

    /* TOAST */

    .toast {
        position: fixed;
        right: 22px;
        bottom: 22px;
        z-index: 2000;
        max-width: min(380px, calc(100% - 40px));
        padding: 15px 19px;
        border-radius: 10px;
        background: var(--dark);
        color: white;
        font-size: 13px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, .2);
        opacity: 0;
        transform: translateY(15px);
        pointer-events: none;
        transition: .25s;
    }

    .toast.show {
        opacity: 1;
        transform: translateY(0);
    }

    .toast.error {
        background: #9b342b;
    }

    /* FOOTER */

    footer {
        padding: 28px 20px;
        background: var(--dark);
        color: #e7d8c8;
        text-align: center;
        font-size: 12px;
        line-height: 1.8;
    }

    footer span {
        color: var(--gold);
    }

    /* RESPONSIVE */

    @media(max-width: 900px) {
        .menu-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media(max-width: 650px) {
        .detail-modal {
            grid-template-columns: 1fr;
            max-width: 460px;
        }

        .modal-image,
        .modal-image img {
            height: 230px;
            min-height: 230px;
        }

        .modal-content {
            padding: 28px 24px;
        }

        .modal-content h2 {
            font-size: 26px;
        }

        .modal-overlay {
            align-items: flex-start;
        }
    }

    @media(max-width: 600px) {
        .navbar {
            min-height: 70px;
            padding: 0 15px;
        }

        .brand {
            font-size: 18px;
        }

        .back-home {
            font-size: 11px;
        }

        .navbar-right {
            gap: 10px;
        }

        .cart-button {
            padding: 9px 12px;
            font-size: 10px;
        }

        .menu-hero {
            min-height: 320px;
            padding: 110px 18px 45px;
        }

        .menu-hero p {
            font-size: 12px;
        }

        .menu-section {
            padding: 45px 16px 65px;
        }

        .section-heading h2 {
            font-size: 28px;
        }

        .menu-grid {
            grid-template-columns: 1fr;
            gap: 20px;
        }

        .category-list {
            gap: 7px;
        }

        .category-btn {
            padding: 9px 15px;
            font-size: 11px;
        }
    }

    @media(prefers-reduced-motion: reduce) {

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

    <!-- NAVBAR -->

    <header class="navbar" id="navbar">

        <a href="../index.php" class="brand">
            KALA RASA
        </a>

        <div class="navbar-right">

            <a href="../index.php" class="back-home">
                <i class="fa-solid fa-arrow-left"></i>
                Kembali
            </a>

            <a href="keranjang.php" class="cart-button">
                <i class="fa-solid fa-bag-shopping"></i>
                Keranjang

                <span class="cart-count" id="cartCount">
                    <?= $jumlahKeranjang; ?>
                </span>
            </a>

        </div>

    </header>

    <!-- HERO -->

    <section class="menu-hero">

        <div>
            <small>OUR SPECIAL MENU</small>

            <h1>Menu KALA RASA</h1>

            <p>
                Temukan rasa favoritmu dan nikmati
                pengalaman istimewa bersama kami.
            </p>
        </div>

    </section>

    <!-- DAFTAR MENU -->

    <main class="menu-section">

        <div class="section-heading">

            <small>DISCOVER OUR MENU</small>

            <h2>Temukan Favoritmu</h2>

            <p>
                Berbagai pilihan kopi, minuman, dan makanan
                untuk menemani harimu.
            </p>

        </div>

        <div class="search-container">
            <i class="fa-solid fa-magnifying-glass"></i>

            <input type="text" id="searchMenu" placeholder="Cari nama menu favoritmu..." autocomplete="off">
        </div>

        <div class="category-list">

            <button type="button" class="category-btn active" data-category="all">
                Semua Menu
            </button>

            <?php foreach ($categories as $category): ?>

            <button type="button" class="category-btn" data-category="<?= krMenuEscape($category); ?>">
                <?= krMenuEscape($category); ?>
            </button>

            <?php endforeach; ?>

        </div>

        <div class="menu-grid" id="menuGrid">

            <?php if ($menuError !== ''): ?>

            <div class="empty-data">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <h3>Menu Tidak Dapat Dimuat</h3>
                <p><?= krMenuEscape($menuError); ?></p>
            </div>

            <?php elseif (!empty($menus)): ?>

            <?php foreach ($menus as $menu): ?>

            <?php
                $deskripsiMenu = trim((string) ($menu['deskripsi'] ?? ''));

                if ($deskripsiMenu === '') {
                    $deskripsiMenu = 'Nikmati sajian pilihan KALA RASA Coffee & Bistro.';
                }

                $gambarMenu = krMenuImage($menu);
            ?>

            <article class="menu-card" data-name="<?= krMenuEscape($menu['nama_menu']); ?>"
                data-category="<?= krMenuEscape($menu['kategori'] ?? ''); ?>">

                <div class="menu-image">

                    <img src="<?= krMenuEscape($gambarMenu); ?>" alt="<?= krMenuEscape($menu['nama_menu']); ?>"
                        loading="lazy"
                        onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=85';">

                </div>

                <div class="menu-info">

                    <span class="menu-category">
                        <?= krMenuEscape($menu['kategori'] ?? 'Menu'); ?>
                    </span>

                    <h3>
                        <?= krMenuEscape($menu['nama_menu']); ?>
                    </h3>

                    <p class="menu-description">
                        <?= krMenuEscape($deskripsiMenu); ?>
                    </p>

                    <div class="menu-bottom">

                        <span class="menu-price">
                            <?= krMenuRupiah($menu['harga']); ?>
                        </span>

                        <button type="button" class="detail-button" data-id="<?= (int) $menu['id']; ?>"
                            data-name="<?= krMenuEscape($menu['nama_menu']); ?>"
                            data-category="<?= krMenuEscape($menu['kategori'] ?? 'Menu'); ?>"
                            data-description="<?= krMenuEscape($deskripsiMenu); ?>"
                            data-price="<?= (float) $menu['harga']; ?>" data-stock="<?= (int) $menu['stok']; ?>"
                            data-image="<?= krMenuEscape($gambarMenu); ?>">

                            Lihat Detail
                            <i class="fa-solid fa-arrow-right"></i>

                        </button>

                    </div>

                </div>

            </article>

            <?php endforeach; ?>

            <div class="empty-data" id="noSearchResult" style="display:none;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <h3>Menu Tidak Ditemukan</h3>
                <p>Coba gunakan kata pencarian atau kategori lain.</p>
            </div>

            <?php else: ?>

            <div class="empty-data">
                <i class="fa-solid fa-mug-hot"></i>
                <h3>Menu Belum Tersedia</h3>
                <p>Silakan kembali lagi nanti.</p>
            </div>

            <?php endif; ?>

        </div>

    </main>

    <!-- POPUP DETAIL MENU -->

    <div class="modal-overlay" id="detailModal" aria-hidden="true">

        <section class="detail-modal" role="dialog" aria-modal="true" aria-labelledby="modalName">

            <button type="button" class="modal-close" id="closeModal" aria-label="Tutup detail menu">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="modal-image">
                <img src="" alt="" id="modalImage">
            </div>

            <div class="modal-content">

                <div class="modal-eyebrow">
                    PILIHAN SPESIAL KAMI
                </div>

                <h2 id="modalName"></h2>

                <span class="modal-category" id="modalCategory"></span>

                <p class="modal-description" id="modalDescription"></p>

                <div class="modal-stock" id="modalStock"></div>

                <span class="modal-price-label">
                    Harga Menu
                </span>

                <div class="modal-price" id="modalPrice"></div>

                <label class="quantity-label" for="modalQuantity">
                    Jumlah Pesanan
                </label>

                <div class="quantity-control">

                    <button type="button" id="minusQuantity" aria-label="Kurangi jumlah">
                        <i class="fa-solid fa-minus"></i>
                    </button>

                    <input type="number" id="modalQuantity" value="1" min="1" max="1">

                    <button type="button" id="plusQuantity" aria-label="Tambah jumlah">
                        <i class="fa-solid fa-plus"></i>
                    </button>

                </div>

                <button type="button" class="add-modal-button" id="addModalCart">
                    <i class="fa-solid fa-cart-plus"></i>
                    Tambah ke Keranjang
                </button>

            </div>

        </section>

    </div>

    <!-- TOAST -->

    <div class="toast" id="cartToast" role="status" aria-live="polite"></div>

    <!-- FOOTER -->

    <footer>

        <p>
            &copy; <?= date('Y'); ?>
            <span>KALA RASA Coffee & Bistro</span>.
            All Rights Reserved.
        </p>

    </footer>

    <script>
    'use strict';

    // =====================================
    // NAVBAR
    // =====================================

    const navbar = document.getElementById('navbar');

    function updateNavbar() {
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    }

    window.addEventListener('scroll', updateNavbar, {
        passive: true
    });

    // =====================================
    // PENCARIAN DAN FILTER KATEGORI
    // =====================================

    const categoryButtons = document.querySelectorAll('.category-btn');
    const menuCards = document.querySelectorAll('.menu-card');
    const searchInput = document.getElementById('searchMenu');
    const noSearchResult = document.getElementById('noSearchResult');

    let selectedCategory = 'all';

    function filterMenus() {

        const keyword = searchInput.value.toLowerCase().trim();
        let visibleCount = 0;

        menuCards.forEach(card => {

            const name = (card.dataset.name || '').toLowerCase();
            const category = card.dataset.category || '';

            const matchName = name.includes(keyword);

            const matchCategory =
                selectedCategory === 'all' ||
                category === selectedCategory;

            const visible = matchName && matchCategory;

            card.style.display = visible ? '' : 'none';

            if (visible) {
                visibleCount++;
            }
        });

        if (noSearchResult) {
            noSearchResult.style.display =
                visibleCount === 0 ? 'block' : 'none';
        }
    }

    categoryButtons.forEach(button => {

        button.addEventListener('click', function() {

            categoryButtons.forEach(item => {
                item.classList.remove('active');
            });

            this.classList.add('active');

            selectedCategory = this.dataset.category;

            filterMenus();
        });
    });

    searchInput.addEventListener('input', filterMenus);

    // =====================================
    // POPUP DETAIL MENU
    // =====================================

    const detailModal = document.getElementById('detailModal');
    const closeModalButton = document.getElementById('closeModal');

    const modalImage = document.getElementById('modalImage');
    const modalName = document.getElementById('modalName');
    const modalCategory = document.getElementById('modalCategory');
    const modalDescription = document.getElementById('modalDescription');
    const modalStock = document.getElementById('modalStock');
    const modalPrice = document.getElementById('modalPrice');
    const modalQuantity = document.getElementById('modalQuantity');
    const addModalCart = document.getElementById('addModalCart');

    let selectedMenuId = 0;
    let selectedMenuStock = 0;

    function openDetail(button) {

        selectedMenuId = Number(button.dataset.id);
        selectedMenuStock = Number(button.dataset.stock);

        modalName.textContent = button.dataset.name;
        modalCategory.textContent = button.dataset.category;
        modalDescription.textContent = button.dataset.description;

        modalImage.src = button.dataset.image;
        modalImage.alt = button.dataset.name;

        modalPrice.textContent = 'Rp ' +
            Number(button.dataset.price).toLocaleString('id-ID');

        modalStock.textContent =
            'Stok tersedia: ' + selectedMenuStock + ' porsi';

        modalQuantity.value = 1;
        modalQuantity.max = selectedMenuStock;

        addModalCart.disabled = selectedMenuStock < 1;

        if (selectedMenuStock < 1) {
            addModalCart.textContent = 'Stok Habis';
        } else {
            addModalCart.innerHTML =
                '<i class="fa-solid fa-cart-plus"></i> Tambah ke Keranjang';
        }

        detailModal.classList.add('show');
        detailModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    }

    function closeDetail() {

        detailModal.classList.remove('show');
        detailModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
    }

    document.querySelectorAll('.detail-button').forEach(button => {

        button.addEventListener('click', function() {
            openDetail(this);
        });

    });

    closeModalButton.addEventListener('click', closeDetail);

    detailModal.addEventListener('click', function(event) {
        if (event.target === detailModal) {
            closeDetail();
        }
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && detailModal.classList.contains('show')) {
            closeDetail();
        }
    });

    // =====================================
    // JUMLAH PESANAN
    // =====================================

    document.getElementById('minusQuantity').addEventListener('click', function() {

        let value = Number(modalQuantity.value) || 1;

        if (value > 1) {
            modalQuantity.value = value - 1;
        }

    });

    document.getElementById('plusQuantity').addEventListener('click', function() {

        let value = Number(modalQuantity.value) || 1;

        if (value < selectedMenuStock) {
            modalQuantity.value = value + 1;
        }

    });

    modalQuantity.addEventListener('change', function() {

        let value = Number(this.value) || 1;

        value = Math.max(1, Math.min(value, selectedMenuStock));

        this.value = value;
    });

    // =====================================
    // NOTIFIKASI
    // =====================================

    const toast = document.getElementById('cartToast');
    const cartCount = document.getElementById('cartCount');

    let toastTimer;

    function showToast(message, isError = false) {

        toast.textContent = message;

        toast.classList.toggle('error', isError);
        toast.classList.add('show');

        clearTimeout(toastTimer);

        toastTimer = setTimeout(() => {
            toast.classList.remove('show');
        }, 2500);
    }

    // =====================================
    // TAMBAH KE KERANJANG
    // MENGGUNAKAN FILE tambah-keranjang.php
    // =====================================

    const csrfToken =
        document.querySelector('meta[name="csrf-token"]').content;

    addModalCart.addEventListener('click', async function() {

        const jumlah = Number(modalQuantity.value);

        if (
            !selectedMenuId ||
            !Number.isInteger(jumlah) ||
            jumlah < 1 ||
            jumlah > selectedMenuStock
        ) {
            showToast('Jumlah pesanan tidak valid.', true);
            return;
        }

        const originalHTML = this.innerHTML;

        this.disabled = true;

        this.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';

        const requestBody =
            'menu_id=' + encodeURIComponent(String(selectedMenuId)) +
            '&jumlah=' + encodeURIComponent(String(jumlah)) +
            '&csrf_token=' + encodeURIComponent(csrfToken);

        try {

            const response = await fetch('tambah-keranjang.php', {
                method: 'POST',
                body: requestBody,
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'Gagal menambahkan menu.'
                );
            }

            cartCount.textContent = result.cart_count;

            showToast(result.message);

            this.innerHTML =
                '<i class="fa-solid fa-check"></i> Berhasil';

            // Setelah berhasil, langsung menuju halaman keranjang.
            setTimeout(() => {
                window.location.href = 'keranjang.php';
            }, 700);

        } catch (error) {

            showToast(
                error.message || 'Terjadi kesalahan.',
                true
            );

            this.disabled = false;
            this.innerHTML = originalHTML;

        }

    });
    </script>

</body>

</html>