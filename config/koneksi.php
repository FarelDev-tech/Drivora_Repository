<?php
session_start();

// Parameter koneksi database
$host = "localhost:3307";
$user = "root";
$pass = "";
$db   = "db_drivora";

// Membuat koneksi ke database MySQL (port 3307)
$koneksi = mysqli_connect($host, $user, $pass, $db);

// Periksa apakah koneksi berhasil
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Konfigurasi BASE URL yg akan digunakan
define('BASE_URL', '/sistem_peminjaman_kendaraan/');

// Fungsi yang digunakan untuk generate ID otomatis
function generateId($koneksi, $table, $column, $prefix) {
    // Mengambil nilai terbesar dari kolom ID secara langsung
    $query = "SELECT MAX($column) FROM $table";
    $result = mysqli_query($koneksi, $query);
    
    // Mengambil data baris pertama kolom indeks ke-0 secara langsung (lebih efisien dibanding fetch_assoc)
    $maxId = mysqli_fetch_row($result)[0];
    
    // Kondisi Jika data masih kosong, maka akan digenerate mulai dari 001
    if (!$maxId) {
        return $prefix . '001';
    }
    
    // Memotong prefix huruf, ubah ke integer, tambahkan 1 secara ringkas dalam satu baris
    $nextNumber = (int) substr($maxId, strlen($prefix)) + 1;
    
    // Mengembalikan ID berformat lengkap dengan padding 3 digit di depan angka
    return $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
}
