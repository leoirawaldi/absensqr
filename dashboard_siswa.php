<?php
session_start();
if ($_SESSION['level'] !== 'siswa') header("Location: login.php");
require_once 'koneksi.php';

$id = $_SESSION['siswa_id'];
$siswa = $koneksi->query("SELECT * FROM siswa WHERE id = $id")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <link rel="stylesheet" href="dist/output.css">
    <script src="dist/output.css"></script></head>
<body class="bg-slate-50 p-6">
    <div class="max-w-md mx-auto bg-white p-8 rounded-3xl shadow-sm text-center">
        <h1 class="text-xl font-bold text-slate-800">Halo, <?= $siswa['nama'] ?></h1>
        <p class="text-slate-500 mb-6">Tunjukkan QR ini ke kamera scanner</p>
        
        <!-- QR Code Display (Menggunakan QR Server API) -->
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=<?= $siswa['nis'] ?>" 
             class="mx-auto border-4 border-indigo-100 rounded-xl mb-4">
        
        <p class="font-mono text-lg font-bold bg-slate-100 py-2 rounded-lg"><?= $siswa['nis'] ?></p>
        <a href="logout.php" class="mt-6 block text-rose-600 font-semibold">Logout</a>
    </div>
</body>
</html>