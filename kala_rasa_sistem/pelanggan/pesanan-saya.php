<?php
declare(strict_types=1);

/**
 * KALA RASA COFFEE & BISTRO
 * FILE: pelanggan/pesanan-saya.php
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once dirname(__DIR__) . '/config/database.php';

// ==========================================
// 1. CEK LOGIN DAN ROLE
// ==========================================

if (
    empty($_SESSION['user_id']) ||
    (int) $_SESSION['user_id'] <= 0
) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'pelanggan') {
    header('Location: ../index.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

// ==========================================
// 2. KONEKSI DATABASE
// ==========================================

if (!isset($conn) || !($conn instanceof mysqli)) {
    die('Koneksi database tidak tersedia.');
}

$conn->set_charset('utf8mb4');

// ==========================================
// 3. FUNGSI BANTU
// ==========================================

function pesananEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function pesananRupiah($angka): string
{
    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
}

function statusPesanan($status): array
{
    $daftarStatus = [
        'pending' => [
            'label' => 'Menunggu Konfirmasi',
            'class' => 'pending',
            'icon' => 'fa-clock'
        ],
        'processing' => [
            'label' => 'Pesanan Diproses',
            'class' => 'processing',
            'icon' => 'fa-spinner'
        ],
        'preparing' => [
            'label' => 'Sedang Disiapkan',
            'class' => 'preparing',
            'icon' => 'fa-mug-hot'
        ],
        'ready' => [
            'label' => 'Pesanan Siap',
            'class' => 'ready',
            'icon' => 'fa-bell'
        ],
        'completed' => [
            'label' => 'Pesanan Selesai',
            'class' => 'completed',
            'icon' => 'fa-check-double'
        ],
        'cancelled' => [
            'label' => 'Pesanan Dibatalkan',
            'class' => 'cancelled',
            'icon' => 'fa-ban'
        ]
    ];

    $status = strtolower(trim((string) $status));

    return $daftarStatus[$status] ?? [
        'label' => 'Status Tidak Diketahui',
        'class' => 'pending',
        'icon' => 'fa-circle-info'
    ];
}

// ==========================================
// 4. AMBIL DATA PESANAN
// ==========================================

$pesanan = [];
$error = '';

$sql = "
    SELECT
        id,
        kode_pesanan,
        tipe_pesanan,
        grand_total,
        status,
        created_at
    FROM orders
    WHERE customer_id = ?
    ORDER BY created_at DESC, id DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    $error = 'Gagal menyiapkan data pesanan.';
} else {

    $stmt->bind_param('i', $userId);

    if (!$stmt->execute()) {
        $error = 'Gagal mengambil daftar pesanan.';
    } else {

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $pesanan[] = $row;
        }
    }

    $stmt->close();
}

// ==========================================
// 5. STATISTIK PESANAN
// ==========================================

$totalPesanan = count($pesanan);
$pesananAktif = 0;
$pesananSelesai = 0;
$pesananDibatalkan = 0;

foreach ($pesanan as $item) {

    $status = strtolower(
        trim((string) $item['status'])
    );

    if ($status === 'completed') {
        $pesananSelesai++;
    } elseif ($status === 'cancelled') {
        $pesananDibatalkan++;
    } else {
        $pesananAktif++;
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pesanan Saya | KALA RASA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
    :root {
        --green: #14251d;
        --green-light: #203b2d;
        --cream: #f6f1e7;
        --gold: #c9a66b;
        --white: #ffffff;
        --text: #26342b;
        --muted: #7b837d;
        --border: #e9e5dc;
        --shadow: 0 12px 35px rgba(20, 37, 29, .07);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'DM Sans', sans-serif;
        background: #f8f8f5;
        color: var(--text);
    }

    a {
        text-decoration: none;
        color: inherit;
    }

    /* NAVBAR */

    .navbar {
        background: var(--green);
        color: white;
        padding: 17px 0;
    }

    .nav-container {
        width: min(1160px, 92%);
        margin: auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
    }

    .brand {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .brand-icon {
        width: 43px;
        height: 43px;
        display: grid;
        place-items: center;
        background: var(--gold);
        color: var(--green);
        border-radius: 12px;
        font-size: 19px;
    }

    .brand-name {
        font-family: 'Playfair Display', serif;
        font-size: 20px;
        font-weight: 700;
    }

    .brand small {
        display: block;
        color: #d8d0c0;
        font-size: 11px;
        letter-spacing: 2px;
    }

    .nav-links {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 24px;
        font-size: 13px;
        font-weight: 600;
    }

    .nav-links a {
        color: #e7e9e5;
    }

    .nav-links a:hover,
    .nav-links .active {
        color: var(--gold);
    }

    /* HALAMAN */

    .page {
        width: min(1160px, 92%);
        margin: 42px auto 70px;
    }

    .breadcrumb {
        color: var(--muted);
        font-size: 13px;
        margin-bottom: 13px;
    }

    .breadcrumb a {
        color: var(--green-light);
    }

    h1 {
        font-family: 'Playfair Display', serif;
        font-size: clamp(28px, 4vw, 38px);
        color: var(--green);
        margin-bottom: 8px;
    }

    .page-heading {
        margin-bottom: 28px;
    }

    .page-heading p {
        color: var(--muted);
        font-size: 14px;
        line-height: 1.7;
    }

    /* STATISTIK */

    .stats {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 17px;
        margin-bottom: 28px;
    }

    .stat-card {
        background: white;
        border: 1px solid var(--border);
        border-radius: 15px;
        padding: 21px;
        display: flex;
        align-items: center;
        gap: 15px;
        box-shadow: var(--shadow);
    }

    .stat-icon {
        width: 47px;
        height: 47px;
        flex-shrink: 0;
        border-radius: 13px;
        display: grid;
        place-items: center;
        background: var(--cream);
        color: var(--green-light);
        font-size: 19px;
    }

    .stat-card strong {
        display: block;
        font-size: 23px;
        color: var(--green);
    }

    .stat-card span {
        font-size: 12px;
        color: var(--muted);
    }

    /* DAFTAR PESANAN */

    .section-card {
        background: white;
        border: 1px solid var(--border);
        border-radius: 18px;
        overflow: hidden;
        box-shadow: var(--shadow);
    }

    .section-header {
        padding: 22px 25px;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }

    .section-header h2 {
        font-size: 17px;
        color: var(--green);
    }

    .section-header span {
        font-size: 12px;
        color: var(--muted);
    }

    .order-list {
        padding: 8px 25px;
    }

    .order-item {
        padding: 23px 0;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
    }

    .order-item:last-child {
        border-bottom: none;
    }

    .order-info {
        min-width: 0;
    }

    .order-code {
        font-size: 15px;
        font-weight: 800;
        color: var(--green);
        margin-bottom: 8px;
        overflow-wrap: anywhere;
    }

    .order-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 13px;
        color: var(--muted);
        font-size: 12px;
    }

    .order-meta i {
        margin-right: 5px;
    }

    .order-right {
        display: flex;
        align-items: flex-end;
        flex-direction: column;
        gap: 10px;
        flex-shrink: 0;
    }

    .order-total {
        font-weight: 800;
        color: var(--green);
        font-size: 15px;
    }

    /* STATUS */

    .status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 11px;
        border-radius: 30px;
        font-size: 11px;
        font-weight: 700;
    }

    .pending {
        background: #fff4dc;
        color: #9b6a12;
    }

    .processing {
        background: #e8f0ff;
        color: #315eaa;
    }

    .preparing {
        background: #fff0df;
        color: #a45b1c;
    }

    .ready {
        background: #f0eaff;
        color: #7050a5;
    }

    .completed {
        background: #e4f5e9;
        color: #287548;
    }

    .cancelled {
        background: #ffebeb;
        color: #b43e3e;
    }

    /* TOMBOL */

    .order-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 8px;
    }

    .btn-detail {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 13px;
        border: 1px solid var(--green);
        border-radius: 8px;
        color: var(--green);
        font-size: 11px;
        font-weight: 700;
        transition: .2s;
    }

    .btn-detail:hover {
        background: var(--green);
        color: white;
    }

    .btn-status {
        background: var(--green);
        color: white;
    }

    .btn-status:hover {
        background: var(--green-light);
        color: white;
    }

    /* KOSONG DAN ERROR */

    .empty {
        padding: 65px 20px;
        text-align: center;
    }

    .empty-icon {
        width: 75px;
        height: 75px;
        display: grid;
        place-items: center;
        margin: 0 auto 18px;
        border-radius: 50%;
        background: var(--cream);
        color: var(--green-light);
        font-size: 29px;
    }

    .empty h3 {
        font-family: 'Playfair Display', serif;
        color: var(--green);
        font-size: 22px;
        margin-bottom: 9px;
    }

    .empty p {
        color: var(--muted);
        font-size: 13px;
        line-height: 1.7;
        margin-bottom: 22px;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: var(--green);
        color: white;
        padding: 12px 19px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
    }

    .error {
        padding: 18px;
        background: #ffebeb;
        color: #a12c2c;
        border-radius: 10px;
        font-size: 13px;
        margin: 20px 25px;
        line-height: 1.6;
    }

    .footer {
        text-align: center;
        padding: 25px 15px;
        color: var(--muted);
        font-size: 12px;
    }

    /* RESPONSIVE */

    @media (max-width: 700px) {

        .nav-container {
            align-items: flex-start;
            flex-direction: column;
        }

        .nav-links {
            width: 100%;
            overflow-x: auto;
            flex-wrap: nowrap;
            gap: 19px;
            padding: 5px 0;
            white-space: nowrap;
        }

        .page {
            margin-top: 28px;
        }

        .stats {
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .stat-card {
            padding: 15px;
        }

        .section-header {
            padding: 18px;
        }

        .order-list {
            padding: 5px 18px;
        }

        .order-item {
            align-items: flex-start;
            flex-direction: column;
            gap: 14px;
        }

        .order-right {
            width: 100%;
            align-items: flex-start;
        }

        .order-actions {
            justify-content: flex-start;
            width: 100%;
        }

        .btn-detail {
            flex: 1;
        }
    }

    @media (max-width: 390px) {

        .order-actions {
            flex-direction: column;
        }

        .btn-detail {
            width: 100%;
        }
    }
    </style>

</head>

<body>

    <nav class="navbar">

        <div class="nav-container">

            <a href="menu.php" class="brand">

                <div class="brand-icon">
                    <i class="fa-solid fa-mug-hot"></i>
                </div>

                <div>
                    <div class="brand-name">KALA RASA</div>
                    <small>COFFEE & BISTRO</small>
                </div>

            </a>

            <div class="nav-links">
                <a href="menu.php">Menu</a>
                <a href="keranjang.php">Keranjang</a>
                <a href="pesanan-saya.php" class="active">Pesanan Saya</a>
                <a href="../logout.php">Keluar</a>
            </div>

        </div>

    </nav>

    <main class="page">

        <div class="page-heading">

            <div class="breadcrumb">
                <a href="menu.php">Menu</a>
                <i class="fa-solid fa-chevron-right"></i>
                Pesanan Saya
            </div>

            <h1>Pesanan Saya</h1>

            <p>
                Pantau status pesanan dan lihat riwayat transaksi
                KALA RASA kamu.
            </p>

        </div>

        <!-- STATISTIK -->

        <section class="stats">

            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa-solid fa-receipt"></i>
                </div>

                <div>
                    <strong><?= $totalPesanan ?></strong>
                    <span>Total Pesanan</span>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>

                <div>
                    <strong><?= $pesananAktif ?></strong>
                    <span>Pesanan Aktif</span>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>

                <div>
                    <strong><?= $pesananSelesai ?></strong>
                    <span>Pesanan Selesai</span>
                </div>

            </div>

        </section>

        <!-- DAFTAR PESANAN -->

        <section class="section-card">

            <div class="section-header">

                <h2>
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    Riwayat Pesanan
                </h2>

                <span><?= $totalPesanan ?> pesanan</span>

            </div>

            <?php if ($error !== ''): ?>

            <div class="error">
                <?= pesananEscape($error) ?>
            </div>

            <?php elseif (empty($pesanan)): ?>

            <div class="empty">

                <div class="empty-icon">
                    <i class="fa-solid fa-bag-shopping"></i>
                </div>

                <h3>Belum Ada Pesanan</h3>

                <p>
                    Kamu belum memiliki pesanan.
                    Silakan pilih menu favoritmu terlebih dahulu.
                </p>

                <a href="menu.php" class="btn">
                    <i class="fa-solid fa-utensils"></i>
                    Lihat Menu
                </a>

            </div>

            <?php else: ?>

            <div class="order-list">

                <?php foreach ($pesanan as $item): ?>

                <?php

                    $orderId = filter_var(
                        $item['id'] ?? null,
                        FILTER_VALIDATE_INT
                    );

                    if ($orderId === false || $orderId <= 0) {
                        continue;
                    }

                    $statusInfo = statusPesanan($item['status']);

                    $tanggal = '-';

                    if (!empty($item['created_at'])) {

                        $timestamp = strtotime($item['created_at']);

                        if ($timestamp !== false) {
                            $tanggal = date('d M Y, H:i', $timestamp);
                        }
                    }

                    $tipePesanan = strtolower(
                        (string) ($item['tipe_pesanan'] ?? '')
                    );

                    $tipeLabel = $tipePesanan === 'dine_in'
                        ? 'Makan di tempat'
                        : 'Bawa pulang';

                    ?>

                <article class="order-item">

                    <div class="order-info">

                        <div class="order-code">
                            <?= pesananEscape($item['kode_pesanan']) ?>
                        </div>

                        <div class="order-meta">

                            <span>
                                <i class="fa-regular fa-calendar"></i>
                                <?= pesananEscape($tanggal) ?>
                            </span>

                            <span>
                                <i class="fa-solid fa-utensils"></i>
                                <?= pesananEscape($tipeLabel) ?>
                            </span>

                        </div>

                    </div>

                    <div class="order-right">

                        <div class="order-total">
                            <?= pesananRupiah($item['grand_total']) ?>
                        </div>

                        <span class="status <?= pesananEscape($statusInfo['class']) ?>">
                            <i class="fa-solid <?= pesananEscape($statusInfo['icon']) ?>"></i>
                            <?= pesananEscape($statusInfo['label']) ?>
                        </span>

                        <div class="order-actions">

                            <a href="detail-pesanan.php?id=<?= (int)$orderId ?>" class="btn-detail">

                                <i class="fa-solid fa-receipt"></i>
                                Detail Pesanan

                            </a>

                            <a href="status-pesanan.php?id=<?= (int)$orderId ?>" class="btn-detail btn-status">

                                <i class="fa-solid fa-location-dot"></i>
                                Lihat Status

                            </a>

                        </div>

                    </div>

                </article>

                <?php endforeach; ?>

            </div>

            <?php endif; ?>

        </section>

    </main>

    <footer class="footer">

        &copy; <?= date('Y') ?> KALA RASA Coffee & Bistro.
        All Rights Reserved.

    </footer>

</body>

</html>