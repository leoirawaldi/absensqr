<?php
// Menggunakan PHP 8 Strict Types untuk keamanan tipe data
declare(strict_types=1);

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_absensi_qr";

// Membuat koneksi ke database dengan MySQLi
$koneksi = new mysqli($host, $user, $pass, $db);

// Memeriksa koneksi
if ($koneksi->connect_error) {
    die("Koneksi database gagal: " . $koneksi->connect_error);
}

// Set timezone sesuai wilayah Indonesia Barat
date_default_timezone_set('Asia/Jakarta');
?>