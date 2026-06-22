<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/middleware.php';

// Proteksi halaman: hanya admin yang boleh masuk
restrictToAdmin();

$errorMsg = '';
$successMsg = '';

// Tampilkan flash messages dari session jika ada
if (isset($_SESSION['error_message'])) {
    $errorMsg = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}
if (isset($_SESSION['success_message'])) {
    $successMsg = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// Fitur tambah dan hapus admin dinonaktifkan dari panel web demi alasan keamanan.
// Penambahan admin baru disarankan dilakukan secara manual via database terminal.

// Fetch list admin
$qList = mysqli_query($koneksi, "SELECT * FROM admin ORDER BY id_admin ASC");

$pageTitle = 'Kelola Administrator — Panel Admin Drivora';
$bodyClass = 'page-admin-managers';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Link CSS khusus admin -->
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css?v=<?= time() ?>">

<div class="admin-layout">
    <!-- Sidebar Navigasi -->
    <?php 
    $currentPage = 'kelola_admin';
    require_once __DIR__ . '/sidebar.php'; 
    ?>

    <!-- Main Content Area -->
    <main class="admin-content">
        <!-- Page Header -->
        <div class="admin-page-header">
            <div class="admin-page-title-group">
                <h2 class="admin-page-title">Kelola Administrator</h2>
                <p class="admin-page-subtitle">Kelola hak akses administrator yang dapat mengoperasikan sistem peminjaman Drivora.</p>
            </div>

        </div>

        <!-- Alerts -->
        <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: var(--radius-md); font-size: 14px; font-weight: 500;">
                <i data-lucide="check-circle" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                <?= htmlspecialchars($successMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: var(--radius-md); font-size: 14px; font-weight: 500;">
                <i data-lucide="alert-circle" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                <?= htmlspecialchars($errorMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Table Panel -->
        <div class="admin-panel">
            <div class="admin-table-wrapper">
                <?php if ($qList && mysqli_num_rows($qList) > 0): ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>id_admin</th>
                                <th>nama_admin</th>
                                <th>username</th>

                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($qList)): ?>
                                <tr>
                                    <td class="fw-bold" style="color: var(--dv-primary-500);"><?= htmlspecialchars($row['id_admin']) ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($row['nama_admin']) ?></td>
                                    <td>@<?= htmlspecialchars($row['username']) ?></td>

                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="admin-empty-state">
                        <div class="admin-empty-icon">
                            <i data-lucide="shield-alert"></i>
                        </div>
                        <div class="admin-empty-title">Belum ada administrator terdaftar</div>
                        <p class="admin-empty-desc">Sistem tidak mendeteksi adanya data administrator tambahan.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>



<?php require_once __DIR__ . '/../includes/footer.php'; ?>
