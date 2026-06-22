<?php
// Load konfigurasi database untuk BASE_URL
require_once __DIR__ . '/config/koneksi.php';

// Hapus semua data dari array session
$_SESSION = [];

// Hancurkan session cookie di sisi browser jika digunakan
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan data session di sisi server
session_destroy();

// Alihkan kembali ke halaman utama (landing page)
header('Location: ' . BASE_URL . 'index.php');
exit;
