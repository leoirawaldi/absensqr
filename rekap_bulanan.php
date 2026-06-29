<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['level'] !== 'admin') {
    header("Location: login.php");
    exit;
}
require_once 'koneksi.php';

// Atur bulan dan tahun default ke bulan saat ini jika tidak ada filter
$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$filter_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : 'Semua';

$nama_bulan = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

// Query untuk mendapatkan statistik bulanan per siswa
$where_siswa = "";
if ($filter_kelas !== 'Semua') {
    $where_siswa = "WHERE s.kelas = '$filter_kelas'";
}

$query_bulanan = "SELECT 
                    s.id as siswa_id, 
                    s.nama, 
                    s.nis, 
                    s.kelas,
                    SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) as jumlah_hadir,
                    SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) as jumlah_sakit,
                    SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) as jumlah_izin,
                    SUM(CASE WHEN a.status = 'Alpa' OR (a.status IS NULL AND a.tanggal IS NOT NULL) THEN 1 ELSE 0 END) as jumlah_alpa
                  FROM siswa s
                  LEFT JOIN absensi a ON s.id = a.siswa_id 
                    AND MONTH(a.tanggal) = '$filter_bulan' 
                    AND YEAR(a.tanggal) = '$filter_tahun'
                  $where_siswa
                  GROUP BY s.id, s.nama, s.nis, s.kelas
                  ORDER BY s.nama ASC";

