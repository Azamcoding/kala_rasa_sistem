<?php
declare(strict_types=1);

// =====================================================
// KALA RASA COFFEE & BISTRO
// FILE: pelanggan/menu.php
// =====================================================

// SESSION
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// FILE UTAMA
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
    die('Koneksi database gagal. Periksa config/database.php.');
}

// =====================================================
// FUNGSI BANTUAN
// =====================================================

if (!function_exists('krMenuEscape')) {
    function krMenuEscape($value): string
    {
        return htmlspecialchars(
            (string)$value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

if (!function_exists('krMenuRupiah')) {
    function krMenuRupiah($angka): string
    {
        return 'Rp ' . number_format(
            (float)$angka,
            0,
            ',',
            '.'
        );
    }
}

// =====================================================
// GAMBAR MENU OTOMATIS
// =====================================================

if (!function_exists('krMenuImage')) {
    function krMenuImage(array $menu): string
    {
        if (!empty($menu['gambar'])) {
            return '../assets/images/' . rawurlencode(
                basename((string)$menu['gambar'])
            );
        }

        $nama = strtolower((string)($menu['nama_menu'] ?? ''));
        $kategori = strtolower((string)($menu['kategori'] ?? ''));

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

        if (
            strpos($kategori, 'food') !== false ||
            strpos($kategori, 'makanan') !== false
        ) {
            return 'https://images.unsplash.com/photo-1547592180-85f173990554?auto=format&fit=crop&w=900&q=85';
        }

        if (
            strpos($kategori, 'drink') !== false ||
            strpos($kategori, 'minuman') !== false ||
            strpos($kategori, 'coffee') !== false
        ) {
            return 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=85';
        }

        return 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=85';
    }
}

// =====================================================
// AMBIL DATA MENU
// =====================================================

$menus = [];
$categories = [];
$menuError = '';

try {
    $sql = "
        SELECT
            id,
            nama_menu,
            kategori,
            harga,
            gambar
        FROM menus
        WHERE aktif = 1
        AND stok > 0
        ORDER BY nama_menu ASC
    ";

    $result = $conn->query($sql);

    if (!$result) {
        throw new RuntimeException($conn->error);
    }

    while ($row = $result->fetch_assoc()) {
        $menus[] = $row;
    }

    $result->free();

} catch (Throwable $e) {
    $menuError = 'Data menu gagal dimuat. Periksa tabel menus dan kolom databasenya.';
}

// =====================================================
// AMBIL KATEGORI
// =====================================================

foreach ($menus as $menu) {

    $kategori = trim((string)($menu['kategori'] ?? ''));

    if (
        $kategori !== '' &&
        !in_array($kategori, $categories, true)
    ) {
        $categories[] = $kategori;
    }

}

sort($categories);

// =====================================================
// INFORMASI PENGGUNA
// =====================================================

$isLoggedIn = function_exists('isLoggedIn')
    ? isLoggedIn()
    : false;

$user = function_exists('currentUser')
    ? currentUser()
    : [];

$namaPengguna = $user['nama']
    ?? ($_SESSION['nama'] ?? 'Pengguna');

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Daftar menu KALA RASA Coffee & Bistro">

    <title>Menu | KALA RASA Coffee & Bistro</title>

    <!-- GOOGLE FONT -->

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet">

    <!-- FONT AWESOME -->

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
    :root {
        --coffee-dark: #38251e;
        --coffee: #52382c;
        --coffee-light: #79563f;
        --cream: #f7f1e8;
        --cream-light: #fffdf8;
        --cream-dark: #eee3d4;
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

    a {
        text-decoration: none;
    }

    /* =====================================
       NAVBAR TRANSPARAN
    ===================================== */

    .navbar {
        width: 100%;
        min-height: 80px;
        padding: 0 7%;

        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;

        position: fixed;
        top: 0;
        left: 0;
        z-index: 1000;

        background: rgba(56, 37, 30, .30);

        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);

        border-bottom: 1px solid rgba(255, 255, 255, .12);

        transition: box-shadow .35s ease;
    }

    .navbar.scrolled {
        background: rgba(56, 37, 30, .30);

        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);

        box-shadow: 0 5px 25px rgba(0, 0, 0, .08);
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
        transition: .3s;
    }

    .back-home:hover {
        color: var(--gold);
    }

    .cart-button {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 11px 19px;

        background: linear-gradient(135deg,
                #edc99e,
                #c99b6b);

        color: var(--coffee-dark);
        border-radius: 25px;
        font-size: 12px;
        font-weight: 700;
        border: none;
        cursor: pointer;
        transition: .3s;
    }

    .cart-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(198, 154, 107, .3);
    }

    .cart-count {
        min-width: 20px;
        height: 20px;
        padding: 0 5px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        background: var(--coffee-dark);
        color: white;
        border-radius: 50%;
        font-size: 10px;
    }

    /* =====================================
       HERO
    ===================================== */

    .menu-hero {
        min-height: 390px;
        padding: 125px 20px 65px;

        display: flex;
        align-items: center;
        justify-content: center;

        text-align: center;
        color: white;

        background:
            linear-gradient(rgba(40, 25, 18, .55),
                rgba(40, 25, 18, .75)),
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

    /* =====================================
       MENU SECTION
    ===================================== */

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
        color: var(--coffee-dark);
        font-size: 35px;
        margin-top: 10px;
    }

    .section-heading p {
        color: var(--muted);
        font-size: 13px;
        margin-top: 10px;
    }

    /* =====================================
       SEARCH
    ===================================== */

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
        background: var(--cream-light);
        color: var(--text);
        font-family: inherit;
        font-size: 13px;
    }

    .search-container input:focus {
        border-color: var(--caramel);
        box-shadow: 0 0 0 3px rgba(198, 154, 107, .12);
    }

    /* =====================================
       KATEGORI
    ===================================== */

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
        background: var(--cream-light);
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
        background: var(--coffee-dark);
        border-color: var(--coffee-dark);
        color: white;
    }

    /* =====================================
       GRID MENU
    ===================================== */

    .menu-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 27px;
    }

    .menu-card {
        background: var(--cream-light);
        border: 1px solid #eee2d2;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 7px 25px rgba(62, 40, 28, .06);
        transition: .3s;
    }

    .menu-card:hover {
        transform: translateY(-7px);
        box-shadow: 0 15px 30px rgba(62, 40, 28, .13);
    }

    .menu-image {
        width: 100%;
        height: 230px;
        background: #e9dccb;
        overflow: hidden;
    }

    .menu-image img {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: cover;
        object-position: center;
        transition: transform .5s ease;
    }

    .menu-card:hover .menu-image img {
        transform: scale(1.08);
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
        color: var(--coffee-dark);
        font-size: 20px;
        margin-bottom: 12px;
        overflow-wrap: anywhere;
    }

    .menu-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 18px;
    }

    .menu-price {
        color: #a46d3d;
        font-size: 16px;
        font-weight: 700;
    }

    .add-cart {
        width: 39px;
        height: 39px;
        border: none;
        border-radius: 50%;
        background: var(--coffee-dark);
        color: white;
        font-size: 14px;
        cursor: pointer;
        transition: .3s;
    }

    .add-cart:hover {
        background: var(--caramel);
        color: var(--coffee-dark);
        transform: rotate(90deg);
    }

    /* =====================================
       EMPTY DATA
    ===================================== */

    .empty-data {
        grid-column: 1 / -1;
        text-align: center;
        padding: 50px 20px;
        background: var(--cream-light);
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
        color: var(--coffee-dark);
        margin-bottom: 10px;
    }

    /* =====================================
       FOOTER
    ===================================== */

    footer {
        padding: 28px 20px;
        background: var(--coffee-dark);
        color: #e7d8c8;
        text-align: center;
        font-size: 12px;
        line-height: 1.8;
    }

    footer span {
        color: var(--gold);
    }

    /* =====================================
       RESPONSIVE
    ===================================== */

    @media (max-width: 900px) {
        .menu-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 600px) {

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

        .menu-image {
            height: 230px;
        }

        .category-list {
            gap: 7px;
        }

        .category-btn {
            padding: 9px 15px;
            font-size: 11px;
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

            <button type="button" class="cart-button" id="cartButton">

                <i class="fa-solid fa-bag-shopping"></i>
                Keranjang

                <span class="cart-count" id="cartCount">0</span>

            </button>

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

        <!-- PENCARIAN -->

        <div class="search-container">

            <i class="fa-solid fa-magnifying-glass"></i>

            <input type="text" id="searchMenu" placeholder="Cari nama menu favoritmu..." autocomplete="off">

        </div>

        <!-- FILTER KATEGORI -->

        <div class="category-list">

            <button type="button" class="category-btn active" data-category="all">

                Semua Menu

            </button>

            <?php foreach ($categories as $category): ?>

            <button type="button" class="category-btn" data-category="<?= krMenuEscape($category) ?>">

                <?= krMenuEscape($category) ?>

            </button>

            <?php endforeach; ?>

        </div>

        <!-- GRID MENU -->

        <div class="menu-grid" id="menuGrid">

            <?php if ($menuError !== ''): ?>

            <div class="empty-data">

                <i class="fa-solid fa-triangle-exclamation"></i>

                <h3>Menu Tidak Dapat Dimuat</h3>

                <p>
                    <?= krMenuEscape($menuError) ?>
                </p>

            </div>

            <?php elseif (!empty($menus)): ?>

            <?php foreach ($menus as $menu): ?>

            <article class="menu-card" data-name="<?= krMenuEscape($menu['nama_menu']) ?>"
                data-category="<?= krMenuEscape($menu['kategori'] ?? '') ?>">

                <div class="menu-image">

                    <img src="<?= krMenuEscape(krMenuImage($menu)) ?>" alt="<?= krMenuEscape($menu['nama_menu']) ?>"
                        loading="lazy"
                        onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=85';">

                </div>

                <div class="menu-info">

                    <span class="menu-category">
                        <?= krMenuEscape($menu['kategori'] ?? 'Menu') ?>
                    </span>

                    <h3>
                        <?= krMenuEscape($menu['nama_menu']) ?>
                    </h3>

                    <div class="menu-bottom">

                        <span class="menu-price">
                            <?= krMenuRupiah($menu['harga']) ?>
                        </span>

                        <button type="button" class="add-cart" title="Tambah ke keranjang"
                            data-id="<?= (int)$menu['id'] ?>" data-name="<?= krMenuEscape($menu['nama_menu']) ?>"
                            data-price="<?= (float)$menu['harga'] ?>">

                            <i class="fa-solid fa-plus"></i>

                        </button>

                    </div>

                </div>

            </article>

            <?php endforeach; ?>

            <div class="empty-data" id="noSearchResult" style="display:none;">

                <i class="fa-solid fa-magnifying-glass"></i>

                <h3>Menu Tidak Ditemukan</h3>

                <p>
                    Coba gunakan kata pencarian atau kategori lain.
                </p>

            </div>

            <?php else: ?>

            <div class="empty-data">

                <i class="fa-solid fa-mug-hot"></i>

                <h3>Menu Belum Tersedia</h3>

                <p>
                    Silakan kembali lagi nanti.
                </p>

            </div>

            <?php endif; ?>

        </div>

    </main>

    <!-- FOOTER -->

    <footer>

        <p>
            &copy; <?= date('Y') ?>
            <span>KALA RASA Coffee & Bistro</span>.
            All Rights Reserved.
        </p>

    </footer>

    <!-- JAVASCRIPT -->

    <script>
    // =====================================
    // NAVBAR TETAP TRANSPARAN SAAT SCROLL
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

    updateNavbar();


    // =====================================
    // FILTER DAN PENCARIAN MENU
    // =====================================

    const categoryButtons =
        document.querySelectorAll('.category-btn');

    const menuCards =
        document.querySelectorAll('.menu-card');

    const searchInput =
        document.getElementById('searchMenu');

    const noSearchResult =
        document.getElementById('noSearchResult');

    let selectedCategory = 'all';

    function filterMenus() {

        const keyword =
            searchInput.value.toLowerCase().trim();

        let visibleCount = 0;

        menuCards.forEach(card => {

            const name =
                (card.dataset.name || '').toLowerCase();

            const category =
                card.dataset.category || '';

            const matchName =
                name.includes(keyword);

            const matchCategory =
                selectedCategory === 'all' ||
                category === selectedCategory;

            const visible =
                matchName && matchCategory;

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
    // KERANJANG SEMENTARA
    // =====================================

    let cart = {};

    const cartCount =
        document.getElementById('cartCount');

    function updateCartCount() {

        let total = 0;

        Object.values(cart).forEach(item => {
            total += item.quantity;
        });

        cartCount.textContent = total;
    }

    document.querySelectorAll('.add-cart').forEach(button => {

        button.addEventListener('click', function() {

            const id = this.dataset.id;
            const name = this.dataset.name;
            const price = Number(this.dataset.price);

            if (!cart[id]) {
                cart[id] = {
                    id: id,
                    name: name,
                    price: price,
                    quantity: 0
                };
            }

            cart[id].quantity++;

            updateCartCount();

            this.innerHTML =
                '<i class="fa-solid fa-check"></i>';

            setTimeout(() => {
                this.innerHTML =
                    '<i class="fa-solid fa-plus"></i>';
            }, 700);

        });

    });


    // =====================================
    // TOMBOL KERANJANG
    // =====================================

    document
        .getElementById('cartButton')
        .addEventListener('click', function() {

            const items = Object.values(cart);

            if (items.length === 0) {
                alert(
                    'Keranjang masih kosong. Silakan pilih menu terlebih dahulu.'
                );
                return;
            }

            let message = 'KERANJANG KALA RASA\n\n';
            let total = 0;

            items.forEach(item => {

                const subtotal =
                    item.price * item.quantity;

                message += item.name + '\n';

                message +=
                    item.quantity +
                    ' x Rp ' +
                    item.price.toLocaleString('id-ID') +
                    '\n\n';

                total += subtotal;

            });

            message +=
                'Total: Rp ' +
                total.toLocaleString('id-ID');

            message +=
                '\n\nKeranjang ini masih bersifat sementara.';

            alert(message);

        });
    </script>

</body>

</html>