<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/middleware.php';

$pageTitle = 'Tentang Kami — Drivora';
$bodyClass = 'page-about';
require_once __DIR__ . '/includes/header.php';
?>

<style>
.about-hero-full {
    width: 100%;
    height: 400px;
    position: relative;
    background-image: url('<?= BASE_URL ?>assets/images/company_showroom.webp');
    background-size: cover;
    background-position: center;
    margin: 0;
    padding: 0;
    display: flex;
    align-items: flex-end;
    justify-content: flex-start;
}
.about-hero-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to bottom, rgba(1, 28, 55, 0.1), rgba(1, 28, 55, 0.8));
}
.about-hero-content {
    position: relative;
    z-index: 2;
    padding: 40px 6%;
    color: #ffffff;
}
.about-hero-content h1 {
    font-size: clamp(32px, 5vw, 48px);
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: -0.02em;
    margin-bottom: 8px;
    color: #ffffff !important;
}
.about-hero-content p {
    font-size: clamp(14px, 2vw, 16px);
    font-weight: 500;
    opacity: 0.85;
    margin: 0;
    color: #ffffff !important;
}

.about-split-section {
    width: 100%;
    overflow: hidden;
}

.full-split-row {
    display: flex;
    flex-wrap: wrap;
    width: 100%;
    margin: 0;
    padding: 0;
}

.full-split-col-text {
    flex: 1 1 50%;
    min-width: 320px;
    background-color: var(--dv-neutral-50); /* menggunakan warna putih dari design system */
    padding: 80px 8%;
    display: flex;
    flex-direction: column;
    justify-content: center;
    color: #111111;
}

.full-split-col-img {
    flex: 1 1 50%;
    min-width: 320px;
    position: relative;
    min-height: 500px;
}

.full-split-col-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    position: absolute;
    top: 0;
    left: 0;
}

.img-overlay-text {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(1, 28, 55, 0.45); /* soft primary-900 overlay */
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px;
}

.img-overlay-text h2 {
    font-size: clamp(28px, 4.5vw, 48px);
    font-weight: 800;
    color: #ffffff;
    line-height: 1.1;
    text-transform: uppercase;
    letter-spacing: -0.03em;
    text-align: center;
}

.content-block {
    display: flex;
    gap: 20px;
}

.content-label {
    width: 100px;
    flex-shrink: 0;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.15em;
    color: var(--dv-neutral-500);
    text-transform: uppercase;
    padding-top: 4px;
}

.content-body {
    flex-grow: 1;
}

.content-body h3 {
    font-size: clamp(18px, 2.5vw, 24px);
    font-weight: 800;
    line-height: 1.2;
    margin-bottom: 16px;
    text-transform: uppercase;
    color: var(--dv-primary-900);
}

.content-body p {
    font-size: 15px;
    line-height: 1.8;
    color: var(--dv-neutral-600);
    margin-bottom: 16px;
    text-align: justify;
}

.content-body p:last-child {
    margin-bottom: 0;
}

.content-quote {
    font-size: 16px;
    line-height: 1.7;
    font-weight: 700;
    font-style: italic;
    color: var(--dv-primary-900);
    margin-bottom: 16px;
    position: relative;
    padding-left: 15px;
    border-left: 3px solid var(--dv-primary-500);
}

.content-author {
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.05em;
    color: var(--dv-neutral-500);
}

/* Halftone Pattern Background */
.halftone-bg {
    flex: 1 1 50%;
    min-width: 320px;
    background-color: var(--dv-primary-50); /* menggunakan warna biru muda dari design system */
    background-image: radial-gradient(var(--dv-primary-900) 25%, transparent 25%),
                      radial-gradient(var(--dv-primary-900) 25%, transparent 25%);
    background-size: 16px 16px;
    background-position: 0 0, 8px 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 60px 40px;
    min-height: 500px;
}

.halftone-content {
    background-color: var(--dv-primary-900);
    padding: 40px 50px;
    border: 3px solid var(--dv-primary-900);
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}

.halftone-content h2 {
    font-size: clamp(26px, 4vw, 42px);
    font-weight: 800;
    color: #ffffff;
    line-height: 1.15;
    text-transform: uppercase;
    letter-spacing: -0.02em;
    margin: 0;
    text-align: center;
}

@media (max-width: 768px) {
    .full-split-col-text {
        padding: 60px 24px;
    }
    .content-block {
        flex-direction: column;
        gap: 8px;
    }
    .content-label {
        width: auto;
        padding-top: 0;
    }
    .full-split-col-img {
        min-height: 350px;
    }
    .halftone-bg {
        min-height: 350px;
        padding: 40px 20px;
    }
    .row-reverse-mobile {
        flex-direction: column-reverse;
    }
}

