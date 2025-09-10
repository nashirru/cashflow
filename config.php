<?php
// Mulai session
session_start();

// --- PENGATURAN DATABASE ---
$db_host = 'localhost';
$db_user = 'root'; // Ganti dengan username database Anda
$db_pass = '';     // Ganti dengan password database Anda
$db_name = 'cashflow'; // Ganti dengan nama database Anda

// --- KONEKSI DATABASE ---
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    // Set mode error PDO ke exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set mode fetch default ke associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Tampilkan pesan error jika koneksi gagal
    die("Koneksi ke database gagal: " . $e->getMessage());
}

// --- PENGATURAN APLIKASI ---
define('APP_URL', 'http://localhost/laporan-keuangan'); // Ganti dengan URL root aplikasi Anda
define('UPLOADS_DIR', __DIR__ . '/uploads');

// --- FUNGSI BANTUAN ---

/**
 * Fungsi untuk memformat angka menjadi format Rupiah.
 * @param float $number Angka yang akan diformat.
 * @return string Angka dalam format Rupiah.
 */
function format_rupiah($number) {
    return 'Rp ' . number_format($number, 0, ',', '.');
}

/**
 * Fungsi untuk memeriksa apakah pengguna sudah login.
 * Jika belum, alihkan ke halaman login.
 */
function check_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}
?>