<?php 
$isAdminPage = (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false);
?>
<?php if (!$isAdminPage): ?>
<!-- Footer -->
<footer class="footer-drivora">
    <div class="footer-container">
        <div class="footer-grid">
            <!-- Kolom 1: Brand & Kantor Utama -->
            <div class="footer-col">
                <img src="<?= BASE_URL ?>assets/images/logo_drivora.png" 
                     alt="Drivora Logo" 
                     class="footer-brand-logo">
                <p class="footer-brand-text">
                    <strong>Drivora Main Office</strong><br>
                    Jl. Soekarno Hatta No.9, Jatimulyo,<br>
                    Kec. Lowokwaru, Kota Malang,<br>
                    Jawa Timur 65141
                </p>
                <ul class="footer-links" style="margin-top: 16px;">
                    <li><a href="<?= BASE_URL ?>#syarat-ketentuan">Syarat & Ketentuan</a></li>
                    <li><a href="<?= BASE_URL ?>#kebijakan-privasi">Kebijakan Privasi</a></li>
                    <li><a href="<?= BASE_URL ?>#kebijakan-perusahaan">Kebijakan Perusahaan</a></li>
                </ul>
            </div>

            <!-- Kolom 2: Tentang Kami -->
            <div class="footer-col">
                <h4 class="footer-heading">Tentang Kami</h4>
                <ul class="footer-links">
                    <li><a href="<?= BASE_URL ?>#company-profiles">Profil Perusahaan</a></li>
                    <li><a href="<?= BASE_URL ?>#message-founder">Pesan dari Pendiri</a></li>
                    <li><a href="<?= BASE_URL ?>#visi-misi">Visi & Misi</a></li>
                </ul>
            </div>

            <!-- Kolom 3: Layanan Drivora -->
            <div class="footer-col">
                <h4 class="footer-heading">Layanan Drivora</h4>
                <ul class="footer-links">
                    <li><a href="<?= BASE_URL ?>produk.php">Lihat Produk</a></li>
                    <li><a href="<?= BASE_URL ?>bantuan.php">Bantuan</a></li>
                </ul>
            </div>

            <!-- Kolom 4: Ikuti Kami -->
            <div class="footer-col">
                <h4 class="footer-heading">Ikuti Kami</h4>
                <p class="footer-brand-text">
                    Jangan ketinggalan berbagai promo menarik, ikuti Drivora di sini!
                </p>
                <div class="footer-social">
                    <a href="https://instagram.com/drivora" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-instagram"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"></line></svg>
                    </a>
                    <a href="https://x.com/drivora" target="_blank" rel="noopener noreferrer" aria-label="X (Twitter)">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                    </a>
                    <a href="https://youtube.com/@drivora" target="_blank" rel="noopener noreferrer" aria-label="YouTube">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-youtube"><path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17z"></path><polygon points="10 15 15 12 10 9 10 15"></polygon></svg>
                    </a>
                </div>
            </div>
        </div>

        <!-- Bagian Bawah Footer / Hak Cipta -->
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> Drivora. All rights reserved. Sistem Peminjaman Kendaraan.</p>
        </div>
    </div>
</footer>
<?php endif; ?>

<!-- Scripts -->
<!-- Bootstrap 5.3.3 JS Bundle (Lokal) -->
<script src="<?= BASE_URL ?>assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

<!-- Lucide Icons (Lokal) -->
<script src="<?= BASE_URL ?>assets/vendor/lucide/lucide.min.js"></script>

<!-- Inisialisasi Lucide Icons -->
<script>
    // Inisialisasi semua ikon Lucide pada halaman
    lucide.createIcons();
</script>

