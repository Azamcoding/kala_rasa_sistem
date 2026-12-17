<?php
declare(strict_types=1);

/**
 * KALA RASA COFFEE & BISTRO
 * FILE: login.php
 */

// ==========================================
// 1. SESSION DAN FILE UTAMA
// ==========================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Pastikan koneksi database tersedia.
if (!isset($conn) && function_exists('getDatabase')) {
    $conn = getDatabase();
}

// ==========================================
// 2. JIKA SUDAH LOGIN, REDIRECT
// ==========================================

guestOnly();

// ==========================================
// 3. CSRF TOKEN
// ==========================================

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

// ==========================================
// 4. VARIABEL
// ==========================================

$error = '';
$success = '';
$username = '';

if (isset($_GET['registered'])) {
    $success = 'Pendaftaran berhasil. Silakan login.';
}

// ==========================================
// 5. PROSES LOGIN
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim((string)($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['login_csrf'], $csrfToken)
    ) {
        $error = 'Permintaan tidak valid. Silakan muat ulang halaman.';

    } elseif (
        $username === '' ||
        !is_string($password) ||
        $password === ''
    ) {
        $error = 'Username dan password wajib diisi.';

    } elseif (!isset($conn) || !($conn instanceof mysqli)) {
        $error = 'Koneksi database tidak tersedia. Periksa config/database.php.';

    } else {

        try {

            $stmt = $conn->prepare("
                SELECT
                    id,
                    nama,
                    username,
                    password,
                    role,
                    branch_id
                FROM users
                WHERE username = ?
                LIMIT 1
            ");

            $stmt->bind_param('s', $username);
            $stmt->execute();

            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            $stmt->close();

            if ($user && password_verify($password, (string)$user['password'])) {

                // Cegah session fixation.
                session_regenerate_id(true);

                // Simpan identitas pengguna.
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['nama'] = (string)$user['nama'];
                $_SESSION['username'] = (string)$user['username'];
                $_SESSION['role'] = (string)$user['role'];
                $_SESSION['branch_id'] = $user['branch_id'] !== null
                    ? (int)$user['branch_id']
                    : null;

                $_SESSION['login_time'] = time();

                // Buat ulang token CSRF.
                $_SESSION['login_csrf'] = bin2hex(random_bytes(32));

                // Redirect menggunakan auth.php.
                redirectByRole();

            } else {

                $error = 'Username atau password tidak sesuai.';

            }

        } catch (Throwable $e) {

            error_log('KALA RASA LOGIN ERROR: ' . $e->getMessage());

            $error = 'Terjadi kesalahan sistem. Periksa konfigurasi database.';

        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | KALA RASA Coffee & Bistro</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet">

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
            radial-gradient(circle at 10% 15%, #ead6bd 0, transparent 30%),
            radial-gradient(circle at 90% 85%, #e9d5bd 0, transparent 30%),
            var(--cream);
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 25px;
    }

    .decoration {
        position: fixed;
        border-radius: 50%;
        pointer-events: none;
        animation: float 8s ease-in-out infinite;
    }

    .decoration.one {
        width: 230px;
        height: 230px;
        background: rgba(201, 154, 105, .12);
        top: -70px;
        left: -60px;
    }

    .decoration.two {
        width: 300px;
        height: 300px;
        background: rgba(101, 70, 51, .08);
        bottom: -120px;
        right: -70px;
        animation-delay: 2s;
    }

    @keyframes float {
        50% {
            transform: translateY(-25px);
        }
    }

    .login-wrapper {
        position: relative;
        z-index: 2;
        width: 100%;
        max-width: 1050px;
        min-height: 620px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        background: var(--white);
        border-radius: 25px;
        overflow: hidden;
        box-shadow: 0 25px 80px rgba(56, 37, 30, .16);
        animation: enter .7s ease;
    }

    @keyframes enter {
        from {
            opacity: 0;
            transform: translateY(25px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .welcome-panel {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 45px;
        color: white;
        background:
            linear-gradient(180deg, rgba(43, 28, 21, .60), rgba(43, 28, 21, .92)),
            url('https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=1200&q=85') center/cover no-repeat;
    }

    .welcome-brand i {
        color: var(--gold);
        font-size: 28px;
        margin-right: 10px;
    }

    .welcome-brand span {
        font-family: 'Playfair Display', serif;
        font-size: 23px;
        letter-spacing: 2px;
    }

    .welcome-content small {
        color: var(--gold);
        letter-spacing: 4px;
        font-size: 11px;
        font-weight: 700;
    }

    .welcome-content h1 {
        font-family: 'Playfair Display', serif;
        font-size: 43px;
        line-height: 1.25;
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

    .form-panel {
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 55px 50px;
    }

    .form-content {
        width: 100%;
        max-width: 370px;
    }

    .form-heading {
        margin-bottom: 30px;
    }

    .form-heading .emoji {
        display: inline-block;
        font-size: 37px;
        margin-bottom: 18px;
        animation: cup 3s ease-in-out infinite;
    }

    @keyframes cup {
        50% {
            transform: rotate(5deg) translateY(-7px);
        }
    }

    .form-heading h2 {
        font-family: 'Playfair Display', serif;
        font-size: 32px;
        color: var(--coffee);
        margin-bottom: 10px;
    }

    .form-heading p {
        color: var(--muted);
        font-size: 13px;
        line-height: 1.7;
    }

    .alert {
        padding: 13px 15px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-size: 12px;
        line-height: 1.6;
    }

    .alert.error {
        background: #fff0ec;
        color: #b64c37;
        border: 1px solid #f2d2c8;
    }

    .alert.success {
        background: #edf8ef;
        color: #3c8250;
        border: 1px solid #d1e8d6;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        color: var(--coffee);
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 9px;
    }

    .input-box {
        position: relative;
    }

    .input-box>i {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #a58a73;
        font-size: 14px;
        pointer-events: none;
    }

    .input-box input {
        width: 100%;
        height: 52px;
        padding: 0 52px 0 45px;
        border: 1.5px solid #eadfd2;
        border-radius: 11px;
        background: #fffdf9;
        outline: none;
        font-family: inherit;
        font-size: 13px;
        color: var(--coffee);
        transition: .3s;
    }

    .input-box input:focus {
        border-color: var(--caramel);
        box-shadow: 0 0 0 4px rgba(201, 154, 105, .12);
        background: white;
    }

    .toggle-password {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        width: 38px;
        height: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f4e9dc;
        border: none;
        border-radius: 50%;
        cursor: pointer;
        font-size: 21px;
    }

    .login-submit {
        width: 100%;
        height: 53px;
        border: none;
        border-radius: 11px;
        background: linear-gradient(135deg, #654633, #38251e);
        color: white;
        font-family: inherit;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        transition: .3s;
    }

    .login-submit:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 22px rgba(56, 37, 30, .22);
    }

    .login-submit i {
        margin-left: 9px;
    }

    .form-footer {
        text-align: center;
        margin-top: 28px;
    }

    .form-footer p {
        color: #a09184;
        font-size: 11px;
        line-height: 1.8;
    }

    .form-footer a {
        color: #9a704a;
        font-weight: 700;
        text-decoration: none;
    }

    .form-footer a:hover {
        color: var(--coffee);
    }

    @media(max-width:800px) {
        .login-wrapper {
            max-width: 500px;
            grid-template-columns: 1fr;
        }

        .welcome-panel {
            min-height: 260px;
            padding: 30px;
        }

        .welcome-content {
            margin-top: 45px;
        }

        .welcome-content h1 {
            font-size: 32px;
        }

        .welcome-footer {
            margin-top: 25px;
        }

        .form-panel {
            padding: 45px 35px;
        }
    }

    @media(max-width:480px) {
        body {
            padding: 15px;
        }

        .login-wrapper {
            border-radius: 18px;
        }

        .welcome-panel {
            min-height: 230px;
            padding: 25px;
        }

        .welcome-brand span {
            font-size: 19px;
        }

        .welcome-content h1 {
            font-size: 28px;
        }

        .form-panel {
            padding: 35px 23px;
        }

        .form-heading h2 {
            font-size: 28px;
        }
    }

    @media(prefers-reduced-motion:reduce) {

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

    <div class="decoration one"></div>
    <div class="decoration two"></div>

    <main class="login-wrapper">

        <section class="welcome-panel">

            <div class="welcome-brand">
                <i class="fa-solid fa-mug-hot"></i>
                <span>KALA RASA</span>
            </div>

            <div class="welcome-content">
                <small>COFFEE & BISTRO</small>

                <h1>
                    Setiap Rasa
                    <br>
                    Punya <span>Cerita.</span>
                </h1>

                <p>
                    Selamat datang kembali di KALA RASA.
                    Masuk ke akun Anda untuk menikmati
                    pengalaman dan layanan terbaik kami.
                </p>
            </div>

            <div class="welcome-footer">
                <p>
                    &copy; <?= date('Y') ?> KALA RASA Coffee & Bistro.
                </p>
            </div>

        </section>

        <section class="form-panel">

            <div class="form-content">

                <div class="form-heading">
                    <div class="emoji">☕</div>

                    <h2>Selamat Datang!</h2>

                    <p>
                        Silakan masuk menggunakan akun
                        KALA RASA Anda.
                    </p>
                </div>

                <?php if ($error !== ''): ?>
                <div class="alert error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php endif; ?>

                <?php if ($success !== ''): ?>
                <div class="alert success">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="login.php" autocomplete="on">

                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                    <div class="form-group">

                        <label for="username">Username</label>

                        <div class="input-box">
                            <i class="fa-solid fa-user"></i>

                            <input type="text" id="username" name="username" placeholder="Masukkan username"
                                value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" autocomplete="username"
                                maxlength="50" required>
                        </div>

                    </div>

                    <div class="form-group">

                        <label for="password">Password</label>

                        <div class="input-box">
                            <i class="fa-solid fa-lock"></i>

                            <input type="password" id="password" name="password" placeholder="Masukkan password"
                                autocomplete="current-password" required>

                            <button type="button" class="toggle-password" id="togglePassword"
                                aria-label="Lihat password" aria-pressed="false">🤭</button>
                        </div>

                    </div>

                    <button type="submit" class="login-submit">
                        Masuk Sekarang
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>

                </form>

                <div class="form-footer">

                    <p>
                        Belum memiliki akun?
                        <a href="register.php">Daftar sekarang</a>
                    </p>

                    <p style="margin-top:12px;">
                        <a href="index.php">
                            <i class="fa-solid fa-arrow-left"></i>
                            Kembali ke Beranda
                        </a>
                    </p>

                </div>

            </div>

        </section>

    </main>

    <script>
    const passwordInput = document.getElementById('password');
    const togglePassword = document.getElementById('togglePassword');

    togglePassword.addEventListener('click', function() {

        const isHidden = passwordInput.type === 'password';

        if (isHidden) {
            passwordInput.type = 'text';
            this.textContent = '😤';
            this.setAttribute('aria-label', 'Sembunyikan password');
            this.setAttribute('aria-pressed', 'true');
        } else {
            passwordInput.type = 'password';
            this.textContent = '🤭';
            this.setAttribute('aria-label', 'Lihat password');
            this.setAttribute('aria-pressed', 'false');
        }
    });

    document.querySelectorAll('.input-box input').forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('focused');
        });

        input.addEventListener('blur', function() {
            this.parentElement.classList.remove('focused');
        });
    });
    </script>

</body>

</html>