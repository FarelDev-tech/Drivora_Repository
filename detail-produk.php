<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/middleware.php';

// Proteksi halaman: Jika belum login, redirect ke login.php dengan parameter redirect
if (!isset($_SESSION['user_id'])) {
    $id = $_GET['id'] ?? '';
    header('Location: ' . BASE_URL . 'login.php?redirect=' . urlencode('detail-produk.php?id=' . $id));
    exit;
}

// Ambil data kendaraan berdasarkan ID
$id_kendaraan = trim($_GET['id'] ?? '');
if (empty($id_kendaraan)) {
    header('Location: ' . BASE_URL . 'produk.php');
    exit;
}

$esc_id = mysqli_real_escape_string($koneksi, $id_kendaraan);
$qKendaraan = mysqli_query($koneksi, "SELECT * FROM kendaraan WHERE id_kendaraan = '$esc_id'");
if (mysqli_num_rows($qKendaraan) == 0) {
    header('Location: ' . BASE_URL . 'produk.php');
    exit;
}
$veh = mysqli_fetch_assoc($qKendaraan);

// Fetch list lokasi (cabang)
$qLokasi = mysqli_query($koneksi, "SELECT * FROM lokasi ORDER BY nama_cabang ASC");

// Cek status sewa aktif kendaraan berdasarkan relasi transaksi & detail_transaksi
$checkActiveSewa = mysqli_query($koneksi, "
    SELECT t.tgl_selesai 
    FROM detail_transaksi dt
    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
    WHERE dt.id_kendaraan = '$esc_id' 
        AND t.status_sewa = 'aktif'
    ORDER BY t.tgl_selesai DESC
");
$activeSewa = mysqli_fetch_assoc($checkActiveSewa);
$isCurrentlyActive = !empty($activeSewa);

// Penanganan submit form (add to cart / checkout)
$errors = [];
if (isset($_SESSION['booking_errors'])) {
    $errors = $_SESSION['booking_errors'];
    unset($_SESSION['booking_errors']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_lokasi = trim($_POST['id_lokasi'] ?? '');
    $tgl_mulai = trim($_POST['tgl_mulai'] ?? '');
    $tgl_selesai = trim($_POST['tgl_selesai'] ?? '');
    $submit_type = $_POST['submit_type'] ?? '';

    // Validasi input
    if (empty($id_lokasi)) {
        $errors[] = 'Silakan pilih cabang pengambilan.';
    }
    if (empty($tgl_mulai)) {
        $errors[] = 'Silakan tentukan tanggal mulai sewa.';
    }
    if (empty($tgl_selesai)) {
        $errors[] = 'Silakan tentukan tanggal selesai sewa.';
    }
    
    if (empty($errors)) {
        $start_ts = strtotime($tgl_mulai);
        $end_ts = strtotime($tgl_selesai);
        $today_ts = strtotime(date('Y-m-d'));

        if ($start_ts < $today_ts) {
            $errors[] = 'Tanggal mulai sewa tidak boleh di masa lalu.';
        }
        if ($end_ts < $start_ts) {
            $errors[] = 'Tanggal selesai sewa harus sama dengan atau setelah tanggal mulai.';
        }

        // Proteksi backend: Cegah sewa jika kendaraan berstatus sewa aktif
        $checkActiveSewaPost = mysqli_query($koneksi, "
            SELECT t.id_transaksi 
            FROM detail_transaksi dt
            JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
            WHERE dt.id_kendaraan = '$esc_id' 
              AND t.status_sewa = 'aktif'
        ");
        if (mysqli_num_rows($checkActiveSewaPost) > 0) {
            $errors[] = 'Kendaraan ini sedang tidak tersedia karena dalam masa sewa aktif oleh penyewa lain.';
        }
    }

    if (empty($errors)) {
        // Simpan data pemesanan ke session
        $booking_data = [
            'id_kendaraan' => $id_kendaraan,
            'merk' => $veh['merk'],
            'nopol' => $veh['nopol'],
            'harga_sewa' => $veh['harga_sewa'],
            'gambar' => $veh['gambar'],
            'id_lokasi' => $id_lokasi,
            'tgl_mulai' => $tgl_mulai,
            'tgl_selesai' => $tgl_selesai
        ];

        if ($submit_type === 'cart') {
            if (!isset($_SESSION['keranjang'])) {
                $_SESSION['keranjang'] = [];
            }
            $_SESSION['keranjang'][$id_kendaraan] = $booking_data;
            $_SESSION['success_message'] = 'Kendaraan berhasil ditambahkan ke keranjang sewa!';
            header('Location: ' . BASE_URL . 'keranjang.php');
            exit;
        } elseif ($submit_type === 'checkout') {
            $_SESSION['checkout_item'] = $booking_data;
            header('Location: ' . BASE_URL . 'checkout.php');
            exit;
        }
    }
}

$pageTitle = htmlspecialchars($veh['merk']) . ' — Drivora';
$bodyClass = 'page-detail-product';
require_once __DIR__ . '/includes/header.php';
?>

<style>
/* Detail Section Base */
.detail-section {
    padding: 40px 0 80px 0;
    background-color: #f8fafc;
}

/* Kolom Kiri: Visual Kendaraan */
.detail-img-card {
    background: #ffffff;
    border-radius: var(--radius-xl);
    border: 1px solid var(--dv-neutral-100);
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
    padding: 0; /* Menghilangkan padding putih di bagian dalam */
    overflow: hidden; /* Memotong ujung gambar agar mengikuti kelengkungan card */
    transition: transform var(--transition-base), box-shadow var(--transition-base);
}
.detail-img-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 30px rgba(15, 23, 42, 0.1);
}
.detail-img-wrapper {
    position: relative;
    border-radius: 0; /* Dinonaktifkan karena kelengkungan luar dikontrol oleh card */
    overflow: hidden;
    background-color: var(--dv-neutral-50);
    aspect-ratio: 4/3;
}
.detail-img-wrapper img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform var(--transition-slow);
}
.detail-img-card:hover .detail-img-wrapper img {
    transform: scale(1.05);
}
.img-badge {
    position: absolute;
    top: 16px;
    left: 16px;
    z-index: 10;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(4px);
    color: #ffffff;
    font-size: 11px;
    font-weight: 700;
    padding: 6px 12px;
    border-radius: var(--radius-full);
    letter-spacing: 0.05em;
    text-transform: uppercase;
}

/* Kolom Tengah: Info & Spesifikasi */
.product-info-title {
    font-size: 28px;
    font-weight: 800;
    color: var(--dv-neutral-900);
    line-height: 1.3;
    letter-spacing: -0.02em;
    margin-bottom: 8px;
}
.product-info-price-row {
    margin-bottom: 24px;
}
.product-info-price {
    font-size: 32px;
    font-weight: 800;
    color: var(--dv-primary-500);
}
.product-info-period {
    font-size: 16px;
    font-weight: 500;
    color: var(--dv-neutral-500);
}
.detail-tab-header {
    border-bottom: 2px solid var(--dv-neutral-100);
    margin-top: 32px;
    margin-bottom: 20px;
    display: flex;
}
.detail-tab-item {
    font-size: 16px;
    font-weight: 700;
    color: var(--dv-primary-500);
    padding-bottom: 12px;
    border-bottom: 3px solid var(--dv-primary-500);
    margin-bottom: -2px;
}
.spec-list {
    margin-top: 16px;
}
.spec-item {
    display: flex;
    padding: 12px 0;
    border-bottom: 1px solid var(--dv-neutral-100);
    font-size: 14px;
}
.spec-label {
    width: 150px;
    color: var(--dv-neutral-500);
    font-weight: 500;
}
.spec-value {
    color: var(--dv-neutral-900);
    font-weight: 600;
}
.product-desc-text {
    font-size: 15px;
    line-height: 1.6;
    color: var(--dv-neutral-600);
    margin-top: 16px;
}

/* Kolom Kanan: Sticky Booking Widget */
.booking-sticky-widget {
    background: #ffffff;
    border-radius: var(--radius-xl);
    border: 1px solid var(--dv-neutral-100);
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
    padding: 24px;
    position: sticky;
    top: 92px;
}
.booking-widget-title {
    font-size: 16px;
    font-weight: 700;
    color: var(--dv-neutral-900);
    margin-bottom: 16px;
}
.widget-divider {
    border-top: 1px solid var(--dv-neutral-100);
    margin: 20px 0;
}
.widget-divider-dashed {
    border-top: 1px dashed var(--dv-neutral-200);
    margin: 16px 0;
}
.summary-row {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    margin-bottom: 10px;
    color: var(--dv-neutral-500);
}
.summary-row.subtotal {
    font-size: 15px;
    font-weight: 700;
    color: var(--dv-neutral-900);
    margin-top: 8px;
}
.summary-row.subtotal .price-val {
    color: var(--dv-primary-500);
    font-size: 18px;
    font-weight: 800;
}
.widget-actions-footer {
    display: flex;
    justify-content: space-around;
    align-items: center;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid var(--dv-neutral-100);
}
.widget-action-link {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    color: var(--dv-neutral-600);
    text-decoration: none;
    transition: color var(--transition-fast);
}
.widget-action-link:hover {
    color: var(--dv-primary-500);
}

@media (min-width: 992px) {
    .booking-sticky-widget .drivora-calendar-popup {
        right: 0;
        left: auto;
        width: 310px;
    }
}
@media (max-width: 991.98px) {
    .booking-sticky-widget {
        position: static;
        margin-top: 20px;
    }
}
</style>

<section class="detail-section">
    <div class="container-drivora">
        
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb" style="font-size: 14px; font-weight: 500;">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php" class="text-decoration-none text-muted">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>produk.php" class="text-decoration-none text-muted">Katalog</a></li>
                <li class="breadcrumb-item active text-primary" aria-current="page"><?= htmlspecialchars($veh['merk']) ?></li>
            </ol>
        </nav>

        <!-- Alerts -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-radius: var(--radius-md); font-size: 14px; font-weight: 500;">
                <i data-lucide="alert-circle" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                <strong>Terjadi kesalahan:</strong>
                <ul class="mb-0 mt-2">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form id="bookingForm" action="detail-produk.php?id=<?= htmlspecialchars($id_kendaraan) ?>" method="POST">
            <!-- Hidden input to determine submit action -->
            <input type="hidden" name="submit_type" id="submitType" value="checkout">

            <div class="row">
                <!-- 1. LEFT COLUMN: Product Image -->
                <div class="col-lg-4 col-md-5 col-12 mb-4">
                    <div class="detail-img-card">
                        <div class="detail-img-wrapper">
                            <img src="<?= BASE_URL ?>assets/images/uploads/<?= htmlspecialchars($veh['gambar']) ?>" 
                                alt="<?= htmlspecialchars($veh['merk']) ?>"
                                onerror="this.src='<?= BASE_URL ?>assets/images/logo_drivora.png';">
                        </div>
                    </div>
                </div>

                <!-- 2. MIDDLE COLUMN: Product Details & Specifications -->
                <div class="col-lg-5 col-md-7 col-12 mb-4">
                    <h1 class="product-info-title"><?= htmlspecialchars($veh['merk']) ?></h1>
                    
                    <div class="product-info-price-row">
                        <span class="product-info-price">Rp <?= number_format($veh['harga_sewa'], 0, ',', '.') ?></span>
                        <span class="product-info-period">/ Hari</span>
                    </div>

                    <div class="detail-tab-header">
                        <div class="detail-tab-item">Detail Kendaraan</div>
                    </div>

                    <div class="spec-list">
                        <div class="spec-item">
                            <span class="spec-label">Nomor Polisi</span>
                            <span class="spec-value font-monospace"><?= htmlspecialchars($veh['nopol']) ?></span>
                        </div>
                        <div class="spec-item">
                            <span class="spec-label">Status</span>
                            <?php if ($isCurrentlyActive): ?>
                                <span class="spec-value text-danger fw-bold">
                                    <i data-lucide="x-circle" class="d-inline-block align-text-bottom me-1" style="width: 14px; height: 14px;"></i>Tidak Tersedia (Sedang Dipinjam)
                                </span>
                            <?php else: ?>
                                <span class="spec-value text-success fw-bold">
                                    <i data-lucide="check" class="d-inline-block align-text-bottom me-1" style="width: 14px; height: 14px;"></i>Tersedia
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="spec-item">
                            <span class="spec-label">Minimal Sewa</span>
                            <span class="spec-value">1 Hari</span>
                        </div>
                    </div>

                    <?php if ($isCurrentlyActive): ?>
                        <div class="alert alert-warning mt-3" style="font-size: 14px; border-radius: var(--radius-md);">
                            <i data-lucide="info" class="d-inline-block align-text-bottom me-2" style="width: 16px; height: 16px;"></i>
                            Kendaraan ini sedang aktif digunakan oleh penyewa lain dan dijadwalkan selesai pada <strong><?= date('d/m/Y', strtotime($activeSewa['tgl_selesai'])) ?></strong>.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 3. RIGHT COLUMN: Sticky Widget -->
                <div class="col-lg-3 col-md-12 col-12 mb-4">
                    <div class="booking-sticky-widget">
                        <h4 class="booking-widget-title">Atur Pengambilan & Durasi</h4>
                        
                        <!-- Cabang Pengambilan -->
                        <div class="mb-3">
                            <label for="id_lokasi" class="form-label fw-bold small text-muted">Cabang Pengambilan</label>
                            <select id="id_lokasi" name="id_lokasi" class="form-select" style="height: 48px; border-radius: var(--radius-md);" required <?= $isCurrentlyActive ? 'disabled' : '' ?>>
                                <option value="" disabled selected>Pilih Kantor Cabang</option>
                                <?php while ($lok = mysqli_fetch_assoc($qLokasi)): ?>
                                    <option value="<?= htmlspecialchars($lok['id_lokasi']) ?>"><?= htmlspecialchars($lok['nama_cabang']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <!-- Tanggal Sewa Custom Date Range Picker -->
                        <div class="mb-4">
                            <label class="form-label fw-bold small text-muted">Durasi Sewa (Tanggal Mulai & Selesai)</label>
                            <div class="drivora-datepicker-container" id="container_tgl_sewa">
                                <div class="drivora-datepicker-trigger <?= $isCurrentlyActive ? 'disabled-trigger' : '' ?>" style="<?= $isCurrentlyActive ? 'pointer-events: none; opacity: 0.6;' : '' ?>">
                                    <i data-lucide="calendar-clock" class="datepicker-icon"></i>
                                    <span class="datepicker-value" id="label_tgl_sewa">Pilih Tanggal</span>
                                    <input type="hidden" name="tgl_mulai" id="tgl_mulai" required>
                                    <input type="hidden" name="tgl_selesai" id="tgl_selesai" required>
                                </div>
                                <?php if (!$isCurrentlyActive): ?>
                                <div class="drivora-calendar-popup d-none">
                                    <div class="calendar-header">
                                        <button type="button" class="calendar-nav-btn prev-btn">&lt;</button>
                                        <span class="calendar-month-year">JUNI, 2026</span>
                                        <button type="button" class="calendar-nav-btn next-btn">&gt;</button>
                                    </div>
                                    <div class="calendar-grid">
                                        <div class="calendar-days-container"></div>
                                    </div>
                                    <div class="calendar-footer text-center">
                                        <button type="button" class="btn-drivora btn-primary-drivora w-100 py-2 select-btn" style="font-size: 12px; border-radius: var(--radius-md);">PILIH</button>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="widget-divider"></div>

                        <!-- Rincian Biaya -->
                        <div class="summary-row">
                            <span>Harga Sewa / Hari</span>
                            <span class="fw-semibold text-dark">Rp <?= number_format($veh['harga_sewa'], 0, ',', '.') ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Durasi Sewa</span>
                            <span class="fw-semibold text-dark" id="calcDuration">0 Hari</span>
                        </div>

                        <div class="widget-divider-dashed"></div>

                        <div class="summary-row subtotal">
                            <span>Estimasi Subtotal</span>
                            <span class="price-val" id="calcSubtotal">Rp 0</span>
                        </div>

                        <!-- Action Buttons -->
                        <div class="mt-4">
                            <button type="button" class="btn-drivora btn-primary-drivora w-100 py-3 mb-2 fw-bold" onclick="submitBookingForm('checkout')" style="height: 48px; border-radius: var(--radius-md); font-size: 14px; display: flex; align-items: center; justify-content: center; gap: 8px;" <?= $isCurrentlyActive ? 'disabled style="opacity: 0.5; cursor: not-allowed;"' : '' ?>>
                                <i data-lucide="credit-card" style="width: 18px; height: 18px;"></i>
                                Pesan Sekarang
                            </button>

                            <button type="button" class="btn-drivora btn-secondary-drivora w-100 py-3 fw-bold" onclick="submitBookingForm('cart')" style="height: 48px; border-radius: var(--radius-md); font-size: 14px; display: flex; align-items: center; justify-content: center; border: 1.5px solid var(--dv-primary-500); background: transparent; color: var(--dv-primary-500);" <?= $isCurrentlyActive ? 'disabled style="opacity: 0.5; cursor: not-allowed; border-color: var(--dv-neutral-300); color: var(--dv-neutral-400);"' : '' ?>>
                                Tambah Keranjang
                            </button>
                        </div>

                        <!-- Bottom Utility Links -->
                        <div class="widget-actions-footer">
                            <a href="<?= BASE_URL ?>bantuan.php" class="widget-action-link">
                                <i data-lucide="message-square" style="width: 14px; height: 14px;"></i>
                                Bantuan
                            </a>
                            <div class="text-muted" style="font-size: 12px;">|</div>
                            <a href="javascript:void(0);" onclick="navigator.clipboard.writeText(window.location.href); alert('Link berhasil disalin!');" class="widget-action-link">
                                <i data-lucide="share-2" style="width: 14px; height: 14px;"></i>
                                Bagikan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<script>
// Class Custom Datepicker untuk Drivora
class DrivoraDatePicker {
    constructor(containerId, startInputId, endInputId, labelId) {
        this.container = document.getElementById(containerId);
        this.startInput = document.getElementById(startInputId);
        this.endInput = document.getElementById(endInputId);
        this.label = document.getElementById(labelId);
        
        this.trigger = this.container.querySelector('.drivora-datepicker-trigger');
        this.popup = this.container.querySelector('.drivora-calendar-popup');
        this.monthYearLabel = this.container.querySelector('.calendar-month-year');
        this.daysContainer = this.container.querySelector('.calendar-days-container');
        
        this.currentDate = new Date();
        this.startDate = null;
        this.endDate = null;
        this.tempStartDate = null;
        this.tempEndDate = null;
        
        this.init();
    }
    
    init() {
        // Navigasi bulan
        const prevBtn = this.container.querySelector('.prev-btn');
        const nextBtn = this.container.querySelector('.next-btn');
        const selectBtn = this.container.querySelector('.select-btn');

        prevBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            this.changeMonth(-1);
        });

        nextBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            this.changeMonth(1);
        });

        if (selectBtn) {
            selectBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (this.tempStartDate) {
                    if (!this.tempEndDate) {
                        this.tempEndDate = new Date(this.tempStartDate);
                    }
                    this.selectRange(this.tempStartDate, this.tempEndDate);
                } else {
                    this.popup.classList.add('d-none');
                }
            });
        }

        // Tutup jika klik di luar
        document.addEventListener('click', (e) => {
            if (!this.container.contains(e.target)) {
                this.popup.classList.add('d-none');
            }
        });

        this.trigger.addEventListener('click', () => {
            const allPopups = document.querySelectorAll('.drivora-calendar-popup');
            allPopups.forEach(p => {
                if (p !== this.popup) p.classList.add('d-none');
            });
            this.popup.classList.toggle('d-none');
            if (!this.popup.classList.contains('d-none')) {
                this.tempStartDate = this.startDate;
                this.tempEndDate = this.endDate;
                this.render();
            }
        });
    }
    
    changeMonth(dir) {
        this.currentDate.setMonth(this.currentDate.getMonth() + dir);
        this.render();
    }
    
    getMinDate() {
        let minDate = new Date();
        minDate.setHours(0,0,0,0);
        return minDate;
    }
    
    render() {
        const year = this.currentDate.getFullYear();
        const month = this.currentDate.getMonth();
        
        const months = ["JANUARI", "FEBRUARI", "MARET", "APRIL", "MEI", "JUNI", "JULI", "AGUSTUS", "SEPTEMBER", "OKTOBER", "NOVEMBER", "DESEMBER"];
        this.monthYearLabel.textContent = `${months[month]}, ${year}`;
        
        this.daysContainer.innerHTML = '';
        
        // Indeks hari pertama bulan ini (0 = Minggu, 1 = Senin, dst)
        const firstDayIndex = new Date(year, month, 1).getDay();
        const prevLastDay = new Date(year, month, 0).getDate();
        const lastDay = new Date(year, month + 1, 0).getDate();
        
        const minDate = this.getMinDate();
        
        // Mengisi hari dari bulan sebelumnya (jika ada celah di awal grid)
        for (let i = firstDayIndex; i > 0; i--) {
            const dayNum = prevLastDay - i + 1;
            const el = document.createElement('div');
            el.className = 'calendar-day other-month disabled';
            el.textContent = dayNum;
            this.daysContainer.appendChild(el);
        }
        
        // Mengisi hari bulan berjalan
        for (let i = 1; i <= lastDay; i++) {
            const el = document.createElement('div');
            el.className = 'calendar-day';
            el.textContent = i;
            
            const cellDate = new Date(year, month, i);
            cellDate.setHours(0,0,0,0);
            
            if (cellDate < minDate) {
                el.classList.add('disabled');
            } else {
                el.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (!this.tempStartDate || (this.tempStartDate && this.tempEndDate)) {
                        this.tempStartDate = cellDate;
                        this.tempEndDate = null;
                    } else if (this.tempStartDate && !this.tempEndDate) {
                        if (cellDate < this.tempStartDate) {
                            this.tempStartDate = cellDate;
                        } else {
                            this.tempEndDate = cellDate;
                        }
                    }
                    this.render();
                });
            }
            
            // Check active state
            if (this.tempStartDate && cellDate.getTime() === this.tempStartDate.getTime()) {
                el.classList.add('active');
            }
            if (this.tempEndDate && cellDate.getTime() === this.tempEndDate.getTime()) {
                el.classList.add('active');
            }
            if (this.tempStartDate && this.tempEndDate && cellDate > this.tempStartDate && cellDate < this.tempEndDate) {
                el.classList.add('active');
            }
            
            this.daysContainer.appendChild(el);
        }
        
        // Mengisi hari bulan berikutnya agar melengkapi baris grid
        const totalCellsSoFar = firstDayIndex + lastDay;
        const remainingCells = (totalCellsSoFar % 7 === 0) ? 0 : 7 - (totalCellsSoFar % 7);
        for (let i = 1; i <= remainingCells; i++) {
            const el = document.createElement('div');
            el.className = 'calendar-day other-month disabled';
            el.textContent = i;
            this.daysContainer.appendChild(el);
        }
    }
    
    selectRange(start, end) {
        this.startDate = start;
        this.endDate = end;
        
        const sy = start.getFullYear();
        const sm = String(start.getMonth() + 1).padStart(2, '0');
        const sd = String(start.getDate()).padStart(2, '0');
        this.startInput.value = `${sy}-${sm}-${sd}`;
        
        const ey = end.getFullYear();
        const em = String(end.getMonth() + 1).padStart(2, '0');
        const ed = String(end.getDate()).padStart(2, '0');
        this.endInput.value = `${ey}-${em}-${ed}`;
        
        const sy_short = String(sy).slice(-2);
        const ey_short = String(ey).slice(-2);
        const displayLabel = `${sd}/${sm}/${sy_short} - ${ed}/${em}/${ey_short}`;
        this.label.textContent = displayLabel;
        
        this.startInput.dispatchEvent(new Event('change'));
        this.endInput.dispatchEvent(new Event('change'));
        this.popup.classList.add('d-none');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const tglMulaiInput = document.getElementById('tgl_mulai');
    const tglSelesaiInput = document.getElementById('tgl_selesai');
    const calcDurationEl = document.getElementById('calcDuration');
    const calcSubtotalEl = document.getElementById('calcSubtotal');
    const hargaSewa = <?= (int)$veh['harga_sewa'] ?>;

    // Inisialisasi custom datepicker range tunggal
    const rangePicker = new DrivoraDatePicker('container_tgl_sewa', 'tgl_mulai', 'tgl_selesai', 'label_tgl_sewa');

    // Sinkronisasi kalkulasi harga ketika input hidden berubah
    tglMulaiInput.addEventListener('change', calculatePricing);
    tglSelesaiInput.addEventListener('change', calculatePricing);

    function calculatePricing() {
        const startVal = tglMulaiInput.value;
        const endVal = tglSelesaiInput.value;

        if (!startVal || !endVal) {
            calcDurationEl.textContent = '0 Hari';
            calcSubtotalEl.textContent = 'Rp 0';
            return;
        }

        const startDate = new Date(startVal);
        const endDate = new Date(endVal);

        const diffTime = endDate - startDate;
        const diffDays = Math.max(1, Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1);

        const totalCost = diffDays * hargaSewa;
        const formattedCost = 'Rp ' + totalCost.toLocaleString('id-ID');

        calcDurationEl.textContent = diffDays + ' Hari';
        calcSubtotalEl.textContent = formattedCost;
    }
});

function submitBookingForm(type) {
    const form = document.getElementById('bookingForm');
    const submitTypeInput = document.getElementById('submitType');
    
    // Validasi form HTML5
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    submitTypeInput.value = type;
    form.submit();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
