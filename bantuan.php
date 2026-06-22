<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/middleware.php';

$pageTitle = 'Bantuan & FAQ — Drivora';
$bodyClass = 'page-help';
require_once __DIR__ . '/includes/header.php';
?>

<style>
.help-section {
    padding: 60px 0;
    background-color: #f8fafc;
}
.help-sidebar {
    background: #ffffff;
    border-radius: var(--radius-lg);
    border: 1px solid var(--dv-neutral-100);
    box-shadow: var(--shadow-s);
    padding: 24px;
}
.help-category-title {
    font-size: 13px;
    font-weight: 700;
    color: var(--dv-neutral-400);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-top: 24px;
    margin-bottom: 12px;
}
.help-category-title:first-child {
    margin-top: 0;
}
.help-question-btn {
    display: block;
    width: 100%;
    text-align: left;
    background: none;
    border: none;
    padding: 10px 14px;
    font-size: 14px;
    font-weight: 500;
    color: var(--dv-neutral-700);
    border-radius: var(--radius-md);
    transition: all var(--transition-fast);
    margin-bottom: 4px;
    text-decoration: none;
}
.help-question-btn:hover {
    background-color: var(--dv-primary-50);
    color: var(--dv-primary-500);
}
.help-question-btn.active {
    background-color: var(--dv-primary-500);
    color: #ffffff;
    font-weight: 600;
}
.help-content-card {
    background: #ffffff;
    border-radius: var(--radius-lg);
    border: 1px solid var(--dv-neutral-100);
    box-shadow: var(--shadow-m);
    padding: 40px;
    min-height: 450px;
}
.help-search-wrapper {
    position: relative;
    margin-bottom: 24px;
}
.help-search-input {
    width: 100%;
    height: 46px;
    border-radius: var(--radius-md);
    border: 1px solid var(--dv-neutral-200);
    padding-left: 40px;
    padding-right: 16px;
    font-size: 14px;
    font-weight: 500;
    transition: all var(--transition-fast);
}
.help-search-input:focus {
    border-color: var(--dv-primary-500);
    box-shadow: 0 0 0 3px rgba(28, 141, 227, 0.15);
    outline: none;
}
.help-search-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--dv-neutral-400);
}
</style>

