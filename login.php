<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/middleware.php';

// Proteksi halaman: jika sudah login, redirect ke dashboard/landing page
restrictToGuest();

$errorMsg = '';
$successMsg = '';

// Tampilkan pesan sukses registrasi jika baru mendaftar
if (isset($_SESSION['success_registration'])) {
    $successMsg = $_SESSION['success_registration'];
    unset($_SESSION['success_registration']); // Hapus agar tidak muncul berulang
}

$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil dan bersihkan data input
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validasi input di sisi server
    if (empty($username) || empty($password)) {
        $errorMsg = 'Username dan password wajib diisi.';
    } else {
        try {
            // 1. Cari akun pelanggan di tabel user
            $esc_username = mysqli_real_escape_string($koneksi, $username);
            $userQuery = "SELECT * FROM user WHERE username = '$esc_username'";
            $userResult = mysqli_query($koneksi, $userQuery);
            $user = mysqli_fetch_assoc($userResult);

            if ($user && password_verify($password, $user['password'])) {
                // Set data session pelanggan
                $_SESSION['user_id']      = $user['id_user'];
                $_SESSION['role']         = 'customer';
                $_SESSION['nama_lengkap'] = $user['nama_user'];
                $_SESSION['username']     = $user['username'];

                $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php';
                header('Location: ' . BASE_URL . $redirect);
                exit;
            }

            // Jika tidak ada data yang cocok
            $errorMsg = 'Username atau password salah! Coba lagi.';
        } catch (Exception $e) {
            $errorMsg = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Login Akun Drivora — Peminjaman Kendaraan';
$bodyClass = 'page-login';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Form Login -->
<section class="section-drivora bg-white d-flex align-items-center" style="min-height: 85vh;">
    <div class="container-drivora py-4 d-flex justify-content-center">
        <div class="p-0 bg-transparent" style="max-width: 460px; width: 100%; border: none; box-shadow: none;">
            
            <div class="mb-4">
                <h2 class="auth-title mb-2 text-start fw-bold" style="font-size: 32px; color: var(--dv-neutral-900);">Masuk</h2>
                <p class="text-start text-muted" style="font-size: 15px; line-height: 1.5;">Silakan masuk menggunakan akun Drivora Anda untuk melanjutkan reservasi.</p>
            </div>

            <!-- Alert Pesan Sukses Registrasi -->
            <?php if (!empty($successMsg)): ?>
                <div class="alert-solid-drivora alert-solid-success mb-4">
                    <i data-lucide="check-circle"></i>
                    <div><?= htmlspecialchars($successMsg) ?></div>
                </div>
            <?php endif; ?>

            <!-- Alert Pesan Error Login -->
            <?php if (!empty($errorMsg)): ?>
                <div class="alert-solid-drivora alert-solid-danger mb-4">
                    <i data-lucide="alert-circle"></i>
                    <div><?= htmlspecialchars($errorMsg) ?></div>
                </div>
            <?php endif; ?>

            <form action="login.php<?= isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '' ?>" method="POST" id="loginForm" onsubmit="return validateLoginForm(event)">
                <!-- Username -->
                <div class="form-group-drivora">
                    <div class="drivora-input-wrapper" id="wrapper_username">
                        <input type="text" id="username" name="username" class="floating-input" 
                               placeholder=" " maxlength="50" required
                               value="<?= htmlspecialchars($username) ?>">
                        <label for="username" class="floating-label">Username</label>
                        <span class="floating-icon"><i data-lucide="user" style="width: 20px; height: 20px;"></i></span>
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
                <button type="submit" class="btn-drivora btn-primary-drivora w-100 py-3 mb-3" style="height: 52px; font-size: 14px; border-radius: var(--radius-md);">Masuk</button>
                
                <p class="text-center text-muted small mb-0 mt-3">
                    Belum memiliki akun? <a href="daftar.php" class="fw-bold text-decoration-none" style="color: #EA4335;">Daftar</a>
                </p>
            </form>

        </div>
    </div>
</section>

<!-- Script Validasi Real-time & Kontrol Form -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');

    function checkUsername() {
        validateField(usernameInput, val => val.trim().length >= 4, 'error_username', 'wrapper_username', 'user');
    }

    function checkPassword() {
        validatePasswordField(passwordInput, 'error_password', 'wrapper_password');
    }

    // Pasang Event Listeners untuk validasi langsung saat mengetik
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
    // Jika input kosong, reset ke state awal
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

function validateLoginForm(e) {
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');

    const isUsernameValid = usernameInput.value.trim().length >= 4;
    const isPasswordValid = passwordInput.value.length >= 6;

    if (!isUsernameValid || !isPasswordValid) {
        alert('Silakan periksa kembali formulir login Anda. Pastikan semua data valid.');
        e.preventDefault();
        return false;
    }
    return true;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
