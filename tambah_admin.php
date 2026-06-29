<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['level'] !== 'admin') {
    header("Location: login.php");
    exit;
}
require_once 'koneksi.php';

// Data admin yang akan dimasukkan
$username_admin = "admin";
$password_mentah = "admin123"; // Ganti dengan password yang Anda inginkan
$password_hash = password_hash($password_mentah, PASSWORD_DEFAULT);

// Cek apakah user admin sudah ada
$cek = $koneksi->query("SELECT * FROM users WHERE username = '$username_admin'");

if ($cek->num_rows == 0) {
    // Masukkan ke tabel users
    $sql = "INSERT INTO users (username, password, level) VALUES ('$username_admin', '$password_hash', 'admin')";
    
    if ($koneksi->query($sql)) {
        echo "<div style='font-family: sans-serif; text-align: center; margin-top: 50px;'>";
        echo "<h2 style='color: green;'>Sukses!</h2>";
        echo "<p>Admin <b>$username_admin</b> berhasil ditambahkan.</p>";
        echo "<p>Password asli: <b>$password_mentah</b></p>";
        echo "<a href='login.php'>Kembali ke Login</a>";
        echo "</div>";
    } else {
        echo "Gagal: " . $koneksi->error;
    }
} else {
    echo "Admin dengan username tersebut sudah terdaftar.";
}
?>