<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['level'] !== 'admin') {
    header("Location: login.php");
    exit;
}
require_once 'koneksi.php';

$notifikasi = "";
$tipe_notif = "";

// 1. TAMBAH USER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_user'])) {
    $username = $koneksi->real_escape_string(trim($_POST['username']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $level    = $koneksi->real_escape_string($_POST['level']);
    $siswa_id = ($level === 'Siswa') ? (int)$_POST['siswa_id'] : NULL;

    $cek_user = $koneksi->query("SELECT id FROM users WHERE username = '$username'");
    if ($cek_user->num_rows > 0) {
        $notifikasi = "Gagal! Username sudah digunakan.";
        $tipe_notif = "error";
    } else {
        $stmt = $koneksi->prepare("INSERT INTO users (username, password, level, siswa_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $username, $password, $level, $siswa_id);
        
        if ($stmt->execute()) {
            $notifikasi = "User $username berhasil ditambahkan.";
            $tipe_notif = "success";
        } else {
            $notifikasi = "Gagal menambahkan user.";
            $tipe_notif = "error";
        }
    }
}
// 2. UPDATE USER (Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $id = (int)$_POST['id'];
    $username = $koneksi->real_escape_string(trim($_POST['username']));
    
    // Jika password diisi, update password juga
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $koneksi->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?");
        $stmt->bind_param("ssi", $username, $password, $id);
    } else {
        $stmt = $koneksi->prepare("UPDATE users SET username = ? WHERE id = ?");
        $stmt->bind_param("si", $username, $id);
    }
    
    if ($stmt->execute()) {
        $notifikasi = "Data user berhasil diperbarui.";
        $tipe_notif = "success";
    }
}
// 2. HAPUS USER
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    $koneksi->query("DELETE FROM users WHERE id = $id_hapus");
    $notifikasi = "User berhasil dihapus.";
    $tipe_notif = "success";
}

$result_users = $koneksi->query("SELECT u.*, s.nama FROM users u LEFT JOIN siswa s ON u.siswa_id = s.id ORDER BY u.username ASC");
$result_siswa = $koneksi->query("SELECT id, nama, nis FROM siswa ORDER BY nama ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User - HadirQR</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
    <?php include 'sidebar.php'; ?>
    <main class="flex-1 flex flex-col md:pl-64 min-h-screen p-6">
        <h2 class="text-xl font-bold mb-6">Manajemen Akun Pengguna</h2>
        
        <?php if ($notifikasi): ?>
            <div class="p-4 mb-4 rounded-xl border <?= $tipe_notif === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?>">
                <?= $notifikasi ?>
            </div>
        <?php endif; ?>

        <!-- Form Tambah User (Tata letak satu kolom) -->
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm mb-8 max-w-lg">
            <h3 class="font-semibold mb-4 text-slate-700 border-b pb-2">Tambah Akun Baru</h3>
            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Username</label>
                    <input type="text" name="username" required class="w-full border border-slate-300 px-3 py-2 rounded-md focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Password</label>
                    <input type="password" name="password" required class="w-full border border-slate-300 px-3 py-2 rounded-md focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Level</label>
                    <select name="level" id="level" onchange="toggleSiswa(this.value, 'div_siswa')" class="w-full border border-slate-300 px-3 py-2 rounded-md outline-none bg-white">
                        <option value="Admin">Admin</option>
                        <option value="Siswa">Siswa</option>
                    </select>
                </div>
                <div id="div_siswa" class="hidden">
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Pilih Siswa</label>
                    <select name="siswa_id" class="w-full border border-slate-300 px-3 py-2 rounded-md outline-none bg-white">
                        <?php while($s = $result_siswa->fetch_assoc()): ?>
                            <option value="<?= $s['id'] ?>"><?= $s['nama'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" name="tambah_user" class="w-full bg-indigo-600 text-white py-2 rounded-md font-medium hover:bg-indigo-700 transition">Simpan User</button>
            </form>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-6 py-4">Username</th>
                        <th class="px-6 py-4">Level</th>
                        <th class="px-6 py-4">Siswa Terkait</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php while ($u = $result_users->fetch_assoc()): ?>
                    <tr>
                        <td class="px-6 py-4 font-medium"><?= htmlspecialchars($u['username']) ?></td>
                        <td class="px-6 py-4"><span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase <?= $u['level'] === 'Admin' ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' ?>"><?= $u['level'] ?></span></td>
                        <td class="px-6 py-4"><?= $u['nama'] ?? '-' ?></td>
                        <td class="px-6 py-4 text-center space-x-2">
                            <button onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)" class="text-amber-600 hover:text-amber-800 font-medium text-xs">Edit</button>
                            <a href="user.php?hapus=<?= $u['id'] ?>" onclick="return confirm('Yakin hapus?')" class="text-rose-600 hover:text-rose-800 font-medium text-xs">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
    <!-- Modal Edit -->
    <div id="modalEdit" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white p-6 rounded-xl w-full max-w-sm">
            <h3 class="font-bold mb-4">Edit User</h3>
            <form method="POST">
                <input type="hidden" name="id" id="edit_id">
                <div class="mb-3">
                    <label class="block text-xs font-bold text-slate-500">Username Baru</label>
                    <input type="text" name="username" id="edit_username" required class="w-full border px-3 py-2 rounded-md">
                </div>
                <div class="mb-4">
                    <label class="block text-xs font-bold text-slate-500">Password Baru (Kosongkan jika tidak ubah)</label>
                    <input type="password" name="password" class="w-full border px-3 py-2 rounded-md">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modalEdit').classList.add('hidden')" class="px-4 py-2 bg-slate-200 rounded-md">Batal</button>
                    <button type="submit" name="update_user" class="px-4 py-2 bg-indigo-600 text-white rounded-md">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        function toggleSiswa(val, id) {
            const el = document.getElementById(id);
            val === 'Siswa' ? el.classList.remove('hidden') : el.classList.add('hidden');
        }
        function editUser(user) {
            document.getElementById('edit_id').value = user.id;
            document.getElementById('edit_username').value = user.username;
            document.getElementById('modalEdit').classList.remove('hidden');
        }
        function closeModal() { document.getElementById('modalEdit').classList.add('hidden'); }
    </script>
</body>
</html>