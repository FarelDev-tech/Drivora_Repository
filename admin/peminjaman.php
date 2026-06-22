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

// PROSES UPDATE STATUS SEWA & STATUS PEMBAYARAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $id_transaksi = trim($_POST['id_transaksi'] ?? '');
    $status_sewa = trim($_POST['status_sewa'] ?? '');
    $status_pembayaran = trim($_POST['status_pembayaran'] ?? '');
    $current_admin_id = $_SESSION['user_id'] ?? '';

    if (empty($id_transaksi) || empty($status_sewa) || empty($status_pembayaran)) {
        $_SESSION['error_message'] = 'Seluruh data status wajib dipilih.';
    } else {
        try {
            $esc_id_trx = mysqli_real_escape_string($koneksi, $id_transaksi);
            $esc_sewa = mysqli_real_escape_string($koneksi, $status_sewa);
            $esc_pembayaran = mysqli_real_escape_string($koneksi, $status_pembayaran);
            $esc_admin = mysqli_real_escape_string($koneksi, $current_admin_id);

            // 1. Ambil id_pembayaran dari transaksi tersebut
            $getPayQuery = mysqli_query($koneksi, "SELECT id_pembayaran FROM transaksi WHERE id_transaksi = '$esc_id_trx'");
            if (mysqli_num_rows($getPayQuery) > 0) {
                $trx = mysqli_fetch_assoc($getPayQuery);
                $id_pembayaran = $trx['id_pembayaran'];

                // Mulai transaction database
                mysqli_begin_transaction($koneksi);

                // 2. Update status pembayaran
                $updatePay = mysqli_query($koneksi, "
                    UPDATE pembayaran 
                    SET status_pembayaran = '$esc_pembayaran' 
                    WHERE id_pembayaran = '$id_pembayaran'
                ");

                // 3. Update status sewa dan admin verifikator di transaksi
                $updateTrx = mysqli_query($koneksi, "
                    UPDATE transaksi 
                    SET status_sewa = '$esc_sewa', id_admin = '$esc_admin' 
                    WHERE id_transaksi = '$esc_id_trx'
                ");

                if ($updatePay && $updateTrx) {
                    mysqli_commit($koneksi);
                    $_SESSION['success_message'] = 'Status transaksi ' . $id_transaksi . ' berhasil diperbarui!';
                } else {
                    mysqli_rollback($koneksi);
                    $_SESSION['error_message'] = 'Gagal memperbarui status transaksi.';
                }
            } else {
                $_SESSION['error_message'] = 'Transaksi tidak ditemukan.';
            }
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
    header('Location: peminjaman.php');
    exit;
}

// Fetch seluruh data lokasi untuk opsi filter cabang
$qFilterLokasi = mysqli_query($koneksi, "SELECT * FROM lokasi ORDER BY nama_cabang ASC");

// Parameter filter cabang pengambilan & status sewa
$filter_cabang = trim($_GET['id_lokasi'] ?? '');
$filter_status = trim($_GET['status_sewa'] ?? '');

$whereConditions = [];
if (!empty($filter_cabang)) {
    $esc_filter_cabang = mysqli_real_escape_string($koneksi, $filter_cabang);
    $whereConditions[] = "t.id_lokasi = '$esc_filter_cabang'";
}
if (!empty($filter_status)) {
    $esc_filter_status = mysqli_real_escape_string($koneksi, $filter_status);
    $whereConditions[] = "t.status_sewa = '$esc_filter_status'";
}

$whereClause = "";
if (count($whereConditions) > 0) {
    $whereClause = " WHERE " . implode(" AND ", $whereConditions);
}

// Fetch seluruh data transaksi dari database (dengan filter cabang jika dipilih)
$qList = mysqli_query($koneksi, "
    SELECT t.id_transaksi, u.nama_user, k.merk, k.nopol, l.nama_cabang, t.tgl_mulai, t.tgl_selesai, 
           t.status_sewa, p.status_pembayaran, p.metode_pembayaran, a.nama_admin, t.id_pembayaran,
           (k.harga_sewa * GREATEST(DATEDIFF(t.tgl_selesai, t.tgl_mulai), 1)) AS total_biaya
    FROM transaksi t
    JOIN user u ON t.id_user = u.id_user
    JOIN lokasi l ON t.id_lokasi = l.id_lokasi
    JOIN pembayaran p ON t.id_pembayaran = p.id_pembayaran
    JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    JOIN kendaraan k ON dt.id_kendaraan = k.id_kendaraan
    LEFT JOIN admin a ON t.id_admin = a.id_admin
    $whereClause
    ORDER BY t.tgl_mulai DESC
");

$pageTitle = 'Kelola Peminjaman — Panel Admin Drivora';
$bodyClass = 'page-admin-loans';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Link CSS khusus admin -->
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css?v=<?= time() ?>">

<div class="admin-layout">
    <!-- Sidebar Navigasi -->
    <?php 
    $currentPage = 'peminjaman';
    require_once __DIR__ . '/sidebar.php'; 
    ?>

    <!-- Main Content Area -->
    <main class="admin-content">
        <!-- Page Header -->
        <div class="admin-page-header">
            <div class="admin-page-title-group">
                <h2 class="admin-page-title">Kelola Transaksi Peminjaman</h2>
                <p class="admin-page-subtitle">Verifikasi pembayaran, kelola status sewa, dan pantau pengembalian kendaraan.</p>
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

        <!-- Filter Bar Cabang & Status Sewa -->
        <div class="admin-panel mb-4" style="padding: 20px; border-radius: var(--radius-md); background: #ffffff; overflow: visible;">
            <form method="GET" action="peminjaman.php" class="row align-items-end g-3">
                <div class="col-lg-4 col-md-5 col-12">
                    <label for="filter_id_lokasi" class="form-label fw-bold text-muted small" style="text-transform: uppercase; letter-spacing: 0.05em; font-size: 11px;">Filter Cabang Kantor Pengambilan</label>
                    <select id="filter_id_lokasi" name="id_lokasi" class="form-select border-1" style="height: 50px; font-family: inherit; font-size: 14px; font-weight: 600; border-radius: var(--radius-md); border-color: #cbd5e1; padding-left: 16px;">
                        <option value="">Default (Semua Cabang)</option>
                        <?php 
                        mysqli_data_seek($qFilterLokasi, 0);
                        while ($lok = mysqli_fetch_assoc($qFilterLokasi)): 
                        ?>
                            <option value="<?= htmlspecialchars($lok['id_lokasi']) ?>" <?= $filter_cabang === $lok['id_lokasi'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($lok['nama_cabang']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-lg-4 col-md-5 col-12">
                    <label for="filter_status_sewa" class="form-label fw-bold text-muted small" style="text-transform: uppercase; letter-spacing: 0.05em; font-size: 11px;">Filter Status Sewa</label>
                    <select id="filter_status_sewa" name="status_sewa" class="form-select border-1" style="height: 50px; font-family: inherit; font-size: 14px; font-weight: 600; border-radius: var(--radius-md); border-color: #cbd5e1; padding-left: 16px;">
                        <option value="">Default (Semua Status)</option>
                        <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="disetujui" <?= $filter_status === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                        <option value="aktif" <?= $filter_status === 'aktif' ? 'selected' : '' ?>>Aktif (Sedang Jalan)</option>
                        <option value="selesai" <?= $filter_status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                        <option value="dibatalkan" <?= $filter_status === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-2 col-6">
                    <button type="submit" class="btn-drivora btn-primary-drivora w-100 d-flex align-items-center justify-content-center gap-2" style="height: 50px; border-radius: var(--radius-md); font-size: 14px; font-weight: 600;">
                        <i data-lucide="filter" style="width: 16px; height: 16px;"></i>
                        Filter
                    </button>
                </div>
                <?php if (!empty($filter_cabang) || !empty($filter_status)): ?>
                <div class="col-lg-2 col-md-2 col-6">
                    <a href="peminjaman.php" class="btn-drivora btn-secondary-drivora w-100 d-flex align-items-center justify-content-center gap-2" style="height: 50px; border-radius: var(--radius-md); font-size: 14px; font-weight: 600; text-decoration: none; border: 1.5px solid var(--dv-neutral-200); background: transparent; color: var(--dv-neutral-600);">
                        <i data-lucide="rotate-ccw" style="width: 16px; height: 16px;"></i>
                        Reset
                    </a>
                </div>
                <?php endif; ?>
            </form>
        </div>

        <!-- Table Panel -->
        <div class="admin-panel">
            <div class="admin-table-wrapper">
                <?php if ($qList && mysqli_num_rows($qList) > 0): ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID Transaksi</th>
                                <th>Pelanggan</th>
                                <th>Kendaraan</th>
                                <th>Cabang</th>
                                <th>Durasi Sewa</th>
                                <th>Total Biaya</th>
                                <th>Pembayaran</th>
                                <th>Status Sewa</th>
                                <th style="width: 100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($qList)): 
                                $tglMulai = date('d/m/Y', strtotime($row['tgl_mulai']));
                                $tglSelesai = date('d/m/Y', strtotime($row['tgl_selesai']));
                                $sewaStatus = $row['status_sewa'];
                                $bayarStatus = $row['status_pembayaran'];

                                // Status Sewa Badge
                                $sewaBadge = 'admin-badge-pending';
                                if ($sewaStatus === 'disetujui' || $sewaStatus === 'aktif') $sewaBadge = 'admin-badge-approved';
                                elseif ($sewaStatus === 'selesai') $sewaBadge = 'admin-badge-completed';
                                elseif ($sewaStatus === 'dibatalkan') $sewaBadge = 'admin-badge-cancelled';

                                // Status Pembayaran Badge
                                $bayarBadge = 'admin-badge-pending';
                                if ($bayarStatus === 'lunas') $bayarBadge = 'admin-badge-completed';
                                elseif ($bayarStatus === 'belum_bayar') $bayarBadge = 'admin-badge-cancelled';
                            ?>
                                <tr>
                                    <td class="fw-bold" style="color: var(--dv-primary-500);"><?= htmlspecialchars($row['id_transaksi']) ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($row['nama_user']) ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($row['merk']) ?></div>
                                        <div class="text-muted" style="font-size: 11px;"><?= htmlspecialchars($row['nopol']) ?></div>
                                    </td>
                                    <td><?= htmlspecialchars($row['nama_cabang']) ?></td>
                                    <td>
                                        <div style="font-size: 13px; font-weight: 600;"><?= $tglMulai ?> - <?= $tglSelesai ?></div>
                                    </td>
                                    <td class="fw-bold" style="color: var(--dv-neutral-900);">Rp <?= number_format($row['total_biaya'], 0, ',', '.') ?></td>
                                    <td>
                                        <div>
                                            <span class="admin-badge <?= $bayarBadge ?>" style="font-size: 11px; padding: 4px 10px;">
                                                <?= $bayarStatus === 'lunas' ? 'Lunas' : 'Belum Bayar' ?>
                                            </span>
                                        </div>
                                        <div class="text-muted" style="font-size: 10px; margin-top: 4px;"><?= htmlspecialchars($row['metode_pembayaran']) ?></div>
                                    </td>
                                    <td>
                                        <span class="admin-badge <?= $sewaBadge ?>">
                                            <?= htmlspecialchars($sewaStatus) ?>
                                        </span>
                                        <?php if (!empty($row['nama_admin'])): ?>
                                            <div class="text-muted" style="font-size: 10px; margin-top: 4px;">Verified by: <?= htmlspecialchars($row['nama_admin']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="admin-action-btn-group">
                                            <!-- Edit Status Button -->
                                            <button type="button" class="admin-action-btn"
                                                    data-id="<?= $row['id_transaksi'] ?>"
                                                    data-pelanggan="<?= htmlspecialchars($row['nama_user']) ?>"
                                                    data-sewa="<?= htmlspecialchars($sewaStatus) ?>"
                                                    data-pembayaran="<?= htmlspecialchars($bayarStatus) ?>"
                                                    onclick="openUpdateModal(this)"
                                                    title="Perbarui Status Transaksi">
                                                <i data-lucide="sliders" style="width: 16px; height: 16px;"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="admin-empty-state">
                        <div class="admin-empty-icon">
                            <i data-lucide="receipt"></i>
                        </div>
                        <div class="admin-empty-title">Belum ada pemesanan kendaraan</div>
                        <p class="admin-empty-desc">Saat ini belum terdapat transaksi peminjaman mobil atau motor dari pelanggan.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<!-- Modal: update status sewa & pembayaran -->
<div class="modal fade" id="updateStatusModal" tabindex="-1" aria-labelledby="updateStatusModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 450px;">
        <div class="modal-content ilovepdf-modal">
            <div class="modal-header ilovepdf-modal-header">
                <h5 class="modal-title ilovepdf-modal-title" id="updateStatusModalLabel">Perbarui Status Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="peminjaman.php" method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" id="update_id_transaksi" name="id_transaksi">
                
                <div class="modal-body ilovepdf-modal-body">
                    <!-- ID Transaksi (Read Only) -->
                    <div class="mb-3">
                        <label for="update_id_display" class="ilovepdf-form-label">ID Transaksi</label>
                        <input type="text" id="update_id_display" class="ilovepdf-form-control bg-light text-muted" readonly style="cursor: not-allowed;">
                    </div>

                    <!-- Nama Pelanggan (Read Only) -->
                    <div class="mb-3">
                        <label for="update_pelanggan_display" class="ilovepdf-form-label">Nama Pelanggan</label>
                        <input type="text" id="update_pelanggan_display" class="ilovepdf-form-control bg-light text-muted" readonly style="cursor: not-allowed;">
                    </div>

                    <!-- Status Pembayaran -->
                    <div class="mb-3">
                        <label for="update_pembayaran" class="ilovepdf-form-label">Status Pembayaran</label>
                        <select id="update_pembayaran" name="status_pembayaran" class="ilovepdf-form-control" required>
                            <option value="belum_bayar">Belum Bayar</option>
                            <option value="lunas">Lunas (Telah Dikonfirmasi)</option>
                        </select>
                    </div>

                    <!-- Status Sewa -->
                    <div class="mb-3">
                        <label for="update_sewa" class="ilovepdf-form-label">Status Sewa Kendaraan</label>
                        <select id="update_sewa" name="status_sewa" class="ilovepdf-form-control" required>
                            <option value="pending">Pending (Menunggu Verifikasi)</option>
                            <option value="disetujui">Disetujui (Siap Diambil)</option>
                            <option value="aktif">Aktif (Kendaraan Sedang Dipakai)</option>
                            <option value="selesai">Selesai (Kendaraan Telah Dikembalikan)</option>
                            <option value="dibatalkan">Dibatalkan</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer ilovepdf-modal-footer">
                    <button type="button" class="btn btn-outline-secondary fw-semibold" data-bs-dismiss="modal" style="font-size: 13px; border-radius: var(--radius-md);">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4" style="font-size: 13px; border-radius: var(--radius-md);">Simpan Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Handler pengisian modal update status
function openUpdateModal(btn) {
    const id = btn.getAttribute('data-id');
    const pelanggan = btn.getAttribute('data-pelanggan');
    const sewa = btn.getAttribute('data-sewa');
    const pembayaran = btn.getAttribute('data-pembayaran');
    
    document.getElementById('update_id_transaksi').value = id;
    document.getElementById('update_id_display').value = id;
    document.getElementById('update_pelanggan_display').value = pelanggan;
    document.getElementById('update_sewa').value = sewa;
    document.getElementById('update_pembayaran').value = pembayaran;

    const updateModal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
    updateModal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
