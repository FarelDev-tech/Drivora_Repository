<?php
/**
 * Template Header - Drivora
 * Sistem Peminjaman Kendaraan
 * 
 * Penggunaan: require_once 'includes/header.php';
 * Sebelum include, Anda bisa mengatur variabel berikut:
 *   $pageTitle    - Judul halaman (default: 'Drivora')
 *   $bodyClass    - Class tambahan untuk tag body
 */

// Pastikan konfigurasi database dan session sudah dimuat
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/koneksi.php';
}
require_once __DIR__ . '/../config/middleware.php';

// Pengaturan default halaman
$pageTitle   = $pageTitle ?? 'Drivora — Rental Kendaraan Terpercaya';
$bodyClass   = $bodyClass ?? '';

// Ambil status login dari session
$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin    = $isLoggedIn && ($_SESSION['role'] ?? '') === 'admin';
$userName   = $_SESSION['nama_lengkap'] ?? '';
$isAdminPage = (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Drivora — Sistem peminjaman dan rental kendaraan terpercaya di Indonesia. Sewa mobil mudah, cepat, dan aman.">
    <meta name="author" content="Drivora">
    <title><?= htmlspecialchars($pageTitle) ?></title>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>assets/images/favicon.svg">

    <!-- Bootstrap 5.3.3 CSS (Lokal) -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/vendor/bootstrap/css/bootstrap.min.css">

    <!-- Stylesheet Utama Drivora -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= time() ?>">
</head>
<body class="<?= htmlspecialchars($bodyClass) ?>">

<?php if (!$isAdminPage): ?>
<!-- Navbar -->
<nav class="navbar-drivora" id="mainNavbar">
    <div class="nav-container">
        <!-- Logo Brand -->
        <a href="<?= BASE_URL ?>" class="navbar-brand">
            <img src="<?= BASE_URL ?>assets/images/logo_drivora_inverted.png" alt="Drivora Logo">
        </a>

        <!-- Link Navigasi (Customer / Guest / Admin) -->
        <?php if ($isAdminPage): ?>
        <!-- Menu Tengah Kosong untuk Halaman Admin agar Fokus Navigasi di Sidebar -->
        <ul class="nav-links" id="navLinks">
            <li class="d-none d-lg-block">
                <span class="text-white fw-bold" style="font-size: 13px; letter-spacing: 0.15em; opacity: 0.85;">PANEL ADMINISTRATOR</span>
            </li>
        </ul>
        <?php elseif (!$isAdmin): ?>
        <ul class="nav-links" id="navLinks">
            <li><a href="<?= BASE_URL ?>tentang-kami.php">Tentang Kami</a></li>
            <li><a href="<?= BASE_URL ?>produk.php">Produk</a></li>
            <li><a href="<?= BASE_URL ?>cara-sewa.php">Cara Sewa</a></li>
            <li><a href="<?= BASE_URL ?>syarat.php">Syarat</a></li>
            <li><a href="<?= BASE_URL ?>bantuan.php">Bantuan</a></li>
        </ul>
        <?php else: ?>
        <!-- Admin sedang berada di halaman publik frontend -->
        <ul class="nav-links" id="navLinks">
            <li><a href="<?= BASE_URL ?>tentang-kami.php">Tentang Kami</a></li>
            <li><a href="<?= BASE_URL ?>produk.php">Produk</a></li>
            <li><a href="<?= BASE_URL ?>cara-sewa.php">Cara Sewa</a></li>
            <li><a href="<?= BASE_URL ?>syarat.php">Syarat</a></li>
            <li><a href="<?= BASE_URL ?>bantuan.php">Bantuan</a></li>
        </ul>
        <?php endif; ?>

        <!-- Aksi Navigasi (Login/Signup/Profil) -->
        <div class="nav-actions">
            <?php if ($isLoggedIn): ?>
                <!-- Dropdown User (Setelah Login) -->
                <div class="nav-user-dropdown" id="userDropdown">
                    <button class="nav-user-btn" onclick="toggleUserDropdown()">
                        <i data-lucide="user" style="width:18px;height:18px;"></i>
                        <span><?= htmlspecialchars($userName) ?></span>
                        <i data-lucide="chevron-down" style="width:14px;height:14px;"></i>
                    </button>
                    <div class="nav-user-dropdown-menu">
                        <?php if (!$isAdmin): ?>
                        <a href="<?= BASE_URL ?>profil.php">
                            <i data-lucide="user" style="width:16px;height:16px;"></i>
                            Profil Saya
                        </a>
                        <a href="<?= BASE_URL ?>riwayat.php">
                            <i data-lucide="clock" style="width:16px;height:16px;"></i>
                            Riwayat Sewa
                        </a>
                        <a href="<?= BASE_URL ?>keranjang.php">
                            <i data-lucide="shopping-cart" style="width:16px;height:16px;"></i>
                            Keranjang Sewa
                        </a>
                        <?php else: ?>
                        <a href="<?= BASE_URL ?>admin/dashboard.php">
                            <i data-lucide="layout-dashboard" style="width:16px;height:16px;"></i>
                            Dashboard
                        </a>
                        <?php endif; ?>
                        <div class="divider"></div>
                        <a href="<?= BASE_URL ?>logout.php" class="text-danger">
                            <i data-lucide="log-out" style="width:16px;height:16px;"></i>
                            Keluar
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Tombol Login & Register untuk Guest -->
                <a href="<?= BASE_URL ?>login.php" class="btn-drivora btn-secondary-drivora">
                    Masuk
                </a>
                <a href="<?= BASE_URL ?>daftar.php" class="btn-drivora btn-primary-drivora">
                    Daftar
                </a>
            <?php endif; ?>

            <!-- Toggle Menu Mobile -->
            <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation" onclick="toggleMobileNav()">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</nav>

<!-- Overlay Navigasi Mobile -->
<div class="nav-overlay" id="navOverlay" onclick="toggleMobileNav()"></div>

<!-- Spacer agar konten tidak tertutup fixed navbar -->
<div style="height: 68px;"></div>
<?php endif; ?>
