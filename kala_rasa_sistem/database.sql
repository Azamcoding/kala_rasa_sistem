
-- =====================================================
-- KALA RASA COFFEE & BISTRO
-- DATABASE: kala_rasa_sistem
-- =====================================================

CREATE DATABASE IF NOT EXISTS kala_rasa_sistem
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE kala_rasa_sistem;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS voucher_usage;
DROP TABLE IF EXISTS game_scores;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS order_cancellations;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS menus;
DROP TABLE IF EXISTS menu_categories;
DROP TABLE IF EXISTS vouchers;
DROP TABLE IF EXISTS dining_tables;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS branches;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- 1. TABEL CABANG
-- =====================================================

CREATE TABLE branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_cabang VARCHAR(100) NOT NULL,
    alamat TEXT,
    nomor_telepon VARCHAR(20),
    status TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO branches (nama_cabang, alamat, nomor_telepon, status)
VALUES
('KALA RASA Utama', 'Alamat kedai utama', '080000000001', 1),
('KALA RASA Cabang', 'Alamat kedai cabang', '080000000002', 1);

-- =====================================================
-- 2. TABEL USERS / AKUN LOGIN
-- =====================================================

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM(
        'super_admin',
        'admin',
        'admin_cabang',
        'kasir',
        'barista',
        'dapur',
        'pelanggan'
    ) NOT NULL DEFAULT 'pelanggan',
    branch_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_users_branch
        FOREIGN KEY (branch_id)
        REFERENCES branches(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- AKUN ADMIN AWAL
-- Username: admin
-- Password: KALAadmin123!

INSERT INTO users (nama, username, password, role, branch_id)
VALUES (
    'Administrator KALA RASA',
    'admin',
    '$2y$12$xz/gMPAKo4rsI9aX0NE/Yu9sX3kSmIBIK2Qvu.icmxKCPe802QdNm',
    'super_admin',
    1
);

-- =====================================================
-- 3. TABEL MEJA
-- =====================================================

CREATE TABLE dining_tables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    branch_id INT NOT NULL,
    nomor_meja VARCHAR(20) NOT NULL,
    area ENUM('Indoor', 'Outdoor') DEFAULT 'Indoor',
    kapasitas INT DEFAULT 4,
    status ENUM(
        'available',
        'occupied',
        'waiting_payment',
        'cleaning'
    ) DEFAULT 'available',

    CONSTRAINT fk_tables_branch
        FOREIGN KEY (branch_id)
        REFERENCES branches(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    UNIQUE KEY unique_table_branch (branch_id, nomor_meja)
) ENGINE=InnoDB;

-- 20 MEJA DI KEDAI UTAMA
INSERT INTO dining_tables (branch_id, nomor_meja, area, kapasitas)
VALUES
(1, 'M01', 'Indoor', 4),
(1, 'M02', 'Indoor', 4),
(1, 'M03', 'Indoor', 4),
(1, 'M04', 'Indoor', 4),
(1, 'M05', 'Indoor', 4),
(1, 'M06', 'Indoor', 4),
(1, 'M07', 'Indoor', 4),
(1, 'M08', 'Indoor', 4),
(1, 'M09', 'Indoor', 4),
(1, 'M10', 'Indoor', 4),
(1, 'M11', 'Outdoor', 4),
(1, 'M12', 'Outdoor', 4),
(1, 'M13', 'Outdoor', 4),
(1, 'M14', 'Outdoor', 4),
(1, 'M15', 'Outdoor', 4),
(1, 'M16', 'Outdoor', 4),
(1, 'M17', 'Outdoor', 4),
(1, 'M18', 'Outdoor', 4),
(1, 'M19', 'Outdoor', 4),
(1, 'M20', 'Outdoor', 4);

-- =====================================================
-- 4. KATEGORI MENU
-- =====================================================

CREATE TABLE menu_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO menu_categories (nama_kategori)
VALUES
('Coffee'),
('Non Coffee'),
('Food'),
('Dessert'),
('Snack');

-- =====================================================
-- 5. TABEL MENU
-- =====================================================

CREATE TABLE menus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_menu VARCHAR(150) NOT NULL,
    kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    harga DECIMAL(12,2) NOT NULL DEFAULT 0,
    gambar VARCHAR(255) DEFAULT NULL,
    stok INT NOT NULL DEFAULT 0,
    aktif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO menus
(nama_menu, kategori, deskripsi, harga, gambar, stok, aktif)
VALUES
('Signature Coffee', 'Coffee', 'Kopi khas KALA RASA', 28000, NULL, 50, 1),
('Caramel Latte', 'Coffee', 'Latte dengan rasa karamel', 32000, NULL, 50, 1),
('Chocolate Cream', 'Non Coffee', 'Minuman cokelat creamy', 30000, NULL, 50, 1),
('Classic Croissant', 'Food', 'Croissant klasik', 25000, NULL, 30, 1),
('Chicken Rice Bowl', 'Food', 'Nasi dengan ayam pilihan', 38000, NULL, 30, 1),
('Matcha Latte', 'Non Coffee', 'Matcha latte creamy', 30000, NULL, 40, 1);

-- =====================================================
-- 6. TABEL PESANAN
-- =====================================================

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT NULL,
    branch_id INT NOT NULL,
    table_id INT NULL,
    tipe_pesanan ENUM('dine_in', 'take_away') DEFAULT 'take_away',
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    diskon DECIMAL(12,2) NOT NULL DEFAULT 0,
    pajak DECIMAL(12,2) NOT NULL DEFAULT 0,
    grand_total DECIMAL(12,2) NOT NULL DEFAULT 0,
    status ENUM(
        'pending',
        'processing',
        'preparing',
        'ready',
        'completed',
        'cancelled'
    ) DEFAULT 'pending',
    catatan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_orders_customer
        FOREIGN KEY (customer_id)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT fk_orders_branch
        FOREIGN KEY (branch_id)
        REFERENCES branches(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_orders_table
        FOREIGN KEY (table_id)
        REFERENCES dining_tables(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 7. DETAIL ITEM PESANAN
-- =====================================================

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_id INT NULL,
    nama_menu VARCHAR(150) NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    harga DECIMAL(12,2) NOT NULL DEFAULT 0,
    ukuran VARCHAR(50) DEFAULT NULL,
    tingkat_gula VARCHAR(50) DEFAULT NULL,
    topping TEXT,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    catatan TEXT,

    CONSTRAINT fk_items_order
        FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_items_menu
        FOREIGN KEY (menu_id)
        REFERENCES menus(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 8. TABEL PEMBAYARAN
-- =====================================================

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    metode ENUM('cash', 'transfer', 'qris', 'debit') DEFAULT 'cash',
    jumlah_bayar DECIMAL(12,2) NOT NULL DEFAULT 0,
    jumlah_diterima DECIMAL(12,2) NOT NULL DEFAULT 0,
    kembalian DECIMAL(12,2) NOT NULL DEFAULT 0,
    status ENUM('pending', 'paid', 'failed', 'refunded')
        DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_payments_order
        FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 9. TABEL VOUCHER
-- =====================================================

CREATE TABLE vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_voucher VARCHAR(50) NOT NULL UNIQUE,
    nama_voucher VARCHAR(100) NOT NULL,
    tipe_diskon ENUM('persen', 'nominal') DEFAULT 'nominal',
    nilai_diskon DECIMAL(12,2) NOT NULL DEFAULT 0,
    minimal_pembelian DECIMAL(12,2) DEFAULT 0,
    tanggal_mulai DATE,
    tanggal_berakhir DATE,
    kuota INT DEFAULT 0,
    aktif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- 10. PEMBATALAN PESANAN
-- =====================================================

CREATE TABLE order_cancellations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    user_id INT NULL,
    alasan TEXT,
    status ENUM('pending', 'approved', 'rejected')
        DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_cancellations_order
        FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_cancellations_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 11. ULASAN PELANGGAN
-- =====================================================

CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    order_id INT NULL,
    rating TINYINT NOT NULL,
    komentar TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_reviews_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT fk_reviews_order
        FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 12. SKOR PERMAINAN
-- =====================================================

CREATE TABLE game_scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    skor INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_game_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 13. RIWAYAT PENGGUNAAN VOUCHER
-- =====================================================

CREATE TABLE voucher_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voucher_id INT NOT NULL,
    user_id INT NULL,
    order_id INT NULL,
    digunakan_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_usage_voucher
        FOREIGN KEY (voucher_id)
        REFERENCES vouchers(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_usage_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT fk_usage_order
        FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- SELESAI
-- =====================================================

SELECT 'Database KALA RASA berhasil dibuat!' AS pesan;

