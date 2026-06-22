<?php
$currentPage = $currentPage ?? 'dashboard';
$adminName = $_SESSION['nama_lengkap'] ?? 'Administrator';
$adminUsername = $_SESSION['username'] ?? 'admin';
$initial = strtoupper(substr($adminName, 0, 2));
?>

<div class="admin-sidebar">

    <!-- Profil Admin Singkat (Hanya Teks Nama) -->
    <div class="admin-sidebar-header">
        <div class="admin-meta">
            <span class="admin-name"><?= htmlspecialchars($adminName) ?></span>
            <span class="admin-role">Admin @<?= htmlspecialchars($adminUsername) ?></span>
        </div>
    </div>

    <!-- Menu Navigasi Sidebar (Referensi Kelola Kendaraan) -->
    <a href="<?= BASE_URL ?>admin/dashboard.php" class="admin-menu-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
        <span>DASHBOARD</span>
        <i data-lucide="chevron-right" style="width: 16px; height: 16px;"></i>
    </a>

    <a href="<?= BASE_URL ?>admin/kendaraan.php" class="admin-menu-item <?= $currentPage === 'kendaraan' ? 'active' : '' ?>">
        <span>KELOLA KENDARAAN</span>
        <i data-lucide="chevron-right" style="width: 16px; height: 16px;"></i>
    </a>

    <a href="<?= BASE_URL ?>admin/pengguna.php" class="admin-menu-item <?= $currentPage === 'pengguna' ? 'active' : '' ?>">
        <span>KELOLA USER</span>
        <i data-lucide="chevron-right" style="width: 16px; height: 16px;"></i>
    </a>

    <a href="<?= BASE_URL ?>admin/kelola_admin.php" class="admin-menu-item <?= $currentPage === 'kelola_admin' ? 'active' : '' ?>">
        <span>KELOLA ADMIN</span>
        <i data-lucide="chevron-right" style="width: 16px; height: 16px;"></i>
    </a>

    <a href="<?= BASE_URL ?>admin/peminjaman.php" class="admin-menu-item <?= $currentPage === 'peminjaman' ? 'active' : '' ?>">
        <span>KELOLA TRANSAKSI</span>
        <i data-lucide="chevron-right" style="width: 16px; height: 16px;"></i>
    </a>



    <!-- Spacer Dorong Flexbox -->
    <div style="flex-grow: 1;"></div>

    <!-- Tombol Keluar (Logout) Terintegrasi Merah di Bagian Bawah -->
    <a href="<?= BASE_URL ?>logout.php" class="admin-menu-item" style="color: var(--dv-danger); border-color: var(--dv-dangerlight); background-color: var(--dv-dangerlight); margin-top: 16px;">
        <span>KELUAR</span>
        <i data-lucide="log-out" style="width: 16px; height: 16px; color: var(--dv-danger) !important;"></i>
    </a>
</div>
