<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/middleware.php';

// Proteksi halaman: pelanggan harus login
restrictToCustomer();

$userId = $_SESSION['user_id'];
$successMsg = '';
$errorMsg = '';

// Ambil data profil terbaru dari database
$esc_user_id = mysqli_real_escape_string($koneksi, $userId);
$qUser = mysqli_query($koneksi, "SELECT * FROM user WHERE id_user = '$esc_user_id'");
$user = mysqli_fetch_assoc($qUser);

// PROSES UPDATE PROFIL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $nama = trim($_POST['nama_user'] ?? '');
    $ktp = trim($_POST['no_ktp'] ?? '');
    $telp = trim($_POST['no_telp'] ?? '');
    $username = trim($_POST['username'] ?? '');

    // Validasi input
    if (empty($nama) || empty($ktp) || empty($telp) || empty($username)) {
        $errorMsg = 'Seluruh data wajib diisi.';
    } elseif (strlen($username) < 4) {
        $errorMsg = 'Username minimal terdiri dari 4 karakter.';
    } else {
        try {
            $esc_nama = mysqli_real_escape_string($koneksi, $nama);
            $esc_ktp = mysqli_real_escape_string($koneksi, $ktp);
            $esc_telp = mysqli_real_escape_string($koneksi, $telp);
            $esc_username = mysqli_real_escape_string($koneksi, $username);

            // Validasi username unik (selain user saat ini)
            $checkUniq = mysqli_query($koneksi, "SELECT id_user FROM user WHERE username = '$esc_username' AND id_user != '$userId'");
            if (mysqli_num_rows($checkUniq) > 0) {
                $errorMsg = 'Username telah terdaftar pada akun lain. Gunakan username lain.';
            } else {
                // Update ke database
                $update = mysqli_query($koneksi, "
                    UPDATE user 
                    SET nama_user = '$esc_nama', no_ktp = '$esc_ktp', no_telp = '$esc_telp', username = '$esc_username' 
                    WHERE id_user = '$userId'
                ");
                if ($update) {
                    // Update data session
                    $_SESSION['nama_lengkap'] = $nama;
                    $_SESSION['username'] = $username;
                    
                    // Refresh data profil
                    $qUser = mysqli_query($koneksi, "SELECT * FROM user WHERE id_user = '$esc_user_id'");
                    $user = mysqli_fetch_assoc($qUser);

                    $successMsg = 'Profil Anda berhasil diperbarui!';
                } else {
                    $errorMsg = 'Gagal memperbarui profil: ' . mysqli_error($koneksi);
                }
            }
        } catch (Exception $e) {
            $errorMsg = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}

// PROSES GANTI PASSWORD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $pwLama = $_POST['password_lama'] ?? '';
    $pwBaru = $_POST['password_baru'] ?? '';
    $pwKonf = $_POST['password_konfirmasi'] ?? '';

    if (empty($pwLama) || empty($pwBaru) || empty($pwKonf)) {
        $errorMsg = 'Seluruh data password wajib diisi.';
    } elseif (strlen($pwBaru) < 6) {
        $errorMsg = 'Password baru minimal terdiri dari 6 karakter.';
    } elseif ($pwBaru !== $pwKonf) {
        $errorMsg = 'Konfirmasi password baru tidak cocok.';
    } else {
        try {
            // Verifikasi password lama
            if (password_verify($pwLama, $user['password'])) {
                // Hash password baru
                $hashedNewPassword = password_hash($pwBaru, PASSWORD_DEFAULT);
                $updatePw = mysqli_query($koneksi, "UPDATE user SET password = '$hashedNewPassword' WHERE id_user = '$userId'");
                if ($updatePw) {
                    $successMsg = 'Password Anda berhasil diperbarui!';
                } else {
                    $errorMsg = 'Gagal memperbarui password: ' . mysqli_error($koneksi);
                }
            } else {
                $errorMsg = 'Password lama Anda tidak cocok.';
            }
        } catch (Exception $e) {
            $errorMsg = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Profil Saya — Drivora';
$bodyClass = 'page-profile';
require_once __DIR__ . '/includes/header.php';
?>

<style>
.profile-section {
    padding: 60px 0;
    background-color: #f8fafc;
}
.profile-card {
    background: #ffffff;
    border-radius: var(--radius-lg);
    border: 1px solid var(--dv-neutral-100);
    box-shadow: var(--shadow-s);
    padding: 30px;
    margin-bottom: 30px;
}
.profile-header-meta {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 30px;
}
.profile-avatar {
    width: 72px;
    height: 72px;
    border-radius: var(--radius-full);
    background-color: var(--dv-primary-50);
    color: var(--dv-primary-500);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 28px;
}
</style>

<section class="profile-section">
    <div class="container-drivora">
        
        <h2 class="fw-bold mb-4" style="font-size: 32px; color: var(--dv-neutral-900); letter-spacing: -0.02em;">Profil Saya</h2>

        <!-- Alerts -->
        <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" style="border-radius: var(--radius-md); font-size: 14px; font-weight: 500;">
                <i data-lucide="check-circle" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                <?= htmlspecialchars($successMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-radius: var(--radius-md); font-size: 14px; font-weight: 500;">
                <i data-lucide="alert-circle" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                <?= htmlspecialchars($errorMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- EDIT PROFILE DATA -->
            <div class="col-md-7 mb-4">
                <div class="profile-card">
                    <div class="profile-header-meta">
                        <div class="profile-avatar">
                            <?= strtoupper(substr($user['nama_user'], 0, 1)) ?>
                        </div>
                        <div>
                            <h4 class="fw-bold text-dark mb-1"><?= htmlspecialchars($user['nama_user']) ?></h4>
                            <p class="text-muted small mb-0">ID Pelanggan: <?= htmlspecialchars($user['id_user']) ?></p>
                        </div>
                    </div>

                    <form action="profil.php" method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <!-- Nama Lengkap -->
                        <div class="mb-3">
                            <label for="nama_user" class="form-label fw-semibold text-muted small uppercase">Nama Lengkap</label>
                            <input type="text" id="nama_user" name="nama_user" class="form-control" style="height: 48px; border-radius: var(--radius-md);" value="<?= htmlspecialchars($user['nama_user']) ?>" required>
                        </div>

                        <!-- No KTP -->
                        <div class="mb-3">
                            <label for="no_ktp" class="form-label fw-semibold text-muted small uppercase">Nomor KTP (NIK)</label>
                            <input type="text" id="no_ktp" name="no_ktp" class="form-control" style="height: 48px; border-radius: var(--radius-md);" value="<?= htmlspecialchars($user['no_ktp']) ?>" required>
                        </div>

                        <!-- No Telepon -->
                        <div class="mb-3">
                            <label for="no_telp" class="form-label fw-semibold text-muted small uppercase">Nomor Telepon</label>
                            <input type="text" id="no_telp" name="no_telp" class="form-control" style="height: 48px; border-radius: var(--radius-md);" value="<?= htmlspecialchars($user['no_telp']) ?>" required>
                        </div>

                        <!-- Username -->
                        <div class="mb-4">
                            <label for="username" class="form-label fw-semibold text-muted small uppercase">Username</label>
                            <input type="text" id="username" name="username" class="form-control" style="height: 48px; border-radius: var(--radius-md);" value="<?= htmlspecialchars($user['username']) ?>" required>
                        </div>

                        <button type="submit" class="btn-drivora btn-primary-drivora px-4 py-2.5 fw-bold" style="height: 48px; border-radius: var(--radius-md); font-size: 14px;">
                            Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>

            <!-- CHANGE PASSWORD -->
            <div class="col-md-5 mb-4">
                <div class="profile-card">
                    <h4 class="fw-bold mb-4" style="font-size: 20px; color: var(--dv-neutral-900);">Ubah Password</h4>
                    
                    <form action="profil.php" method="POST">
                        <input type="hidden" name="action" value="change_password">

                        <!-- Password Lama -->
                        <div class="mb-3">
                            <label for="password_lama" class="form-label fw-semibold text-muted small uppercase">Password Lama</label>
                            <input type="password" id="password_lama" name="password_lama" class="form-control" style="height: 48px; border-radius: var(--radius-md);" required>
                        </div>

                        <!-- Password Baru -->
                        <div class="mb-3">
                            <label for="password_baru" class="form-label fw-semibold text-muted small uppercase">Password Baru</label>
                            <input type="password" id="password_baru" name="password_baru" class="form-control" style="height: 48px; border-radius: var(--radius-md);" required>
                        </div>

                        <!-- Konfirmasi Password -->
                        <div class="mb-4">
                            <label for="password_konfirmasi" class="form-label fw-semibold text-muted small uppercase">Konfirmasi Password Baru</label>
                            <input type="password" id="password_konfirmasi" name="password_konfirmasi" class="form-control" style="height: 48px; border-radius: var(--radius-md);" required>
                        </div>

                        <button type="submit" class="btn-drivora btn-neutral-drivora px-4 py-2.5 fw-bold" style="height: 48px; border-radius: var(--radius-md); font-size: 14px;">
                            Ganti Password
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
