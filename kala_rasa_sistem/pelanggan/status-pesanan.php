<?php
declare(strict_types=1);

/**
 * KALA RASA COFFEE & BISTRO
 * FILE: pelanggan/status-pesanan.php
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once dirname(__DIR__) . '/config/database.php';

// ==========================================
// 1. CEK LOGIN PELANGGAN
// ==========================================

if (
    empty($_SESSION['user_id']) ||
    (int)$_SESSION['user_id'] <= 0
) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'pelanggan') {
    header('Location: ../index.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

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

function statusEscape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function statusRupiah($value): string
{
    return 'Rp ' . number_format(
        (float)$value,
        0,
        ',',
        '.'
    );
}

// ==========================================
// 4. VALIDASI ID PESANAN
// ==========================================

$rawOrderId = $_GET['id'] ?? null;

$orderId = false;

if (
    is_scalar($rawOrderId) &&
    trim((string)$rawOrderId) !== ''
) {
    $orderId = filter_var(
        (string)$rawOrderId,
        FILTER_VALIDATE_INT
    );
}

if ($orderId === false || $orderId === null || $orderId < 1) {

    http_response_code(400);

    die(
        'ID pesanan tidak valid. ' .
        'Silakan kembali ke halaman Pesanan Saya.'
    );
}

$orderId = (int)$orderId;

// ==========================================
// 5. AMBIL PESANAN MILIK PELANGGAN
// ==========================================

$sqlOrder = "
    SELECT
        id,
        kode_pesanan,
        customer_id,
        grand_total,
        status,
        created_at,
        updated_at
    FROM orders
    WHERE id = ?
      AND customer_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sqlOrder);

if (!$stmt) {
    die('Gagal menyiapkan data pesanan.');
}

$stmt->bind_param('ii', $orderId, $userId);

if (!$stmt->execute()) {
    die('Gagal mengambil data pesanan.');
}

$result = $stmt->get_result();
$order = $result->fetch_assoc();

$stmt->close();

if (!$order) {

    http_response_code(404);

    die(
        'Pesanan tidak ditemukan atau bukan milik akun kamu.'
    );
}

// ==========================================
// 6. AMBIL ITEM PESANAN
// ==========================================

$items = [];

$sqlItems = "
    SELECT
        id,
        nama_menu,
        jumlah,
        harga,
        subtotal
    FROM order_items
    WHERE order_id = ?
    ORDER BY id ASC
";

$stmtItems = $conn->prepare($sqlItems);

if (!$stmtItems) {
    die('Gagal menyiapkan item pesanan.');
}

$stmtItems->bind_param('i', $orderId);

if (!$stmtItems->execute()) {
    die('Gagal mengambil item pesanan.');
}

$resultItems = $stmtItems->get_result();

while ($row = $resultItems->fetch_assoc()) {
    $items[] = $row;
}

$stmtItems->close();

// ==========================================
// 7. STATUS PESANAN
// ==========================================

$statuses = [

    'pending' => [
        'label' => 'Menunggu Konfirmasi',
        'description' => 'Pesanan kamu sudah diterima dan sedang menunggu konfirmasi.',
        'icon' => 'fa-clock'
    ],

    'processing' => [
        'label' => 'Pesanan Diproses',
        'description' => 'Pesanan kamu sedang diperiksa dan diproses oleh tim KALA RASA.',
        'icon' => 'fa-clipboard-list'
    ],

    'preparing' => [
        'label' => 'Sedang Disiapkan',
        'description' => 'Barista dan tim dapur sedang menyiapkan pesanan kamu.',
        'icon' => 'fa-mug-hot'
    ],

    'ready' => [
        'label' => 'Pesanan Siap',
        'description' => 'Pesanan kamu sudah siap disajikan atau diambil.',
        'icon' => 'fa-bell'
    ],

    'completed' => [
        'label' => 'Pesanan Selesai',
        'description' => 'Pesanan telah selesai. Terima kasih sudah memesan di KALA RASA!',
        'icon' => 'fa-circle-check'
    ],

    'cancelled' => [
        'label' => 'Pesanan Dibatalkan',
        'description' => 'Pesanan ini telah dibatalkan.',
        'icon' => 'fa-circle-xmark'
    ]

];

$status = strtolower(
    trim((string)$order['status'])
);

$current = $statuses[$status] ?? [
    'label' => 'Status Tidak Diketahui',
    'description' => 'Silakan hubungi petugas KALA RASA.',
    'icon' => 'fa-circle-info'
];

// ==========================================
// 8. TIMELINE STATUS
// ==========================================

$steps = [
    'pending',
    'processing',
    'preparing',
    'ready',
    'completed'
];

$currentIndex = array_search(
    $status,
    $steps,
    true
);

$isCancelled = $status === 'cancelled';

$labels = [

    'pending' => [
        'Menunggu Konfirmasi',
        'Pesanan diterima oleh sistem.'
    ],

    'processing' => [
        'Pesanan Diproses',
        'Pesanan sedang diperiksa oleh petugas.'
    ],

    'preparing' => [
        'Sedang Disiapkan',
        'Pesanan sedang dibuat oleh tim.'
    ],

    'ready' => [
        'Pesanan Siap',
        'Pesanan siap disajikan atau diambil.'
    ],

    'completed' => [
        'Pesanan Selesai',
        'Pesanan telah selesai.'
    ]

];

// ==========================================
// 9. TANGGAL PESANAN
// ==========================================

$tanggalPesanan = '-';

if (!empty($order['created_at'])) {

    $timestamp = strtotime($order['created_at']);

    if ($timestamp !== false) {
        $tanggalPesanan = date(
            'd M Y, H:i',
            $timestamp
        );
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Status Pesanan | KALA RASA</title>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
    :root {
        --green: #14251d;
        --green-light: #203b2d;
        --cream: #f6f1e7;
        --gold: #c9a66b;
        --text: #26372d;
        --muted: #80877f;
        --border: #e9e5dc;
        --white: #ffffff;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'DM Sans', sans-serif;
        background: #f6f3ec;
        color: var(--text);
    }

    a {
        text-decoration: none;
    }

    /* HEADER */

    .header {
        background: var(--green);
        padding: 18px 6%;
        color: white;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
    }

    .logo {
        font-family: 'Playfair Display', serif;
        font-size: 23px;
        font-weight: 700;
    }

    .logo span {
        display: block;
        color: #d5b77c;
        font-family: 'DM Sans', sans-serif;
        font-size: 10px;
        letter-spacing: 3px;
    }

    .header a {
        color: white;
        font-size: 13px;
    }

    .header a:hover {
        color: var(--gold);
    }

    /* HALAMAN */

    .container {
        width: min(850px, 92%);
        margin: 35px auto;
    }

    .heading {
        margin-bottom: 25px;
    }

    .heading h1 {
        font-family: 'Playfair Display', serif;
        font-size: 30px;
        margin-bottom: 8px;
    }

    .heading p {
        color: var(--muted);
        font-size: 14px;
    }

    /* CARD */

    .card {
        background: white;
        padding: 25px;
        border-radius: 17px;
        margin-bottom: 20px;
        box-shadow: 0 5px 25px rgba(0, 0, 0, .04);
    }

    .order-code {
        font-size: 20px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .order-date {
        color: var(--muted);
        font-size: 12px;
        margin-top: 7px;
    }

    .status-label {
        display: inline-block;
        margin-top: 10px;
        padding: 8px 15px;
        border-radius: 30px;
        background: #f4ecd9;
        color: #795c2a;
        font-size: 12px;
        font-weight: 700;
    }

    /* STATUS SAAT INI */

    .current-status {
        margin-top: 22px;
        background: #f8f6f0;
        border-radius: 15px;
        text-align: center;
        padding: 28px 15px;
    }

    .status-icon {
        font-size: 42px;
        color: var(--green-light);
        margin-bottom: 12px;
    }

    .current-status h2 {
        font-family: 'Playfair Display', serif;
        font-size: 24px;
    }

    .current-status p {
        color: var(--muted);
        font-size: 13px;
        margin-top: 8px;
        line-height: 1.7;
    }

    /* TIMELINE */

    .timeline {
        margin-top: 30px;
    }

    .step {
        display: flex;
        gap: 15px;
        position: relative;
        padding-bottom: 27px;
    }

    .step:last-child {
        padding-bottom: 0;
    }

    .step:not(:last-child)::after {
        content: "";
        position: absolute;
        width: 2px;
        background: #e2e5de;
        left: 16px;
        top: 34px;
        bottom: 0;
    }

    .step.done:not(:last-child)::after {
        background: #43815d;
    }

    .circle {
        width: 34px;
        height: 34px;
        flex-shrink: 0;
        border-radius: 50%;
        display: grid;
        place-items: center;
        background: #e9ebe5;
        color: #899087;
        z-index: 1;
        font-size: 13px;
    }

    .step.done .circle {
        background: #43815d;
        color: white;
    }

    .step.active .circle {
        background: var(--gold);
        color: var(--green);
        box-shadow: 0 0 0 5px #f4ecd9;
    }

    .step h4 {
        font-size: 14px;
        margin-top: 5px;
    }

    .step p {
        color: #858b84;
        font-size: 12px;
        margin-top: 4px;
        line-height: 1.6;
    }

    /* MENU */

    .section-title {
        font-family: 'Playfair Display', serif;
        font-size: 21px;
        margin-bottom: 18px;
    }

    .menu-item {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        border-bottom: 1px solid #eee;
        padding: 13px 0;
    }

    .menu-item:last-child {
        border-bottom: none;
    }

    .menu-item small {
        display: block;
        color: #858b84;
        margin-top: 5px;
    }

    .price {
        white-space: nowrap;
        font-weight: 700;
    }

    .total {
        border-top: 1px solid #eee;
        margin-top: 15px;
        padding-top: 15px;
        display: flex;
        justify-content: space-between;
        gap: 10px;
        font-size: 19px;
        font-weight: 700;
    }

    .empty-items {
        color: var(--muted);
        font-size: 13px;
        padding: 10px 0;
    }

    /* DIBATALKAN */

    .cancelled {
        background: #fff0ee;
        color: #a43c32;
        padding: 17px;
        border-radius: 12px;
        margin-top: 25px;
        font-size: 13px;
        line-height: 1.7;
    }

    /* TOMBOL */

    .actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 22px;
    }

    .btn {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        padding: 12px 17px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
    }

    .btn-primary {
        background: var(--green);
        color: white;
    }

    .btn-secondary {
        border: 1px solid var(--border);
        color: var(--green);
        background: white;
    }

    .btn:hover {
        opacity: .85;
    }

    /* RESPONSIVE */

    @media(max-width: 600px) {

        .header {
            padding: 16px 4%;
        }

        .container {
            margin: 25px auto;
        }

        .card {
            padding: 18px;
        }

        .heading h1 {
            font-size: 25px;
        }

        .actions {
            flex-direction: column;
        }

        .btn {
            width: 100%;
        }

        .total {
            font-size: 16px;
        }
    }
    </style>