$result_bulanan = $koneksi->query($query_bulanan);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Bulanan - HadirQR</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }

        /* CSS KHUSUS UNTUK CETAK KERTAS */
        @media print {
            @page {
                size: A4 portrait;
                margin: 15mm 10mm 15mm 10mm;
            }
            body { 
                background: white !important; 
                color: black !important; 
            }
            /* Menyembunyikan elemen non-essential */
            .no-print, aside, #sidebar, header, form, .no-print-btn {
                display: none !important;
            }
            /* Menghilangkan padding kiri sidebar */
            main {
                padding-left: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }
            /* Menghilangkan bayangan dan border luar */
            .shadow-sm, .border {
                box-shadow: none !important;
                border: none !important;
            }
            /* Desain tabel yang dioptimalkan untuk cetak tinta hitam putih */
            table {
                width: 100% !important;
                border-collapse: collapse !important;
                margin-top: 10px;
            }
            th {
                background-color: #f1f5f9 !important;
                color: #0f172a !important;
                border: 1px solid #cbd5e1 !important;
                padding: 10px 8px !important;
                font-size: 11px !important;
            }
            td {
                border: 1px solid #cbd5e1 !important;
                padding: 10px 8px !important;
                font-size: 11px !important;
                background-color: transparent !important;
                color: #1e293b !important;
            }
            tr {
                page-break-inside: avoid;
            }
            /* Tampilkan judul cetak khusus */
            .print-title {
                display: block !important;
            }
        }

        /* Sembunyikan judul cetak di layar biasa */
        .print-title {
            display: none;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">

    <div class="no-print">
        <?php include 'sidebar.php'; ?>
    </div>

    <!-- CONTENT -->
    <main class="flex-1 flex flex-col md:pl-64 min-h-screen">
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between no-print">
            <h2 class="text-xl font-bold text-slate-800">Rekapitulasi Bulanan</h2>
            <button onclick="window.print()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-xl flex items-center space-x-2 text-sm shadow transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2-2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                <span>Cetak</span>
            </button>
        </header>

        <div class="p-6 space-y-6">
            
            <!-- Dokumen Header Khusus yang Hanya Tampil saat Dicetak -->
            <div class="print-title text-center space-y-2 border-b-2 border-slate-800 pb-4 mb-6">
                <h1 class="text-2xl font-bold uppercase tracking-wide">Laporan Rekapitulasi Absensi Bulanan</h1>
                <p class="text-sm font-semibold text-slate-600">Sistem Absensi HadirQR</p>
                <p class="text-xs font-mono text-slate-500">Periode: <?= $nama_bulan[$filter_bulan] ?> <?= $filter_tahun ?> | Kelas: <?= htmlspecialchars($filter_kelas) ?></p>
            </div>

            <!-- Filter Form -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm no-print">
                <form method="GET" action="rekap_bulanan.php" class="flex flex-wrap items-center gap-4">
                    <!-- Pilihan Bulan -->
                    <div class="flex flex-col">
                        <label class="text-xs font-bold text-slate-400 uppercase mb-1.5">Bulan</label>
                        <select name="bulan" class="border border-slate-200 bg-white px-3 py-2 rounded-xl text-sm font-medium text-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <?php foreach ($nama_bulan as $m_num => $m_name): ?>
                                <option value="<?= $m_num ?>" <?= $filter_bulan === $m_num ? 'selected' : '' ?>><?= $m_name ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Pilihan Tahun -->
                    <div class="flex flex-col">
                        <label class="text-xs font-bold text-slate-400 uppercase mb-1.5">Tahun</label>
                        <select name="tahun" class="border border-slate-200 bg-white px-3 py-2 rounded-xl text-sm font-medium text-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <?php 
                            $tahun_sekarang = (int)date('Y');
                            for ($t = $tahun_sekarang - 3; $t <= $tahun_sekarang; $t++): 
                            ?>
                                <option value="<?= $t ?>" <?= (int)$filter_tahun === $t ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <!-- Pilihan Kelas -->
                    <div class="flex flex-col">
                        <label class="text-xs font-bold text-slate-400 uppercase mb-1.5">Kelas</label>
                        <select name="kelas" class="border border-slate-200 bg-white px-3 py-2 rounded-xl text-sm font-medium text-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="Semua" <?= $filter_kelas === 'Semua' ? 'selected' : '' ?>>Semua Kelas</option>
                            <option value="10-A" <?= $filter_kelas === '10-A' ? 'selected' : '' ?>>Kelas 10-A</option>
                            <option value="10-B" <?= $filter_kelas === '10-B' ? 'selected' : '' ?>>Kelas 10-B</option>
                            <option value="11-A" <?= $filter_kelas === '11-A' ? 'selected' : '' ?>>Kelas 11-A</option>
                            <option value="11-B" <?= $filter_kelas === '11-B' ? 'selected' : '' ?>>Kelas 11-B</option>
                            <option value="12-A" <?= $filter_kelas === '12-A' ? 'selected' : '' ?>>Kelas 12-A</option>
                            <option value="12-B" <?= $filter_kelas === '12-B' ? 'selected' : '' ?>>Kelas 12-B</option>
                        </select>
                    </div>

                    <div class="flex flex-col self-end">
                        <button type="submit" class="bg-indigo-600 text-white font-semibold py-2.5 px-6 rounded-xl text-sm hover:bg-indigo-700 transition shadow-md shadow-indigo-600/10">
                            Filter
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tabel Hasil Rekap Bulanan -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between no-print">
                    <h3 class="font-bold text-slate-800">Statistik Kehadiran Periode <?= $nama_bulan[$filter_bulan] ?> <?= $filter_tahun ?></h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Nama Siswa</th>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">NIS</th>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Kelas</th>
                                <th class="px-6 py-4 text-xs font-bold text-emerald-600 uppercase text-center bg-emerald-50/50">Hadir</th>
                                <th class="px-6 py-4 text-xs font-bold text-blue-600 uppercase text-center bg-blue-50/50">Izin</th>
                                <th class="px-6 py-4 text-xs font-bold text-amber-600 uppercase text-center bg-amber-50/50">Sakit</th>
                                <th class="px-6 py-4 text-xs font-bold text-rose-600 uppercase text-center bg-rose-50/50">Alpa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <?php if ($result_bulanan && $result_bulanan->num_rows > 0): ?>
                                <?php while ($row = $result_bulanan->fetch_assoc()): ?>
                                    <tr class="hover:bg-slate-50 transition">
                                        <td class="px-6 py-4 whitespace-nowrap font-semibold text-slate-800"><?= htmlspecialchars($row['nama']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-slate-500 font-mono text-sm"><?= htmlspecialchars($row['nis']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-slate-500 text-sm"><?= htmlspecialchars($row['kelas']) ?></td>
                                        
                                        <!-- Angka Hadir -->
                                        <td class="px-6 py-4 whitespace-nowrap text-center font-bold text-emerald-700 bg-emerald-50/10">
                                            <?= $row['jumlah_hadir'] ?>
                                        </td>
                                        <!-- Angka Izin -->
                                        <td class="px-6 py-4 whitespace-nowrap text-center font-bold text-blue-700 bg-blue-50/10">
                                            <?= $row['jumlah_izin'] ?>
                                        </td>
                                        <!-- Angka Sakit -->
                                        <td class="px-6 py-4 whitespace-nowrap text-center font-bold text-amber-700 bg-amber-50/10">
                                            <?= $row['jumlah_sakit'] ?>
                                        </td>
                                        <!-- Angka Alpa -->
                                        <td class="px-6 py-4 whitespace-nowrap text-center font-bold text-rose-700 bg-rose-50/10">
                                            <?= $row['jumlah_alpa'] ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="py-16 text-center text-slate-400">Tidak ada data siswa.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

</body>
</html>