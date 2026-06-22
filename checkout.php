<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/middleware.php';

// Proteksi halaman: pelanggan harus login
restrictToCustomer();

$errors = [];
$successMsg = '';

// Ambil sumber data checkout: dari keranjang (cart) atau langsung (direct)
$source = $_GET['source'] ?? '';
$checkoutItems = [];

if ($source === 'cart') {
    // Jika dikirim dari form keranjang belanja dengan unit terpilih
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selected_items'])) {
        $selectedKeys = $_POST['selected_items'];
        $cartItems = $_SESSION['keranjang'] ?? [];
        $checkoutItems = [];
        foreach ($selectedKeys as $key) {
            if (isset($cartItems[$key])) {
                $checkoutItems[$key] = $cartItems[$key];
            }
        }
        $_SESSION['active_checkout_items'] = $checkoutItems;
    } 
    // Jika sedang memproses transaksi sewa / reload halaman
    else if (isset($_SESSION['active_checkout_items'])) {
        $checkoutItems = $_SESSION['active_checkout_items'];
    } 
    // Fallback jika tidak ada POST atau session aktif
    else {
        $checkoutItems = $_SESSION['keranjang'] ?? [];
    }
    
    // Proteksi: Memastikan seluruh item yang dicheckout berasal dari satu cabang lokasi yang sama
    $uniqueBranches = [];
    foreach ($checkoutItems as $item) {
        if (isset($item['id_lokasi'])) {
            $uniqueBranches[] = $item['id_lokasi'];
        }
    }
    $uniqueBranches = array_unique($uniqueBranches);
    if (count($uniqueBranches) > 1) {
        $_SESSION['error_message'] = 'Transaksi ditolak: Kendaraan yang dipilih harus berasal dari cabang lokasi yang sama.';
        header('Location: ' . BASE_URL . 'keranjang.php');
        exit;
    }
    
    $_SESSION['active_checkout_items'] = $checkoutItems;
} else {
    if (isset($_SESSION['checkout_item'])) {
        $checkoutItems = [$_SESSION['checkout_item']['id_kendaraan'] => $_SESSION['checkout_item']];
    }
}

if (empty($checkoutItems)) {
    header('Location: ' . BASE_URL . 'produk.php');
    exit;
}

// Fetch list payment templates untuk dropdown metode pembayaran
$paymentTemplates = [];
$qPayTemplates = mysqli_query($koneksi, "SELECT DISTINCT metode_pembayaran FROM pembayaran");
while ($pRow = mysqli_fetch_assoc($qPayTemplates)) {
    $paymentTemplates[] = $pRow['metode_pembayaran'];
}

