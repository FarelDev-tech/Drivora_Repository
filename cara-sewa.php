<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/middleware.php';

$pageTitle = 'Cara Sewa — Drivora';
$bodyClass = 'page-how-to-rent';
require_once __DIR__ . '/includes/header.php';
?>

<style>
/* Hero Section */
.how-hero {
    background-color: #0f172a; /* Slate 900 gelap */
    background-image: linear-gradient(to bottom, rgba(15, 23, 42, 0.4), rgba(15, 23, 42, 0.95)), url('<?= BASE_URL ?>assets/images/slide_3.webp');
    background-size: cover;
    background-position: center;
    color: #ffffff;
    padding: 140px 0;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.how-hero h1 {
    font-size: clamp(38px, 6vw, 64px);
    font-weight: 800;
    letter-spacing: -0.03em;
    text-transform: uppercase;
    line-height: 1.1;
    margin-bottom: 20px;
    color: #ffffff;
}
.how-hero p {
    font-size: clamp(15px, 2.5vw, 18px);
    font-weight: 500;
    color: #94a3b8;
    max-width: 650px;
    margin: 0 auto;
    line-height: 1.6;
}

/* Steps Section */
.how-section {
    background-color: #f5f5f7; /* Apple Gray */
    padding: 120px 0;
}

.step-container {
    max-width: 1000px;
    margin: 0 auto;
}

.step-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 120px;
    gap: 60px;
}
.step-row:last-child {
    margin-bottom: 0;
}

/* Asymmetric Columns */
.step-col-number {
    flex: 0 0 35%;
    display: flex;
    align-items: center;
    justify-content: center;
}
.step-col-content {
    flex: 0 0 55%;
}

.big-number {
    font-size: clamp(100px, 12vw, 180px);
    font-weight: 900;
    color: #e5e5e7; /* Abu-abu ultra-light */
    line-height: 1;
    letter-spacing: -0.05em;
    user-select: none;
    transition: color 0.3s ease;
}

/* Hover effect on big number */
.step-row:hover .big-number {
    color: var(--dv-primary-500);
}

.step-header {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 20px;
}

.step-icon-wrap {
    width: 48px;
    height: 48px;
    background-color: #ffffff;
    border: 1px solid #e5e5e7;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--dv-primary-900);
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.step-title {
    font-size: clamp(22px, 3.5vw, 32px);
    font-weight: 800;
    color: var(--dv-primary-900);
    margin: 0;
    letter-spacing: -0.02em;
}

.step-desc {
    font-size: 16px;
    color: var(--dv-neutral-600);
    line-height: 1.8;
    margin: 0;
    text-align: justify;
}

/* Responsive layout */
@media (max-width: 768px) {
    .step-row {
        flex-direction: column !important;
        gap: 30px;
        margin-bottom: 80px;
        text-align: center;
    }
    .step-col-number {
        flex: 1 1 auto;
        order: 1;
    }
    .step-col-content {
        flex: 1 1 auto;
        order: 2;
    }
    .step-header {
        flex-direction: column;
        gap: 12px;
    }
    .big-number {
        font-size: 100px;
    }
    .step-desc {
        text-align: center;
    }
}
</style>

<!-- Hero Section -->
<section class="how-hero">
    <div class="container-drivora">
        <h1>Cara Sewa</h1>
        <p>Proses penyewaan yang praktis tanpa hambatan. Ikuti empat tahap mudah berikut untuk menikmati perjalanan dengan kenyamanan maksimal.</p>
    </div>
</section>

<!-- Timeline Steps Section -->
<section class="how-section">
    <div class="container-drivora">
        <div class="step-container">
            
            <!-- Step 1 -->
            <div class="step-row">
                <div class="step-col-number">
                    <span class="big-number">01</span>
                </div>
                <div class="step-col-content">
                    <div class="step-header">
                        <div class="step-icon-wrap">
                            <i data-lucide="user-plus" style="width: 22px; height: 22px;"></i>
                        </div>
                        <h4 class="step-title">Lengkapi Data Diri</h4>
                    </div>
                    <p class="step-desc">
                        Mulailah dengan mendaftarkan akun di platform Drivora atau masuk ke akun yang sudah ada. Isi data diri serta profil Anda secara lengkap dan valid guna mempermudah proses verifikasi administrasi sewa.
                    </p>
                </div>
            </div>

            <!-- Step 2 (Alternating / Zig-zag) -->
            <div class="step-row flex-row-reverse">
                <div class="step-col-number">
                    <span class="big-number">02</span>
                </div>
                <div class="step-col-content">
                    <div class="step-header">
                        <div class="step-icon-wrap">
                            <i data-lucide="car" style="width: 22px; height: 22px;"></i>
                        </div>
                        <h4 class="step-title">Pilih Unit & Durasi</h4>
                    </div>
                    <p class="step-desc">
                        Telusuri katalog kendaraan dan pilih kendaraan sesuai dengan kebutuhan Anda. Tentukan lokasi cabang pengambilan terdekat, lalu tentukan tanggal mulai dan selesai peminjaman.
                    </p>
                </div>
            </div>

            <!-- Step 3 -->
            <div class="step-row">
                <div class="step-col-number">
                    <span class="big-number">03</span>
                </div>
                <div class="step-col-content">
                    <div class="step-header">
                        <div class="step-icon-wrap">
                            <i data-lucide="credit-card" style="width: 22px; height: 22px;"></i>
                        </div>
                        <h4 class="step-title">Lakukan Pembayaran</h4>
                    </div>
                    <p class="step-desc">
                        Selesaikan pembayaran  melalui sistem checkout kami. Anda dapat menggunakan transfer bank, atau melakukan pembayaran tunai secara langsung saat pengambilan unit di kantor cabang.
                    </p>
                </div>
            </div>

            <!-- Step 4 (Alternating / Zig-zag) -->
            <div class="step-row flex-row-reverse">
                <div class="step-col-number">
                    <span class="big-number">04</span>
                </div>
                <div class="step-col-content">
                    <div class="step-header">
                        <div class="step-icon-wrap">
                            <i data-lucide="key" style="width: 22px; height: 22px;"></i>
                        </div>
                        <h4 class="step-title">Verifikasi & Serah Terima</h4>
                    </div>
                    <p class="step-desc">
                        Kunjungi kantor cabang Drivora pilihan Anda pada waktu yang telah dijadwalkan. Staf kami akan melakukan verifikasi data. Jika verifikasi berhasil, kemudian kendaraan akan siap untuk Anda gunakan.
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
