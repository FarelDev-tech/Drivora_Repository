<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/middleware.php';

// Ambil status login
$isLoggedIn = isset($_SESSION['user_id']);
$isCustomer = $isLoggedIn && ($_SESSION['role'] ?? '') === 'customer';

// Parameter Filter & Cari
$searchQuery = trim($_GET['search'] ?? '');
$sortPrice = trim($_GET['sort_price'] ?? '');

$whereClause = "WHERE 1=1";
if (!empty($searchQuery)) {
    $esc_search = mysqli_real_escape_string($koneksi, $searchQuery);
    $whereClause .= " AND merk LIKE '%$esc_search%'";
}

$orderBy = "ORDER BY id_kendaraan ASC";
if ($sortPrice === 'asc') {
    $orderBy = "ORDER BY harga_sewa ASC";
} elseif ($sortPrice === 'desc') {
    $orderBy = "ORDER BY harga_sewa DESC";
}

// Query top recommended (limit 4)
// Kita ambil kendaraan terpopuler berdasarkan jumlah transaksi terbanyak (tanpa LIMIT di SQL)
$qRecommended = mysqli_query($koneksi, "
    SELECT *, (SELECT COUNT(*) FROM detail_transaksi WHERE detail_transaksi.id_kendaraan = kendaraan.id_kendaraan) AS total_transaksi 
    FROM kendaraan 
    ORDER BY total_transaksi DESC, id_kendaraan DESC
");

// Query produk kami (pagination)
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 8; // Menampilkan 8 kendaraan per halaman
$offset = ($page - 1) * $limit;

// Ambil data kendaraan terfilter tanpa LIMIT/OFFSET di SQL
$queryStr = "SELECT * FROM kendaraan $whereClause $orderBy";
$qListAll = mysqli_query($koneksi, $queryStr);

$allVehicles = [];
if ($qListAll) {
    while ($row = mysqli_fetch_assoc($qListAll)) {
        $allVehicles[] = $row;
    }
}
$totalRecords = count($allVehicles);
$totalPages = ceil($totalRecords / $limit);

// Ambil slice untuk halaman saat ini
$qList = array_slice($allVehicles, $offset, $limit);

$pageTitle = 'Katalog Kendaraan — Drivora';
$bodyClass = 'page-products';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Style tambahan khusus katalog produk -->
<style>
.produk-section {
    padding: 40px 0 60px 0;
    background-color: #f8fafc;
}
.produk-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
    gap: 30px;
}
.section-title-katalog {
    font-size: 32px;
    font-weight: 700;
    color: var(--dv-neutral-900);
    margin-bottom: 24px;
    letter-spacing: -0.02em;
}
.filter-form-katalog {
    background-color: #ffffff;
    border-radius: 12px;
    border: 1px solid var(--dv-neutral-100);
    padding: 16px 20px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    width: 100%;
    margin-top: 0;
    margin-bottom: 0;
    text-align: left;
}
.search-input-wrapper {
    position: relative;
    width: 100%;
    height: 50px;
}
.search-input {
    width: 100%;
    height: 100%;
    padding: 12px 48px 12px 16px;
    background-color: #ffffff;
    border: 1px solid var(--dv-neutral-200);
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    color: var(--dv-neutral-900);
    transition: border-color var(--transition-fast);
}
.search-input:focus {
    border-color: var(--dv-primary-500);
    outline: none;
}
.search-icon {
    position: absolute;
    top: 50%;
    right: 16px;
    transform: translateY(-50%);
    color: var(--dv-neutral-400);
    pointer-events: none;
    display: flex;
    align-items: center;
    justify-content: center;
}
.search-icon i, .search-icon svg {
    width: 20px;
    height: 20px;
}
.card-drivora {
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
}
.card-link-wrapper {
    display: block;
    color: inherit;
    text-decoration: none;
}
.card-link-wrapper:hover {
    color: inherit;
}
/* Pagination styling */
.drivora-pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    margin-top: 48px;
}
.drivora-page-link {
    width: 44px;
    height: 44px;
    border-radius: var(--radius-full);
    border: 1px solid var(--dv-neutral-200);
    background-color: #ffffff;
    color: var(--dv-neutral-700);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 14px;
    transition: all var(--transition-fast);
}
.drivora-page-link:hover {
    border-color: var(--dv-primary-300);
    color: var(--dv-primary-500);
    background-color: var(--dv-primary-50);
}
.drivora-page-link.active {
    background-color: var(--dv-primary-500);
    color: #ffffff;
    border-color: var(--dv-primary-500);
}
.drivora-page-link.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    background-color: #f1f5f9;
    border-color: var(--dv-neutral-200);
    color: var(--dv-neutral-400);
}
</style>

