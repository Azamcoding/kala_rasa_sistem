<?php
declare(strict_types=1);

/**
 * =====================================================
 * KALA RASA COFFEE & BISTRO
 * FILE: includes/functions.php
 * FUNGSI: FUNGSI UTAMA SISTEM
 * PHP: 8.0+
 * =====================================================
 */

// =====================================================
// 1. SESSION
// =====================================================

if (!function_exists('startAppSession')) {
    function startAppSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }
}

// =====================================================
// 2. ESCAPE HTML
// =====================================================

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars(
            (string) ($value ?? ''),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}

// =====================================================
// 3. FORMAT RUPIAH
// =====================================================

if (!function_exists('rupiah')) {
    function rupiah(mixed $angka): string
    {
        return 'Rp ' . number_format(
            (float) $angka,
            0,
            ',',
            '.'
        );
    }
}

// =====================================================
// 4. REDIRECT
// =====================================================

if (!function_exists('redirect')) {
    function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }
}

// =====================================================
// 5. CEK REQUEST POST
// =====================================================

if (!function_exists('isPost')) {
    function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }
}

// =====================================================
// 6. AMBIL DATA POST
// =====================================================

if (!function_exists('post')) {
    function post(string $key, mixed $default = ''): mixed
    {
        return $_POST[$key] ?? $default;
    }
}

// =====================================================
// 7. AMBIL DATA GET
// =====================================================

if (!function_exists('get')) {
    function get(string $key, mixed $default = ''): mixed
    {
        return $_GET[$key] ?? $default;
    }
}

// =====================================================
// 8. TOKEN CSRF
// =====================================================

if (!function_exists('csrfToken')) {
    function csrfToken(): string
    {
        startAppSession();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );
        }

        return $_SESSION['csrf_token'];
    }
}

// =====================================================
// 9. FIELD CSRF
// =====================================================

if (!function_exists('csrfField')) {
    function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' .
            e(csrfToken()) .
            '">';
    }
}

// =====================================================
// 10. VERIFIKASI CSRF
// =====================================================

if (!function_exists('verifyCsrf')) {
    function verifyCsrf(?string $token): bool
    {
        startAppSession();

        if (
            empty($_SESSION['csrf_token']) ||
            !is_string($token)
        ) {
            return false;
        }

        return hash_equals(
            $_SESSION['csrf_token'],
            $token
        );
    }
}

// =====================================================
// 11. FLASH MESSAGE
// =====================================================

if (!function_exists('setFlash')) {
    function setFlash(
        string $type,
        string $message
    ): void {
        startAppSession();

        $_SESSION['flash_message'] = [
            'type' => $type,
            'message' => $message
        ];
    }
}

// =====================================================
// 12. AMBIL FLASH MESSAGE
// =====================================================

if (!function_exists('getFlash')) {
    function getFlash(): ?array
    {
        startAppSession();

        if (!isset($_SESSION['flash_message'])) {
            return null;
        }

        $flash = $_SESSION['flash_message'];

        unset($_SESSION['flash_message']);

        return is_array($flash) ? $flash : null;
    }
}

// =====================================================
// 13. TAMPILKAN FLASH MESSAGE
// =====================================================

if (!function_exists('showFlash')) {
    function showFlash(): string
    {
        $flash = getFlash();

        if (!$flash) {
            return '';
        }

        $allowedTypes = [
            'success',
            'error',
            'warning',
            'info'
        ];

        $type = in_array(
            $flash['type'] ?? '',
            $allowedTypes,
            true
        ) ? $flash['type'] : 'info';

        $message = e($flash['message'] ?? '');

        return '<div class="alert alert-' . $type .
            '" role="alert">' . $message . '</div>';
    }
}

// =====================================================
// 14. FORMAT TANGGAL INDONESIA
// =====================================================

if (!function_exists('tanggalIndonesia')) {
    function tanggalIndonesia(?string $tanggal): string
    {
        if (!$tanggal) {
            return '-';
        }

        $timestamp = strtotime($tanggal);

        if ($timestamp === false) {
            return '-';
        }

        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember'
        ];

        return date('d', $timestamp) . ' ' .
            $bulan[(int) date('n', $timestamp)] . ' ' .
            date('Y', $timestamp);
    }
}

// =====================================================
// 15. FORMAT TANGGAL DAN JAM
// =====================================================

if (!function_exists('waktuIndonesia')) {
    function waktuIndonesia(?string $tanggal): string
    {
        if (!$tanggal) {
            return '-';
        }

        $timestamp = strtotime($tanggal);

        if ($timestamp === false) {
            return '-';
        }

        return date('d-m-Y H:i', $timestamp);
    }
}

// =====================================================
// 16. KODE PESANAN
// =====================================================

if (!function_exists('buatKodePesanan')) {
    function buatKodePesanan(): string
    {
        return 'KR-' .
            date('Ymd') .
            '-' .
            strtoupper(bin2hex(random_bytes(3)));
    }
}

// =====================================================
// 17. NAMA FILE AMAN
// =====================================================

if (!function_exists('namaFileAman')) {
    function namaFileAman(string $nama): string
    {
        $nama = strtolower(trim($nama));

        $nama = preg_replace(
            '/[^a-z0-9]+/',
            '-',
            $nama
        ) ?? '';

        return trim($nama, '-');
    }
}

// =====================================================
// 18. VALIDASI EMAIL
// =====================================================

if (!function_exists('emailValid')) {
    function emailValid(string $email): bool
    {
        return filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        ) !== false;
    }
}

// =====================================================
// 19. VALIDASI TELEPON
// =====================================================

