<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/middleware.php';

// Proteksi halaman: pelanggan harus login
restrictToCustomer();

$successMsg = '';
$errorMsg = '';
if (isset($_SESSION['success_message'])) {
    $successMsg = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $errorMsg = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// PROSES PEMBATALAN SEWA
if (isset($_GET['action']) && $_GET['action'] === 'cancel') {
    $id_transaksi = trim($_GET['id'] ?? '');
    $esc_id = mysqli_real_escape_string($koneksi, $id_transaksi);
    $userId = $_SESSION['user_id'];

    // Validasi apakah transaksi milik user ini dan status sewa masih pending
    $chk = mysqli_query($koneksi, "
        SELECT id_transaksi 
        FROM transaksi 
        WHERE id_transaksi = '$esc_id' AND id_user = '$userId' AND status_sewa = 'pending' 
    ");

    if (mysqli_num_rows($chk) > 0) {
        $cancelQuery = mysqli_query($koneksi, "
            UPDATE transaksi 
            SET status_sewa = 'dibatalkan' 
            WHERE id_transaksi = '$esc_id'
        ");
        if ($cancelQuery) {
            $_SESSION['success_message'] = 'Reservasi ' . $id_transaksi . ' berhasil dibatalkan.';
        } else {
            $_SESSION['error_message'] = 'Gagal membatalkan reservasi.';
        }
    } else {
        $_SESSION['error_message'] = 'Reservasi tidak dapat dibatalkan atau tidak ditemukan.';
    }
    header('Location: ' . BASE_URL . 'riwayat.php');
    exit;
}

$userId = $_SESSION['user_id'];

// Ambil seluruh riwayat transaksi milik user
$qHistory = mysqli_query($koneksi, "
    SELECT t.id_transaksi, k.merk, k.nopol, k.gambar, l.nama_cabang, t.tgl_mulai, t.tgl_selesai, 
           t.status_sewa, p.status_pembayaran, p.metode_pembayaran,
           (k.harga_sewa * GREATEST(DATEDIFF(t.tgl_selesai, t.tgl_mulai), 1)) AS total_biaya
    FROM transaksi t
    JOIN lokasi l ON t.id_lokasi = l.id_lokasi
    JOIN pembayaran p ON t.id_pembayaran = p.id_pembayaran
    JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    JOIN kendaraan k ON dt.id_kendaraan = k.id_kendaraan
    WHERE t.id_user = '$userId'
    ORDER BY t.tgl_mulai DESC
");

$pageTitle = 'Riwayat Sewa Saya — Drivora';
$bodyClass = 'page-history';
require_once __DIR__ . '/includes/header.php';
?>

<style>
.history-section {
    padding: 60px 0;
    background-color: #f8fafc;
}
.history-card {
    background: #ffffff;
    border-radius: var(--radius-lg);
    border: 1px solid var(--dv-neutral-100);
    box-shadow: var(--shadow-s);
    padding: 24px;
    margin-bottom: 24px;
}
.history-item-row {
    display: flex;
    align-items: center;
    border-bottom: 1px solid var(--dv-neutral-100);
    padding: 20px 0;
}
.history-item-row:first-child {
    padding-top: 0;
}
.history-item-row:last-child {
    border-bottom: none;
    padding-bottom: 0;
}
.history-img-wrap {
    width: 130px;
    height: 85px;
    border-radius: var(--radius-md);
    overflow: hidden;
    background-color: var(--dv-neutral-100);
    flex-shrink: 0;
}
.history-img-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.history-desc {
    flex-grow: 1;
    margin-left: 20px;
}
.history-badge {
    display: inline-block;
    padding: 5px 12px;
    font-size: 11px;
    font-weight: 700;
    border-radius: var(--radius-full);
    text-transform: capitalize;
}
.history-badge.pending {
    background-color: #fef3c7;
    color: #d97706;
}
.history-badge.disetujui, .history-badge.aktif {
    background-color: #d1fae5;
    color: #059669;
}
.history-badge.selesai {
    background-color: #e2e8f0;
    color: #475569;
}
.history-badge.dibatalkan {
    background-color: #fee2e2;
    color: #dc2626;
}

.payment-badge {
    display: inline-block;
    padding: 4px 10px;
    font-size: 10px;
    font-weight: 700;
    border-radius: var(--radius-md);
}
.payment-badge.lunas {
    background-color: var(--dv-secondary-50);
    color: var(--dv-secondary-600);
}
.payment-badge.belum_bayar {
    background-color: var(--dv-dangerlight);
    color: var(--dv-danger);
}
</style>

<section class="history-section">
    <div class="container-drivora">
        
        <h2 class="fw-bold mb-4" style="font-size: 32px; color: var(--dv-neutral-900); letter-spacing: -0.02em;">Riwayat Sewa Saya</h2>

        <!-- Alerts -->
        <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" style="border-radius: var(--radius-md); font-size: 14px; font-weight: 500;">
                <i data-lucide="check-circle" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                <?= htmlspecialchars($successMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-radius: var(--radius-md); font-size: 14px; font-weight: 500;">
                <i data-lucide="alert-circle" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                <?= htmlspecialchars($errorMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($qHistory && mysqli_num_rows($qHistory) > 0): ?>
            <div class="history-card">
                <?php while ($row = mysqli_fetch_assoc($qHistory)): 
                    $tglMulai = date('d M Y', strtotime($row['tgl_mulai']));
                    $tglSelesai = date('d M Y', strtotime($row['tgl_selesai']));
                    $durasi = round(max(1, (strtotime($row['tgl_selesai']) - strtotime($row['tgl_mulai'])) / 86400));
                ?>
                    <div class="history-item-row">
                        <!-- Vehicle Image -->
                        <div class="history-img-wrap">
                            <img src="<?= BASE_URL ?>assets/images/uploads/<?= htmlspecialchars($row['gambar']) ?>" 
                                 alt="<?= htmlspecialchars($row['merk']) ?>"
                                 onerror="this.src='<?= BASE_URL ?>assets/images/logo_drivora.png';">
                        </div>

                        <!-- Reservation Details -->
                        <div class="history-desc">
                            <div class="d-flex align-items-center mb-1">
                                <span class="fw-bold me-3 text-primary" style="font-size: 14px;"><?= htmlspecialchars($row['id_transaksi']) ?></span>
                                <span class="history-badge <?= $row['status_sewa'] ?>"><?= htmlspecialchars($row['status_sewa']) ?></span>
                            </div>
                            <h4 class="fw-bold mb-1" style="font-size: 18px; color: var(--dv-neutral-900);"><?= htmlspecialchars($row['merk']) ?></h4>
                            
                            <div class="small text-muted font-monospace mb-1">NOPOL: <?= htmlspecialchars($row['nopol']) ?></div>
                            
                            <div class="small text-muted mb-1">
                                <i data-lucide="map-pin" class="d-inline-block align-text-bottom me-1" style="width: 14px; height: 14px;"></i>
                                Cabang Pengambilan: <strong><?= htmlspecialchars($row['nama_cabang']) ?></strong>
                            </div>

                            <div class="small text-muted">
                                <i data-lucide="calendar" class="d-inline-block align-text-bottom me-1" style="width: 14px; height: 14px;"></i>
                                Durasi Sewa: <strong><?= $tglMulai ?> - <?= $tglSelesai ?></strong> (<?= $durasi ?> Hari)
                            </div>
                        </div>

                        <!-- Status & Billing -->
                        <div class="text-end d-flex flex-column align-items-end justify-content-between h-100" style="min-height: 85px;">
                            <div>
                                <span class="payment-badge <?= $row['status_pembayaran'] ?>">
                                    <?= $row['status_pembayaran'] === 'lunas' ? 'Lunas' : 'Belum Bayar' ?>
                                </span>
                                <div class="text-muted small mt-1" style="font-size: 11px;"><?= htmlspecialchars($row['metode_pembayaran']) ?></div>
                            </div>

                            <div class="mt-3">
                                <div class="fw-bold text-dark mb-2" style="font-size: 18px;">
                                    Rp <?= number_format($row['total_biaya'], 0, ',', '.') ?>
                                </div>
                                <?php if ($row['status_sewa'] === 'pending'): ?>
                                    <a href="riwayat.php?action=cancel&id=<?= urlencode($row['id_transaksi']) ?>" 
                                       class="btn btn-outline-danger btn-sm fw-bold" 
                                       onclick="return confirm('Apakah Anda yakin ingin membatalkan reservasi ini?');"
                                       style="font-size: 11px; border-radius: var(--radius-md);">
                                        Batalkan Reservasi
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <!-- Empty State -->
            <div class="text-center py-5 bg-white border rounded" style="border-radius: var(--radius-lg);">
                <div class="d-inline-flex align-items-center justify-content-center bg-light text-muted rounded-circle p-3 mb-3" style="width: 64px; height: 64px;">
                    <i data-lucide="clock" style="width: 32px; height: 32px;"></i>
                </div>
                <h4 class="fw-bold mb-1" style="color: var(--dv-neutral-800);">Belum Ada Riwayat Sewa</h4>
                <p class="text-muted small max-w-xs mx-auto mb-4">Anda belum pernah melakukan pemesanan rental kendaraan di platform Drivora.</p>
                <a href="<?= BASE_URL ?>produk.php" class="btn-drivora btn-primary-drivora py-2.5 px-4 fw-bold text-decoration-none" style="font-size: 14px; border-radius: var(--radius-md);">
                    Mulai Sewa Kendaraan
                </a>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
