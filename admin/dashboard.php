<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/middleware.php';

// Proteksi halaman: hanya admin yang boleh masuk
restrictToAdmin();

// Query 1: Total Kendaraan
$qKendaraan = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kendaraan");
$rKendaraan = mysqli_fetch_assoc($qKendaraan);
$totalKendaraan = $rKendaraan['total'] ?? 0;

// Query 2: Total Pelanggan (User)
$qUser = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM user");
$rUser = mysqli_fetch_assoc($qUser);
$totalUser = $rUser['total'] ?? 0;

// Query 3: Transaksi Pending / Menunggu Verifikasi
$qPending = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM transaksi WHERE status_sewa = 'pending'");
$rPending = mysqli_fetch_assoc($qPending);
$totalPending = $rPending['total'] ?? 0;

// Query 4: Total Pendapatan (Hanya dari transaksi disetujui/selesai)
$qPendapatan = mysqli_query($koneksi, "
    SELECT SUM(k.harga_sewa * GREATEST(DATEDIFF(t.tgl_selesai, t.tgl_mulai), 1)) AS total 
    FROM transaksi t
    JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    JOIN kendaraan k ON dt.id_kendaraan = k.id_kendaraan
    WHERE t.status_sewa IN ('disetujui', 'selesai')
");
$rPendapatan = mysqli_fetch_assoc($qPendapatan);
$totalPendapatan = $rPendapatan['total'] ?? 0;

// Query 5: Transaksi Terbaru (tanpa LIMIT di SQL)
$qRecent = mysqli_query($koneksi, "
    SELECT t.id_transaksi, u.nama_user, k.merk, l.nama_cabang, t.tgl_mulai, t.tgl_selesai, t.status_sewa, p.status_pembayaran,
           (k.harga_sewa * GREATEST(DATEDIFF(t.tgl_selesai, t.tgl_mulai), 1)) AS total_biaya
    FROM transaksi t
    JOIN user u ON t.id_user = u.id_user
    JOIN lokasi l ON t.id_lokasi = l.id_lokasi
    JOIN pembayaran p ON t.id_pembayaran = p.id_pembayaran
    JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    JOIN kendaraan k ON dt.id_kendaraan = k.id_kendaraan
    ORDER BY t.tgl_mulai DESC
");

// Query 6: Statistik Transaksi Per Cabang untuk Grafik
$qBranchStats = mysqli_query($koneksi, "
    SELECT l.nama_cabang, COUNT(t.id_transaksi) as total_transaksi
    FROM lokasi l
    LEFT JOIN transaksi t ON l.id_lokasi = t.id_lokasi
    GROUP BY l.id_lokasi, l.nama_cabang
    ORDER BY l.nama_cabang ASC
");
$branchesData = [];
$transactionsCountData = [];
while ($row = mysqli_fetch_assoc($qBranchStats)) {
    // Hapus prefiks 'Drivora ' untuk kebersihan visual
    $cleanedName = str_replace('Drivora ', '', $row['nama_cabang']);
    $branchesData[] = $cleanedName;
    $transactionsCountData[] = (int)$row['total_transaksi'];
}

$pageTitle = 'Dashboard Admin — Drivora';
$bodyClass = 'page-admin-dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Link CSS khusus admin -->
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css?v=<?= time() ?>">

<div class="admin-layout">
    <!-- Sidebar Navigasi -->
    <?php 
    $currentPage = 'dashboard';
    require_once __DIR__ . '/sidebar.php'; 
    ?>

    <!-- Main Content Area -->
    <main class="admin-content">
        <!-- Page Header -->
        <div class="admin-page-header">
            <div class="admin-page-title-group">
                <h2 class="admin-page-title">Dashboard Utama</h2>
                <p class="admin-page-subtitle">Selamat datang kembali, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>. Berikut ringkasan operasional sistem Drivora.</p>
            </div>
            <div>
                <span class="badge bg-white text-dark border px-3 py-2" style="font-size: 13px; font-weight: 600;">
                    <i data-lucide="calendar" class="d-inline-block me-1 align-text-bottom" style="width: 16px; height: 16px;"></i>
                    <?= date('d M Y') ?>
                </span>
            </div>
        </div>

        <!-- Panel Statistik Grid (ilovepdf clean design style) -->
        <div class="admin-stats-grid">
            <!-- Total Pendapatan -->
            <div class="admin-stat-card">
                <div class="admin-stat-info">
                    <span class="admin-stat-label">Total Pendapatan</span>
                    <span class="admin-stat-value">Rp <?= number_format($totalPendapatan, 0, ',', '.') ?></span>
                </div>
            </div>

            <!-- Total Kendaraan -->
            <div class="admin-stat-card">
                <div class="admin-stat-info">
                    <span class="admin-stat-label">Total Kendaraan</span>
                    <span class="admin-stat-value"><?= $totalKendaraan ?> Unit</span>
                </div>
            </div>

            <!-- Total Pelanggan -->
            <div class="admin-stat-card">
                <div class="admin-stat-info">
                    <span class="admin-stat-label">Total Pelanggan</span>
                    <span class="admin-stat-value"><?= $totalUser ?> Orang</span>
                </div>
            </div>

            <!-- Pending Verifications -->
            <div class="admin-stat-card">
                <div class="admin-stat-info">
                    <span class="admin-stat-label">Pending Approval</span>
                    <span class="admin-stat-value"><?= $totalPending ?> Pengajuan</span>
                </div>
            </div>
        </div>

        <!-- Chart Section -->
        <div class="row mb-4 mt-2">
            <div class="col-12 mb-4">
                <div class="admin-panel" style="padding: 24px; background: #ffffff; border-radius: var(--radius-md); border: 1px solid var(--dv-neutral-100);">
                    <h3 class="admin-panel-title mb-4" style="font-size: 16px; font-weight: 700; color: var(--dv-neutral-900);">
                        <i data-lucide="bar-chart-3" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px; color: var(--dv-primary-500)"></i>
                        Aktivitas Transaksi per Cabang
                    </h3>
                    <div style="position: relative; height: 320px; width: 100%;">
                        <canvas id="branchTransactionsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Reservations Panel -->
        <div class="admin-panel">
            <div class="admin-panel-header">
                <h3 class="admin-panel-title">
                    <i data-lucide="history" style="width: 20px; height: 20px; color: var(--dv-primary-500)"></i>
                    Aktivitas Reservasi Terbaru
                </h3>
                <a href="<?= BASE_URL ?>admin/peminjaman.php" class="btn btn-sm btn-outline-primary fw-semibold" style="font-size: 12px; border-radius: var(--radius-md);">
                    Lihat Semua <i data-lucide="arrow-right" class="d-inline-block align-text-bottom ms-1" style="width: 14px; height: 14px;"></i>
                </a>
            </div>
            
            <div class="admin-table-wrapper">
                <?php if ($qRecent && mysqli_num_rows($qRecent) > 0): ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID Transaksi</th>
                                <th>Pelanggan</th>
                                <th>Kendaraan</th>
                                <th>Cabang</th>
                                <th>Tanggal Sewa</th>
                                <th>Total Biaya</th>
                                <th>Status Sewa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $recentCount = 0;
                            while (($row = mysqli_fetch_assoc($qRecent)) && $recentCount < 5): 
                                $recentCount++;
                                $tglMulai = date('d/m/Y', strtotime($row['tgl_mulai']));
                                $tglSelesai = date('d/m/Y', strtotime($row['tgl_selesai']));
                                $statusClass = 'admin-badge-pending';
                                if ($row['status_sewa'] === 'disetujui' || $row['status_sewa'] === 'aktif') $statusClass = 'admin-badge-approved';
                                elseif ($row['status_sewa'] === 'selesai') $statusClass = 'admin-badge-completed';
                                elseif ($row['status_sewa'] === 'dibatalkan') $statusClass = 'admin-badge-cancelled';
                            ?>
                                <tr>
                                    <td class="fw-bold" style="color: var(--dv-primary-500);"><?= htmlspecialchars($row['id_transaksi']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_user']) ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($row['merk']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_cabang']) ?></td>
                                    <td>
                                        <div style="font-size: 13px; font-weight: 600;"><?= $tglMulai ?> - <?= $tglSelesai ?></div>
                                    </td>
                                    <td class="fw-bold" style="color: var(--dv-neutral-900);">Rp <?= number_format($row['total_biaya'], 0, ',', '.') ?></td>
                                    <td>
                                        <span class="admin-badge <?= $statusClass ?>">
                                            <?= htmlspecialchars($row['status_sewa']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <!-- Empty State (ilovepdf clean visual style) -->
                    <div class="admin-empty-state">
                        <div class="admin-empty-icon">
                            <i data-lucide="inbox"></i>
                        </div>
                        <div class="admin-empty-title">Belum ada aktivitas penyewaan</div>
                        <p class="admin-empty-desc">Saat ini tidak ada data peminjaman kendaraan yang tercatat di dalam sistem database.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Ambil token tipografi dan warna dari Design System Drivora secara dinamis
    const bodyStyles = getComputedStyle(document.documentElement);
    const dvFontFamily = bodyStyles.getPropertyValue('--font-family').trim() || "'Montserrat', -apple-system, sans-serif";
    const dvNeutral900 = bodyStyles.getPropertyValue('--dv-neutral-900').trim() || '#0F172A';

    // Data dari PHP (dipecah per kata agar terbungkus ke baris baru secara horizontal)
    const branchLabels = <?= json_encode($branchesData) ?>.map(label => label.split(' '));
    const transactionData = <?= json_encode($transactionsCountData) ?>;

    // 1. Chart Volume Transaksi (Bar)
    const ctxBar = document.getElementById('branchTransactionsChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: branchLabels,
            datasets: [{
                label: 'Jumlah Transaksi',
                data: transactionData,
                backgroundColor: 'rgba(28, 141, 227, 0.85)',
                borderColor: '#1C8DE3',
                borderWidth: 1.5,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    ticks: {
                        autoSkip: false,
                        maxRotation: 0,
                        minRotation: 0,
                        color: dvNeutral900,
                        font: {
                            family: dvFontFamily,
                            size: 10,
                            style: 'normal',
                            weight: '600'
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        color: dvNeutral900,
                        font: {
                            family: dvFontFamily,
                            size: 11,
                            style: 'normal',
                            weight: '600'
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
