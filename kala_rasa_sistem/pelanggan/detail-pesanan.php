<?php
declare(strict_types=1);

/**
 * KALA RASA COFFEE & BISTRO
 * FILE: pelanggan/detail-pesanan.php
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once dirname(__DIR__) . '/config/database.php';

// ==========================================
// 1. CEK LOGIN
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

function detailEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function detailRupiah($angka): string
{
    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
}

function detailStatus($status): array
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
// 4. VALIDASI ID PESANAN
// ==========================================

$rawOrderId = $_GET['id'] ?? null;

$orderId = false;

if (
    is_scalar($rawOrderId) &&
    trim((string) $rawOrderId) !== ''
) {
    $orderId = filter_var(
        (string) $rawOrderId,
        FILTER_VALIDATE_INT
    );
}

if ($orderId === false || $orderId === null || $orderId <= 0) {
    http_response_code(400);
    die('ID pesanan tidak valid. Silakan kembali ke halaman Pesanan Saya.');
}

$orderId = (int) $orderId;

// ==========================================
// 5. AMBIL DATA PESANAN
// ==========================================

$sqlOrder = "
    SELECT
        id,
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
        catatan,
        created_at,
        updated_at
    FROM orders
    WHERE id = ?
      AND customer_id = ?
    LIMIT 1
";

$stmtOrder = $conn->prepare($sqlOrder);

if (!$stmtOrder) {
    die('Gagal menyiapkan data pesanan.');
}

$stmtOrder->bind_param('ii', $orderId, $userId);

if (!$stmtOrder->execute()) {
    die('Gagal mengambil data pesanan.');
}

$resultOrder = $stmtOrder->get_result();
$order = $resultOrder->fetch_assoc();

$stmtOrder->close();

if (!$order) {
    http_response_code(404);
    die('Pesanan tidak ditemukan atau bukan milik akun kamu.');
}

// ==========================================
// 6. AMBIL ITEM PESANAN
// ==========================================

$items = [];

$sqlItems = "
    SELECT
        id,
        menu_id,
        nama_menu,
        jumlah,
        harga,
        ukuran,
        tingkat_gula,
        topping,
        subtotal,
        catatan
    FROM order_items
    WHERE order_id = ?
    ORDER BY id ASC
";

$stmtItems = $conn->prepare($sqlItems);

if (!$stmtItems) {
    die('Gagal menyiapkan detail item pesanan.');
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
// 7. AMBIL PEMBAYARAN
// ==========================================

$payment = null;

$sqlPayment = "
    SELECT
        metode,
        jumlah_bayar,
        jumlah_diterima,
        kembalian,
        status,
        created_at
    FROM payments
    WHERE order_id = ?
    ORDER BY id DESC
    LIMIT 1
";

$stmtPayment = $conn->prepare($sqlPayment);

if ($stmtPayment) {

    $stmtPayment->bind_param('i', $orderId);

    if ($stmtPayment->execute()) {

        $resultPayment = $stmtPayment->get_result();
        $payment = $resultPayment->fetch_assoc();

    }

    $stmtPayment->close();
}

// ==========================================
// 8. FORMAT DATA
// ==========================================

$statusInfo = detailStatus($order['status']);

$tanggalPesanan = '-';

if (!empty($order['created_at'])) {

    $timestamp = strtotime($order['created_at']);

    if ($timestamp !== false) {
        $tanggalPesanan = date('d M Y, H:i', $timestamp);
    }
}

$tipePesanan = $order['tipe_pesanan'] ?? 'take_away';

$tipeLabel = $tipePesanan === 'dine_in'
    ? 'Makan di Tempat'
    : 'Bawa Pulang';

$metodeLabel = [
    'cash' => 'Tunai',
    'transfer' => 'Transfer Bank',
    'qris' => 'QRIS',
    'debit' => 'Kartu Debit'
];

$statusPembayaranLabel = [
    'pending' => 'Menunggu Pembayaran',
    'paid' => 'Sudah Dibayar',
    'failed' => 'Pembayaran Gagal',
    'refunded' => 'Dana Dikembalikan'
];

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Pesanan | KALA RASA</title>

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
        --text: #26342b;
        --muted: #7b837d;
        --border: #e9e5dc;
        --white: #ffffff;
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
        flex-wrap: wrap;
        align-items: center;
        gap: 22px;
        font-size: 13px;
        font-weight: 600;
    }

    .nav-links a {
        color: #e7e9e5;
    }

    .nav-links a:hover {
        color: var(--gold);
    }

    /* KONTEN */

    .page {
        width: min(1000px, 92%);
        margin: 38px auto 65px;
    }

    .breadcrumb {
        color: var(--muted);
        font-size: 13px;
        margin-bottom: 17px;
    }

    .breadcrumb a {
        color: var(--green-light);
    }

    .page-heading {
        margin-bottom: 25px;
    }

    h1 {
        font-family: 'Playfair Display', serif;
        color: var(--green);
        font-size: clamp(27px, 4vw, 36px);
        margin-bottom: 8px;
    }

    .page-heading p {
        color: var(--muted);
        font-size: 14px;
    }

    /* CARD */

    .card {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: 17px;
        box-shadow: var(--shadow);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .card-header {
        padding: 19px 23px;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }

    .card-header h2 {
        font-size: 16px;
        color: var(--green);
    }

    .card-body {
        padding: 23px;
    }

    .order-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
    }

    .order-code {
        color: var(--green);
        font-size: 19px;
        font-weight: 800;
        overflow-wrap: anywhere;
        margin-bottom: 8px;
    }

    .order-date {
        color: var(--muted);
        font-size: 13px;
    }

    /* STATUS */

    .status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 13px;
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

    /* INFORMASI */

    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .info-item small {
        display: block;
        color: var(--muted);
        font-size: 12px;
        margin-bottom: 6px;
    }

    .info-item strong {
        color: var(--green);
        font-size: 14px;
        overflow-wrap: anywhere;
    }

    /* ITEM MENU */

    .item {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        padding: 17px 0;
        border-bottom: 1px solid var(--border);
    }

    .item:last-child {
        border-bottom: none;
    }

    .item-name {
        color: var(--green);
        font-size: 14px;
        font-weight: 700;
        margin-bottom: 6px;
    }

    .item-description {
        color: var(--muted);
        font-size: 12px;
        line-height: 1.8;
    }

    .item-price {
        text-align: right;
        flex-shrink: 0;
        color: var(--green);
        font-size: 14px;
        font-weight: 800;
    }

    /* RINGKASAN */

    .summary-row {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        padding: 9px 0;
        color: var(--muted);
        font-size: 13px;
    }

    .summary-row strong {
        color: var(--text);
    }

    .summary-total {
        border-top: 1px solid var(--border);
        margin-top: 10px;
        padding-top: 17px;
        font-size: 16px;
        font-weight: 800;
        color: var(--green);
    }

    /* PEMBAYARAN */

    .payment-info {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 18px;
    }

    /* CATATAN */

    .note-box {
        background: var(--cream);
        border-radius: 10px;
        padding: 14px;
        margin-top: 18px;
        font-size: 13px;
        line-height: 1.7;
    }

    .note-box strong {
        color: var(--green);
        display: block;
        margin-bottom: 5px;
    }

    /* TOMBOL */

    .actions {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 25px;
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
        transition: .2s;
    }

    .btn-primary {
        background: var(--green);
        color: white;
    }

    .btn-primary:hover {
        background: var(--green-light);
    }

    .btn-secondary {
        border: 1px solid var(--border);
        color: var(--green);
        background: white;
    }

    .btn-secondary:hover {
        background: var(--cream);
    }

    .empty-items {
        color: var(--muted);
        font-size: 13px;
        padding: 15px 0;
    }

    .footer {
        text-align: center;
        padding: 25px 15px;
        color: var(--muted);
        font-size: 12px;
    }

    /* RESPONSIVE */

    @media (max-width: 650px) {

        .nav-container {
            align-items: flex-start;
            flex-direction: column;
        }

        .nav-links {
            width: 100%;
            flex-wrap: nowrap;
            overflow-x: auto;
            white-space: nowrap;
            padding-bottom: 5px;
        }

        .page {
            margin-top: 25px;
        }

        .card-header,
        .card-body {
            padding: 17px;
        }

        .order-top {
            flex-direction: column;
        }

        .info-grid,
        .payment-info {
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .item {
            align-items: flex-start;
        }

        .actions .btn {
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
                <a href="pesanan-saya.php">Pesanan Saya</a>
                <a href="../logout.php">Keluar</a>
            </div>

        </div>

    </nav>

    <main class="page">

        <div class="breadcrumb">

            <a href="menu.php">Menu</a>
            <i class="fa-solid fa-chevron-right"></i>

            <a href="pesanan-saya.php">Pesanan Saya</a>
            <i class="fa-solid fa-chevron-right"></i>

            Detail Pesanan

        </div>

        <div class="page-heading">

            <h1>Detail Pesanan</h1>

            <p>
                Informasi lengkap transaksi pesanan KALA RASA kamu.
            </p>

        </div>

        <!-- INFORMASI PESANAN -->

        <section class="card">

            <div class="card-header">

                <h2>
                    <i class="fa-solid fa-receipt"></i>
                    Informasi Pesanan
                </h2>

            </div>

            <div class="card-body">

                <div class="order-top">

                    <div>

                        <div class="order-code">
                            <?= detailEscape($order['kode_pesanan']) ?>
                        </div>

                        <div class="order-date">
                            <i class="fa-regular fa-calendar"></i>
                            <?= detailEscape($tanggalPesanan) ?>
                        </div>

                    </div>

                    <span class="status <?= detailEscape($statusInfo['class']) ?>">

                        <i class="fa-solid <?= detailEscape($statusInfo['icon']) ?>"></i>

                        <?= detailEscape($statusInfo['label']) ?>

                    </span>

                </div>

                <hr style="border:0;border-top:1px solid #e9e5dc;margin:22px 0;">

                <div class="info-grid">

                    <div class="info-item">
                        <small>Jenis Pesanan</small>
                        <strong><?= detailEscape($tipeLabel) ?></strong>
                    </div>

                    <div class="info-item">
                        <small>ID Pesanan</small>
                        <strong>#<?= (int)$order['id'] ?></strong>
                    </div>

                    <?php if (!empty($order['table_id'])): ?>

                    <div class="info-item">
                        <small>ID Meja</small>
                        <strong><?= (int)$order['table_id'] ?></strong>
                    </div>

                    <?php endif; ?>

                    <div class="info-item">
                        <small>ID Cabang</small>
                        <strong><?= (int)$order['branch_id'] ?></strong>
                    </div>

                </div>

            </div>

        </section>

        <!-- ITEM PESANAN -->

        <section class="card">

            <div class="card-header">

                <h2>
                    <i class="fa-solid fa-utensils"></i>
                    Menu yang Dipesan
                </h2>

                <span><?= count($items) ?> item</span>

            </div>

            <div class="card-body">

                <?php if (empty($items)): ?>

                <div class="empty-items">
                    Belum ada detail item untuk pesanan ini.
                </div>

                <?php else: ?>

                <?php foreach ($items as $item): ?>

                <div class="item">

                    <div>

                        <div class="item-name">
                            <?= detailEscape($item['nama_menu']) ?>
                        </div>

                        <div class="item-description">

                            Jumlah:
                            <?= (int)$item['jumlah'] ?>
                            x
                            <?= detailRupiah($item['harga']) ?>

                            <?php if (!empty($item['ukuran'])): ?>
                            <br>
                            Ukuran:
                            <?= detailEscape($item['ukuran']) ?>
                            <?php endif; ?>

                            <?php if (!empty($item['tingkat_gula'])): ?>
                            <br>
                            Tingkat gula:
                            <?= detailEscape($item['tingkat_gula']) ?>
                            <?php endif; ?>

                            <?php if (!empty($item['topping'])): ?>
                            <br>
                            Topping:
                            <?= nl2br(detailEscape($item['topping'])) ?>
                            <?php endif; ?>

                            <?php if (!empty($item['catatan'])): ?>
                            <br>
                            Catatan menu:
                            <?= nl2br(detailEscape($item['catatan'])) ?>
                            <?php endif; ?>

                        </div>

                    </div>

                    <div class="item-price">
                        <?= detailRupiah($item['subtotal']) ?>
                    </div>

                </div>

                <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </section>

        <!-- RINGKASAN PEMBAYARAN -->

        <section class="card">

            <div class="card-header">

                <h2>
                    <i class="fa-solid fa-calculator"></i>
                    Ringkasan Pembayaran
                </h2>

            </div>

            <div class="card-body">

                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= detailRupiah($order['subtotal']) ?></strong>
                </div>

                <div class="summary-row">
                    <span>Diskon</span>
                    <strong><?= detailRupiah($order['diskon']) ?></strong>
                </div>

                <div class="summary-row">
                    <span>Pajak</span>
                    <strong><?= detailRupiah($order['pajak']) ?></strong>
                </div>

                <div class="summary-row summary-total">
                    <span>Total Pembayaran</span>
                    <strong><?= detailRupiah($order['grand_total']) ?></strong>
                </div>

            </div>

        </section>

        <!-- PEMBAYARAN -->

        <section class="card">

            <div class="card-header">

                <h2>
                    <i class="fa-solid fa-credit-card"></i>
                    Informasi Pembayaran
                </h2>

            </div>

            <div class="card-body">

                <?php if ($payment): ?>

                <div class="payment-info">

                    <div class="info-item">

                        <small>Metode Pembayaran</small>

                        <strong>
                            <?= detailEscape(
                                $metodeLabel[$payment['metode']]
                                ?? ucfirst((string)$payment['metode'])
                            ) ?>
                        </strong>

                    </div>

                    <div class="info-item">

                        <small>Status Pembayaran</small>

                        <strong>
                            <?= detailEscape(
                                $statusPembayaranLabel[$payment['status']]
                                ?? ucfirst((string)$payment['status'])
                            ) ?>
                        </strong>

                    </div>

                    <div class="info-item">

                        <small>Jumlah Pembayaran</small>

                        <strong>
                            <?= detailRupiah($payment['jumlah_bayar']) ?>
                        </strong>

                    </div>

                    <div class="info-item">

                        <small>Tanggal Pembayaran</small>

                        <strong>
                            <?= detailEscape($payment['created_at']) ?>
                        </strong>

                    </div>

                    <?php if ($payment['metode'] === 'cash'): ?>

                    <div class="info-item">

                        <small>Jumlah Diterima</small>

                        <strong>
                            <?= detailRupiah($payment['jumlah_diterima']) ?>
                        </strong>

                    </div>

                    <div class="info-item">

                        <small>Kembalian</small>

                        <strong>
                            <?= detailRupiah($payment['kembalian']) ?>
                        </strong>

                    </div>

                    <?php endif; ?>

                </div>

                <?php else: ?>

                <p class="empty-items">
                    Belum ada data pembayaran untuk pesanan ini.
                </p>

                <?php endif; ?>

            </div>

        </section>

        <!-- CATATAN -->

        <?php if (!empty($order['catatan'])): ?>

        <section class="card">

            <div class="card-body">

                <div class="note-box" style="margin-top:0;">

                    <strong>
                        <i class="fa-solid fa-note-sticky"></i>
                        Catatan Pesanan
                    </strong>

                    <?= nl2br(detailEscape($order['catatan'])) ?>

                </div>

            </div>

        </section>

        <?php endif; ?>

        <!-- TOMBOL -->

        <div class="actions">

            <a href="status-pesanan.php?id=<?= (int)$order['id'] ?>" class="btn btn-primary">

                <i class="fa-solid fa-location-dot"></i>
                Lihat Status Pesanan

            </a>

            <a href="pesanan-saya.php" class="btn btn-secondary">

                <i class="fa-solid fa-arrow-left"></i>
                Kembali ke Pesanan Saya

            </a>

        </div>

    </main>

    <footer class="footer">

        &copy; <?= date('Y') ?> KALA RASA Coffee & Bistro.
        All Rights Reserved.

    </footer>

</body>

</html>