</head>

<body>

    <header class="header">

        <div class="logo">

            KALA RASA

            <span>COFFEE & BISTRO</span>

        </div>

        <a href="pesanan-saya.php">
            <i class="fa-solid fa-arrow-left"></i>
            Kembali
        </a>

    </header>

    <main class="container">

        <div class="heading">

            <h1>Status Pesanan</h1>

            <p>
                Pantau perkembangan pesanan kamu.
            </p>

        </div>

        <!-- STATUS PESANAN -->

        <section class="card">

            <div class="order-code">
                <?= statusEscape($order['kode_pesanan']) ?>
            </div>

            <div class="order-date">

                <i class="fa-regular fa-calendar"></i>

                <?= statusEscape($tanggalPesanan) ?>

            </div>

            <span class="status-label">
                <?= statusEscape($current['label']) ?>
            </span>

            <div class="current-status">

                <div class="status-icon">
                    <i class="fa-solid <?= statusEscape($current['icon']) ?>"></i>
                </div>

                <h2>
                    <?= statusEscape($current['label']) ?>
                </h2>

                <p>
                    <?= statusEscape($current['description']) ?>
                </p>

            </div>

            <?php if ($isCancelled): ?>

            <div class="cancelled">

                <strong>
                    <i class="fa-solid fa-circle-xmark"></i>
                    Pesanan Dibatalkan
                </strong>

                <p>
                    Pesanan ini telah dibatalkan.
                    Silakan hubungi petugas KALA RASA
                    jika membutuhkan informasi lebih lanjut.
                </p>

            </div>

            <?php else: ?>

            <div class="timeline">

                <?php foreach ($steps as $index => $step): ?>

                <?php

                    $done = (
                        $currentIndex !== false &&
                        $index < $currentIndex
                    );

                    $active = (
                        $currentIndex !== false &&
                        $index === $currentIndex
                    );

                    ?>

                <div class="step <?= $done ? 'done' : ($active ? 'active' : '') ?>">

                    <div class="circle">

                        <?php if ($done): ?>

                        <i class="fa-solid fa-check"></i>

                        <?php else: ?>

                        <?= $index + 1 ?>

                        <?php endif; ?>

                    </div>

                    <div>

                        <h4>
                            <?= statusEscape($labels[$step][0]) ?>
                        </h4>

                        <p>
                            <?= statusEscape($labels[$step][1]) ?>
                        </p>

                    </div>

                </div>

                <?php endforeach; ?>

            </div>

            <?php endif; ?>

        </section>

        <!-- RINCIAN PESANAN -->

        <section class="card">

            <h2 class="section-title">
                Rincian Pesanan
            </h2>

            <?php if (empty($items)): ?>

            <p class="empty-items">
                Belum ada rincian item untuk pesanan ini.
            </p>

            <?php else: ?>

            <?php foreach ($items as $item): ?>

            <div class="menu-item">

                <div>

                    <strong>
                        <?= statusEscape($item['nama_menu']) ?>
                    </strong>

                    <small>

                        <?= (int)$item['jumlah'] ?>

                        x

                        <?= statusRupiah($item['harga']) ?>

                    </small>

                </div>

                <div class="price">

                    <?= statusRupiah($item['subtotal']) ?>

                </div>

            </div>

            <?php endforeach; ?>

            <?php endif; ?>

            <div class="total">

                <span>Total Pembayaran</span>

                <span>
                    <?= statusRupiah($order['grand_total']) ?>
                </span>

            </div>

        </section>

        <!-- TOMBOL NAVIGASI -->

        <div class="actions">

            <a href="detail-pesanan.php?id=<?= (int)$order['id'] ?>" class="btn btn-primary">

                <i class="fa-solid fa-receipt"></i>
                Detail Pesanan

            </a>

            <a href="pesanan-saya.php" class="btn btn-secondary">

                <i class="fa-solid fa-arrow-left"></i>
                Kembali ke Pesanan Saya

            </a>

        </div>

    </main>

</body>

</html>