<section class="help-section">
    <div class="container-drivora">
        
        <h2 class="fw-bold mb-4" style="font-size: 32px; color: var(--dv-neutral-900); letter-spacing: -0.02em;">Pusat Bantuan & FAQ</h2>

        <div class="row">
            <!-- LEFT COLUMN: Search & Sidebar Category -->
            <div class="col-lg-4 col-md-5 mb-4">
                <div class="help-sidebar">
                    <!-- Search Input -->
                    <div class="help-search-wrapper">
                        <input type="text" id="helpSearch" class="help-search-input" placeholder="Cari bantuan...">
                        <span class="help-search-icon"><i data-lucide="search" style="width: 18px; height: 18px;"></i></span>
                    </div>

                    <div id="faqCategoryList">
                        <!-- Pemesanan Kendaraan -->
                        <div class="help-category-group">
                            <div class="help-category-title">Pemesanan Kendaraan</div>
                            <button class="help-question-btn active" onclick="showFaq('cara_pesan', this)">Cara Memesan Kendaraan</button>
                            <button class="help-question-btn" onclick="showFaq('batal_pesan', this)">Membatalkan Pesanan</button>
                        </div>


                        <!-- Pembayaran -->
                        <div class="help-category-group">
                            <div class="help-category-title">Pembayaran</div>
                            <button class="help-question-btn" onclick="showFaq('metode_bayar', this)">Metode Pembayaran</button>
                            <button class="help-question-btn" onclick="showFaq('konf_bayar', this)">Konfirmasi Pembayaran</button>
                            <button class="help-question-btn" onclick="showFaq('status_bayar', this)">Status Pembayaran</button>
                        </div>

                        <!-- Kendaraan -->
                        <div class="help-category-group">
                            <div class="help-category-title">Kendaraan</div>
                            <button class="help-question-btn" onclick="showFaq('ketersediaan_knd', this)">Ketersediaan Kendaraan</button>
                        </div>

                        <!-- Pengembalian -->
                        <div class="help-category-group">
                            <div class="help-category-title">Pengembalian</div>
                            <button class="help-question-btn" onclick="showFaq('cara_kembali', this)">Cara Pengembalian</button>
                            <button class="help-question-btn" onclick="showFaq('lambat_kembali', this)">Keterlambatan Pengembalian</button>
                            <button class="help-question-btn" onclick="showFaq('rusak_knd', this)">Kerusakan Kendaraan</button>
                        </div>

                        <!-- Akun Pengguna -->
                        <div class="help-category-group">
                            <div class="help-category-title">Akun Pengguna</div>
                            <button class="help-question-btn" onclick="showFaq('reg_akun', this)">Registrasi Akun</button>
                            <button class="help-question-btn" onclick="showFaq('login_aman', this)">Login & Keamanan</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Detail Q&A Content -->
            <div class="col-lg-8 col-md-7 mb-4">
                <div class="help-content-card">
                    <!-- Title Area -->
                    <div class="border-bottom pb-3 mb-4">
                        <span class="badge bg-light text-primary fw-bold px-3 py-2" id="displayCategory" style="font-size: 11px; text-transform: uppercase;">PEMESANAN KENDARAAN</span>
                        <h3 class="fw-bold mt-2" id="displayQuestion" style="color: var(--dv-neutral-900); font-size: 24px;">Cara Memesan Kendaraan</h3>
                    </div>

                    <!-- Answer Area -->
                    <div id="displayAnswer" style="line-height: 1.8; color: var(--dv-neutral-700); font-size: 15px;">
                        Untuk memesan kendaraan di Drivora, silakan ikuti panduan berikut:<br><br>
                        1. Pastikan Anda sudah terdaftar dan masuk menggunakan akun pelanggan Drivora Anda.<br>
                        2. Buka halaman katalog <b>Produk</b> pada menu navigasi utama.<br>
                        3. Pilih unit kendaraan yang ingin disewa, lalu klik tombol <b>Sewa</b>.<br>
                        4. Pada halaman detail produk, pilih kantor cabang penjemputan, tentukan tanggal mulai & selesai sewa, serta pilih metode pembayaran.<br>
                        5. Klik tombol <b>Pesan Sekarang</b> untuk langsung dialihkan ke checkout, atau klik <b>Tambah Keranjang</b> jika ingin memesan beberapa unit sekaligus.<br>
                        6. Selesaikan pembayaran sesuai petunjuk metode pembayaran Anda.
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<script>
// Data FAQ
const faqData = {
    cara_pesan: {
        category: 'PEMESANAN KENDARAAN',
        question: 'Cara Memesan Kendaraan',
        answer: 'Untuk memesan kendaraan di Drivora, silakan ikuti panduan berikut:<br><br>1. Pastikan Anda sudah terdaftar dan masuk menggunakan akun pelanggan Drivora Anda.<br>2. Buka halaman katalog <b>Produk</b> pada menu navigasi utama.<br>3. Pilih unit kendaraan yang ingin disewa, lalu klik tombol <b>Sewa</b>.<br>4. Pada halaman detail produk, pilih kantor cabang penjemputan, tentukan tanggal mulai & selesai sewa, serta pilih metode pembayaran.<br>5. Klik tombol <b>Pesan Sekarang</b> untuk langsung dialihkan ke checkout, atau klik <b>Tambah Keranjang</b> jika ingin memesan beberapa unit sekaligus.<br>6. Selesaikan pembayaran sesuai petunjuk metode pembayaran Anda.'
    },
    batal_pesan: {
        category: 'PEMESANAN KENDARAAN',
        question: 'Membatalkan Pesanan',
        answer: 'Pembatalan pesanan sewa dapat dilakukan secara mandiri oleh pelanggan melalui halaman <b>Riwayat Sewa Saya</b> dengan syarat status pemesanan masih berupa <b>pending</b> (menunggu konfirmasi admin).<br><br>Jika transaksi sewa Anda telah disetujui atau sudah berstatus aktif, pembatalan sepihak tidak dapat dilakukan secara langsung di aplikasi. Silakan hubungi tim Customer Support kami untuk mengajukan pembatalan secara resmi.'
    },

    metode_bayar: {
        category: 'PEMBAYARAN',
        question: 'Metode Pembayaran',
        answer: 'Drivora menyediakan opsi pembayaran yang aman dan fleksibel bagi pelanggan:<br><br>1. <b>Transfer Bank:</b> Melalui transfer rekening bank resmi kami.<br>2. <b>Tunai di Kantor Cabang:</b> Lakukan pembayaran langsung secara tunai/cash kepada petugas kami di kantor cabang Drivora pada saat serah terima unit kendaraan.'
    },
    konf_bayar: {
        category: 'PEMBAYARAN',
        question: 'Konfirmasi Pembayaran',
        answer: 'Jika Anda memilih metode pembayaran <b>Transfer Bank</b>, konfirmasi pembayaran akan diproses segera oleh admin Drivora. Admin kami akan segera merubah status sewa Anda menjadi <b>Disetujui</b>.<br><br>Jika Anda memilih metode <b>Tunai di Cabang</b>, konfirmasi pembayaran akan diproses langsung di lokasi oleh staf cabang kami saat Anda mengambil kendaraan.'
    },
    status_bayar: {
        category: 'PEMBAYARAN',
        question: 'Status Pembayaran',
        answer: 'Status pembayaran sewa Anda dapat dipantau langsung melalui halaman <b>Riwayat Sewa</b>:<br><br>• <b>Belum Bayar:</b> Menunggu proses transfer dari Anda atau pembayaran langsung di cabang.<br>• <b>Lunas:</b> Pembayaran telah dikonfirmasi dan diverifikasi sukses oleh admin Drivora.'
    },
    ketersediaan_knd: {
        category: 'KENDARAAN',
        question: 'Ketersediaan Kendaraan',
        answer: 'Ketersediaan kendaraan yang tertera di sistem katalog produk bersifat real-time. Jika unit kendaraan berstatus tersedia, Anda dapat langsung melakukan pemesanan. Sistem kami akan secara otomatis memblokir unit dari penyewa lain pada tanggal sewa yang sama guna menghindari *double-booking*.'
    },
    cara_kembali: {
        category: 'PENGEMBALIAN',
        question: 'Cara Pengembalian',
        answer: 'Untuk mengembalikan kendaraan:<br><br>1. Bawa kembali unit kendaraan ke kantor cabang Drivora yang sama dengan tempat awal pengambilan armada.<br>2. Pastikan tangki bahan bakar dalam kondisi serupa dengan kondisi awal serah terima.<br>3. Tim kami di cabang akan melakukan inspeksi fisik luar-dalam kendaraan dan melakukan penutupan transaksi.'
    },
    lambat_kembali: {
        category: 'PENGEMBALIAN',
        question: 'Keterlambatan Pengembalian',
        answer: 'Kami memberikan toleransi keterlambatan pengembalian armada maksimal 1 jam dari waktu batas sewa. Jika melebihi batas waktu tersebut, pelanggan akan dikenakan denda keterlambatan sebesar 10% per jam dari tarif sewa harian kendaraan yang bersangkutan.'
    },
    rusak_knd: {
        category: 'PENGEMBALIAN',
        question: 'Kerusakan Kendaraan',
        answer: 'Apabila terjadi kerusakan minor (seperti goresan kecil) atau kerusakan mayor akibat kecelakaan selama masa sewa, pelanggan diwajibkan untuk segera melapor kepada Customer Service Drivora.<br><br>Biaya ganti rugi atau klaim asuransi kerusakan akan ditentukan berdasarkan hasil verifikasi unit oleh mekanik resmi Drivora.'
    },
    reg_akun: {
        category: 'AKUN PENGGUNA',
        question: 'Registrasi Akun',
        answer: 'Registrasi akun Drivora dapat dilakukan dengan mengklik menu <b>Daftar</b> di bagian pojok kanan atas layar Anda. Isi data yang dibutuhkan seperti Nama Lengkap, NIK (Nomor KTP), Nomor Telepon yang aktif, serta Username & Password yang aman untuk log-in berikutnya.'
    },
    login_aman: {
        category: 'AKUN PENGGUNA',
        question: 'Login & Keamanan',
        answer: 'Pastikan Anda tidak pernah membagikan password masuk akun Drivora Anda kepada siapa pun. Kami juga menyarankan untuk memperbarui password Anda secara berkala melalui menu <b>Profil Saya</b> demi menjaga keamanan informasi pribadi dan transaksi sewa Anda.'
    }
};

