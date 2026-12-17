<?php
declare(strict_types=1);

/**
 * KALA RASA COFFEE & BISTRO
 * FILE: register.php
 * SISTEM REGISTRASI PELANGGAN
 */

// ==========================================
// 1. SESSION DAN KONEKSI DATABASE
// ==========================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (!isset($conn) && function_exists('getDatabase')) {
    $conn = getDatabase();
}

// Jika sudah login, arahkan sesuai role.
guestOnly();

// ==========================================
// 2. FUNGSI ESCAPE
// ==========================================

function registerEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// ==========================================
// 3. CSRF TOKEN
// ==========================================

if (empty($_SESSION['register_csrf'])) {
    $_SESSION['register_csrf'] = bin2hex(random_bytes(32));
}

// ==========================================
// 4. VARIABEL
// ==========================================

$error = '';
$nama = '';
$username = '';

// ==========================================
// 5. PROSES REGISTRASI
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim((string)($_POST['nama'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));

    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    // --------------------------------------
    // VALIDASI CSRF
    // --------------------------------------

    if (
        !is_string($csrf) ||
        !hash_equals($_SESSION['register_csrf'], $csrf)
    ) {
        $error = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    }

    // --------------------------------------
    // VALIDASI INPUT
    // --------------------------------------

    elseif (
        $nama === '' ||
        $username === '' ||
        !is_string($password) ||
        !is_string($konfirmasi)
    ) {
        $error = 'Semua kolom wajib diisi.';
    }

    elseif (strlen($nama) > 100) {
        $error = 'Nama maksimal 100 karakter.';
    }

    elseif (
        strlen($username) < 3 ||
        strlen($username) > 50 ||
        !preg_match('/^[a-zA-Z0-9_.-]+$/', $username)
    ) {
        $error = 'Username harus 3-50 karakter dan hanya boleh menggunakan huruf, angka, titik, garis bawah, atau tanda hubung.';
    }

    elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    }

    elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama.';
    }

    elseif (!isset($conn) || !($conn instanceof mysqli)) {
        $error = 'Koneksi database tidak tersedia.';
    }

    // --------------------------------------
    // SIMPAN AKUN
    // --------------------------------------

    else {

        try {

            // Periksa username duplikat.
            $check = $conn->prepare("
                SELECT id
                FROM users
                WHERE username = ?
                LIMIT 1
            ");

            $check->bind_param('s', $username);
            $check->execute();

            $result = $check->get_result();
            $existingUser = $result->fetch_assoc();

            $check->close();

            if ($existingUser) {

                $error = 'Username sudah digunakan. Silakan pilih username lain.';

            } else {

                // Hash password.
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                if ($passwordHash === false) {
                    throw new RuntimeException('Password hashing gagal.');
                }

                // Registrasi hanya untuk pelanggan.
                // Role tidak diambil dari input pengguna.
                $stmt = $conn->prepare("
                    INSERT INTO users
                    (
                        nama,
                        username,
                        password,
                        role,
                        branch_id
                    )
                    VALUES (?, ?, ?, 'pelanggan', NULL)
                ");

                $stmt->bind_param(
                    'sss',
                    $nama,
                    $username,
                    $passwordHash
                );

                $stmt->execute();
                $stmt->close();

                // Regenerasi token.
                $_SESSION['register_csrf'] = bin2hex(random_bytes(32));

                // Redirect ke login.
                header('Location: login.php?registered=1');
                exit;
            }

        } catch (mysqli_sql_exception $e) {

            error_log(
                'KALA RASA REGISTER ERROR: ' . $e->getMessage()
            );

            if ((int)$e->getCode() === 1062) {
                $error = 'Username sudah digunakan.';
            } else {
                $error = 'Registrasi gagal. Periksa konfigurasi database.';
            }

        } catch (Throwable $e) {

            error_log(
                'KALA RASA REGISTER ERROR: ' . $e->getMessage()
            );

            $error = 'Terjadi kesalahan sistem. Silakan coba kembali.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Akun | KALA RASA Coffee & Bistro</title>

    <!-- GOOGLE FONT -->

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet">

    <!-- FONT AWESOME -->

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
    :root {
        --coffee: #38251e;
        --coffee-light: #654633;
        --cream: #f8f1e7;
        --white: #fffdf9;
        --caramel: #c99a69;
        --gold: #e7c39c;
        --text: #392920;
        --muted: #948274;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        min-height: 100vh;
        font-family: 'DM Sans', sans-serif;
        color: var(--text);

        background:
            radial-gradient(circle at 10% 15%,
                #ead6bd 0,
                transparent 30%),
            radial-gradient(circle at 90% 85%,
                #e9d5bd 0,
                transparent 30%),
            var(--cream);

        display: flex;
        justify-content: center;
        align-items: center;
        padding: 25px;
    }

    .wrapper {
        width: 100%;
        max-width: 1050px;
        min-height: 650px;

        display: grid;
        grid-template-columns: 1fr 1fr;

        background: var(--white);
        border-radius: 25px;
        overflow: hidden;

        box-shadow:
            0 25px 80px rgba(56, 37, 30, .16);

        animation: enter .7s ease;
    }

    @keyframes enter {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* WELCOME PANEL */

    .welcome {
        display: flex;
        flex-direction: column;
        justify-content: space-between;

        padding: 45px;
        color: white;

        background:
            linear-gradient(180deg,
                rgba(43, 28, 21, .60),
                rgba(43, 28, 21, .92)),
            url('https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=1200&q=85') center/cover no-repeat;
    }

    .brand {
        font-family: 'Playfair Display', serif;
        font-size: 23px;
        letter-spacing: 2px;
    }

    .brand i {
        color: var(--gold);
        margin-right: 10px;
    }

    .welcome-content small {
        color: var(--gold);
        letter-spacing: 4px;
        font-weight: 700;
        font-size: 11px;
    }

    .welcome-content h1 {
        font-family: 'Playfair Display', serif;
        font-size: 43px;
        line-height: 1.3;
        margin: 20px 0;
    }

    .welcome-content h1 span {
        color: var(--gold);
        font-style: italic;
    }

    .welcome-content p {
        color: #eee0d1;
        font-size: 14px;
        line-height: 1.9;
        max-width: 360px;
    }

    .welcome-footer {
        color: #d5c2b0;
        font-size: 11px;
    }

    /* FORM PANEL */

    .form-panel {
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 45px 50px;
    }

    .form-content {
        width: 100%;
        max-width: 380px;
    }

    .heading {
        margin-bottom: 25px;
    }

    .heading .emoji {
        font-size: 35px;
        margin-bottom: 12px;
    }

    .heading h2 {
        font-family: 'Playfair Display', serif;
        font-size: 32px;
        color: var(--coffee);
        margin-bottom: 8px;
    }

    .heading p {
        color: var(--muted);
        font-size: 13px;
        line-height: 1.7;
    }

    /* ALERT */

    .alert {
        padding: 13px 15px;
        border-radius: 10px;
        margin-bottom: 18px;
        font-size: 12px;
        line-height: 1.6;
    }

    .alert.error {
        background: #fff0ec;
        color: #b64c37;
        border: 1px solid #f2d2c8;
    }

    /* INPUT */

    .form-group {
        margin-bottom: 17px;
    }

    .form-group label {
        display: block;
        color: var(--coffee);
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .input-box {
        position: relative;
    }

    .input-box>i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #a58a73;
        pointer-events: none;
    }

    .input-box input {
        width: 100%;
        height: 49px;
        padding: 0 45px;

        border: 1.5px solid #eadfd2;
        border-radius: 10px;

        background: #fffdf9;
        outline: none;

        font-family: inherit;
        font-size: 13px;
        color: var(--coffee);

        transition: .3s;
    }

    .input-box input:focus {
        border-color: var(--caramel);

        box-shadow:
            0 0 0 4px rgba(201, 154, 105, .12);
    }

    .toggle-password {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);

        border: none;
        background: transparent;
        color: #a58a73;

        cursor: pointer;
        padding: 8px;
    }

    /* BUTTON */

    .submit {
        width: 100%;
        height: 52px;

        border: none;
        border-radius: 10px;

        background:
            linear-gradient(135deg,
                #654633,
                #38251e);

        color: white;
        font-family: inherit;
        font-size: 14px;
        font-weight: 700;

        cursor: pointer;
        transition: .3s;
        margin-top: 5px;
    }

    .submit:hover {
        transform: translateY(-2px);

        box-shadow:
            0 10px 22px rgba(56, 37, 30, .22);
    }

    .submit i {
        margin-left: 8px;
    }

    /* FOOTER */

    .footer {
        text-align: center;
        margin-top: 22px;

        color: #a09184;
        font-size: 12px;
        line-height: 2;
    }

    .footer a {
        color: #9a704a;
        font-weight: 700;
        text-decoration: none;
    }

    .footer a:hover {
        color: var(--coffee);
    }

    /* RESPONSIVE */

    @media(max-width:800px) {

        .wrapper {
            max-width: 500px;
            grid-template-columns: 1fr;
        }

        .welcome {
            min-height: 240px;
            padding: 28px;
        }

        .welcome-content {
            margin-top: 35px;
        }

        .welcome-content h1 {
            font-size: 30px;
        }

        .form-panel {
            padding: 40px 30px;
        }
    }

    @media(max-width:480px) {

        body {
            padding: 15px;
        }

        .wrapper {
            border-radius: 18px;
        }

        .welcome {
            min-height: 220px;
            padding: 23px;
        }

        .welcome-content h1 {
            font-size: 27px;
        }

        .form-panel {
            padding: 32px 22px;
        }

        .heading h2 {
            font-size: 28px;
        }
    }

    @media(prefers-reduced-motion: reduce) {

        *,
        *::before,
        *::after {
            animation-duration: .01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: .01ms !important;
        }
    }
    </style>

</head>

<body>

    <main class="wrapper">

        <!-- WELCOME -->

        <section class="welcome">

            <div class="brand">
                <i class="fa-solid fa-mug-hot"></i>
                KALA RASA
            </div>

            <div class="welcome-content">

                <small>COFFEE & BISTRO</small>

                <h1>
                    Mulai Cerita
                    <br>
                    <span>Rasa Baru.</span>
                </h1>

                <p>
                    Bergabunglah bersama KALA RASA
                    dan nikmati pengalaman memesan
                    makanan serta minuman favorit Anda.
                </p>

            </div>

            <div class="welcome-footer">
                &copy; <?= date('Y') ?> KALA RASA Coffee & Bistro.
            </div>

        </section>

        <!-- REGISTER FORM -->

        <section class="form-panel">

            <div class="form-content">

                <div class="heading">

                    <div class="emoji">☕</div>

                    <h2>Buat Akun</h2>

                    <p>
                        Daftarkan diri Anda untuk mulai
                        menikmati layanan KALA RASA.
                    </p>

                </div>

                <?php if ($error !== ''): ?>

                <div class="alert error">
                    <i class="fa-solid fa-circle-exclamation"></i>

                    <?= registerEscape($error) ?>
                </div>

                <?php endif; ?>

                <form method="POST" action="register.php">

                    <input type="hidden" name="csrf_token" value="<?= registerEscape($_SESSION['register_csrf']) ?>">

                    <!-- NAMA -->

                    <div class="form-group">

                        <label for="nama">
                            Nama Lengkap
                        </label>

                        <div class="input-box">

                            <i class="fa-solid fa-user"></i>

                            <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap"
                                value="<?= registerEscape($nama) ?>" maxlength="100" autocomplete="name" required>

                        </div>

                    </div>

                    <!-- USERNAME -->

                    <div class="form-group">

                        <label for="username">
                            Username
                        </label>

                        <div class="input-box">

                            <i class="fa-solid fa-at"></i>

                            <input type="text" id="username" name="username" placeholder="Buat username"
                                value="<?= registerEscape($username) ?>" minlength="3" maxlength="50"
                                autocomplete="username" required>

                        </div>

                    </div>

                    <!-- PASSWORD -->

                    <div class="form-group">

                        <label for="password">
                            Password
                        </label>

                        <div class="input-box">

                            <i class="fa-solid fa-lock"></i>

                            <input type="password" id="password" name="password" placeholder="Minimal 8 karakter"
                                minlength="8" autocomplete="new-password" required>

                            <button type="button" class="toggle-password" data-target="password"
                                aria-label="Lihat password">

                                <i class="fa-solid fa-eye"></i>

                            </button>

                        </div>

                    </div>

                    <!-- KONFIRMASI PASSWORD -->

                    <div class="form-group">

                        <label for="konfirmasi_password">
                            Konfirmasi Password
                        </label>

                        <div class="input-box">

                            <i class="fa-solid fa-shield-halved"></i>

                            <input type="password" id="konfirmasi_password" name="konfirmasi_password"
                                placeholder="Ulangi password" minlength="8" autocomplete="new-password" required>

                            <button type="button" class="toggle-password" data-target="konfirmasi_password"
                                aria-label="Lihat konfirmasi password">

                                <i class="fa-solid fa-eye"></i>

                            </button>

                        </div>

                    </div>

                    <!-- SUBMIT -->

                    <button type="submit" class="submit">

                        Daftar Sekarang

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>

                </form>

                <!-- FOOTER -->

                <div class="footer">

                    Sudah memiliki akun?

                    <a href="login.php">
                        Login sekarang
                    </a>

                    <p>
                        <a href="index.php">
                            <i class="fa-solid fa-arrow-left"></i>
                            Kembali ke Beranda
                        </a>
                    </p>

                </div>

            </div>

        </section>

    </main>

    <!-- JAVASCRIPT -->

    <script>
    document.querySelectorAll('.toggle-password').forEach(button => {

        button.addEventListener('click', function() {

            const input = document.getElementById(
                this.dataset.target
            );

            const icon = this.querySelector('i');

            if (input.type === 'password') {

                input.type = 'text';

                icon.classList.replace(
                    'fa-eye',
                    'fa-eye-slash'
                );

            } else {

                input.type = 'password';

                icon.classList.replace(
                    'fa-eye-slash',
                    'fa-eye'
                );

            }

        });

    });
    </script>

</body>

</html>