<!-- Efek Scroll Navbar & Navigasi Mobile -->
<script>
    // Efek scroll pada navbar
    (function() {
        const navbar = document.getElementById('mainNavbar');
        if (!navbar) return;

        function handleScroll() {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        }

        window.addEventListener('scroll', handleScroll, { passive: true });
        handleScroll(); // Jalankan saat halaman dimuat
    })();

    // Toggle navigasi mobile
    function toggleMobileNav() {
        const navLinks = document.getElementById('navLinks');
        const navOverlay = document.getElementById('navOverlay');
        if (navLinks && navOverlay) {
            navLinks.classList.toggle('open');
            navOverlay.classList.toggle('active');
            document.body.style.overflow = navLinks.classList.contains('open') ? 'hidden' : '';
        }
    }

    // Toggle dropdown user
    function toggleUserDropdown() {
        const dropdown = document.getElementById('userDropdown');
        if (dropdown) {
            dropdown.classList.toggle('active');
        }
    }

    // Tutup dropdown jika mengklik di luar menu
    document.addEventListener('click', function(e) {
        const dropdown = document.getElementById('userDropdown');
        if (dropdown && !dropdown.contains(e.target)) {
            dropdown.classList.remove('active');
        }
    });

    // Animasi scroll reveal (memunculkan konten saat di-scroll)
    (function() {
        const reveals = document.querySelectorAll('.reveal');
        if (!reveals.length) return;

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

        reveals.forEach(function(el) { observer.observe(el); });
    })();
</script>

<!-- Drivora Custom Select Dropdown Script -->
<script>
    (function() {
        function initCustomSelects() {
            const selects = document.querySelectorAll('select.form-select');
            selects.forEach(select => {
                // Lewati select yang sudah dikustomisasi
                if (select.dataset.customSelectInitialized) return;
                select.dataset.customSelectInitialized = "true";
                
                const heightStyle = select.style.height || '48px';
                const container = document.createElement('div');
                container.className = 'drivora-select-container';
                container.style.height = heightStyle;
                
                select.parentNode.insertBefore(container, select);
                select.style.display = 'none';
                
                const trigger = document.createElement('div');
                trigger.className = 'drivora-select-trigger';
                
                const selectedOption = select.options[select.selectedIndex] || select.options[0];
                const triggerText = document.createElement('span');
                triggerText.className = 'drivora-select-text';
                triggerText.textContent = selectedOption ? selectedOption.textContent : '';
                
                const arrow = document.createElement('span');
                arrow.className = 'drivora-select-arrow';
                arrow.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-down"><path d="m6 9 6 6 6-6"/></svg>`;
                
                trigger.appendChild(triggerText);
                trigger.appendChild(arrow);
                container.appendChild(trigger);
                
                const optionsList = document.createElement('div');
                optionsList.className = 'drivora-select-options';
                
                Array.from(select.options).forEach((opt, index) => {
                    // Jangan masukkan opsi yang secara eksplisit dinonaktifkan atau disembunyikan
                    if (opt.disabled || opt.hasAttribute('hidden')) {
                        return;
                    }

                    const optionDiv = document.createElement('div');
                    optionDiv.className = 'drivora-select-option';
                    optionDiv.textContent = opt.textContent;
                    optionDiv.dataset.value = opt.value;
                    optionDiv.dataset.index = index;
                    
                    if (opt.selected) {
                        optionDiv.classList.add('selected');
                    }
                    
                    optionDiv.addEventListener('click', (e) => {
                        e.stopPropagation();
                        select.selectedIndex = index;
                        triggerText.textContent = opt.textContent;
                        
                        container.querySelectorAll('.drivora-select-option').forEach(el => el.classList.remove('selected'));
                        optionDiv.classList.add('selected');
                        
                        select.dispatchEvent(new Event('change'));
                        container.classList.remove('active');
                    });
                    optionsList.appendChild(optionDiv);
                });
                
                container.appendChild(optionsList);
                
                trigger.addEventListener('click', (e) => {
                    e.stopPropagation();
                    document.querySelectorAll('.drivora-select-container').forEach(c => {
                        if (c !== container) c.classList.remove('active');
                    });
                    container.classList.toggle('active');
                });
                
                document.addEventListener('click', (e) => {
                    if (!container.contains(e.target)) {
                        container.classList.remove('active');
                    }
                });
            });
        }
        
        document.addEventListener('DOMContentLoaded', initCustomSelects);
        if (document.readyState === 'interactive' || document.readyState === 'complete') {
            initCustomSelects();
        }
    })();
</script>

<!-- Script Main JS (jika ada) -->
<script>
    (function() {
        var mainJs = document.createElement('script');
        mainJs.src = '<?= BASE_URL ?>assets/js/main.js';
        mainJs.onerror = function() { /* Abaikan jika main.js tidak ditemukan */ };
        document.body.appendChild(mainJs);
    })();
</script>

</body>
</html>