function showFaq(key, btn) {
    // Ganti class active tombol sidebar
    const buttons = document.querySelectorAll('.help-question-btn');
    buttons.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    // Update Detail Konten Q&A
    const data = faqData[key];
    if (data) {
        document.getElementById('displayCategory').textContent = data.category;
        document.getElementById('displayQuestion').textContent = data.question;
        document.getElementById('displayAnswer').innerHTML = data.answer;
    }
}

// Fitur Search FAQ sederhana
document.getElementById('helpSearch').addEventListener('input', function(e) {
    const filter = e.target.value.toLowerCase().trim();
    const groups = document.querySelectorAll('.help-category-group');

    groups.forEach(group => {
        const buttons = group.querySelectorAll('.help-question-btn');
        let hasVisibleBtn = false;

        buttons.forEach(btn => {
            const txt = btn.textContent.toLowerCase();
            if (txt.includes(filter)) {
                btn.style.display = 'block';
                hasVisibleBtn = true;
            } else {
                btn.style.display = 'none';
            }
        });

        // Sembunyikan judul kategori jika semua pertanyaan di bawahnya tidak cocok
        const title = group.querySelector('.help-category-title');
        if (hasVisibleBtn) {
            group.style.display = 'block';
            if (title) title.style.display = 'block';
        } else {
            group.style.display = 'none';
            if (title) title.style.display = 'none';
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
