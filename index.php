<?php

$pageTitle = 'Drivora — Rental Kendaraan Terpercaya di Indonesia';
$bodyClass = 'page-landing';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero section -->
<section class="landing-hero tesla-hero" style="background-image: url('<?= BASE_URL ?>assets/images/slide_1.webp?v=<?= filemtime(__DIR__ . '/assets/images/slide_1.webp') ?>');">
    <div class="hero-top">
        <h1 class="hero-title-landing">
            Perjalanan Nyaman,<br>
            Kapanpun & Dimanapun
        </h1>
        <p class="hero-desc-landing">Drivora memberikan pengalaman penyewaan mobil terbaik dengan proses mudah, harga terjangkau, dan kendaraan yang selalu nyaman untuk Anda.</p>
        
        <!-- Tombol Aksi -->
        <div class="hero-actions-landing">
            <a href="<?= BASE_URL ?>produk.php" class="btn-drivora btn-primary-drivora">Selengkapnya</a>
            <a href="<?= BASE_URL ?>cara-sewa.php" class="btn-drivora btn-secondary-drivora">Cara Sewa</a>
        </div>
    </div>
    
    <div class="hero-bottom">
        <!-- Dot Navigasi Slider -->
        <div class="hero-slider-dots">
            <span class="dot active"></span>
            <span class="dot"></span>
            <span class="dot"></span>
        </div>
    </div>

    <!-- Tombol Navigasi Panah -->
    <button class="hero-slider-prev"><i data-lucide="chevron-left"></i></button>
    <button class="hero-slider-next"><i data-lucide="chevron-right"></i></button>
</section>

<!-- Script Slider Hero -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const hero = document.querySelector('.landing-hero.tesla-hero');
    const prevBtn = document.querySelector('.hero-slider-prev');
    const nextBtn = document.querySelector('.hero-slider-next');
    const dots = document.querySelectorAll('.hero-slider-dots .dot');
    
    const slides = [
        '<?= BASE_URL ?>assets/images/slide_1.webp?v=<?= filemtime(__DIR__ . "/assets/images/slide_1.webp") ?>',
        '<?= BASE_URL ?>assets/images/slide_2.webp?v=<?= filemtime(__DIR__ . "/assets/images/slide_2.webp") ?>',
        '<?= BASE_URL ?>assets/images/slide_3.webp?v=<?= filemtime(__DIR__ . "/assets/images/slide_3.webp") ?>'
    ];
    let currentSlide = 0;
    
    function updateSlide(index) {
        currentSlide = index;
        // Terapkan transisi halus
        hero.style.transition = 'background-image 0.5s ease-in-out';
        hero.style.backgroundImage = `url('${slides[currentSlide]}')`;
        
        dots.forEach((dot, i) => {
            if(i === currentSlide) dot.classList.add('active');
            else dot.classList.remove('active');
        });
    }
    
    prevBtn.addEventListener('click', () => {
        let newIndex = currentSlide - 1;
        if(newIndex < 0) newIndex = slides.length - 1;
        updateSlide(newIndex);
    });
    
    nextBtn.addEventListener('click', () => {
        let newIndex = currentSlide + 1;
        if(newIndex >= slides.length) newIndex = 0;
        updateSlide(newIndex);
    });
    
    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => {
            updateSlide(i);
        });
    });
});
</script>

<!-- Company branding section -->
<section class="company-section">
    <div class="container-drivora company-grid">
        <!-- KIRI: Card Konten -->
        <div class="company-card">
            <!-- Judul -->
            <h2 class="company-heading">
                Ke Mana Pun Arahnya,<br>Drivora Temannya.
            </h2>

            <!-- Deskripsi -->
            <p class="company-description">
                Drivora hadir untuk membuat perjalanan Anda menjadi lebih mudah dan menyenangkan. Kami telah terpercaya dalam menyediakan kendaraan yang selalu dalam kondisi baik dan terawat, kami mempermudah segala kerumita sewa kendaraan konvensional menjadi proses yang cepat dan transparan melalui website kami. Kami bertujuan untuk menghadirkan kendaraan yang mudah digunakan bagi semua orang, kapan saja dan dimana saja.
            </p>

            <!-- Tombol Aksi -->
            <div class="company-actions">
                <a href="<?= BASE_URL ?>tentang-kami.php" class="btn-drivora btn-neutral-drivora shadow-xs">
                    Tentang Kami <i data-lucide="chevron-right" style="width:14px;height:14px;"></i>
                </a>
            </div>
        </div>

        <!-- KANAN: Gambar Showroom -->
        <div class="company-image-wrap">
            <img src="<?= BASE_URL ?>assets/images/company_showroom.webp" alt="Showroom Drivora">
        </div>
    </div>
