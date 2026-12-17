<?php
declare(strict_types=1);

$isLoggedIn = function_exists('isLoggedIn')
    ? isLoggedIn()
    : false;

$namaPengguna = $_SESSION['nama'] ?? 'Pengguna';
?>

<header>
    <div class="logo">
        <div class="logo-icon">
            <i class="fa-solid fa-mug-hot"></i>
        </div>

        <h2>KALA RASA</h2>
        <span>COFFEE & BISTRO</span>
    </div>

    <nav>
        <a href="#home" class="active">
            <i class="fa-solid fa-house"></i>
            <span>Beranda</span>
        </a>

        <a href="#about">
            <i class="fa-solid fa-circle-info"></i>
            <span>Tentang</span>
        </a>

        <a href="#menu">
            <i class="fa-solid fa-mug-saucer"></i>
            <span>Menu</span>
        </a>

        <a href="#branches">
            <i class="fa-solid fa-location-dot"></i>
            <span>Cabang</span>
        </a>

        <a href="#contact">
            <i class="fa-solid fa-phone"></i>
            <span>Kontak</span>
        </a>
    </nav>

    <div class="sidebar-bottom">
        <?php if ($isLoggedIn): ?>
        <p>
            Selamat datang,
            <span class="user-name">
                <?= htmlspecialchars(
                        (string) $namaPengguna,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
            </span>
        </p>

        <a href="logout.php" class="login-btn logout-btn">
            <i class="fa-solid fa-right-from-bracket"></i>
            Keluar
        </a>
        <?php else: ?>
        <p>
            Selamat datang di KALA RASA.
            <br>
            Silakan masuk untuk melanjutkan.
        </p>

        <a href="login.php" class="login-btn">
            <i class="fa-solid fa-user"></i>
            Login
        </a>
        <?php endif; ?>
    </div>
</header>