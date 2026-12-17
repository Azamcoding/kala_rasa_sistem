<?php
declare(strict_types=1);

// =====================================================
// KALA RASA COFFEE & BISTRO
// FILE: index.php
// =====================================================

// 1. SESSION DAN FILE UTAMA
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Pastikan koneksi tersedia jika database.php memakai getDatabase()
if (!isset($conn) && function_exists('getDatabase')) {
    $conn = getDatabase();
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    die('Koneksi database gagal. Periksa config/database.php.');
}

// 2. STATUS LOGIN
$isLoggedIn = isLoggedIn();
$user = currentUser();
$namaPengguna = $user['nama'] ?? ($_SESSION['nama'] ?? 'Pengguna');

// 3. FUNGSI OUTPUT
if (!function_exists('krEscape')) {
    function krEscape($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

// 4. FORMAT RUPIAH
if (!function_exists('krRupiah')) {
    function krRupiah($angka): string
    {
        return 'Rp ' . number_format((float)$angka, 0, ',', '.');
    }
}

// 5. GAMBAR MENU OTOMATIS
if (!function_exists('krMenuImage')) {
    function krMenuImage(array $menu): string
    {
        $gambar = trim((string)($menu['gambar'] ?? ''));

        if ($gambar !== '') {
            return 'assets/images/' . rawurlencode(basename($gambar));
        }

        $nama = strtolower((string)($menu['nama_menu'] ?? ''));

        $gambarMenu = [
            'matcha' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=900&q=85',
            'croissant' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=900&q=85',
            'chicken' => 'https://images.unsplash.com/photo-1532550907401-a500c9a57435?auto=format&fit=crop&w=900&q=85',
            'rice' => 'https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=900&q=85',
            'chocolate' => 'https://images.unsplash.com/photo-1542990253-0bccd828d307?auto=format&fit=crop&w=900&q=85',
            'caramel' => 'https://images.unsplash.com/photo-1570968915860-54d5c301fa9f?auto=format&fit=crop&w=900&q=85',
            'latte' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=900&q=85',
            'coffee' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=900&q=85',
            'kopi' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=900&q=85',
            'juice' => 'https://images.unsplash.com/photo-1600271886742-f049cd451bba?auto=format&fit=crop&w=900&q=85',
            'tea' => 'https://images.unsplash.com/photo-1544787219-7f47ccb76574?auto=format&fit=crop&w=900&q=85',
            'dessert' => 'https://images.unsplash.com/photo-1551024506-0bccd828d307?auto=format&fit=crop&w=900&q=85'
        ];

        foreach ($gambarMenu as $kata => $url) {
            if (strpos($nama, $kata) !== false) {
                return $url;
            }
        }

        return 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=85';
    }
}

// 6. DATA MENU
$menus = [];
$menuError = false;

try {
    $queryMenu = $conn->query("
        SELECT id, nama_menu, kategori, harga, gambar
        FROM menus
        WHERE aktif = 1
        AND stok > 0
        ORDER BY id DESC
        LIMIT 6
    ");

    if (!$queryMenu) {
        throw new RuntimeException($conn->error);
    }

    while ($row = $queryMenu->fetch_assoc()) {
        $menus[] = $row;
    }

    $queryMenu->free();

} catch (Throwable $e) {
    $menuError = true;
}

// 7. DATA CABANG
$branches = [];
$branchError = false;

try {
    $queryBranch = $conn->query("
        SELECT id, nama_cabang, alamat
        FROM branches
        WHERE status = 1
        ORDER BY id ASC
        LIMIT 2
    ");

    if (!$queryBranch) {
        throw new RuntimeException($conn->error);
    }

    while ($row = $queryBranch->fetch_assoc()) {
        $branches[] = $row;
    }

    $queryBranch->free();

} catch (Throwable $e) {
    $branchError = true;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="KALA RASA Coffee & Bistro">
    <meta name="theme-color" content="#38251e">

    <title>KALA RASA | Coffee & Bistro</title>

    <!-- GOOGLE FONT -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet">

    <!-- FONT AWESOME -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- CSS EKSTERNAL -->
    <link rel="stylesheet" href="assets/css/style.css">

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
        --sidebar-width: 250px;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    html {
        scroll-behavior: smooth;
        scroll-padding-top: 90px;
    }

    body {
        font-family: 'DM Sans', sans-serif;
        background: var(--cream);
        color: var(--text);
        padding-left: var(--sidebar-width);
        overflow-x: hidden;
    }

    a {
        text-decoration: none;
    }

    /* SIDEBAR */

    header {
        position: fixed;
        top: 0;
        left: 0;
        width: var(--sidebar-width);
        height: 100vh;
        display: flex;
        flex-direction: column;
        padding: 35px 20px 25px;
        background: linear-gradient(180deg, rgba(56, 37, 30, .98), rgba(43, 29, 24, .99));
        color: white;
        z-index: 1000;
        box-shadow: 5px 0 25px rgba(40, 25, 18, .12);
    }

    .logo {
        text-align: center;
        padding-bottom: 35px;
        border-bottom: 1px solid rgba(255, 255, 255, .12);
        margin-bottom: 35px;
    }

    .logo-icon {
        font-size: 38px;
        color: var(--gold);
        margin-bottom: 12px;
    }

    .logo h2 {
        font-family: 'Playfair Display', serif;
        font-size: 25px;
        letter-spacing: 2px;
        color: #f3d3ad;
    }

    .logo span {
        display: block;
        margin-top: 5px;
        font-size: 10px;
        letter-spacing: 3px;
        color: #d4c0ad;
    }

    header nav {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    header nav a {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 14px 16px;
        color: #e6dcd2;
        font-size: 14px;
        font-weight: 500;
        border-radius: 10px;
        transition: all .3s ease;
    }

    header nav a i {
        width: 20px;
        text-align: center;
        font-size: 16px;
    }

    header nav a:hover {
        background: rgba(255, 255, 255, .09);
        color: var(--gold);
        transform: translateX(4px);
    }

    header nav a.active {
        background: linear-gradient(135deg, #e4bd91, #c99b6b);
        color: var(--coffee-dark);
        font-weight: 700;
        box-shadow: 0 5px 15px rgba(0, 0, 0, .12);
    }

    /* SIDEBAR BOTTOM */

    .sidebar-bottom {
        margin-top: auto;
        padding-top: 25px;
        border-top: 1px solid rgba(255, 255, 255, .12);
    }

    .sidebar-bottom p {
        color: #cdbbad;
        font-size: 11px;
        text-align: center;
        margin-bottom: 15px;
        line-height: 1.7;
    }

    .sidebar-bottom .user-name {
        display: block;
        color: var(--gold);
        font-size: 13px;
        font-weight: 700;
        margin-top: 4px;
        overflow-wrap: anywhere;
    }

    .login-btn {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 10px;
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, #edc99e, #c99b6b);
        color: var(--coffee-dark);
        border-radius: 30px;
        font-size: 14px;
        font-weight: 700;
        transition: .3s;
    }

    .login-btn:hover {
        background: #fff0db;
        color: var(--coffee-dark);
        transform: translateY(-3px);
    }

    .logout-btn {
        background: linear-gradient(135deg, #b97860, #92513f);
        color: #fff;
    }

    .logout-btn:hover {
        background: linear-gradient(135deg, #a65f49, #783d30);
        color: #fff;
    }

    /* TOP NAVBAR TRANSPARAN */

    .top-navbar {
        position: fixed;
        top: 0;
        left: var(--sidebar-width);
        right: 0;
        height: 75px;
        padding: 0 5%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        z-index: 900;

        background: rgba(56, 37, 30, .22);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);

        border-bottom: 1px solid rgba(255, 255, 255, .15);
        transition: background .3s ease, box-shadow .3s ease;
    }

    .top-navbar.scrolled {
        background: rgba(56, 37, 30, .22);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        box-shadow: 0 4px 20px rgba(0, 0, 0, .08);
        border-bottom: 1px solid rgba(255, 255, 255, .15);
    }

    .top-info,
    .top-actions {
        display: flex;
        align-items: center;
        gap: 13px;
    }

    .top-label {
        color: #f0c99f;
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        letter-spacing: 2px;
        font-size: 17px;
        white-space: nowrap;
    }

    .top-divider {
        color: #dfb98e;
    }

    .top-tagline {
        color: white;
        font-size: 12px;
        letter-spacing: .5px;
        white-space: nowrap;
    }

    .top-message {
        color: white;
        font-size: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
    }

    .top-message i {
        color: #dfb98e;
    }

    .top-order {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        padding: 12px 21px;
        border-radius: 30px;
        background: linear-gradient(135deg, #edc99e, #c99b6b);
        color: #38251e;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        transition: .3s;
    }

    .top-order:hover {
        background: #fff0dc;
        color: #38251e;
        transform: translateY(-2px);
    }

    .top-navbar.scrolled .top-label,
    .top-navbar.scrolled .top-tagline,
    .top-navbar.scrolled .top-message {
        color: white;
    }

    /* HERO */

    .hero {
        position: relative;
        min-height: 570px;
        display: flex;
        align-items: center;
        padding: 100px 8% 80px;
        background:
            linear-gradient(90deg, rgba(40, 25, 18, .88), rgba(40, 25, 18, .55), rgba(40, 25, 18, .20)),
            url('https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=2000&q=85') center/cover no-repeat;
        color: white;
    }

    .hero-content {
        position: relative;
        z-index: 2;
        max-width: 650px;
    }

    .hero-label {
        display: inline-block;
        color: #eac49a;
        letter-spacing: 4px;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 22px;
    }

    .hero h1 {
        font-family: 'Playfair Display', serif;
        font-size: clamp(38px, 5vw, 65px);
        line-height: 1.18;
        margin-bottom: 22px;
    }

    .hero h1 span {
        color: #e8bd8e;
        font-style: italic;
    }

    .hero p {
        max-width: 510px;
        color: #f0e6dc;
        line-height: 1.9;
        font-size: 15px;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        margin-top: 28px;
        padding: 14px 27px;
        background: linear-gradient(135deg, #e9c39a, #c99867);
        color: var(--coffee-dark);
        border-radius: 30px;
        font-size: 14px;
        font-weight: 700;
        transition: all .3s ease;
    }

    .btn:hover {
        background: #fff0dc;
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, .15);
    }

    /* SECTION UMUM */

    section {
        padding: 85px 7%;
        scroll-margin-top: 90px;
    }

    .section-title {
        text-align: center;
        margin-bottom: 45px;
    }

    .section-title small {
        display: block;
        color: #a9784b;
        font-size: 11px;
        letter-spacing: 4px;
        font-weight: 700;
        margin-bottom: 12px;
    }

    .section-title h2 {
        font-family: 'Playfair Display', serif;
        font-size: 36px;
        color: var(--coffee-dark);
    }

    .section-title p {
        color: var(--muted);
        margin-top: 12px;
        font-size: 14px;
    }

    /* TENTANG */

    #about {
        background: var(--cream-light);
    }

    .about {
        max-width: 850px;
        margin: auto;
        text-align: center;
        line-height: 2;
        color: #78685c;
        font-size: 15px;
    }

    /* MENU */

    #menu {
        background: var(--cream);
    }

    .menu-container {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 25px;
    }

    .menu-card {
        min-width: 0;
        background: var(--cream-light);
        border-radius: 15px;
        overflow: hidden;
        border: 1px solid #eee2d2;
        box-shadow: 0 7px 25px rgba(62, 40, 28, .06);
        transition: all .3s ease;
    }

    .menu-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 30px rgba(62, 40, 28, .12);
    }

    .menu-image {
        height: 220px;
        background: #e9dccb;
        overflow: hidden;
        position: relative;
    }

    .menu-image img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        transition: transform .6s ease;
    }

    .menu-card:hover .menu-image img {
        transform: scale(1.09);
    }

    .menu-info {
        padding: 23px;
    }

    .menu-info h3 {
        font-family: 'Playfair Display', serif;
        font-size: 19px;
        color: var(--coffee-dark);
        margin-bottom: 10px;
        overflow-wrap: anywhere;
    }

    .menu-info p {
        color: var(--muted);
        font-size: 13px;
        margin-bottom: 14px;
    }

    .menu-info strong {
        color: #a46d3d;
        font-size: 15px;
    }

    .menu-footer {
        text-align: center;
        margin-top: 40px;
    }

    /* CABANG */

    #branches {
        background: var(--cream-light);
    }

    .branch-container {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 25px;
    }

    .branch-card {
        min-width: 0;
        background: #fffaf3;
        padding: 35px;
        border-radius: 15px;
        border: 1px solid #eadcc9;
        box-shadow: 0 7px 25px rgba(62, 40, 28, .06);
        transition: .3s;
    }

    .branch-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 25px rgba(62, 40, 28, .10);
    }

    .branch-icon {
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #efe0cc;
        color: #95653e;
        border-radius: 12px;
        font-size: 20px;
        margin-bottom: 20px;
    }

    .branch-card h3 {
        font-family: 'Playfair Display', serif;
        font-size: 21px;
        margin-bottom: 14px;
        color: var(--coffee-dark);
    }

    .branch-card p {
        color: var(--muted);
        line-height: 1.8;
        font-size: 14px;
        overflow-wrap: anywhere;
    }

    /* KONTAK */

    .contact {
        text-align: center;
        background: linear-gradient(135deg, #ead8c2, #f5eadd);
    }

    .contact p {
        margin-top: 15px;
        color: #78685c;
        line-height: 1.8;
    }

    /* DATA KOSONG */

    .empty-data {
        text-align: center;
        grid-column: 1 / -1;
        padding: 40px 25px;
        background: var(--cream-light);
        border: 1px dashed #d8c4aa;
        border-radius: 14px;
        color: var(--muted);
    }

    .empty-data h3 {
        color: var(--coffee-dark);
        margin-bottom: 10px;
        font-family: 'Playfair Display', serif;
    }

    /* FOOTER */

    footer {
        background: var(--coffee-dark);
        color: #e7d8c8;
        text-align: center;
        padding: 28px 20px;
        font-size: 13px;
        line-height: 1.8;
    }

    footer span {
        color: var(--gold);
    }

    /* LAPTOP KECIL */

    @media (max-width: 1100px) {
        :root {
            --sidebar-width: 220px;
        }

        header {
            padding-left: 15px;
            padding-right: 15px;
        }

        .menu-container {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        section {
            padding-left: 5%;
            padding-right: 5%;
        }

        .top-navbar {
            padding-left: 3%;
            padding-right: 3%;
        }

        .top-info,
        .top-actions {
            gap: 9px;
        }

        .top-tagline,
        .top-message {
            font-size: 10px;
        }
    }

    /* TABLET */

    @media (max-width: 768px) {
        :root {
            --sidebar-width: 185px;
        }

        header {
            padding: 28px 12px 20px;
        }

        .logo {
            margin-bottom: 28px;
            padding-bottom: 25px;
        }

        .logo h2 {
            font-size: 20px;
        }

        .logo-icon {
            font-size: 30px;
        }

        header nav {
            gap: 8px;
        }

        header nav a {
            padding: 12px 10px;
            font-size: 13px;
            gap: 10px;
        }

        .top-navbar {
            height: 65px;
            gap: 10px;
        }

        .top-label {
            font-size: 15px;
        }

        .top-message,
        .top-divider,
        .top-tagline {
            display: none;
        }

        .top-order {
            padding: 9px 12px;
            font-size: 10px;
        }

        .hero {
            min-height: 470px;
            padding: 90px 7% 60px;
        }

        section {
            padding: 60px 6%;
        }

        .section-title h2 {
            font-size: 30px;
        }

        .branch-container {
            grid-template-columns: 1fr;
        }
    }

    /* HP */

    @media (max-width: 600px) {
        :root {
            --sidebar-width: 0px;
        }

        body {
            padding-left: 0;
            padding-bottom: 88px;
        }

        header {
            position: fixed;
            top: auto;
            bottom: 0;
            left: 0;
            width: 100%;
            height: auto;
            min-height: 0;
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: space-around;
            padding: 9px 8px;
            background: linear-gradient(180deg, #38251e, #2b1d18);
            box-shadow: 0 -4px 20px rgba(40, 25, 18, .18);
        }

        .logo {
            display: none;
        }

        header nav {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: space-around;
            width: 100%;
            gap: 3px;
            overflow-x: auto;
            overflow-y: hidden;
            scrollbar-width: none;
        }

        header nav::-webkit-scrollbar {
            display: none;
        }

        header nav a {
            flex: 1 0 auto;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 5px;
            padding: 9px 8px;
            font-size: 10px;
            white-space: nowrap;
            border-radius: 9px;
        }

        header nav a i {
            width: auto;
            font-size: 17px;
        }

        header nav a:hover {
            transform: none;
        }

        .sidebar-bottom {
            position: static;
            margin: 0;
            padding: 0;
            border: none;
            flex: 0 0 auto;
        }

        .sidebar-bottom p {
            display: none;
        }

        .login-btn {
            width: auto;
            padding: 10px;
            font-size: 10px;
            border-radius: 10px;
            flex-direction: column;
            gap: 5px;
        }

        .top-navbar {
            left: 0;
            height: 62px;
            padding: 0 18px;
            background: rgba(56, 37, 30, .35);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        .top-navbar.scrolled {
            background: rgba(56, 37, 30, .35);
        }

        .top-label,
        .top-navbar.scrolled .top-label {
            color: white;
            font-size: 18px;
        }

        .top-navbar.scrolled .top-tagline,
        .top-navbar.scrolled .top-message {
            color: white;
        }

        .top-order {
            padding: 9px 15px;
            font-size: 11px;
        }

        .hero {
            min-height: 430px;
            padding: 100px 7% 45px;
            background-position: center;
        }

        .hero-content {
            max-width: 100%;
        }

        .hero-label {
            font-size: 9px;
            letter-spacing: 2px;
            margin-bottom: 15px;
        }

        .hero h1 {
            font-size: clamp(32px, 9vw, 44px);
        }

        .hero p {
            font-size: 13px;
            line-height: 1.8;
        }

        .btn {
            padding: 12px 20px;
            font-size: 12px;
        }

        section {
            padding: 55px 6%;
            scroll-margin-top: 75px;
        }

        .section-title {
            margin-bottom: 30px;
        }

        .section-title h2 {
            font-size: 27px;
        }

        .section-title p {
            font-size: 12px;
            line-height: 1.7;
        }

        .section-title small {
            font-size: 9px;
            letter-spacing: 3px;
        }

        .about {
            font-size: 13px;
            line-height: 1.9;
        }

        .menu-container {
            grid-template-columns: 1fr;
            gap: 18px;
        }

        .menu-image {
            height: 230px;
        }

        .menu-info {
            padding: 20px;
        }

        .branch-container {
            grid-template-columns: 1fr;
            gap: 18px;
        }

        .branch-card {
            padding: 25px;
        }

        .contact p {
            font-size: 13px;
        }

        footer {
            padding: 22px 15px;
            font-size: 11px;
        }
    }

    /* HP SANGAT KECIL */

    @media (max-width: 360px) {
        body {
            padding-bottom: 82px;
        }

        header {
            padding: 7px 4px;
        }

        header nav a {
            padding: 8px 5px;
            font-size: 9px;
        }

        header nav a i {
            font-size: 15px;
        }

        .login-btn {
            padding: 8px 6px;
            font-size: 9px;
        }

        .hero {
            min-height: 390px;
        }

        .hero h1 {
            font-size: 30px;
        }

        section {
            padding-left: 5%;
            padding-right: 5%;
        }

        .section-title h2 {
            font-size: 24px;
        }

        .top-label {
            font-size: 16px;
        }

        .top-order {
            padding: 8px 10px;
            font-size: 9px;
        }
    }

    /* HP LANDSCAPE */

    @media (max-width: 900px) and (max-height: 500px) and (orientation: landscape) {
        header {
            position: fixed;
            top: 0;
            bottom: auto;
            left: 0;
            width: 185px;
            height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: stretch;
            padding: 20px 12px;
            overflow-y: auto;
        }

        body {
            padding-left: 185px;
            padding-bottom: 0;
        }

        .logo {
            display: block;
            margin-bottom: 20px;
        }

        header nav {
            flex-direction: column;
            overflow: visible;
        }

        header nav a {
            flex-direction: row;
            justify-content: flex-start;
        }

        .sidebar-bottom {
            margin-top: auto;
        }

        .sidebar-bottom p {
            display: block;
        }

        .login-btn {
            width: 100%;
            flex-direction: row;
        }

        .top-navbar {
            left: 185px;
        }

        .hero {
            min-height: 380px;
        }
    }

    /* AKSESIBILITAS */

    @media (prefers-reduced-motion: reduce) {

        *,
        *::before,
        *::after {
            scroll-behavior: auto !important;
            transition-duration: .01ms !important;
            animation-duration: .01ms !important;
        }
    }
    </style>
</head>

<body>

    <!-- HEADER / SIDEBAR -->
    <?php require __DIR__ . '/includes/header.php'; ?>

    <!-- TOP BAR -->
    <div class="top-navbar" id="topNavbar">

        <div class="top-info">
            <span class="top-label">KALA RASA</span>
            <span class="top-divider">/</span>
            <span class="top-tagline">Good Coffee, Good Mood.</span>
        </div>

        <div class="top-actions">
            <span class="top-message">
                <i class="fa-solid fa-mug-hot"></i>
                Freshly brewed for you
            </span>

            <a href="pelanggan/menu.php" class="top-order">
                <i class="fa-solid fa-bag-shopping"></i>
                Pesan Sekarang
            </a>
        </div>

    </div>

    <!-- HERO -->
    <section class="hero" id="home">

        <div class="hero-content">

            <span class="hero-label">
                WELCOME TO KALA RASA
            </span>

            <h1>
                Nikmati Rasa,
                <br>
                Ciptakan <span>Cerita.</span>
            </h1>

            <p>
                Tempat terbaik untuk menikmati kopi pilihan,
                makanan lezat, dan suasana nyaman bersama
                keluarga maupun teman.
            </p>

            <a href="pelanggan/menu.php" class="btn">
                Pesan Sekarang
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

    </section>

    <!-- TENTANG KAMI -->
    <section id="about">

        <div class="section-title">
            <small>ABOUT US</small>
            <h2>Tentang KALA RASA</h2>
            <p>Cerita dan pengalaman di setiap cangkir.</p>
        </div>

        <div class="about">
            <p>
                KALA RASA Coffee & Bistro merupakan kedai kopi
                modern yang menghadirkan berbagai pilihan kopi,
                minuman, dan makanan berkualitas.

                Kami memberikan pengalaman bersantap yang nyaman
                dengan pelayanan terbaik untuk setiap pelanggan.
                Setiap sajian dibuat untuk memberikan pengalaman
                rasa yang istimewa.
            </p>
        </div>

    </section>

    <!-- MENU -->
    <section id="menu">

        <div class="section-title">
            <small>OUR MENU</small>
            <h2>Menu Pilihan Kami</h2>
            <p>Pilihan rasa terbaik untuk menemani harimu.</p>
        </div>

        <div class="menu-container">

            <?php if ($menuError): ?>

            <div class="empty-data">
                <h3>Data menu belum dapat dimuat</h3>
                <p>Periksa tabel menus pada database.</p>
            </div>

            <?php elseif (!empty($menus)): ?>

            <?php foreach ($menus as $menu): ?>

            <div class="menu-card">

                <div class="menu-image">

                    <img src="<?= krEscape(krMenuImage($menu)) ?>" alt="<?= krEscape($menu['nama_menu']) ?>"
                        loading="lazy"
                        onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=85';">

                </div>

                <div class="menu-info">

                    <h3>
                        <?= krEscape($menu['nama_menu']) ?>
                    </h3>

                    <p>
                        <?= krEscape($menu['kategori'] ?? 'Menu') ?>
                    </p>

                    <strong>
                        <?= krRupiah($menu['harga']) ?>
                    </strong>

                </div>

            </div>

            <?php endforeach; ?>

            <?php else: ?>

            <div class="empty-data">
                <h3>Menu Belum Tersedia</h3>
                <p>
                    Silakan tambahkan menu melalui
                    sistem administrator.
                </p>
            </div>

            <?php endif; ?>

        </div>

        <div class="menu-footer">

            <a href="pelanggan/menu.php" class="btn">
                Lihat Semua Menu
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

    </section>

    <!-- CABANG -->
    <section id="branches">

        <div class="section-title">
            <small>OUR BRANCHES</small>
            <h2>Lokasi Kedai Kami</h2>
            <p>Temukan KALA RASA di lokasi terdekat.</p>
        </div>

        <div class="branch-container">

            <?php if ($branchError): ?>

            <div class="empty-data">
                Data cabang belum dapat dimuat.
            </div>

            <?php elseif (!empty($branches)): ?>

            <?php foreach ($branches as $branch): ?>

            <div class="branch-card">

                <div class="branch-icon">
                    <i class="fa-solid fa-location-dot"></i>
                </div>

                <h3>
                    <?= krEscape($branch['nama_cabang']) ?>
                </h3>

                <p>
                    <?= krEscape(
                                $branch['alamat'] ?: 'Alamat belum tersedia.'
                            ) ?>
                </p>

            </div>

            <?php endforeach; ?>

            <?php else: ?>

            <div class="empty-data">
                Data cabang belum tersedia.
            </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- KONTAK -->
    <section class="contact" id="contact">

        <div class="section-title">
            <small>CONTACT US</small>
            <h2>Hubungi KALA RASA</h2>
        </div>

        <p>
            Terima kasih telah memilih KALA RASA
            Coffee & Bistro.
            <br>
            Kami menantikan kedatangan Anda.
        </p>

        <a href="pelanggan/menu.php" class="btn">
            Mulai Pesanan
            <i class="fa-solid fa-arrow-right"></i>
        </a>

    </section>

    <!-- FOOTER -->
    <?php require __DIR__ . '/includes/footer.php'; ?>

    <!-- JAVASCRIPT -->
    <script>
    document.addEventListener("DOMContentLoaded", function() {

        const sections = document.querySelectorAll(
            "#home, #about, #menu, #branches, #contact"
        );

        const navLinks = document.querySelectorAll(
            "header nav a[href^='#']"
        );

        const topNavbar = document.getElementById("topNavbar");

        // NAVBAR TETAP TRANSPARAN
        function updateTopNavbar() {
            if (window.scrollY > 40) {
                topNavbar.classList.add("scrolled");
            } else {
                topNavbar.classList.remove("scrolled");
            }
        }

        // MENU SIDEBAR AKTIF OTOMATIS
        function updateActiveMenu() {

            let currentSection = "home";

            const isMobile = window.matchMedia(
                "(max-width: 600px)"
            ).matches;

            const offset = isMobile ? 100 : 180;
            const scrollPosition = window.scrollY + offset;

            sections.forEach(section => {
                if (scrollPosition >= section.offsetTop) {
                    currentSection = section.id;
                }
            });

            navLinks.forEach(link => {
                link.classList.toggle(
                    "active",
                    link.getAttribute("href") === "#" + currentSection
                );
            });
        }

        function handleScroll() {
            updateTopNavbar();
            updateActiveMenu();
        }

        window.addEventListener("scroll", handleScroll, {
            passive: true
        });

        window.addEventListener("resize", handleScroll);

        navLinks.forEach(link => {
            link.addEventListener("click", function() {
                navLinks.forEach(item => {
                    item.classList.remove("active");
                });

                this.classList.add("active");
            });
        });

        handleScroll();

    });
    </script>

    <!-- JAVASCRIPT EKSTERNAL -->
    <script src="assets/js/script.js"></script>

</body>

</html>