// PROSES TRANSAKSI SEWA (SUBMIT CHECKOUT)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_checkout') {
    $selectedPaymentMethod = trim($_POST['metode_pembayaran'] ?? '');
    
    if (empty($selectedPaymentMethod)) {
        $errors[] = 'Silakan pilih metode pembayaran.';
    }

    if (empty($errors)) {
        try {
            // Mulai database transaction untuk menjamin data tersimpan utuh
            mysqli_begin_transaction($koneksi);
            
            $userId = $_SESSION['user_id'];
            $createdTransactions = [];

            foreach ($checkoutItems as $key => $item) {
                // 1. Generate id_pembayaran baru
                $idPembayaran = generateId($koneksi, 'pembayaran', 'id_pembayaran', 'PMB');
                $escPaymentMethod = mysqli_real_escape_string($koneksi, $selectedPaymentMethod);
                
                // Asumsi: Transfer Bank langsung Lunas, Tunai bernilai belum_bayar
                $statusPembayaran = 'belum_bayar';
                $lowerPayment = strtolower($selectedPaymentMethod);
                if (strpos($lowerPayment, 'transfer') !== false || strpos($lowerPayment, 'bank') !== false) {
                    $statusPembayaran = 'lunas';
                }

                $insertPay = mysqli_query($koneksi, "
                    INSERT INTO pembayaran (id_pembayaran, metode_pembayaran, status_pembayaran) 
                    VALUES ('$idPembayaran', '$escPaymentMethod', '$statusPembayaran')
                ");

                // 2. Generate id_transaksi baru
                $idTransaksi = generateId($koneksi, 'transaksi', 'id_transaksi', 'TRX');
                $escLokasi = mysqli_real_escape_string($koneksi, $item['id_lokasi']);
                $escTglMulai = mysqli_real_escape_string($koneksi, $item['tgl_mulai'] . ' 00:00:00');
                $escTglSelesai = mysqli_real_escape_string($koneksi, $item['tgl_selesai'] . ' 23:59:59');

                $insertTrx = mysqli_query($koneksi, "
                    INSERT INTO transaksi (id_transaksi, tgl_mulai, tgl_selesai, status_sewa, id_user, id_lokasi, id_admin, id_pembayaran) 
                    VALUES ('$idTransaksi', '$escTglMulai', '$escTglSelesai', 'pending', '$userId', '$escLokasi', NULL, '$idPembayaran')
                ");

                // 3. Insert ke detail_transaksi
                $escKendaraan = mysqli_real_escape_string($koneksi, $item['id_kendaraan']);
                $insertDetail = mysqli_query($koneksi, "
                    INSERT INTO detail_transaksi (id_kendaraan, id_transaksi) 
                    VALUES ('$escKendaraan', '$idTransaksi')
                ");

                if (!$insertPay || !$insertTrx || !$insertDetail) {
                    throw new Exception("Gagal menulis data ke database: " . mysqli_error($koneksi));
                }

                $createdTransactions[] = $idTransaksi;
            }

            // Jika semua query berhasil, commit ke DB
            mysqli_commit($koneksi);

            // Bersihkan data session yang bersangkutan
            if ($source === 'cart') {
                // Hapus hanya kendaraan yang disewa dari keranjang (menyisakan unit yang tidak dicentang)
                foreach ($checkoutItems as $key => $item) {
                    if (isset($_SESSION['keranjang'][$key])) {
                        unset($_SESSION['keranjang'][$key]);
                    }
                }
                unset($_SESSION['active_checkout_items']);
            } else {
                unset($_SESSION['checkout_item']);
            }

            // Simpan flash message sukses
            $_SESSION['success_message'] = 'Pemesanan kendaraan berhasil dibuat! Menunggu verifikasi admin.';
            header('Location: ' . BASE_URL . 'riwayat.php');
            exit;

        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $errors[] = 'Transaksi gagal dilakukan: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout Reservasi — Drivora';
$bodyClass = 'page-checkout';
require_once __DIR__ . '/includes/header.php';
?>

<style>
.checkout-section {
    padding: 60px 0;
    background-color: #f8fafc;
}
.checkout-card {
    background: #ffffff;
    border-radius: var(--radius-lg);
    border: 1px solid var(--dv-neutral-100);
    box-shadow: var(--shadow-s);
    padding: 24px;
    margin-bottom: 24px;
}
.checkout-item-row {
    display: flex;
    align-items: center;
    border-bottom: 1px solid var(--dv-neutral-100);
    padding: 16px 0;
}
.checkout-item-row:last-child {
    border-bottom: none;
}
.checkout-item-img {
    width: 100px;
    height: 65px;
    border-radius: var(--radius-md);
    overflow: hidden;
    background-color: var(--dv-neutral-100);
    flex-shrink: 0;
}
.checkout-item-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.checkout-item-desc {
    flex-grow: 1;
    margin-left: 16px;
}
.checkout-sidebar {
    background: #ffffff;
    border-radius: var(--radius-lg);
    border: 1px solid var(--dv-neutral-100);
    box-shadow: var(--shadow-m);
    padding: 24px;
    position: sticky;
    top: 92px;
}
</style>

<section class="checkout-section">
    <div class="container-drivora">
        
        <h2 class="fw-bold mb-4" style="font-size: 32px; color: var(--dv-neutral-900); letter-spacing: -0.02em;">Checkout Reservasi</h2>

        <!-- Alert Error -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-radius: var(--radius-md); font-size: 14px; font-weight: 500;">
                <i data-lucide="alert-circle" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                <strong>Pengajuan reservasi gagal:</strong>
                <ul class="mb-0 mt-2">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form action="checkout.php?source=<?= htmlspecialchars($source) ?>" method="POST">
            <input type="hidden" name="action" value="process_checkout">

            <div class="row">
                <!-- COLUMN LEFT: Summary items & branch info -->
                <div class="col-lg-8">
                    <!-- Cabang Pengambilan & Rincian Pesanan -->
                    <div class="checkout-card">
                        <h4 class="fw-bold mb-3" style="font-size: 18px; color: var(--dv-neutral-900);">Rincian Peminjaman</h4>
                        
                        <?php 
                        $grandTotal = 0;
                        foreach ($checkoutItems as $id => $item): 
                            $start = new DateTime($item['tgl_mulai']);
                            $end = new DateTime($item['tgl_selesai']);
                            $days = max(1, $start->diff($end)->days + 1);
                            $biayaItem = $item['harga_sewa'] * $days;
                            $grandTotal += $biayaItem;

                            $esc_loc = mysqli_real_escape_string($koneksi, $item['id_lokasi']);
                            $locQuery = mysqli_query($koneksi, "SELECT * FROM lokasi WHERE id_lokasi = '$esc_loc'");
                            $loc = mysqli_fetch_assoc($locQuery);
                            $namaCabang = $loc['nama_cabang'] ?? 'Cabang Drivora';
                            $alamatCabang = $loc['alamat_cabang'] ?? 'Alamat Cabang';
                        ?>
                             <div class="checkout-item-row">
                                 <div class="checkout-item-img">
                                     <img src="<?= BASE_URL ?>assets/images/uploads/<?= htmlspecialchars($item['gambar']) ?>" 
                                          alt="<?= htmlspecialchars($item['merk']) ?>"
                                          onerror="this.src='<?= BASE_URL ?>assets/images/logo_drivora.png';">
                                 </div>
                                <div class="checkout-item-desc">
                                    <h5 class="fw-bold mb-1" style="font-size: 16px; color: var(--dv-neutral-900);"><?= htmlspecialchars($item['merk']) ?></h5>
                                    <div class="small text-muted font-monospace mb-1">NOPOL: <?= htmlspecialchars($item['nopol']) ?></div>
                                    <div class="small text-muted">
                                        <i data-lucide="map-pin" class="d-inline-block align-text-bottom me-1" style="width: 14px; height: 14px;"></i> 
                                        <strong><?= htmlspecialchars($namaCabang) ?></strong> (<?= htmlspecialchars($alamatCabang) ?>)
                                    </div>
                                    <div class="small text-muted mt-1">
                                        <i data-lucide="calendar" class="d-inline-block align-text-bottom me-1" style="width: 14px; height: 14px;"></i> 
                                        <?= date('d M Y', strtotime($item['tgl_mulai'])) ?> - <?= date('d M Y', strtotime($item['tgl_selesai'])) ?> (<?= $days ?> Hari)
                                    </div>
                                </div>
                                <div class="text-end fw-bold text-dark" style="font-size: 16px;">
                                    Rp <?= number_format($biayaItem, 0, ',', '.') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pilihan Metode Pembayaran -->
                    <div class="checkout-card">
                        <h4 class="fw-bold mb-3" style="font-size: 18px; color: var(--dv-neutral-900);">Metode Pembayaran</h4>
                        <p class="text-muted small">Pilih salah satu metode pembayaran yang ingin Anda gunakan.</p>
                        
                        <div class="row g-3 mt-1">
                            <?php foreach ($paymentTemplates as $idx => $methodName): ?>
                                <div class="col-md-6">
                                    <div class="border rounded p-3" style="border-radius: var(--radius-md);">
                                        <label class="drivora-radio mb-0 w-100" style="cursor: pointer;">
                                            <input type="radio" name="metode_pembayaran" value="<?= htmlspecialchars($methodName) ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                                            <span class="radio-checkmark"></span>
                                            <span class="fw-semibold text-dark" style="font-size: 14px;"><?= htmlspecialchars($methodName) ?></span>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- COLUMN RIGHT: Total summary billing & submit -->
                <div class="col-lg-4">
                    <div class="checkout-sidebar">
                        <h4 class="fw-bold mb-3" style="font-size: 18px; color: var(--dv-neutral-900);">Ringkasan Pembayaran</h4>
                        
                        <div class="d-flex justify-content-between mb-2" style="font-size: 14px;">
                            <span class="text-muted">Total Sewa Armada</span>
                            <span class="fw-semibold text-dark"><?= count($checkoutItems) ?> Unit</span>
                        </div>

                        <hr class="my-3" style="border-color: var(--dv-neutral-200);">

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <span class="text-muted fw-bold">Total Tagihan</span>
                            <span class="text-primary fw-bold" style="font-size: 20px;">Rp <?= number_format($grandTotal, 0, ',', '.') ?></span>
                        </div>

                        <button type="submit" class="btn-drivora btn-primary-drivora w-100 py-3 fw-bold" style="height: 52px; border-radius: var(--radius-md); font-size: 14px;">
                            <i data-lucide="credit-card" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                            Bayar Sekarang
                        </button>
                    </div>
                </div>
            </div>
        </form>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