</section>

<!-- Section kendaraan rekomendasi -->
<section class="produk-section" style="padding: 60px 0; background-color: var(--dv-neutral-50);">
    <div class="container-drivora">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="section-title-katalog mb-0" style="font-size: 32px; font-weight: 700; color: var(--dv-neutral-900); letter-spacing: -0.02em;">Rekomendasi Kendaraan</h3>
            <a href="<?= BASE_URL ?>produk.php" class="btn-drivora btn-secondary-drivora py-2 px-3 fw-bold text-decoration-none" style="font-size: 13px; border-radius: var(--radius-md);">Lihat Semua Produk</a>
        </div>
        <div class="produk-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 30px;">
            <?php 
            $isLoggedIn = isset($_SESSION['user_id']);
            $qHomeRec = mysqli_query($koneksi, "
                SELECT k.*, COUNT(dt.id_kendaraan) AS total_transaksi 
                FROM kendaraan k 
                LEFT JOIN detail_transaksi dt ON k.id_kendaraan = dt.id_kendaraan 
                GROUP BY k.id_kendaraan 
                ORDER BY total_transaksi DESC, k.id_kendaraan DESC
            ");
            if ($qHomeRec && mysqli_num_rows($qHomeRec) > 0): 
                $homeRecCounter = 0;
                while (($row = mysqli_fetch_assoc($qHomeRec)) && $homeRecCounter < 4): 
                    $homeRecCounter++;
                    $detailLink = $isLoggedIn 
                        ? BASE_URL . 'detail-produk.php?id=' . $row['id_kendaraan'] 
                        : BASE_URL . 'login.php?redirect=' . urlencode('detail-produk.php?id=' . $row['id_kendaraan']);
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
            <?php 
                endwhile; 
            endif; 
            ?>
        </div>
    </div>
</section>

<!-- File CSS & JS Leaflet Map -->
<link rel="stylesheet" href="<?= BASE_URL ?>assets/vendor/leaflet/leaflet.css" />
<script src="<?= BASE_URL ?>assets/vendor/leaflet/leaflet.js"></script>

<!-- Section penawaran & peta -->
<section class="offers-map-section">
    <div class="container-drivora">
        <!-- ATAS: Grid Card Penawaran -->
        <div class="offers-cards-grid">
            <!-- Card Kiri: Pilihan Mobil -->
            <div class="offer-mini-card">
                <div class="offer-mini-info">
                    <h4 class="offer-mini-title">Pilihan Mobil</h4>
                    <p class="offer-mini-desc">Lihat daftar kendaraan siap pakai dengan tarif sewa terbaik untuk perjalanan Anda.</p>
                    <div class="offer-mini-actions">
                        <a href="<?= BASE_URL ?>produk.php" class="btn-drivora btn-neutral-drivora shadow-xs">
                            Lihat Detail <i data-lucide="chevron-right" style="width:14px;height:14px;"></i>
                        </a>
                    </div>
                </div>
                <div class="offer-mini-img-wrap">
                    <img src="<?= BASE_URL ?>assets/images/left_card.webp" alt="Pilihan Mobil Drivora">
                </div>
            </div>

            <!-- Card Kanan: Cara Sewa -->
            <div class="offer-mini-card">
                <div class="offer-mini-info">
                    <h4 class="offer-mini-title">Cara Sewa</h4>
                    <p class="offer-mini-desc">Pelajari langkah mudah memesan kendaraan secara online, dengan proses cepat dan mudah.</p>
                    <div class="offer-mini-actions">
                        <a href="<?= BASE_URL ?>cara-sewa.php" class="btn-drivora btn-neutral-drivora shadow-xs">
                            Pelajari Selengkapnya <i data-lucide="chevron-right" style="width:14px;height:14px;"></i>
                        </a>
                    </div>
                </div>
                <div class="offer-mini-img-wrap">
                    <img src="<?= BASE_URL ?>assets/images/right_card.webp" alt="Cara Sewa Drivora">
                </div>
            </div>
        </div>

        <!-- BAWAH: Baris Peta Interaktif Full-Width -->
        <div class="map-row">
            <button id="map-find-me" class="btn-drivora btn-secondary-drivora shadow-xs map-find-me-btn">
                <i data-lucide="map-pin" style="width:14px;height:14px;"></i> Find Me
            </button>
            <div id="map-canvas" class="map-container-leaflet"></div>
        </div>
    </div>
</section>

<!-- Section mitra otomotif -->
<?php
$vToyota = file_exists(__DIR__ . '/assets/images/mobil_preview_toyota.webp') ? filemtime(__DIR__ . '/assets/images/mobil_preview_toyota.webp') : time();
$vHonda = file_exists(__DIR__ . '/assets/images/mobil_preview_honda.webp') ? filemtime(__DIR__ . '/assets/images/mobil_preview_honda.webp') : time();
$vChery = file_exists(__DIR__ . '/assets/images/mobil_preview_chery.webp') ? filemtime(__DIR__ . '/assets/images/mobil_preview_chery.webp') : time();
$vMitsubishi = file_exists(__DIR__ . '/assets/images/mobil_preview_mitsubishi.webp') ? filemtime(__DIR__ . '/assets/images/mobil_preview_mitsubishi.webp') : time();
$vHyundai = file_exists(__DIR__ . '/assets/images/mobil_preview_hyundai.webp') ? filemtime(__DIR__ . '/assets/images/mobil_preview_hyundai.webp') : time();
?>
<section class="partner-section">
    <div class="container-drivora">
        <h2 class="partner-header">Mitra Otomotif Kami</h2>
        
        <div class="partner-showcase">
            <button class="partner-btn" id="partner-prev"><i data-lucide="chevron-left"></i></button>
            
            <div class="partner-main">
                <img src="<?= BASE_URL ?>assets/images/mobil_preview_toyota.webp?v=<?= $vToyota ?>" alt="Partner Car" class="partner-bg" id="partner-car-img">
                <div class="partner-overlay-gradient"></div>
                <div class="partner-logo-right">
                    <img src="<?= BASE_URL ?>assets/images/logo_toyota_square.png?v=7" alt="TOYOTA" id="partner-logo-img" onerror="this.style.display='none'">
                </div>
            </div>
            
            <button class="partner-btn" id="partner-next"><i data-lucide="chevron-right"></i></button>
        </div>
    </div>

    <!-- Carousel Full-Width (di luar container-drivora) -->
    <div class="brand-carousel-wrapper">
        <!-- Baris 1: Bergerak ke Kiri -->
        <div class="brand-carousel">
            <div class="brand-carousel-track">
                <img src="<?= BASE_URL ?>assets/images/logo_honda.png?v=7" alt="Honda">
                <img src="<?= BASE_URL ?>assets/images/logo_chery.png?v=7" alt="Chery">
                <img src="<?= BASE_URL ?>assets/images/logo_toyota.png?v=7" alt="Toyota">
                <img src="<?= BASE_URL ?>assets/images/logo_mitsubishi.png?v=7" alt="Mitsubishi">
                <img src="<?= BASE_URL ?>assets/images/logo_hyundai.png?v=7" alt="Hyundai">
                
                <!-- Duplikasi logo untuk memastikan looping berjalan mulus tanpa celah -->
                <img src="<?= BASE_URL ?>assets/images/logo_honda.png?v=7" alt="Honda">
                <img src="<?= BASE_URL ?>assets/images/logo_chery.png?v=7" alt="Chery">
                <img src="<?= BASE_URL ?>assets/images/logo_toyota.png?v=7" alt="Toyota">
                <img src="<?= BASE_URL ?>assets/images/logo_mitsubishi.png?v=7" alt="Mitsubishi">
                <img src="<?= BASE_URL ?>assets/images/logo_hyundai.png?v=7" alt="Hyundai">

                <img src="<?= BASE_URL ?>assets/images/logo_honda.png?v=7" alt="Honda">
                <img src="<?= BASE_URL ?>assets/images/logo_chery.png?v=7" alt="Chery">
                <img src="<?= BASE_URL ?>assets/images/logo_toyota.png?v=7" alt="Toyota">
                <img src="<?= BASE_URL ?>assets/images/logo_mitsubishi.png?v=7" alt="Mitsubishi">
                <img src="<?= BASE_URL ?>assets/images/logo_hyundai.png?v=7" alt="Hyundai">

                <img src="<?= BASE_URL ?>assets/images/logo_honda.png?v=7" alt="Honda">
                <img src="<?= BASE_URL ?>assets/images/logo_chery.png?v=7" alt="Chery">
                <img src="<?= BASE_URL ?>assets/images/logo_toyota.png?v=7" alt="Toyota">
                <img src="<?= BASE_URL ?>assets/images/logo_mitsubishi.png?v=7" alt="Mitsubishi">
                <img src="<?= BASE_URL ?>assets/images/logo_hyundai.png?v=7" alt="Hyundai">
            </div>
        </div>

        <!-- Baris 2: Bergerak ke Kanan -->
        <div class="brand-carousel brand-carousel--reverse">
            <div class="brand-carousel-track">
                <img src="<?= BASE_URL ?>assets/images/logo_hyundai.png?v=7" alt="Hyundai">
                <img src="<?= BASE_URL ?>assets/images/logo_mitsubishi.png?v=7" alt="Mitsubishi">
                <img src="<?= BASE_URL ?>assets/images/logo_toyota.png?v=7" alt="Toyota">
                <img src="<?= BASE_URL ?>assets/images/logo_chery.png?v=7" alt="Chery">
                <img src="<?= BASE_URL ?>assets/images/logo_honda.png?v=7" alt="Honda">
                
                <!-- Duplikasi logo untuk memastikan looping berjalan mulus tanpa celah -->
                <img src="<?= BASE_URL ?>assets/images/logo_hyundai.png?v=7" alt="Hyundai">
                <img src="<?= BASE_URL ?>assets/images/logo_mitsubishi.png?v=7" alt="Mitsubishi">
                <img src="<?= BASE_URL ?>assets/images/logo_toyota.png?v=7" alt="Toyota">
                <img src="<?= BASE_URL ?>assets/images/logo_chery.png?v=7" alt="Chery">
                <img src="<?= BASE_URL ?>assets/images/logo_honda.png?v=7" alt="Honda">

                <img src="<?= BASE_URL ?>assets/images/logo_hyundai.png?v=7" alt="Hyundai">
                <img src="<?= BASE_URL ?>assets/images/logo_mitsubishi.png?v=7" alt="Mitsubishi">
                <img src="<?= BASE_URL ?>assets/images/logo_toyota.png?v=7" alt="Toyota">
                <img src="<?= BASE_URL ?>assets/images/logo_chery.png?v=7" alt="Chery">
                <img src="<?= BASE_URL ?>assets/images/logo_honda.png?v=7" alt="Honda">

                <img src="<?= BASE_URL ?>assets/images/logo_hyundai.png?v=7" alt="Hyundai">
                <img src="<?= BASE_URL ?>assets/images/logo_mitsubishi.png?v=7" alt="Mitsubishi">
                <img src="<?= BASE_URL ?>assets/images/logo_toyota.png?v=7" alt="Toyota">
                <img src="<?= BASE_URL ?>assets/images/logo_chery.png?v=7" alt="Chery">
                <img src="<?= BASE_URL ?>assets/images/logo_honda.png?v=7" alt="Honda">
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const partnerSlides = [
        {
            brand: 'TOYOTA',
            carImg: '<?= BASE_URL ?>assets/images/mobil_preview_toyota.webp?v=<?= $vToyota ?>',
            logoImg: '<?= BASE_URL ?>assets/images/logo_toyota_square.png?v=7'
        },
        {
            brand: 'HONDA',
            carImg: '<?= BASE_URL ?>assets/images/mobil_preview_honda.webp?v=<?= $vHonda ?>',
            logoImg: '<?= BASE_URL ?>assets/images/logo_honda_square.png?v=7'
        },
        {
            brand: 'CHERY',
            carImg: '<?= BASE_URL ?>assets/images/mobil_preview_chery.webp?v=<?= $vChery ?>',
            logoImg: '<?= BASE_URL ?>assets/images/logo_chery_square.png?v=7'
        },
        {
            brand: 'MITSUBISHI',
            carImg: '<?= BASE_URL ?>assets/images/mobil_preview_mitsubishi.webp?v=<?= $vMitsubishi ?>',
            logoImg: '<?= BASE_URL ?>assets/images/logo_mitsubishi_square.png?v=7'
        },
        {
            brand: 'HYUNDAI',
            carImg: '<?= BASE_URL ?>assets/images/mobil_preview_hyundai.webp?v=<?= $vHyundai ?>',
            logoImg: '<?= BASE_URL ?>assets/images/logo_hyundai_square.png?v=7'
        }
    ];

    let currentPartnerIndex = 0;
    const carImgEl = document.getElementById('partner-car-img');
    const logoImgEl = document.getElementById('partner-logo-img');
    const prevBtn = document.getElementById('partner-prev');
    const nextBtn = document.getElementById('partner-next');

    if (!carImgEl || !logoImgEl || !prevBtn || !nextBtn) return;

    let isTransitioning = false;

    function changePartnerSlide(newIndex) {
        if (isTransitioning) return;
        isTransitioning = true;

        // Efek fade out (menghilang)
        carImgEl.classList.add('partner-fade-out');
        logoImgEl.classList.add('partner-fade-out');

        const nextSlideData = partnerSlides[newIndex];
        let carLoaded = false;
        let logoLoaded = false;

        function checkPreloadsComplete() {
            if (carLoaded && logoLoaded) {
                currentPartnerIndex = newIndex;
                
                carImgEl.src = nextSlideData.carImg;
                carImgEl.alt = `${nextSlideData.brand} Car Preview`;
                logoImgEl.src = nextSlideData.logoImg;
                logoImgEl.alt = `${nextSlideData.brand} Logo`;

                // Wait brief moment so browser registers src changes before fading back in
                setTimeout(() => {
                    carImgEl.classList.remove('partner-fade-out');
                    logoImgEl.classList.remove('partner-fade-out');
                    
                    // Allow next click after fade-in transition completes
                    setTimeout(() => {
                        isTransitioning = false;
                    }, 300);
                }, 50);
            }
        }

        // Preload Car Preview Image
        const tempCarImg = new Image();
        tempCarImg.src = nextSlideData.carImg;
        tempCarImg.onload = function() {
            carLoaded = true;
            checkPreloadsComplete();
        };
        tempCarImg.onerror = function() {
            carLoaded = true;
            checkPreloadsComplete();
        };

        // Preload Logo Image
        const tempLogoImg = new Image();
        tempLogoImg.src = nextSlideData.logoImg;
        tempLogoImg.onload = function() {
            logoLoaded = true;
            checkPreloadsComplete();
        };
        tempLogoImg.onerror = function() {
            logoLoaded = true;
            checkPreloadsComplete();
        };
    }

    prevBtn.addEventListener('click', () => {
        let idx = currentPartnerIndex - 1;
        if (idx < 0) idx = partnerSlides.length - 1;
        changePartnerSlide(idx);
    });

    nextBtn.addEventListener('click', () => {
        let idx = currentPartnerIndex + 1;
        if (idx >= partnerSlides.length) idx = 0;
        changePartnerSlide(idx);
    });
});
</script>

