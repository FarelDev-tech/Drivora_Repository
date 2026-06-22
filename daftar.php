<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/middleware.php';

// Proteksi halaman: jika sudah login, redirect ke dashboard/landing page
restrictToGuest();

$errorMsg = '';
$nama_user = '';
$no_ktp = '';
$no_telp = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil dan bersihkan data input
    $nama_user = trim($_POST['nama_user'] ?? '');
    $no_ktp    = trim($_POST['no_ktp'] ?? '');
    $no_telp   = trim($_POST['no_telp'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';

    // Validasi data di server-side
    if (empty($nama_user) || empty($no_ktp) || empty($no_telp) || empty($username) || empty($password)) {
        $errorMsg = 'Semua kolom wajib diisi.';
    } elseif (strlen($no_ktp) !== 16 || !is_numeric($no_ktp)) {
        $errorMsg = 'Nomor KTP harus terdiri dari 16 digit angka.';
    } elseif (strlen($no_telp) < 10 || !is_numeric($no_telp)) {
        $errorMsg = 'Nomor telepon minimal 10 digit dan hanya berupa angka.';
    } elseif (strlen($username) < 4) {
        $errorMsg = 'Username minimal terdiri dari 4 karakter.';
    } elseif (strlen($password) < 6) {
        $errorMsg = 'Password minimal terdiri dari 6 karakter.';
    } else {
        try {
            $esc_username = mysqli_real_escape_string($koneksi, $username);
            $checkQuery = "SELECT username FROM user WHERE username = '$esc_username'";
            $checkResult = mysqli_query($koneksi, $checkQuery);
            
            if (mysqli_num_rows($checkResult) > 0) {
                $errorMsg = 'Username sudah digunakan. Silakan gunakan username lain.';
            } else {
                // Buat ID User baru secara otomatis (Format: USRxxx)
                $id_user = generateId($koneksi, 'user', 'id_user', 'USR');
                
                // Enkripsi password dengan bcrypt hash
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                
                // Simpan data pelanggan baru ke database
                $esc_nama = mysqli_real_escape_string($koneksi, $nama_user);
                $esc_ktp  = mysqli_real_escape_string($koneksi, $no_ktp);
                $esc_telp = mysqli_real_escape_string($koneksi, $no_telp);
                
                $insertQuery = "
                    INSERT INTO user (id_user, nama_user, no_ktp, no_telp, username, password) 
                    VALUES ('$id_user', '$esc_nama', '$esc_ktp', '$esc_telp', '$esc_username', '$hashedPassword')
                ";
                
                if (mysqli_query($koneksi, $insertQuery)) {
                    // Set flash message sukses registrasi untuk halaman login
                    $_SESSION['success_registration'] = 'Registrasi berhasil! Silakan login menggunakan akun baru Anda.';
                    header('Location: ' . BASE_URL . 'login.php');
                    exit;
                } else {
                    $errorMsg = 'Gagal menyimpan data ke database.';
                }
            }
        } catch (Exception $e) {
            $errorMsg = 'Terjadi kesalahan pada sistem: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Daftar Akun Drivora — Peminjaman Kendaraan';
$bodyClass = 'page-register';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Form Pendaftaran -->
<section class="section-drivora bg-white d-flex align-items-center" style="min-height: 85vh;">
    <div class="container-drivora py-4 d-flex justify-content-center">
        <div class="p-0 bg-transparent" style="max-width: 460px; width: 100%; border: none; box-shadow: none;">
            
            <div class="mb-4">
                <h2 class="auth-title mb-2 text-start fw-bold" style="font-size: 32px; color: var(--dv-neutral-900);">Daftar</h2>
                <p class="text-start text-muted" style="font-size: 15px; line-height: 1.5;">Gabung yuk, dan nikmati kemudahan sewa kendaraan yang instan dan transparan!</p>
            </div>

            <!-- Alert Error jika ada -->
            <?php if (!empty($errorMsg)): ?>
                <div class="alert-solid-drivora alert-solid-danger mb-4">
                    <i data-lucide="alert-circle"></i>
                    <div><?= htmlspecialchars($errorMsg) ?></div>
                </div>
            <?php endif; ?>

            <form action="daftar.php" method="POST" id="registerForm" onsubmit="return validateRegisterForm(event)">
                <!-- Nama Lengkap -->
                <div class="form-group-drivora">
                    <div class="drivora-input-wrapper" id="wrapper_nama">
                        <input type="text" id="nama_user" name="nama_user" class="floating-input" 
                               placeholder=" " maxlength="50" required
                               value="<?= htmlspecialchars($nama_user) ?>">
                        <label for="nama_user" class="floating-label">Nama Lengkap</label>
                        <span class="floating-icon"><i data-lucide="user" style="width: 20px; height: 20px;"></i></span>
                    </div>
                    <div class="floating-error-text" id="error_nama">Nama lengkap tidak boleh kosong.</div>
                </div>

                <!-- Nomor KTP -->
                <div class="form-group-drivora">
                    <div class="drivora-input-wrapper" id="wrapper_ktp">
                        <input type="text" id="no_ktp" name="no_ktp" class="floating-input" 
                               placeholder=" " maxlength="20" required
                               value="<?= htmlspecialchars($no_ktp) ?>">
                        <label for="no_ktp" class="floating-label">Nomor KTP (NIK)</label>
                        <span class="floating-icon"><i data-lucide="credit-card" style="width: 20px; height: 20px;"></i></span>
                    </div>
                    <div class="floating-error-text" id="error_ktp">Nomor KTP harus terdiri dari 16 digit angka.</div>
                </div>

                <!-- Nomor Telepon -->
                <div class="form-group-drivora">
                    <div class="drivora-input-wrapper" id="wrapper_telp">
                        <input type="tel" id="no_telp" name="no_telp" class="floating-input" 
                               placeholder=" " maxlength="15" required
                               value="<?= htmlspecialchars($no_telp) ?>">
                        <label for="no_telp" class="floating-label">Nomor Telepon</label>
                        <span class="floating-icon"><i data-lucide="phone" style="width: 20px; height: 20px;"></i></span>
                    </div>
                    <div class="floating-error-text" id="error_telp">Nomor telepon minimal 10 digit angka.</div>
                </div>

                <!-- Username -->
                <div class="form-group-drivora">
                    <div class="drivora-input-wrapper" id="wrapper_username">
                        <input type="text" id="username" name="username" class="floating-input" 
                               placeholder=" " maxlength="50" required
                               value="<?= htmlspecialchars($username) ?>">
                        <label for="username" class="floating-label">Username</label>
                        <span class="floating-icon"><i data-lucide="user-check" style="width: 20px; height: 20px;"></i></span>
                    </div>
                    <div class="floating-error-text" id="error_username">Username minimal terdiri dari 4 karakter.</div>
                </div>

                <!-- Password -->
                <div class="form-group-drivora mb-4">
                    <div class="drivora-input-wrapper" id="wrapper_password">
                        <input type="password" id="password" name="password" class="floating-input" 
                               placeholder=" " required style="padding-right: 48px;">
                        <label for="password" class="floating-label">Password</label>
                        <button type="button" class="btn-toggle-password floating-icon" onclick="togglePassword('password', this)"
                                style="background: none; border: none; padding: 0; cursor: pointer; height: 100%;">
                            <i data-lucide="eye" style="width: 20px; height: 20px;"></i>
                        </button>
                    </div>
                    <div class="floating-error-text" id="error_password">Password minimal terdiri dari 6 karakter.</div>
                </div>

                <!-- Tombol Submit -->
                <button type="submit" class="btn-drivora btn-primary-drivora w-100 py-3 mb-3" style="height: 52px; font-size: 14px; border-radius: var(--radius-md);">Daftar</button>
                
                <p class="text-center text-muted small mb-0 mt-3">
                    Sudah memiliki akun? <a href="login.php" class="fw-bold text-decoration-none" style="color: #EA4335;">Masuk</a>
                </p>
            </form>

        </div>
    </div>
</section>

<!-- Script Validasi Real-time & Kontrol Form -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const namaInput = document.getElementById('nama_user');
    const ktpInput = document.getElementById('no_ktp');
    const telpInput = document.getElementById('no_telp');
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');

    function checkNama() {
        validateField(namaInput, val => val.trim().length > 0, 'error_nama', 'wrapper_nama', 'user');
    }

    function checkKtp() {
        validateField(ktpInput, val => val.trim().length === 16 && !isNaN(val.trim()), 'error_ktp', 'wrapper_ktp', 'credit-card');
    }

    function checkTelp() {
        validateField(telpInput, val => val.trim().length >= 10 && !isNaN(val.trim()), 'error_telp', 'wrapper_telp', 'phone');
    }

    function checkUsername() {
        validateField(usernameInput, val => val.trim().length >= 4, 'error_username', 'wrapper_username', 'user-check');
    }

    function checkPassword() {
        validatePasswordField(passwordInput, 'error_password', 'wrapper_password');
    }

    // Pasang Event Listeners untuk validasi langsung saat mengetik
    namaInput.addEventListener('input', checkNama);
    namaInput.addEventListener('blur', checkNama);
    
    ktpInput.addEventListener('input', checkKtp);
    ktpInput.addEventListener('blur', checkKtp);
    
    telpInput.addEventListener('input', checkTelp);
    telpInput.addEventListener('blur', checkTelp);
    
    usernameInput.addEventListener('input', checkUsername);
    usernameInput.addEventListener('blur', checkUsername);
    
    passwordInput.addEventListener('input', checkPassword);
    passwordInput.addEventListener('blur', checkPassword);
});

function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    
    if (input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = '<i data-lucide="eye-off" style="width: 20px; height: 20px;"></i>';
    } else {
        input.type = 'password';
        btn.innerHTML = '<i data-lucide="eye" style="width: 20px; height: 20px;"></i>';
    }
    if (window.lucide) {
        lucide.createIcons();
    }
}

function validateField(input, validationFn, errorId, wrapperId, defaultIcon) {
    const wrapper = document.getElementById(wrapperId);
    const iconSpan = wrapper.querySelector('.floating-icon');
    let errorEl = null;
    if (errorId) {
        errorEl = document.getElementById(errorId);
    }
    
    const val = input.value;
    // Jika input kosong, reset ke state awal (tanpa valid/invalid)
    if (val.length === 0) {
        wrapper.classList.remove('is-valid', 'is-invalid');
        if (errorEl) errorEl.classList.remove('active');
        iconSpan.innerHTML = `<i data-lucide="${defaultIcon}" style="width: 20px; height: 20px;"></i>`;
        if (window.lucide) lucide.createIcons();
        return;
    }

    const isValid = validationFn(val);
    
    if (isValid) {
        wrapper.classList.remove('is-invalid');
        wrapper.classList.add('is-valid');
        if (errorEl) errorEl.classList.remove('active');
        iconSpan.innerHTML = `<i data-lucide="check-circle" style="width: 20px; height: 20px;"></i>`;
    } else {
        wrapper.classList.remove('is-valid');
        wrapper.classList.add('is-invalid');
        if (errorEl) errorEl.classList.add('active');
        iconSpan.innerHTML = `<i data-lucide="x-circle" style="width: 20px; height: 20px;"></i>`;
    }
    
    if (window.lucide) {
        lucide.createIcons();
    }
}

function validatePasswordField(input, errorId, wrapperId) {
    const wrapper = document.getElementById(wrapperId);
    const errorEl = document.getElementById(errorId);
    const val = input.value;
    
    if (val.length === 0) {
        wrapper.classList.remove('is-valid', 'is-invalid');
        if (errorEl) errorEl.classList.remove('active');
        return;
    }

    const isValid = val.length >= 6;
    if (isValid) {
        wrapper.classList.remove('is-invalid');
        wrapper.classList.add('is-valid');
        if (errorEl) errorEl.classList.remove('active');
    } else {
        wrapper.classList.remove('is-valid');
        wrapper.classList.add('is-invalid');
        if (errorEl) errorEl.classList.add('active');
    }
}

function validateRegisterForm(e) {
    const namaInput = document.getElementById('nama_user');
    const ktpInput = document.getElementById('no_ktp');
    const telpInput = document.getElementById('no_telp');
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');

    const isNamaValid = namaInput.value.trim().length > 0;
    const isKtpValid = ktpInput.value.trim().length === 16 && !isNaN(ktpInput.value.trim());
    const isTelpValid = telpInput.value.trim().length >= 10 && !isNaN(telpInput.value.trim());
    const isUsernameValid = usernameInput.value.trim().length >= 4;
    const isPasswordValid = passwordInput.value.length >= 6;

    if (!isNamaValid || !isKtpValid || !isTelpValid || !isUsernameValid || !isPasswordValid) {
        alert('Silakan periksa kembali formulir Anda. Pastikan semua kolom terisi dengan data yang valid.');
        e.preventDefault();
        return false;
    }
    return true;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
