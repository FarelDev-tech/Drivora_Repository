<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/middleware.php';

$pageTitle = 'Syarat & Ketentuan — Drivora';
$bodyClass = 'page-terms';
require_once __DIR__ . '/includes/header.php';
?>

<style>
.terms-section {
    padding: 60px 0;
    background-color: #f8fafc;
}
.terms-sidebar {
    background: #ffffff;
    border-radius: var(--radius-lg);
    border: 1px solid var(--dv-neutral-100);
    box-shadow: var(--shadow-s);
    padding: 24px;
    position: sticky;
    top: 92px;
}
.terms-tab-btn {
    display: block;
    width: 100%;
    text-align: left;
    background: none;
    border: none;
    padding: 12px 16px;
    font-size: 14px;
    font-weight: 600;
    color: var(--dv-neutral-700);
    border-radius: var(--radius-md);
    transition: all var(--transition-fast);
    margin-bottom: 6px;
}
.terms-tab-btn:hover {
    background-color: var(--dv-primary-50);
    color: var(--dv-primary-500);
}
.terms-tab-btn.active {
    background-color: var(--dv-primary-500);
    color: #ffffff;
}
.terms-content-card {
    background: #ffffff;
    border-radius: var(--radius-lg);
    border: 1px solid var(--dv-neutral-100);
    box-shadow: var(--shadow-m);
    padding: 40px;
    min-height: auto; /* Tinggi kartu mengikuti konten teks secara dinamis agar rapi */
}
.terms-list {
    padding-left: 20px;
    margin-bottom: 24px;
}
.terms-list li {
    margin-bottom: 12px;
    line-height: 1.7;
    color: var(--dv-neutral-700);
    font-size: 14px;
}
</style>