/* Executive Leadership Section (Premium Separated Rectangular Cards) */
.leaders-grid {
    display: flex;
    justify-content: center;
    gap: 32px;
    flex-wrap: wrap;
    margin-top: 40px;
}

.leader-card {
    background-color: transparent;
    border: none;
    border-radius: 0;
    width: 260px; /* Menyesuaikan lebar foto dengan jarak yang rapi */
    padding: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    text-decoration: none;
    cursor: pointer;
    box-shadow: none;
}

.leader-card:hover {
    transform: translateY(-8px);
    background-color: transparent;
    border-color: transparent;
    box-shadow: none;
}

.leader-img-wrapper {
    width: 240px;
    height: 320px; /* Perfect portrait rectangular size */
    border-radius: 16px;
    overflow: hidden;
    background-color: var(--dv-neutral-100);
    border: 1.5px solid var(--dv-neutral-200);
    transition: border-color 0.4s ease, box-shadow 0.4s ease, transform 0.4s ease;
    margin-bottom: 16px;
    box-shadow: var(--shadow-sm);
    position: relative;
}

.leader-img-wrapper img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transform: scale(1.22); /* Zoom to crop white border */
    transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

.leader-card:hover .leader-img-wrapper {
    border-color: var(--dv-primary-500);
    box-shadow: 0 8px 24px rgba(28, 141, 227, 0.2);
}

.leader-card:hover .leader-img-wrapper img {
    transform: scale(1.28);
}

.leader-info {
    text-align: center;
    transition: transform 0.4s ease;
}

.leader-card:hover .leader-info {
    transform: translateY(-2px);
}

.leader-name {
    font-size: 22px;
    font-weight: 800;
    color: var(--dv-primary-900);
    margin-bottom: 6px;
    letter-spacing: -0.02em;
    text-transform: uppercase;
}

.leader-role {
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.12em;
    color: var(--dv-primary-500);
    text-transform: uppercase;
    margin: 0;
}

/* Responsive styling for mobile */
@media (max-width: 768px) {
    .leaders-grid {
        gap: 24px;
    }
    .leader-card {
        width: 100%;
        max-width: 320px;
        padding: 30px 20px;
    }
    .leader-img-wrapper {
        width: 200px;
        height: 260px;
    }
}
</style>

<!-- About Hero Section (Full Width) -->
<section class="about-hero-full">
    <div class="about-hero-overlay"></div>
    <div class="about-hero-content">
        <h1 class="fw-bold text-white">Tentang Drivora</h1>
        <p class="text-white">Platform Digital Rental Kendaraan Terpercaya di Indonesia</p>
    </div>
</section>

