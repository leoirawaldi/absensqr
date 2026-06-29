<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['level'] !== 'admin') {
    header("Location: login.php");
    exit;
}
require_once 'koneksi.php';

$hari_ini = date('Y-m-d');

// 1. Hitung Total Siswa
$query_total = "SELECT COUNT(*) as total FROM siswa";
$res_total = $koneksi->query($query_total);
$total_siswa = $res_total->fetch_assoc()['total'] ?? 0;

// 2. Hitung Kehadiran Hari Ini
$query_hadir = "SELECT COUNT(*) as total FROM absensi WHERE tanggal = '$hari_ini' AND status = 'Hadir'";
$res_hadir = $koneksi->query($query_hadir);
$hadir_hari_ini = $res_hadir->fetch_assoc()['total'] ?? 0;

// 3. Hitung Izin/Sakit/Alpa Hari Ini
$query_tidak_hadir = "SELECT COUNT(*) as total FROM absensi WHERE tanggal = '$hari_ini' AND status IN ('Sakit', 'Izin', 'Alpa')";
$res_tidak_hadir = $koneksi->query($query_tidak_hadir);
$tidak_hadir_hari_ini = $res_tidak_hadir->fetch_assoc()['total'] ?? 0;

// 4. Hitung Belum Absen
$belum_absen = $total_siswa - ($hadir_hari_ini + $tidak_hadir_hari_ini);
$belum_absen = $belum_absen < 0 ? 0 : $belum_absen;

// Persentase kehadiran
$persentase_hadir = $total_siswa > 0 ? round(($hadir_hari_ini / $total_siswa) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HadirQR - Dashboard Absensi</title>
    <link href="dist/output.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
<?php include 'sidebar.php'; ?>

    <!-- CONTENT (Ditambahkan padding-left 'md:pl-64' agar tidak tertutup sidebar desktop) -->
    <main class="flex-1 flex flex-col md:pl-64 min-h-screen">
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between">
            <h2 class="text-xl font-bold text-slate-800">Dashboard Utama</h2>
            <span class="bg-emerald-50 text-emerald-700 text-xs px-2.5 py-1 rounded-full font-medium border border-emerald-200 flex items-center">
                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse mr-2"></span>
                Koneksi Database Aktif
            </span>
        </header>

        <div class="p-6 space-y-6">
            <!-- Statistik Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Total Siswa -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Siswa</span>
                        <h3 class="text-3xl font-extrabold text-slate-900 mt-1"><?= $total_siswa ?></h3>
                        <span class="text-xs text-indigo-600 mt-2 inline-block font-medium">Terdaftar di sistem</span>
                    </div>
                    <div class="p-4 bg-indigo-50 text-indigo-600 rounded-2xl">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </div>
                </div>

                <!-- Hadir -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Hadir Hari Ini</span>
                        <h3 class="text-3xl font-extrabold text-slate-900 mt-1"><?= $hadir_hari_ini ?></h3>
                        <span class="text-xs text-emerald-600 mt-2 inline-block font-medium"><?= $persentase_hadir ?>% Persentase</span>
                    </div>
                    <div class="p-4 bg-emerald-50 text-emerald-600 rounded-2xl">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>

                <!-- Belum Absen -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Belum Absen</span>
                        <h3 class="text-3xl font-extrabold text-slate-900 mt-1"><?= $belum_absen ?></h3>
                        <span class="text-xs text-amber-600 mt-2 inline-block font-medium">Menunggu scan QR</span>
                    </div>
                    <div class="p-4 bg-amber-50 text-amber-600 rounded-2xl">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>

                <!-- Tidak Hadir -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Izin/Sakit/Alpa</span>
                        <h3 class="text-3xl font-extrabold text-slate-900 mt-1"><?= $tidak_hadir_hari_ini ?></h3>
                        <span class="text-xs text-rose-600 mt-2 inline-block font-medium">Hari ini</span>
                    </div>
                    <div class="p-4 bg-rose-50 text-rose-600 rounded-2xl">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
            </div>

            <!-- Panel Bawah -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Info Guide -->
                <div class="bg-gradient-to-br from-slate-900 to-indigo-950 text-white p-6 rounded-2xl flex flex-col justify-between">
                    <div>
                        <span class="bg-indigo-500/20 text-indigo-300 text-xs px-2.5 py-1 rounded-full font-medium border border-indigo-500/30">Panduan Admin</span>
                        <h3 class="text-lg font-bold mt-4">Sistem QR Code Terintegrasi</h3>
                        <p class="text-slate-300 text-sm mt-2 leading-relaxed">
                            Cukup masukkan data siswa, cetak kartu QR Code, lalu taruh laptop/HP admin di gerbang masuk dengan kamera aktif untuk memulai absensi.
                        </p>
                    </div>
                    <a href="scan.php" class="mt-6 w-full text-center bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-4 rounded-xl shadow transition duration-200">
                        Buka Scanner Kamera
                    </a>
                </div>

                <!-- Log Aktivitas Hari ini -->
                <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <h3 class="font-bold text-slate-800 mb-4">Aktivitas Absensi Terbaru (Hari Ini)</h3>
                    <div class="overflow-y-auto max-h-[250px] pr-2">
                        <table class="min-w-full divide-y divide-slate-100 text-left">
                            <thead>
                                <tr class="text-xs text-slate-400 font-semibold uppercase">
                                    <th class="pb-3">Siswa</th>
                                    <th class="pb-3">Kelas</th>
                                    <th class="pb-3 text-center">Waktu</th>
                                    <th class="pb-3 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php
                                $query_log = "SELECT s.nama, s.kelas, a.jam, a.status 
                                              FROM absensi a 
                                              JOIN siswa s ON a.siswa_id = s.id 
                                              WHERE a.tanggal = '$hari_ini' 
                                              ORDER BY a.jam DESC LIMIT 5";
                                $res_log = $koneksi->query($query_log);
                                if ($res_log && $res_log->num_rows > 0) {
                                    while ($log = $res_log->fetch_assoc()) {
                                        echo "<tr>";
                                        echo "<td class='py-3 text-sm font-semibold text-slate-800'>{$log['nama']}</td>";
                                        echo "<td class='py-3 text-sm text-slate-500'>{$log['kelas']}</td>";
                                        echo "<td class='py-3 text-sm text-slate-400 text-center font-mono'>{$log['jam']} WIB</td>";
                                        echo "<td class='py-3 text-right'><span class='px-2.5 py-0.5 text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-full'>{$log['status']}</span></td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='py-8 text-center text-slate-400 text-xs'>Belum ada siswa yang melakukan absen harian.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>


</body>
</html>