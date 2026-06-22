<?php
// Inisialisasi session dan koneksi database
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/middleware.php';

// Proteksi halaman: hanya admin yang boleh masuk
restrictToAdmin();

$errorMsg = '';
$successMsg = '';

// Tampilkan flash messages dari session jika ada
if (isset($_SESSION['error_message'])) {
    $errorMsg = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}
if (isset($_SESSION['success_message'])) {
    $successMsg = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

/**
 * Helper: Konversi file gambar ke format WebP menggunakan GD Library PHP
 */
function convertToWebp($sourcePath, $destinationPath) {
    $info = getimagesize($sourcePath);
    if (!$info) return false;

    $mime = $info['mime'];
    switch ($mime) {
        case 'image/jpeg':
        case 'image/jpg':
            $image = imagecreatefromjpeg($sourcePath);
            break;
        case 'image/png':
            $image = imagecreatefrompng($sourcePath);
            // menyiapkan untuk transparansi PNG
            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);
            break;
        default:
            return false; // format tidak didukung
    }

    if (!$image) return false;

    // Konversi dan simpan ke target path dengan ekstensi .webp
    $success = imagewebp($image, $destinationPath, 80); // kualitas gambar: 80%
    imagedestroy($image);

    return $success;
}

// Proses aksi get hapus data
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = trim($_GET['id'] ?? '');
    if (!empty($id)) {
        try {
            $esc_id = mysqli_real_escape_string($koneksi, $id);
            
            // Cek terlebih dahulu untuk mendapatkan nama berkas gambar
            $checkQuery = "SELECT gambar FROM kendaraan WHERE id_kendaraan = '$esc_id'";
            $checkResult = mysqli_query($koneksi, $checkQuery);
            
            if (mysqli_num_rows($checkResult) > 0) {
                $vehicle = mysqli_fetch_assoc($checkResult);
                $gambarFile = $vehicle['gambar'];

                // Hapus data dari database
                $deleteQuery = "DELETE FROM kendaraan WHERE id_kendaraan = '$esc_id'";
                if (mysqli_query($koneksi, $deleteQuery)) {
                    // Jika sukses database, hapus berkas fisik gambar jika ada
                    $filePath = __DIR__ . '/../assets/images/uploads/' . $gambarFile;
                    if (!empty($gambarFile) && file_exists($filePath)) {
                        unlink($filePath);
                    }
                    $_SESSION['success_message'] = 'Kendaraan berhasil dihapus!';
                } else {
                    $_SESSION['error_message'] = 'Gagal menghapus kendaraan. Kemungkinan data ini sedang digunakan pada transaksi aktif.';
                }
            } else {
                $_SESSION['error_message'] = 'Kendaraan tidak ditemukan.';
            }
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
    header('Location: kendaraan.php');
    exit;
}

// Proses aksi POST (tambah & edit data)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $merk = trim($_POST['merk'] ?? '');
        $nopol = trim($_POST['nopol'] ?? '');
        $harga_sewa = intval($_POST['harga_sewa'] ?? 0);
        $fileImage = $_FILES['gambar'] ?? null;

        // Validasi dasar
        if (empty($merk) || empty($nopol) || $harga_sewa <= 0 || !$fileImage || $fileImage['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error_message'] = 'Semua kolom wajib diisi dan wajib mengunggah gambar kendaraan.';
        } else {
            try {
                $esc_nopol = mysqli_real_escape_string($koneksi, $nopol);
                
                // Cek keunikan nomor polisi (nopol)
                $nopolCheck = mysqli_query($koneksi, "SELECT nopol FROM kendaraan WHERE nopol = '$esc_nopol'");
                if (mysqli_num_rows($nopolCheck) > 0) {
                    $_SESSION['error_message'] = 'Nomor Polisi (Nopol) sudah terdaftar dalam sistem.';
                } else {
                    // Validasi file gambar
                    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
                    $fileName = $fileImage['name'];
                    $fileTmp = $fileImage['tmp_name'];
                    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                    if (!in_array($fileExt, $allowedExts)) {
                        $_SESSION['error_message'] = 'Format gambar tidak valid. Hanya menerima file JPG, JPEG, PNG, dan WebP.';
                    } else {
                        // Generate ID Kendaraan baru (KNDxxx)
                        $id_kendaraan = generateId($koneksi, 'kendaraan', 'id_kendaraan', 'KND');
                        
                        // Nama file hasil / nama target di server
                        $webpName = $id_kendaraan . '.webp';
                        $targetPath = __DIR__ . '/../assets/images/uploads/' . $webpName;

                        // Jika file yang diunggah sudah WebP, langsung pindahkan. Jika format lain, konversi ke WebP.
                        if ($fileExt === 'webp') {
                            $uploadSuccess = move_uploaded_file($fileTmp, $targetPath);
                        } else {
                            $uploadSuccess = convertToWebp($fileTmp, $targetPath);
                        }

                        if ($uploadSuccess) {
                            // Insert database
                            $esc_merk = mysqli_real_escape_string($koneksi, $merk);
                            $insertQuery = "
                                INSERT INTO kendaraan (id_kendaraan, merk, nopol, harga_sewa, gambar)
                                VALUES ('$id_kendaraan', '$esc_merk', '$esc_nopol', $harga_sewa, '$webpName')
                            ";
                            if (mysqli_query($koneksi, $insertQuery)) {
                                $_SESSION['success_message'] = 'Kendaraan baru berhasil ditambahkan!';
                            } else {
                                $_SESSION['error_message'] = 'Gagal menyimpan data kendaraan ke database.';
                                // Hapus file fisik jika gagal insert
                                if (file_exists($targetPath)) unlink($targetPath);
                            }
                        } else {
                            $_SESSION['error_message'] = 'Gagal memproses gambar kendaraan.';
                        }
                    }
                }
            } catch (Exception $e) {
                $_SESSION['error_message'] = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }
        header('Location: kendaraan.php');
        exit;
    }

    if ($action === 'edit') {
        $id = trim($_POST['id'] ?? '');
        $merk = trim($_POST['merk'] ?? '');
        $nopol = trim($_POST['nopol'] ?? '');
        $harga_sewa = intval($_POST['harga_sewa'] ?? 0);
        $fileImage = $_FILES['gambar'] ?? null;

        if (empty($id) || empty($merk) || empty($nopol) || $harga_sewa <= 0) {
            $_SESSION['error_message'] = 'Semua kolom wajib diisi untuk mengedit data.';
        } else {
            try {
                $esc_id = mysqli_real_escape_string($koneksi, $id);
                $esc_nopol = mysqli_real_escape_string($koneksi, $nopol);

                // Cek keunikan nopol (kecuali dirinya sendiri)
                $nopolCheck = mysqli_query($koneksi, "SELECT nopol FROM kendaraan WHERE nopol = '$esc_nopol' AND id_kendaraan != '$esc_id'");
                if (mysqli_num_rows($nopolCheck) > 0) {
                    $_SESSION['error_message'] = 'Nomor Polisi (Nopol) sudah digunakan oleh kendaraan lain.';
                } else {
                    $esc_merk = mysqli_real_escape_string($koneksi, $merk);
                    
                    // Ambil nama gambar lama
                    $oldQuery = mysqli_query($koneksi, "SELECT gambar FROM kendaraan WHERE id_kendaraan = '$esc_id'");
                    $oldVehicle = mysqli_fetch_assoc($oldQuery);
                    $oldImage = $oldVehicle['gambar'] ?? '';

                    // Jika ada upload gambar baru
                    if ($fileImage && $fileImage['error'] === UPLOAD_ERR_OK) {
                        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
                        $fileName = $fileImage['name'];
                        $fileTmp = $fileImage['tmp_name'];
                        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                        if (!in_array($fileExt, $allowedExts)) {
                            $_SESSION['error_message'] = 'Format gambar baru tidak valid. Hanya menerima file JPG, JPEG, PNG, dan WebP.';
                            header('Location: kendaraan.php');
                            exit;
                        } else {
                            // Konversi & Simpan fisik file sebagai WebP
                            $webpName = $esc_id . '.webp';
                            $targetPath = __DIR__ . '/../assets/images/uploads/' . $webpName;

                            // Hapus gambar lama jika ada berkas fisiknya dan namanya beda/mau ditimpa
                            if (!empty($oldImage) && file_exists(__DIR__ . '/../assets/images/uploads/' . $oldImage)) {
                                unlink(__DIR__ . '/../assets/images/uploads/' . $oldImage);
                            }

                            if ($fileExt === 'webp') {
                                $uploadSuccess = move_uploaded_file($fileTmp, $targetPath);
                            } else {
                                $uploadSuccess = convertToWebp($fileTmp, $targetPath);
                            }

                            if ($uploadSuccess) {
                                $updateQuery = "
                                    UPDATE kendaraan 
                                    SET merk = '$esc_merk', nopol = '$esc_nopol', harga_sewa = $harga_sewa, gambar = '$webpName'
                                    WHERE id_kendaraan = '$esc_id'
                                ";
                            } else {
                                $_SESSION['error_message'] = 'Gagal memproses gambar baru.';
                                header('Location: kendaraan.php');
                                exit;
                            }
                        }
                    } else {
                        // Update tanpa mengganti gambar
                        $updateQuery = "
                            UPDATE kendaraan 
                            SET merk = '$esc_merk', nopol = '$esc_nopol', harga_sewa = $harga_sewa
                            WHERE id_kendaraan = '$esc_id'
                        ";
                    }

                    if (mysqli_query($koneksi, $updateQuery)) {
                        $_SESSION['success_message'] = 'Data kendaraan berhasil diperbarui!';
                    } else {
                        $_SESSION['error_message'] = 'Gagal memperbarui data kendaraan di database.';
                    }
                }
            } catch (Exception $e) {
                $_SESSION['error_message'] = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }
        header('Location: kendaraan.php');
        exit;
    }
}

// Pagination Setup
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 5; // Menampilkan 5 kendaraan per halaman
$offset = ($page - 1) * $limit;

// Fetch data kendaraan tanpa LIMIT/OFFSET di SQL
$qListAll = mysqli_query($koneksi, "SELECT * FROM kendaraan ORDER BY id_kendaraan ASC");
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

$pageTitle = 'Kelola Kendaraan — Panel Admin Drivora';
$bodyClass = 'page-admin-vehicles';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Link CSS khusus admin -->
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css?v=<?= time() ?>">

<div class="admin-layout">
    <!-- Sidebar Navigasi -->
    <?php 
    $currentPage = 'kendaraan';
    require_once __DIR__ . '/sidebar.php'; 
    ?>

    <!-- Main Content Area -->
    <main class="admin-content">
        <!-- Page Header -->
        <div class="admin-page-header">
            <div class="admin-page-title-group">
                <h2 class="admin-page-title">Kelola Kendaraan</h2>
                <p class="admin-page-subtitle">Kelola inventaris mobil dan motor yang disewakan oleh Drivora.</p>
            </div>
            <!-- Tombol Tambah (Referensi Kelola Kendaraan) -->
            <button class="btn btn-primary fw-semibold px-4 py-2" data-bs-toggle="modal" data-bs-target="#addVehicleModal" style="border-radius: var(--radius-md); font-size: 13px;">
                TAMBAH +
            </button>
        </div>

        <!-- Alert Alert Keberhasilan / Kegagalan -->
        <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: var(--radius-md); font-size: 14px; font-weight: 500;">
                <i data-lucide="check-circle" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                <?= htmlspecialchars($successMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: var(--radius-md); font-size: 14px; font-weight: 500;">
                <i data-lucide="alert-circle" class="d-inline-block align-text-bottom me-2" style="width: 18px; height: 18px;"></i>
                <?= htmlspecialchars($errorMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Table Panel (Referensi Kelola Kendaraan) -->
        <div class="admin-panel">
            <div class="admin-table-wrapper">
                <?php if (!empty($qList)): ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>id_kendaraan</th>
                                <th>merk</th>
                                <th>nopol</th>
                                <th>harga_sewa</th>
                                <th>gambar</th>
                                <th style="width: 150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($qList as $row): ?>
                                <tr>
                                    <td class="fw-bold" style="color: var(--dv-primary-500);"><?= htmlspecialchars($row['id_kendaraan']) ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($row['merk']) ?></td>
                                    <td><?= htmlspecialchars($row['nopol']) ?></td>
                                    <td class="fw-bold">Rp <?= number_format($row['harga_sewa'], 0, ',', '.') ?> / Hari</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= BASE_URL ?>assets/images/uploads/<?= htmlspecialchars($row['gambar']) ?>" 
                                                 alt="<?= htmlspecialchars($row['merk']) ?>" 
                                                 class="admin-table-thumbnail"
                                                 onerror="this.src='<?= BASE_URL ?>assets/images/logo_drivora.png';">
                                            <span style="font-size: 12px; color: var(--dv-neutral-500); font-family: monospace;"><?= htmlspecialchars($row['gambar']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <!-- Buttons Aksi (Visual rapi di grid) -->
                                        <div class="admin-action-btn-group">
                                            <!-- Edit Button (Menggunakan attributes JS untuk trigger Edit modal) -->
                                            <button type="button" class="admin-action-btn" 
                                                    data-id="<?= $row['id_kendaraan'] ?>"
                                                    data-merk="<?= htmlspecialchars($row['merk']) ?>"
                                                    data-nopol="<?= htmlspecialchars($row['nopol']) ?>"
                                                    data-harga="<?= $row['harga_sewa'] ?>"
                                                    data-gambar="<?= htmlspecialchars($row['gambar']) ?>"
                                                    onclick="openEditModal(this)"
                                                    title="Edit Kendaraan">
                                                <i data-lucide="edit-3" style="width: 16px; height: 16px;"></i>
                                            </button>
                                            
                                            <!-- Delete Button -->
                                            <a href="kendaraan.php?action=delete&id=<?= $row['id_kendaraan'] ?>" 
                                               class="admin-action-btn delete"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus kendaraan <?= htmlspecialchars($row['merk']) ?> (<?= htmlspecialchars($row['nopol']) ?>) secara permanen?');"
                                               title="Hapus Kendaraan">
                                                <i data-lucide="trash-2" style="width: 16px; height: 16px;"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <!-- Empty State -->
                    <div class="admin-empty-state">
                        <div class="admin-empty-icon">
                            <i data-lucide="car"></i>
                        </div>
                        <div class="admin-empty-title">Belum ada kendaraan terdaftar</div>
                        <p class="admin-empty-desc">Tekan tombol "TAMBAH +" di atas untuk mendaftarkan kendaraan baru Anda.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Pagination (Tata letak kanan bawah, di luar container) -->
        <?php if ($totalPages > 1): ?>
            <div class="admin-pagination-footer-outside">
                <div class="admin-pagination">
                    <!-- Prev Page Button -->
                    <a href="kendaraan.php?page=<?= max(1, $page - 1) ?>" 
                       class="admin-page-link inactive <?= $page <= 1 ? 'disabled' : '' ?>">
                        <i data-lucide="chevron-left" style="width: 14px; height: 14px;"></i>
                    </a>

                    <!-- Page Numbers -->
                    <?php 
                    $visible_pages = [];
                    $range = 2; // Halaman sebelum & sesudah halaman aktif
                    for ($i = 1; $i <= $totalPages; $i++) {
                        if ($i == 1 || $i == $totalPages || ($i >= $page - $range && $i <= $page + $range)) {
                            $visible_pages[] = $i;
                        }
                    }
                    $visible_pages = array_unique($visible_pages);
                    sort($visible_pages);
                    
                    $prev = 0;
                    foreach ($visible_pages as $p) {
                        if ($prev > 0) {
                            if ($p - $prev > 1) {
                                echo '<span class="admin-pagination-dots">...</span>';
                            }
                        }
                        $activeClass = ($p === $page) ? 'active' : 'inactive';
                        echo '<a href="kendaraan.php?page=' . $p . '" class="admin-page-link ' . $activeClass . '">' . $p . '</a>';
                        $prev = $p;
                    }
                    ?>

                    <!-- Next Page Button -->
                    <a href="kendaraan.php?page=<?= min($totalPages, $page + 1) ?>" 
                       class="admin-page-link inactive <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>

<!-- Modal 1: tambah kendaraan (ilovepdf visual style) -->
<div class="modal fade" id="addVehicleModal" tabindex="-1" aria-labelledby="addVehicleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
        <div class="modal-content ilovepdf-modal">
            <div class="modal-header ilovepdf-modal-header">
                <h5 class="modal-title ilovepdf-modal-title" id="addVehicleModalLabel">Tambah Kendaraan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="kendaraan.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="modal-body ilovepdf-modal-body">
                    <!-- Merk Kendaraan -->
                    <div class="mb-3">
                        <label for="add_merk" class="ilovepdf-form-label">Merk / Tipe Kendaraan</label>
                        <input type="text" id="add_merk" name="merk" class="ilovepdf-form-control" placeholder="Contoh: Toyota Avanza Veloz" required>
                    </div>

                    <!-- Nomor Polisi -->
                    <div class="mb-3">
                        <label for="add_nopol" class="ilovepdf-form-label">Nomor Polisi (Nopol)</label>
                        <input type="text" id="add_nopol" name="nopol" class="ilovepdf-form-control" placeholder="Contoh: N 1234 ABC" required>
                    </div>

                    <!-- Harga Sewa -->
                    <div class="mb-3">
                        <label for="add_harga" class="ilovepdf-form-label">Harga Sewa / Hari (Rp)</label>
                        <input type="number" id="add_harga" name="harga_sewa" class="ilovepdf-form-control" placeholder="Contoh: 350000" min="10000" required>
                    </div>

                    <!-- Upload Gambar & WebP Note (Clean ilovepdf drag layout) -->
                    <div class="mb-2">
                        <label class="ilovepdf-form-label">Gambar Kendaraan</label>
                        <div class="ilovepdf-upload-box" onclick="document.getElementById('add_gambar_input').click()">
                            <i data-lucide="image-up" class="ilovepdf-upload-icon"></i>
                            <span class="ilovepdf-upload-title" id="add_upload_text">Klik untuk pilih gambar</span>
                            <span class="ilovepdf-upload-desc">Hanya menerima format JPG, JPEG, PNG, WebP (Maks. 5MB)</span>
                            <input type="file" id="add_gambar_input" name="gambar" style="display: none;" accept="image/png, image/jpeg, image/jpg, image/webp" required onchange="handleFileSelected(this, 'add_upload_text')">
                        </div>
                        <div class="form-text text-muted mt-2" style="font-size: 11px;">
                            <i data-lucide="info" class="d-inline-block align-text-bottom me-1" style="width: 13px; height: 13px;"></i>
                            Sistem secara otomatis mengonversi gambar Anda ke format WebP untuk menghemat ruang penyimpanan server.
                        </div>
                    </div>
                </div>
                <div class="modal-footer ilovepdf-modal-footer">
                    <button type="button" class="btn btn-outline-secondary fw-semibold" data-bs-dismiss="modal" style="font-size: 13px; border-radius: var(--radius-md);">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4" style="font-size: 13px; border-radius: var(--radius-md);">Simpan Kendaraan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: edit kendaraan (ilovepdf visual style) -->
<div class="modal fade" id="editVehicleModal" tabindex="-1" aria-labelledby="editVehicleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
        <div class="modal-content ilovepdf-modal">
            <div class="modal-header ilovepdf-modal-header">
                <h5 class="modal-title ilovepdf-modal-title" id="editVehicleModalLabel">Edit Data Kendaraan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="kendaraan.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_id" name="id">
                
                <div class="modal-body ilovepdf-modal-body">
                    <!-- ID Kendaraan (Read Only) -->
                    <div class="mb-3">
                        <label for="edit_id_display" class="ilovepdf-form-label">ID Kendaraan</label>
                        <input type="text" id="edit_id_display" class="ilovepdf-form-control bg-light text-muted" readonly style="cursor: not-allowed;">
                    </div>

                    <!-- Merk Kendaraan -->
                    <div class="mb-3">
                        <label for="edit_merk" class="ilovepdf-form-label">Merk / Tipe Kendaraan</label>
                        <input type="text" id="edit_merk" name="merk" class="ilovepdf-form-control" required>
                    </div>

                    <!-- Nomor Polisi -->
                    <div class="mb-3">
                        <label for="edit_nopol" class="ilovepdf-form-label">Nomor Polisi (Nopol)</label>
                        <input type="text" id="edit_nopol" name="nopol" class="ilovepdf-form-control" required>
                    </div>

                    <!-- Harga Sewa -->
                    <div class="mb-3">
                        <label for="edit_harga" class="ilovepdf-form-label">Harga Sewa / Hari (Rp)</label>
                        <input type="number" id="edit_harga" name="harga_sewa" class="ilovepdf-form-control" min="10000" required>
                    </div>

                    <!-- Upload Gambar Baru & WebP Note -->
                    <div class="mb-2">
                        <label class="ilovepdf-form-label">Ganti Gambar (Opsional)</label>
                        
                        <!-- Pratinjau Gambar Saat Ini -->
                        <div class="mb-3 text-center">
                            <p class="text-start text-muted mb-1" style="font-size: 11px;">Gambar saat ini:</p>
                            <img id="edit_preview_img" src="" alt="Kendaraan" class="img-thumbnail" style="max-height: 120px; object-fit: cover; margin: 0 auto; display: block;">
                        </div>

                        <div class="ilovepdf-upload-box" onclick="document.getElementById('edit_gambar_input').click()">
                            <i data-lucide="image-up" class="ilovepdf-upload-icon"></i>
                            <span class="ilovepdf-upload-title" id="edit_upload_text">Klik untuk ganti gambar</span>
                            <span class="ilovepdf-upload-desc">Biarkan kosong jika tidak ingin merubah gambar (Menerima JPG, PNG, WebP)</span>
                            <input type="file" id="edit_gambar_input" name="gambar" style="display: none;" accept="image/png, image/jpeg, image/jpg, image/webp" onchange="handleFileSelected(this, 'edit_upload_text')">
                        </div>
                    </div>
                </div>
                <div class="modal-footer ilovepdf-modal-footer">
                    <button type="button" class="btn btn-outline-secondary fw-semibold" data-bs-dismiss="modal" style="font-size: 13px; border-radius: var(--radius-md);">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4" style="font-size: 13px; border-radius: var(--radius-md);">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Handler label upload gambar saat berkas dipilih
function handleFileSelected(input, textId) {
    const textLabel = document.getElementById(textId);
    if (input.files && input.files[0]) {
        const file = input.files[0];
        // Validasi ukuran (Maks. 5MB)
        if (file.size > 5 * 1024 * 1024) {
            alert("Ukuran file terlalu besar! Maksimal ukuran file adalah 5MB.");
            input.value = "";
            textLabel.innerText = "Klik untuk pilih gambar";
            return;
        }
        textLabel.innerText = "Terpilih: " + file.name;
    }
}

// Handler pengisian input formulir Edit modal
function openEditModal(btn) {
    const id = btn.getAttribute('data-id');
    const merk = btn.getAttribute('data-merk');
    const nopol = btn.getAttribute('data-nopol');
    const harga = btn.getAttribute('data-harga');
    const gambar = btn.getAttribute('data-gambar');
    
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_id_display').value = id;
    document.getElementById('edit_merk').value = merk;
    document.getElementById('edit_nopol').value = nopol;
    document.getElementById('edit_harga').value = harga;
    
    // Set pratinjau gambar saat ini
    const preview = document.getElementById('edit_preview_img');
    if (gambar) {
        preview.src = '<?= BASE_URL ?>assets/images/uploads/' + gambar;
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
    
    // Ganti label upload kembali ke teks semula
    document.getElementById('edit_upload_text').innerText = "Klik untuk ganti gambar";
    document.getElementById('edit_gambar_input').value = ""; // reset input file

    const editModal = new bootstrap.Modal(document.getElementById('editVehicleModal'));
    editModal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