<!-- Hero slider sections (berdasarkan UI referensi) -->
<section class="landing-hero tesla-hero" style="background-image: url('<?= BASE_URL ?>assets/images/slide_2.webp?v=<?= filemtime(__DIR__ . '/assets/images/slide_2.webp') ?>'); background-size: cover; background-position: center; min-height: auto; position: relative; padding: 0 !important;">
    <div class="hero-top d-flex flex-column justify-content-center align-items-center text-center w-100" style="background: rgba(15, 23, 42, 0.45); padding: 100px 20px 60px 20px;">
        <h1 class="hero-title-landing text-white mb-0" style="font-size: 40px; line-height: 1.2;">
            Temukan Kendaraan Terbaik<br>Untuk Setiap Perjalanan Anda
        </h1>
        <p class="hero-desc-landing text-white-50 max-w-md mt-4 mb-0" style="font-size: 15px;">Drivora menyediakan mobil siap jalan dengan pemesanan yang mudah.</p>
        
        <!-- Form Pencarian & Pengurutan (Filter Form) di dalam Hero -->
        <div class="container-drivora mt-4" style="max-width: 900px; width: 100%;">
            <form action="produk.php" method="GET" class="filter-form-katalog">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="search-input-wrapper">
                            <input type="text" id="search" name="search" class="search-input" placeholder="Cari Merk Kendaraan..." value="<?= htmlspecialchars($searchQuery) ?>">
                            <span class="search-icon"><i data-lucide="search"></i></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select name="sort_price" class="form-select border-1" style="height: 50px; font-family: inherit; font-size: 14px; font-weight: 500; border-radius: var(--radius-md); border-color: #cbd5e1; padding-left: 16px;">
                            <option value="" disabled <?= empty($sortPrice) ? 'selected' : '' ?> hidden>Urutkan Harga Sewa</option>
                            <option value="default" <?= $sortPrice === 'default' ? 'selected' : '' ?>>Default (Tidak Diurutkan)</option>
                            <option value="asc" <?= $sortPrice === 'asc' ? 'selected' : '' ?>>Harga: Terendah ke Tertinggi</option>
                            <option value="desc" <?= $sortPrice === 'desc' ? 'selected' : '' ?>>Harga: Tertinggi ke Terendah</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn-drivora btn-primary-drivora w-100 fw-bold" style="height: 50px; border-radius: var(--radius-md); font-size: 14px;">
                            CARI
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Katalog produk section -->
<section class="produk-section">
    <div class="container-drivora">

        <!-- Section top recommended -->
        <!-- Hanya muncul jika pencarian kosong agar tidak mengganggu pencarian utama -->
        <?php if (empty($searchQuery) && $qRecommended && mysqli_num_rows($qRecommended) > 0): ?>
            <div class="mb-5">
                <h3 class="section-title-katalog">Top Recommended</h3>
                <div class="produk-grid">
                    <?php 
                    $recCount = 0;
                    while (($row = mysqli_fetch_assoc($qRecommended)) && $recCount < 4): 
                        $recCount++;
                        // Tautan detail sewa: jika guest, lempar ke login dengan parameter redirect
                        $detailLink = $isLoggedIn 
                            ? BASE_URL . 'detail-produk.php?id=' . $row['id_kendaraan'] 
                            : BASE_URL . 'login.php?redirect=detail-produk.php?id=' . $row['id_kendaraan'];
                    ?>
                        <div class="card-drivora">
                            <a href="<?= $detailLink ?>" class="card-link-wrapper">
                                <div class="card-img-wrapper">
                                    <img src="<?= BASE_URL ?>assets/images/uploads/<?= htmlspecialchars($row['gambar']) ?>" 
                                         alt="<?= htmlspecialchars($row['merk']) ?>"
                                         onerror="this.src='<?= BASE_URL ?>assets/images/logo_drivora.png';">
                                </div>
                                <div class="card-body-drivora">
                                    <h4 class="card-title-drivora"><?= htmlspecialchars($row['merk']) ?></h4>
                                    <p class="card-text-drivora font-monospace"><?= htmlspecialchars($row['nopol']) ?></p>
                                </div>
                            </a>
                            <div class="card-footer-drivora">
                                <div class="price-tag">
                                    Rp <?= number_format($row['harga_sewa'], 0, ',', '.') ?><span class="period">/ Hari</span>
                                </div>
                                <a href="<?= $detailLink ?>" class="btn-drivora btn-primary-drivora shadow-xs">
                                    Sewa
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <hr class="my-5" style="border-color: var(--dv-neutral-200);">
        <?php endif; ?>

        <!-- Section produk kami -->
        <div>
            <h3 class="section-title-katalog">Produk Kami</h3>
            
            <?php if (!empty($qList)): ?>
                <div class="produk-grid">
                    <?php foreach ($qList as $row): 
                        // Tautan detail sewa
                        $detailLink = $isLoggedIn 
                            ? BASE_URL . 'detail-produk.php?id=' . $row['id_kendaraan'] 
                            : BASE_URL . 'login.php?redirect=detail-produk.php?id=' . $row['id_kendaraan'];
                    ?>
                        <div class="card-drivora">
                            <a href="<?= $detailLink ?>" class="card-link-wrapper">
                                <div class="card-img-wrapper">
                                    <img src="<?= BASE_URL ?>assets/images/uploads/<?= htmlspecialchars($row['gambar']) ?>" 
                                         alt="<?= htmlspecialchars($row['merk']) ?>"
                                         onerror="this.src='<?= BASE_URL ?>assets/images/logo_drivora.png';">
                                </div>
                                <div class="card-body-drivora">
                                    <h4 class="card-title-drivora"><?= htmlspecialchars($row['merk']) ?></h4>
                                    <p class="card-text-drivora font-monospace"><?= htmlspecialchars($row['nopol']) ?></p>
                                </div>
                            </a>
                            <div class="card-footer-drivora">
                                <div class="price-tag">
                                    Rp <?= number_format($row['harga_sewa'], 0, ',', '.') ?><span class="period">/ Hari</span>
                                </div>
                                <a href="<?= $detailLink ?>" class="btn-drivora btn-primary-drivora shadow-xs">
                                    Sewa
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination Links -->
                <?php if ($totalPages > 1): ?>
                    <div class="drivora-pagination">
                        <!-- Prev Page -->
                        <a href="produk.php?page=<?= max(1, $page - 1) ?><?= !empty($searchQuery) ? '&search=' . urlencode($searchQuery) : '' ?><?= !empty($sortPrice) ? '&sort_price=' . urlencode($sortPrice) : '' ?>" 
                           class="drivora-page-link <?= $page <= 1 ? 'disabled' : '' ?>">
                            <i data-lucide="chevron-left" style="width: 18px; height: 18px;"></i>
                        </a>

                        <!-- Page Numbers -->
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="produk.php?page=<?= $i ?><?= !empty($searchQuery) ? '&search=' . urlencode($searchQuery) : '' ?><?= !empty($sortPrice) ? '&sort_price=' . urlencode($sortPrice) : '' ?>" 
                               class="drivora-page-link <?= $i === $page ? 'active' : '' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <!-- Next Page -->
                        <a href="produk.php?page=<?= min($totalPages, $page + 1) ?><?= !empty($searchQuery) ? '&search=' . urlencode($searchQuery) : '' ?><?= !empty($sortPrice) ? '&sort_price=' . urlencode($sortPrice) : '' ?>" 
                           class="drivora-page-link <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <i data-lucide="chevron-right" style="width: 18px; height: 18px;"></i>
                        </a>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Empty State jika tidak ada data kendaraan terfilter -->
                <div class="text-center py-5 bg-white border rounded" style="border-radius: var(--radius-lg);">
                    <div class="d-inline-flex align-items-center justify-content-center bg-light text-muted rounded-circle p-3 mb-3" style="width: 64px; height: 64px;">
                        <i data-lucide="car-front" style="width: 32px; height: 32px;"></i>
                    </div>
                    <h5 class="fw-bold mb-1" style="color: var(--dv-neutral-800);">Tidak Ada Kendaraan Tersedia</h5>
                    <p class="text-muted small max-w-xs mx-auto mb-0">Maaf, kami tidak dapat menemukan armada kendaraan yang sesuai dengan kriteria pencarian Anda.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
