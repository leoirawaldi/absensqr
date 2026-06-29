<?php
session_start();
require_once 'koneksi.php';

if (isset($_POST['login'])) {
    $username = $koneksi->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    // Query mencari user berdasarkan username
    $query = $koneksi->query("SELECT * FROM users WHERE username = '$username'");
    
    if ($query->num_rows > 0) {
        $user = $query->fetch_assoc();
        
        // Verifikasi password (password_verify bekerja dengan hash acak)
        if (password_verify($password, $user['password'])) {
            $_SESSION['login'] = true;
            $_SESSION['level'] = $user['level'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['siswa_id'] = $user['siswa_id'];

            if ($user['level'] == 'admin') {
                header("Location: index.php");
            } else {
                header("Location: dashboard_siswa.php");
            }
            exit;
        }
    }
    $error = "Username atau Password salah!";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="dist/output.css" rel="stylesheet">
</head>
<body class="bg-slate-50 flex items-center justify-center min-h-screen">
    <form method="POST" class="bg-white p-8 rounded-2xl shadow-sm border border-slate-200 w-96">
        <h2 class="text-2xl font-bold mb-6 text-center text-slate-800">Login HadirQR</h2>
        <?php if(isset($error)) echo "<p class='text-rose-500 mb-4 text-sm font-medium text-center'>$error</p>"; ?>
        
        <input type="text" name="username" placeholder="Username" required class="w-full p-3 border border-slate-200 rounded-xl mb-4 focus:ring-2 focus:ring-indigo-500 outline-none">
        <input type="password" name="password" placeholder="Password" required class="w-full p-3 border border-slate-200 rounded-xl mb-4 focus:ring-2 focus:ring-indigo-500 outline-none">
        
        <button type="submit" name="login" class="w-full bg-indigo-600 text-white py-3 rounded-xl hover:bg-indigo-700 transition">Masuk</button>
    </form>
</body>
</html>