<script>
// Inisialisasi Ikon Lucide
if (typeof lucide !== 'undefined') {
    lucide.createIcons();
}

// Inisialisasi Peta Leaflet
document.addEventListener('DOMContentLoaded', function() {
    if (typeof L === 'undefined') return;

    // Koordinat pusat Jawa Timur (di antara Malang & Surabaya)
    var map = L.map('map-canvas', {
        center: [-7.6, 112.68],
        zoom: 9,
        zoomControl: false
    });

    // Tambahkan tombol zoom di pojok kanan atas
    L.control.zoom({
        position: 'topright'
    }).addTo(map);

    // Tambahkan Layer OpenStreetMap
    // Berjalan online; menampilkan grid fallback jika offline
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Daftar koordinat cabang Drivora (Malang, Surabaya, Jakarta, Bali, Jogja)
    var branches = [
        {
            name: 'Drivora Kantor Pusat (Malang)',
            coords: [-7.9422, 112.6206],
            address: 'Jl. Soekarno Hatta No.9, Jatimulyo, Kec. Lowokwaru, Kota Malang, Jawa Timur 65141'
        },
        {
            name: 'Drivora Cabang Surabaya',
            coords: [-7.2575, 112.7521],
            address: 'Jl. Tunjungan No. 88, Surabaya'
        },
        {
            name: 'Drivora Cabang Jakarta',
            coords: [-6.2088, 106.8456],
            address: 'Jl. Jenderal Sudirman No. 12, Jakarta Pusat'
        },
        {
            name: 'Drivora Cabang Bali',
            coords: [-8.7224, 115.1786],
            address: 'Jl. Bypass Ngurah Rai No. 45, Kuta, Bali'
        },
        {
            name: 'Drivora Cabang Jogja',
            coords: [-7.7971, 110.3705],
            address: 'Jl. Malioboro No. 25, Yogyakarta'
        }
    ];

    // Menggunakan file ikon marker lokal
    var defaultIcon = L.icon({
        iconUrl: '<?= BASE_URL ?>assets/vendor/leaflet/images/marker-icon.png',
        iconRetinaUrl: '<?= BASE_URL ?>assets/vendor/leaflet/images/marker-icon-2x.png',
        shadowUrl: '<?= BASE_URL ?>assets/vendor/leaflet/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });

    // Tambahkan marker ke peta
    var markerGroup = L.featureGroup();
    branches.forEach(function(branch) {
        var marker = L.marker(branch.coords, { icon: defaultIcon })
            .addTo(map)
            .bindPopup('<b>' + branch.name + '</b><br>' + branch.address);
        markerGroup.addLayer(marker);
    });
    
    // Sesuaikan posisi kamera peta agar seluruh cabang terlihat
    map.fitBounds(markerGroup.getBounds(), { padding: [50, 50] });

    // Fitur Deteksi Lokasi Pengguna (Find Me)
    var findMeBtn = document.getElementById('map-find-me');
    if (findMeBtn) {
        findMeBtn.addEventListener('click', function() {
            if (navigator.geolocation) {
                findMeBtn.innerHTML = '<i data-lucide="loader-2" class="spin" style="width:14px;height:14px;"></i> Mencari...';
                if (window.lucide) lucide.createIcons();
                
                navigator.geolocation.getCurrentPosition(function(position) {
                    var lat = position.coords.latitude;
                    var lon = position.coords.longitude;
                    
                    var userIcon = L.icon({
                        iconUrl: '<?= BASE_URL ?>assets/vendor/leaflet/images/marker-icon.png',
                        shadowUrl: '<?= BASE_URL ?>assets/vendor/leaflet/images/marker-shadow.png',
                        iconSize: [25, 41],
                        iconAnchor: [12, 41],
                        popupAnchor: [1, -34],
                        shadowSize: [41, 41]
                    });
                    
                    L.marker([lat, lon], { icon: userIcon }).addTo(map)
                        .bindPopup('<b>Lokasi Anda</b>').openPopup();
                        
                    map.setView([lat, lon], 12);
                    
                    findMeBtn.innerHTML = '<i data-lucide="map-pin" style="width:14px;height:14px;"></i> Find Me';
                    if (window.lucide) lucide.createIcons();
                }, function(error) {
                    alert('Gagal mendapatkan lokasi: ' + error.message);
                    findMeBtn.innerHTML = '<i data-lucide="map-pin" style="width:14px;height:14px;"></i> Find Me';
                    if (window.lucide) lucide.createIcons();
                });
            } else {
                alert('Geolocation tidak didukung oleh browser Anda.');
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