<!-- Split Screen Layout Section (Full Width, No Container) -->
<section class="about-split-section">
    <!-- Baris 1: Profil & Pesan Pendiri -->
    <div class="full-split-row">
        <!-- Kolom Kiri: Teks Profil & Pendiri -->
        <div class="full-split-col-text">
            <!-- Profil Blok -->
            <div class="content-block" id="company-profiles">
                <div class="content-label">PROFIL</div>
                <div class="content-body">
                    <h3>Mobilitas Tanpa Batas Bersama Drivora</h3>
                    <p>
                        Drivora adalah platform digital persewaan kendaraan terpercaya di Indonesia yang dirancang untuk mempermudah mobilitas Anda. Berdiri dengan visi memodernisasi cara rental kendaraan konvensional, kami hadir menawarkan proses pemesanan 100% digital yang cepat, transparan, dan aman.
                    </p>
                    <p>
                        Kami menyediakan berbagai pilihan armada mobil dalam kondisi prima dan bersih, yang terhubung langsung dengan jaringan kantor cabang kami. Drivora berkomitmen menghadirkan pengalaman berkendara terbaik tanpa biaya siluman demi kenyamanan perjalanan bisnis, wisata, maupun harian Anda.
                    </p>
                </div>
            </div>
            
            <!-- Spacer / Pemisah Garis Halus -->
            <div style="height: 1px; background-color: rgba(0,0,0,0.08); margin: 40px 0;"></div>

            <!-- Pendiri Blok -->
            <div class="content-block" id="message-founder">
                <div class="content-label">PENDIRI</div>
                <div class="content-body">
                    <h3>Komitmen Pelayanan yang Utama</h3>
                    <div class="content-quote">
                        "Drivora didirikan dengan satu filosofi sederhana: memberikan kenyamanan perjalanan bagi setiap orang tanpa adanya rasa khawatir. Kami ingin memastikan bahwa setiap transaksi sewa yang Anda lakukan di platform kami berjalan dengan jujur, transparan, dan instan. Prioritas kami bukanlah sekadar menyewakan mobil, melainkan mengantarkan Anda sampai ke tujuan dengan senyuman."
                    </div>
                    <div class="content-author">
                        — FAREL & JESYCA, FOUNDER & CEO DRIVORA GROUP
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Kolom Kanan: Gambar Gedung Showroom Drivora -->
        <div class="full-split-col-img">
            <img src="<?= BASE_URL ?>assets/images/company_building.jpg" alt="Drivora Showroom Building">
            <div class="img-overlay-text">
                <h2>Layanan<br>Jujur,<br>Prima &<br>Transparan</h2>
            </div>
        </div>
    </div>

    <!-- Baris 2: Visi & Misi (Halftone & Text) -->
    <div class="full-split-row row-reverse-mobile">
        <!-- Kolom Kiri: Pattern Halftone/Teks Besar -->
        <div class="halftone-bg">
            <div class="halftone-content">
                <h2>Nyaman<br>Perjalanannya,<br>Aman<br>Armadanya</h2>
            </div>
        </div>

        <!-- Kolom Kanan: Teks Visi & Misi -->
        <div class="full-split-col-text" style="background-color: var(--dv-neutral-50);" id="visi-misi">
            <!-- Visi Blok -->
            <div class="content-block">
                <div class="content-label">VISI</div>
                <div class="content-body">
                    <h3>Visi Kami</h3>
                    <p style="font-size: 16px; font-weight: 600; color: var(--dv-primary-900); line-height: 1.7;">
                        Menjadi pionir platform sewa kendaraan digital nomor satu di Indonesia yang dikenal karena keandalan unitnya, keterbukaan harga, serta kemudahan pelayanan pelanggan berbasis teknologi terdepan.
                    </p>
                </div>
            </div>

            <!-- Spacer / Pemisah Garis Halus -->
            <div style="height: 1px; background-color: rgba(0,0,0,0.08); margin: 40px 0;"></div>

            <!-- Misi Blok -->
            <div class="content-block">
                <div class="content-label">MISI</div>
                <div class="content-body">
                    <h3>Misi Kami</h3>
                    <ul class="list-unstyled" style="font-size: 15px; line-height: 1.8; color: var(--dv-neutral-600); padding-left: 0;">
                        <li class="mb-3 d-flex align-items-start">
                            <span style="color: var(--dv-success); font-weight: 900; margin-right: 10px;">✔</span>
                            <span>Menyediakan armada kendaraan modern yang rutin dirawat dan diinspeksi secara menyeluruh.</span>
                        </li>
                        <li class="mb-3 d-flex align-items-start">
                            <span style="color: var(--dv-success); font-weight: 900; margin-right: 10px;">✔</span>
                            <span>Menyajikan sistem harga jujur tanpa biaya tersembunyi demi kepercayaan jangka panjang.</span>
                        </li>
                        <li class="d-flex align-items-start">
                            <span style="color: var(--dv-success); font-weight: 900; margin-right: 10px;">✔</span>
                            <span>Mempermudah proses transaksi melalui sistem pembayaran multi-metode yang aman dan instan.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Executive Leadership Section (Small & Unique Style) -->
<section class="leaders-section" style="padding: 80px 0; background-color: var(--dv-neutral-50); border-top: 1px solid var(--dv-neutral-100);">
    <div class="container-drivora">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-dark mb-0" style="font-size: 28px; letter-spacing: -0.02em; text-transform: uppercase;">Kepemimpinan Drivora</h2>
        </div>

        <div class="leaders-grid">
            <!-- Leader 1: Farel -->
            <div class="leader-card">
                <div class="leader-img-wrapper">
                    <img src="<?= BASE_URL ?>assets/images/revisi-foto-farel.png?v=<?= filemtime(__DIR__ . '/assets/images/revisi-foto-farel.png') ?>" alt="Farel — Founder & CEO">
                </div>
                <div class="leader-info">
                    <h4 class="leader-name">Farel</h4>
                    <span class="leader-role">Founder & CEO</span>
                </div>
            </div>

            <!-- Leader 2: Jesyca -->
            <div class="leader-card">
                <div class="leader-img-wrapper">
                    <img src="<?= BASE_URL ?>assets/images/revisi-foto-jesyca.png?v=<?= filemtime(__DIR__ . '/assets/images/revisi-foto-jesyca.png') ?>" alt="Jesyca — Co-Founder & COO">
                </div>
                <div class="leader-info">
                    <h4 class="leader-name">Jesyca</h4>
                    <span class="leader-role">Co-Founder & COO</span>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
