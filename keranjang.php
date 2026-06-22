<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/middleware.php';

// Proteksi halaman: pelanggan harus login
restrictToCustomer();

$successMsg = '';
if (isset($_SESSION['success_message'])) {
    $successMsg = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

$errorMsg = '';
if (isset($_SESSION['error_message'])) {
    $errorMsg = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Hapus item dari keranjang
if (isset($_GET['action']) && $_GET['action'] === 'remove') {
    $id = trim($_GET['id'] ?? '');
    if (isset($_SESSION['keranjang'][$id])) {
        unset($_SESSION['keranjang'][$id]);
        $_SESSION['success_message'] = 'Kendaraan berhasil dihapus dari keranjang belanja.';
    }
    header('Location: ' . BASE_URL . 'keranjang.php');
    exit;
}

$cartItems = $_SESSION['keranjang'] ?? [];

// Validasi apakah item berasal dari lebih dari satu lokasi cabang
$uniqueBranches = [];
foreach ($cartItems as $item) {
    if (isset($item['id_lokasi'])) {
        $uniqueBranches[] = $item['id_lokasi'];
    }
}
$uniqueBranches = array_unique($uniqueBranches);
$pageTitle = 'Keranjang Sewa Belanja — Drivora';
$bodyClass = 'page-cart';
require_once __DIR__ . '/includes/header.php';
?>

<style>
.cart-section {
    padding: 60px 0;
    background-color: #f8fafc;
}
.cart-card {
    background: #ffffff;
    border-radius: var(--radius-lg);
    border: 1px solid var(--dv-neutral-100);
    box-shadow: var(--shadow-s);
    padding: 24px;
    margin-bottom: 24px;
}
.cart-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid var(--dv-neutral-100);
    padding: 20px 0;
}
.cart-item:first-child {
    padding-top: 0;
}
.cart-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

/* Shopee-style Checkbox Styling */
.cart-item-checkbox {
    appearance: none;
    -webkit-appearance: none;
    width: 22px;
    height: 22px;
    border: 2px solid var(--dv-primary-500);
    border-radius: 4px;
    outline: none;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background-color: #ffffff;
    position: relative;
}
.cart-item-checkbox:checked {
    background-color: var(--dv-primary-500);
    border-color: var(--dv-primary-500);
}
.cart-item-checkbox:checked::after {
    content: '';
    width: 6px;
    height: 11px;
    border: solid #ffffff;
    border-width: 0 3px 3px 0;
    transform: rotate(45deg);
    position: absolute;
    top: 2px;
    left: 6px;
}

.cart-item-img-wrapper {
    width: 140px;
    height: 90px;
    border-radius: var(--radius-md);
    overflow: hidden;
    background-color: var(--dv-neutral-100);
    flex-shrink: 0;
}
.cart-item-img-wrapper img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.cart-item-details {
    flex-grow: 1;
    margin-left: 20px;
}
.cart-item-title {
    font-size: 18px;
    font-weight: 700;
    color: var(--dv-neutral-900);
    margin-bottom: 4px;
}
.cart-item-meta {
    font-size: 13px;
    color: var(--dv-neutral-500);
    margin-bottom: 4px;
}
.cart-item-price-tag {
    font-size: 16px;
    font-weight: 700;
    color: var(--dv-primary-500);
}
.cart-sidebar {
    background: #ffffff;
    border-radius: var(--radius-lg);
    border: 1px solid var(--dv-neutral-100);
    box-shadow: var(--shadow-m);
    padding: 24px;
    position: sticky;
    top: 92px;
}
</style>

<section class="cart-section">
    <div class="container-drivora">
        
        <h2 class="fw-bold mb-4" style="font-size: 32px; color: var(--dv-neutral-900); letter-spacing: -0.02em;">Keranjang Sewa</h2>

        <!-- Alert Sukses -->
        <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" style="border-radius: var(--radius-md); font-size: 14px; font-weight: 500;">
                <i data-lucide="check-circle" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                <?= htmlspecialchars($successMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Alert Error General -->
        <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-radius: var(--radius-md); font-size: 14px; font-weight: 500;">
                <i data-lucide="alert-circle" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                <?= htmlspecialchars($errorMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Alert Cabang Berbeda (Multi-branch Warning) - Dikendalikan Dinamis oleh JS -->
        <div id="multi-branch-warning" class="alert alert-warning mb-4" role="alert" style="display: none; border-radius: var(--radius-md); font-size: 14px; font-weight: 500; border-left: 5px solid var(--dv-warning);">
            <div class="d-flex align-items-start">
                <i data-lucide="alert-triangle" class="flex-shrink-0 me-3 text-warning" style="width: 20px; height: 20px; margin-top: 2px;"></i>
                <div>
                    <h5 class="alert-heading fw-bold mb-1" style="font-size: 15px; color: var(--dv-neutral-900);">Pengambilan di Cabang Berbeda Terdeteksi!</h5>
                    <p class="mb-0 text-muted">Mohon maaf, transaksi penyewaan hanya dapat diproses untuk kendaraan dari <strong>satu cabang lokasi yang sama</strong>. Silakan hapus centang unit kendaraan dari cabang lain hingga tersisa satu lokasi cabang saja sebelum melanjutkan pemesanan.</p>
                </div>
            </div>
        </div>
        <?php if (empty($cartItems)): ?>
            <!-- Empty State -->
            <div class="text-center py-5 bg-white border rounded" style="border-radius: var(--radius-lg);">
                <div class="d-inline-flex align-items-center justify-content-center bg-light text-muted rounded-circle p-3 mb-3" style="width: 64px; height: 64px;">
                    <i data-lucide="shopping-cart" style="width: 32px; height: 32px;"></i>
                </div>
                <h4 class="fw-bold mb-1" style="color: var(--dv-neutral-800);">Keranjang Anda Kosong</h4>
                <p class="text-muted small max-w-xs mx-auto mb-4">Anda belum memasukkan armada kendaraan ke dalam keranjang sewa belanja Anda.</p>
                <a href="<?= BASE_URL ?>produk.php" class="btn-drivora btn-primary-drivora py-2.5 px-4 fw-bold text-decoration-none" style="font-size: 14px; border-radius: var(--radius-md);">
                    Lihat Katalog Kendaraan
                </a>
            </div>
        <?php else: ?>
            <form id="cart-form" action="<?= BASE_URL ?>checkout.php?source=cart" method="POST">
                <div class="row">
                    <!-- LIST OF CART ITEMS -->
                    <div class="col-lg-8 mb-4">
                        <div class="cart-card">
                            <?php 
                            foreach ($cartItems as $id => $item): 
                                $start_date = new DateTime($item['tgl_mulai']);
                                $end_date = new DateTime($item['tgl_selesai']);
                                $diff = $start_date->diff($end_date);
                                $days = max(1, $diff->days + 1);
                                $biayaItem = $item['harga_sewa'] * $days;

                                // Ambil nama lokasi cabang dari database
                                $esc_loc = mysqli_real_escape_string($koneksi, $item['id_lokasi']);
                                $locQuery = mysqli_query($koneksi, "SELECT nama_cabang FROM lokasi WHERE id_lokasi = '$esc_loc'");
                                $loc = mysqli_fetch_assoc($locQuery);
                                $namaCabang = $loc['nama_cabang'] ?? 'Cabang Utama';
                            ?>
                                <div class="cart-item" data-id="<?= htmlspecialchars($id) ?>" data-branch-id="<?= htmlspecialchars($item['id_lokasi']) ?>" data-price="<?= $biayaItem ?>">
                                    <div class="d-flex align-items-center flex-grow-1">
                                        <div class="pe-3">
                                            <input type="checkbox" name="selected_items[]" value="<?= htmlspecialchars($id) ?>" class="cart-item-checkbox" checked>
                                        </div>
                                        <div class="cart-item-img-wrapper">
                                            <img src="<?= BASE_URL ?>assets/images/uploads/<?= htmlspecialchars($item['gambar']) ?>" 
                                                alt="<?= htmlspecialchars($item['merk']) ?>"
                                                onerror="this.src='<?= BASE_URL ?>assets/images/logo_drivora.png';">
                                        </div>
                                        <div class="cart-item-details">
                                            <h4 class="cart-item-title"><?= htmlspecialchars($item['merk']) ?></h4>
                                            <div class="cart-item-meta">
                                                <i data-lucide="map-pin" class="d-inline-block align-text-bottom me-1" style="width: 14px; height: 14px;"></i> <?= htmlspecialchars($namaCabang) ?> | 
                                                <i data-lucide="hash" class="d-inline-block align-text-bottom mx-1" style="width: 14px; height: 14px;"></i> <?= htmlspecialchars($item['nopol']) ?>
                                            </div>
                                            <div class="cart-item-meta">
                                                <i data-lucide="calendar" class="d-inline-block align-text-bottom me-1" style="width: 14px; height: 14px;"></i> 
                                                <?= date('d M Y', strtotime($item['tgl_mulai'])) ?> - <?= date('d M Y', strtotime($item['tgl_selesai'])) ?> (<?= $days ?> Hari)
                                            </div>
                                            <div class="cart-item-price-tag">
                                                Rp <?= number_format($item['harga_sewa'], 0, ',', '.') ?><span class="text-muted fw-normal" style="font-size: 12px;">/ Hari</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-column align-items-end justify-content-between h-100 ms-3" style="min-height: 90px;">
                                        <a href="keranjang.php?action=remove&id=<?= urlencode($id) ?>" class="btn btn-outline-danger btn-sm border-0 mb-3" title="Hapus dari Keranjang">
                                            <i data-lucide="trash-2" style="width: 18px; height: 18px;"></i>
                                        </a>
                                        <div class="fw-bold text-dark" style="font-size: 16px;">
                                            Rp <?= number_format($biayaItem, 0, ',', '.') ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- CART SUMMARY SIDEBAR -->
                    <div class="col-lg-4 mb-4">
                        <div class="cart-sidebar">
                            <h4 class="fw-bold mb-3" style="font-size: 18px; color: var(--dv-neutral-900);">Ringkasan Pesanan</h4>
                            
                            <div class="d-flex justify-content-between mb-2" style="font-size: 14px;">
                                <span class="text-muted">Total Jumlah Kendaraan</span>
                                <span class="fw-semibold text-dark" id="summary-total-unit">0 Unit</span>
                            </div>

                            <hr class="my-3" style="border-color: var(--dv-neutral-200);">

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <span class="text-muted fw-bold">Total Biaya Sewa</span>
                                <span class="text-primary fw-bold" style="font-size: 20px;" id="summary-total-price">Rp 0</span>
                            </div>

                            <button type="submit" id="checkout-btn" class="btn-drivora btn-primary-drivora w-100 py-3 fw-bold text-center text-decoration-none" style="height: 52px; border-radius: var(--radius-md); font-size: 14px; display: block; border: none; transition: all 0.2s ease;">
                                <i data-lucide="credit-card" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                                Lanjutkan Pemesanan
                            </button>
                            <p id="checkout-btn-subtext" class="text-danger small fw-semibold text-center mt-2 mb-0" style="display: none;"></p>
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>

    </div>
</section>

<!-- Script Validasi & Update Summary Interaktif -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.cart-item-checkbox');
    const totalUnitSpan = document.getElementById('summary-total-unit');
    const totalPriceSpan = document.getElementById('summary-total-price');
    const warningAlert = document.getElementById('multi-branch-warning');
    const checkoutButton = document.getElementById('checkout-btn');
    const checkoutBtnSubtext = document.getElementById('checkout-btn-subtext');

    function formatRupiah(amount) {
        return 'Rp ' + amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    function updateCartSummary() {
        let totalCount = 0;
        let totalPrice = 0;
        let selectedBranches = new Set();

        checkboxes.forEach(cb => {
            if (cb.checked) {
                totalCount++;
                const itemRow = cb.closest('.cart-item');
                const price = parseFloat(itemRow.getAttribute('data-price'));
                const branchId = itemRow.getAttribute('data-branch-id');
                
                totalPrice += price;
                if (branchId) {
                    selectedBranches.add(branchId);
                }
            }
        });

        // Update count & price displays
        if (totalUnitSpan) totalUnitSpan.textContent = totalCount + ' Unit';
        if (totalPriceSpan) totalPriceSpan.textContent = formatRupiah(totalPrice);

        // Validation checks
        if (totalCount === 0) {
            if (warningAlert) warningAlert.style.display = 'none';
            if (checkoutButton) {
                checkoutButton.disabled = true;
                checkoutButton.style.backgroundColor = 'var(--dv-neutral-200)';
                checkoutButton.style.color = 'var(--dv-neutral-500)';
                checkoutButton.style.cursor = 'not-allowed';
            }
            if (checkoutBtnSubtext) {
                checkoutBtnSubtext.textContent = 'Silakan centang minimal satu kendaraan.';
                checkoutBtnSubtext.style.display = 'block';
            }
        } else if (selectedBranches.size > 1) {
            if (warningAlert) warningAlert.style.display = 'block';
            if (checkoutButton) {
                checkoutButton.disabled = true;
                checkoutButton.style.backgroundColor = 'var(--dv-neutral-200)';
                checkoutButton.style.color = 'var(--dv-neutral-500)';
                checkoutButton.style.cursor = 'not-allowed';
            }
            if (checkoutBtnSubtext) {
                checkoutBtnSubtext.textContent = 'Cabang lokasi tidak seragam. Pemesanan dikunci.';
                checkoutBtnSubtext.style.display = 'block';
            }
        } else {
            if (warningAlert) warningAlert.style.display = 'none';
            if (checkoutButton) {
                checkoutButton.disabled = false;
                checkoutButton.style.backgroundColor = 'var(--dv-primary-500)';
                checkoutButton.style.color = 'var(--dv-neutral-50)';
                checkoutButton.style.cursor = 'pointer';
            }
            if (checkoutBtnSubtext) {
                checkoutBtnSubtext.style.display = 'none';
            }
        }
    }

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateCartSummary);
    });

    // Run initial calculations
    updateCartSummary();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