if (!function_exists('teleponValid')) {
    function teleponValid(string $nomor): bool
    {
        $nomor = preg_replace(
            '/[\s\-+]/',
            '',
            $nomor
        );

        return is_string($nomor) &&
            preg_match('/^[0-9]{8,15}$/', $nomor) === 1;
    }
}

// =====================================================
// 20. HITUNG PERSENTASE
// =====================================================

if (!function_exists('persentase')) {
    function persentase(
        mixed $nilai,
        mixed $total
    ): float {
        if ((float) $total <= 0) {
            return 0;
        }

        return round(
            ((float) $nilai / (float) $total) * 100,
            2
        );
    }
}

// =====================================================
// 21. LABEL STATUS PESANAN DAN MEJA
// =====================================================

if (!function_exists('labelStatus')) {
    function labelStatus(string $status): string
    {
        $labels = [
            'pending' => 'Menunggu',
            'processing' => 'Diproses',
            'preparing' => 'Sedang Dibuat',
            'ready' => 'Siap Diambil',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'paid' => 'Lunas',
            'failed' => 'Gagal',
            'refunded' => 'Dikembalikan',
            'available' => 'Tersedia',
            'occupied' => 'Terisi',
            'waiting_payment' => 'Menunggu Pembayaran',
            'cleaning' => 'Sedang Dibersihkan'
        ];

        return $labels[$status] ?? ucfirst($status);
    }
}

// =====================================================
// 22. DATA PENGGUNA LOGIN
// =====================================================

if (!function_exists('userData')) {
    function userData(): array
    {
        startAppSession();

        return [
            'id' => $_SESSION['user_id'] ?? null,
            'nama' => $_SESSION['nama'] ?? '',
            'username' => $_SESSION['username'] ?? '',
            'role' => $_SESSION['role'] ?? '',
            'branch_id' => $_SESSION['branch_id'] ?? null
        ];
    }
}

// =====================================================
// 23. CEK ROLE ADMIN
// =====================================================

if (!function_exists('isAdmin')) {
    function isAdmin(): bool
    {
        startAppSession();

        return in_array(
            $_SESSION['role'] ?? '',
            [
                'super_admin',
                'admin',
                'admin_cabang'
            ],
            true
        );
    }
}

// =====================================================
// 24. CEK STOK
// =====================================================

if (!function_exists('stokTersedia')) {
    function stokTersedia(int $stok): bool
    {
        return $stok > 0;
    }
}

// =====================================================
// 25. LABEL STOK
// =====================================================

if (!function_exists('labelStok')) {
    function labelStok(int $stok): string
    {
        if ($stok <= 0) {
            return 'Habis';
        }

        if ($stok <= 5) {
            return 'Stok Menipis';
        }

        return 'Tersedia';
    }
}

// =====================================================
// 26. HITUNG SUBTOTAL
// =====================================================

if (!function_exists('hitungSubtotal')) {
    function hitungSubtotal(
        float $harga,
        int $jumlah
    ): float {
        if ($harga < 0 || $jumlah < 0) {
            return 0;
        }

        return $harga * $jumlah;
    }
}

// =====================================================
// 27. HITUNG TOTAL
// =====================================================

if (!function_exists('hitungTotal')) {
    function hitungTotal(
        float $subtotal,
        float $diskon = 0,
        float $pajak = 0
    ): float {
        $total = $subtotal - $diskon + $pajak;

        return max(0, $total);
    }
}

// =====================================================
// 28. GENERATE TOKEN ACAK
// =====================================================

if (!function_exists('buatToken')) {
    function buatToken(int $panjang = 32): string
    {
        $panjang = max(16, min($panjang, 128));

        return bin2hex(
            random_bytes((int) ceil($panjang / 2))
        );
    }
}

// =====================================================
// 29. FORMAT UKURAN FILE
// =====================================================

if (!function_exists('formatUkuranFile')) {
    function formatUkuranFile(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB'];

        $index = (int) floor(
            log($bytes, 1024)
        );

        $index = min($index, count($units) - 1);

        return round(
            $bytes / (1024 ** $index),
            2
        ) . ' ' . $units[$index];
    }
}

// =====================================================
// 30. POTONG TEKS
// =====================================================

if (!function_exists('potongTeks')) {
    function potongTeks(
        string $teks,
        int $panjang = 100
    ): string {
        $teks = trim($teks);

        if (mb_strlen($teks, 'UTF-8') <= $panjang) {
            return $teks;
        }

        return mb_substr(
            $teks,
            0,
            $panjang,
            'UTF-8'
        ) . '...';
    }
}

// =====================================================
// 31. VALIDASI ANGKA
// =====================================================

if (!function_exists('angkaValid')) {
    function angkaValid(mixed $angka): bool
    {
        return filter_var(
            $angka,
            FILTER_VALIDATE_INT
        ) !== false;
    }
}

// =====================================================
// 32. VALIDASI HARGA
// =====================================================

if (!function_exists('hargaValid')) {
    function hargaValid(mixed $harga): bool
    {
        return is_numeric($harga)
            && (float) $harga >= 0;
    }
}

// =====================================================
// 33. WAKTU SEKARANG
// =====================================================

if (!function_exists('waktuSekarang')) {
    function waktuSekarang(): string
    {
        return date('Y-m-d H:i:s');
    }
}

// =====================================================
// 34. URL DASAR PROYEK
// =====================================================

if (!function_exists('baseUrl')) {
    function baseUrl(): string
    {
        return '/kala_rasa_sistem';
    }
}

// =====================================================
// 35. URL ASSET
// =====================================================

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return baseUrl() . '/assets/' .
            ltrim($path, '/');
    }
}

// =====================================================
// 36. SELESAI
// =====================================================