<section class="terms-section">
    <div class="container-drivora">
        
        <div class="text-center mb-5">
            <h2 class="fw-bold text-dark mb-2" style="font-size: 32px; letter-spacing: -0.02em;">Syarat & Ketentuan</h2>
            <p class="text-muted" style="font-size: 15px;">Ketentuan dan peraturan resmi penyewaan armada kendaraan di platform Drivora.</p>
        </div>

        <div class="row">
            <!-- LEFT COLUMN: Vertical Tabs -->
            <div class="col-lg-4 mb-4">
                <div class="terms-sidebar">
                    <button class="terms-tab-btn active" onclick="showTab('pengemudi', this)">1. Persyaratan Pengemudi</button>
                    <button class="terms-tab-btn" onclick="showTab('penggunaan', this)">2. Ketentuan Penggunaan</button>
                    <button class="terms-tab-btn" onclick="showTab('bayar_batal', this)">3. Pembayaran & Pembatalan</button>
                    <button class="terms-tab-btn" onclick="showTab('asuransi_denda', this)">4. Asuransi & Denda Kerusakan</button>
                </div>
            </div>

            <!-- RIGHT COLUMN: Detail Terms Content -->
            <div class="col-lg-8 mb-4">
                <div class="terms-content-card">
                    
                    <!-- Tab Content: Persyaratan Pengemudi -->
                    <div id="tab_pengemudi" class="tab-pane-terms">
                        <h3 class="fw-bold text-dark mb-4" style="font-size: 22px;">1. Persyaratan Pengemudi</h3>
                        <p class="text-muted" style="font-size: 14px; line-height: 1.6;">Penyewa wajib memenuhi persyaratan administratif berikut demi keamanan berkendara:</p>
                        <ul class="terms-list">
                            <li><strong>Usia Minimum:</strong> Pengemudi utama wajib berusia minimal 18 tahun dan maksimal 60 tahun pada saat penyewaan.</li>
                            <li><strong>SIM Valid:</strong> Pengemudi wajib memiliki Surat Izin Mengemudi (SIM A) yang masih aktif.</li>
                            <li><strong>Kartu Identitas:</strong> Penyewa wajib menyerahkan foto KTP asli yang masih berlaku sebagai jaminan kelengkapan administrasi.</li>
                        </ul>
                    </div>

                    <!-- Tab Content: Ketentuan Penggunaan -->
                    <div id="tab_penggunaan" class="tab-pane-terms d-none">
                        <h3 class="fw-bold text-dark mb-4" style="font-size: 22px;">2. Ketentuan Penggunaan Kendaraan</h3>
                        <p class="text-muted" style="font-size: 14px; line-height: 1.6;">Penyewa dilarang keras menyalahgunakan kendaraan sewa Drivora untuk tindakan-tindakan berikut:</p>
                        <ul class="terms-list">
                            <li><strong>Wilayah Penggunaan:</strong> Kendaraan hanya diperbolehkan digunakan di dalam area wilayah administrasi cabang pengambilan kendaraan, kecuali mendapatkan izin tertulis sebelumnya dari pihak admin Drivora.</li>
                            <li><strong>Tindakan Kriminal:</strong> Dilarang menggunakan kendaraan untuk kegiatan ilegal, penyelundupan barang terlarang (narkotika, zat kimia berbahaya), maupun aktivitas kriminal lainnya.</li>
                            <li><strong>Tindakan Balapan:</strong> Kendaraan dilarang keras digunakan untuk tujuan ajang balap liar, uji kecepatan, dan latihan menyetir.</li>
                            <li><strong>Merokok & Kebersihan:</strong> Penyewa dilarang merokok di dalam kabin mobil. Pelanggaran aturan ini akan dikenakan denda pembersihan (deep cleaning) sebesar Rp 250.000.</li>
                        </ul>
                    </div>

                    <!-- Tab Content: Pembayaran & Pembatalan -->
                    <div id="tab_bayar_batal" class="tab-pane-terms d-none">
                        <h3 class="fw-bold text-dark mb-4" style="font-size: 22px;">3. Ketentuan Pembayaran & Pembatalan</h3>
                        <p class="text-muted" style="font-size: 14px; line-height: 1.6;">Aturan pembayaran sewa dan pembatalan sepihak di platform Drivora:</p>
                        <ul class="terms-list">
                            <li><strong>Pelunasan Sewa:</strong> Pembayaran sewa harus diselesaikan sesuai dengan metode pembayaran yang dipilih (Transfer Bank atau Tunai di Cabang) sebelum serah terima kunci unit kendaraan.</li>
                            <li><strong>Waktu Pembatalan:</strong> Pembatalan dapat diajukan secara langsung di aplikasi selama status sewa masih berstatus *pending* (belum disetujui admin).</li>
                            <li><strong>Pembatalan Setelah Disetujui:</strong> Pembatalan sepihak setelah sewa berstatus disetujui/terkonfirmasi akan dikenakan biaya pembatalan (cancellation fee) sebesar 30% dari total tagihan sewa.</li>
                        </ul>
                    </div>

                    <!-- Tab Content: Asuransi & Denda Kerusakan -->
                    <div id="tab_asuransi_denda" class="tab-pane-terms d-none">
                        <h3 class="fw-bold text-dark mb-4" style="font-size: 22px;">4. Asuransi & Denda Kerusakan</h3>
                        <p class="text-muted" style="font-size: 14px; line-height: 1.6;">Kebijakan asuransi kecelakaan dan tanggung jawab finansial penyewa:</p>
                        <ul class="terms-list">
                            <li><strong>Asuransi Dasar:</strong> Seluruh unit kendaraan sewa Drivora telah dilengkapi dengan asuransi perlindungan dasar (TPL - Third Party Liability) dan kerugian pihak ketiga.</li>
                            <li><strong>Tanggung Jawab Sendiri:</strong> Apabila terjadi kecelakaan/kerusakan akibat kelalaian penyewa, penyewa wajib membayar biaya klaim asuransi (own risk fee) berkisar Rp 300.000 per kejadian/titik kerusakan.</li>
                            <li><strong>Kerusakan Parah/Kehilangan:</strong> Kerusakan fatal (total loss) atau kehilangan unit akibat kelalaian fatal penyewa sepenuhnya menjadi tanggung jawab penyewa secara hukum dan finansial.</li>
                        </ul>
                    </div>

                </div>
            </div>
        </div>

    </div>
</section>

<script>
function showTab(tabId, btn) {
    // Ganti class active tombol tab
    const buttons = document.querySelectorAll('.terms-tab-btn');
    buttons.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    // Tampilkan panel yang bersangkutan
    const panes = document.querySelectorAll('.tab-pane-terms');
    panes.forEach(pane => {
        pane.classList.add('d-none');
    });

    const activePane = document.getElementById('tab_' + tabId);
    if (activePane) {
        activePane.classList.remove('d-none');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
