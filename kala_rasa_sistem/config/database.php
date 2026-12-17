<?php
declare(strict_types=1);

/**
 * KALA RASA COFFEE & BISTRO
 * FILE: config/database.php
 * FUNGSI: KONEKSI DATABASE
 */

// ==========================================
// 1. KONFIGURASI DATABASE
// ==========================================

if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}

if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}

if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}

if (!defined('DB_NAME')) {
    define('DB_NAME', 'kala_rasa_sistem');
}

// ==========================================
// 2. KONEKSI DATABASE
// ==========================================

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $conn = new mysqli(
        DB_HOST,
        DB_USER,
        DB_PASS,
        DB_NAME
    );

    $conn->set_charset('utf8mb4');

} catch (mysqli_sql_exception $e) {

    error_log('KALA RASA DATABASE ERROR: ' . $e->getMessage());

    http_response_code(500);

    exit('Koneksi database gagal. Silakan periksa konfigurasi database.');

}

// ==========================================
// 3. FUNGSI DATABASE
// ==========================================

if (!function_exists('getDatabase')) {

    function getDatabase(): mysqli
    {
        global $conn;

        if (!isset($conn) || !($conn instanceof mysqli)) {
            throw new RuntimeException(
                'Koneksi database tidak tersedia.'
            );
        }

        return $conn;
    }

}