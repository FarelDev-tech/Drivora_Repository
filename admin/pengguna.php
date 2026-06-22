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

// PROSES HAPUS USER
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = trim($_GET['id'] ?? '');
    if (!empty($id)) {
        try {
            $esc_id = mysqli_real_escape_string($koneksi, $id);
            
            // Periksa apakah user memiliki riwayat transaksi sewa
            $checkTx = mysqli_query($koneksi, "SELECT id_transaksi FROM transaksi WHERE id_user = '$esc_id'");
            if (mysqli_num_rows($checkTx) > 0) {
                $_SESSION['error_message'] = 'Gagal menghapus pengguna. Data pengguna ini sedang digunakan pada riwayat transaksi.';
            } else {
                // Hapus pengguna
                $deleteQuery = "DELETE FROM user WHERE id_user = '$esc_id'";
                if (mysqli_query($koneksi, $deleteQuery)) {
                    $_SESSION['success_message'] = 'Pengguna berhasil dihapus!';
                } else {
                    $_SESSION['error_message'] = 'Gagal menghapus pengguna dari database.';
                }
            }
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
    header('Location: pengguna.php');
    exit;
}

// Fetch list user
$qList = mysqli_query($koneksi, "SELECT * FROM user ORDER BY id_user ASC");

$pageTitle = 'Kelola Pengguna — Panel Admin Drivora';
$bodyClass = 'page-admin-users';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Link CSS khusus admin -->
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css?v=<?= time() ?>">

<div class="admin-layout">
    <!-- Sidebar Navigasi -->
    <?php 
    $currentPage = 'pengguna';
    require_once __DIR__ . '/sidebar.php'; 
    ?>

    <!-- Main Content Area -->
    <main class="admin-content">
        <!-- Page Header -->
        <div class="admin-page-header">
            <div class="admin-page-title-group">
                <h2 class="admin-page-title">Kelola Pengguna (User)</h2>
                <p class="admin-page-subtitle">Daftar pelanggan terdaftar yang memiliki hak akses reservasi sewa kendaraan Drivora.</p>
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
                                <th>id_user</th>
                                <th>nama_user</th>
                                <th>no_ktp</th>
                                <th>no_telp</th>
                                <th>username</th>
                                <th style="width: 100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($qList)): ?>
                                <tr>
                                    <td class="fw-bold" style="color: var(--dv-primary-500);"><?= htmlspecialchars($row['id_user']) ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($row['nama_user']) ?></td>
                                    <td class="font-monospace"><?= htmlspecialchars($row['no_ktp']) ?></td>
                                    <td><?= htmlspecialchars($row['no_telp']) ?></td>
                                    <td>@<?= htmlspecialchars($row['username']) ?></td>
                                    <td>
                                        <div class="admin-action-btn-group">
                                            <!-- Delete Button -->
                                            <a href="pengguna.php?action=delete&id=<?= $row['id_user'] ?>" 
                                               class="admin-action-btn delete"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna <?= htmlspecialchars($row['nama_user']) ?> secara permanen?');"
                                               title="Hapus Pengguna">
                                                <i data-lucide="trash-2" style="width: 16px; height: 16px;"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="admin-empty-state">
                        <div class="admin-empty-icon">
                            <i data-lucide="users"></i>
                        </div>
                        <div class="admin-empty-title">Belum ada pengguna terdaftar</div>
                        <p class="admin-empty-desc">Saat ini tidak ada data pelanggan yang terdaftar di database Drivora.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
