<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['level'] !== 'admin') {
    header("Location: login.php");
    exit;
}
require_once 'koneksi.php';

$filter_tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
$filter_kelas = isset($_GET['kelas']) ? $_GET['kelas'] : 'Semua';

// 1. Tombol Reset / Hapus seluruh riwayat absen (Opsional)
if (isset($_GET['reset_absen'])) {
    $koneksi->query("DELETE FROM absensi");
    header("Location: rekap.php?tanggal=" . $filter_tanggal . "&kelas=" . $filter_kelas);
    exit;
}

// 2. Aksi AJAX untuk merubah kehadiran secara langsung (PHP Inline Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_manual') {
    $s_id = (int)$_POST['siswa_id'];
    $tgl = $koneksi->real_escape_string($_POST['tanggal']);
    $status = $koneksi->real_escape_string($_POST['status']);
    $jam_sekarang = date('H:i:s');

    if ($status === 'Alpa') {
        // Jika status dirubah menjadi Alpa (Tanpa Keterangan), hapus data baris absensi
        $koneksi->query("DELETE FROM absensi WHERE siswa_id = $s_id AND tanggal = '$tgl'");
    } else {
        // Cek data absensi lama
        $cek = $koneksi->query("SELECT id FROM absensi WHERE siswa_id = $s_id AND tanggal = '$tgl'");
        if ($cek->num_rows > 0) {
            $koneksi->query("UPDATE absensi SET status = '$status' WHERE siswa_id = $s_id AND tanggal = '$tgl'");
        } else {
            $koneksi->query("INSERT INTO absensi (siswa_id, tanggal, jam, status) VALUES ($s_id, '$tgl', '$jam_sekarang', '$status')");
        }
    }
    echo "success";
    exit;
}

// 3. GENERATE EXCEL (.XLS) DIRECT DOWNLOAD
if (isset($_GET['export_excel'])) {
    $tgl_export = $koneksi->real_escape_string($_GET['tanggal']);
    $kelas_export = $koneksi->real_escape_string($_GET['kelas']);

    // Set header agar browser mengunduh sebagai file Excel (.xls)
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=Rekap_Absen_' . $tgl_export . '_Kelas_' . $kelas_export . '.xls');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');

    // Output struktur tabel HTML yang bisa diterjemahkan oleh Excel dengan format gridlines yang aktif
    echo '
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Rekap Absensi</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->
    </head>
    <body>
        <h2>REKAP ABSENSI SISWA - HADIRQR</h2>
        <table border="1">
            <thead>
                <tr>
                    <th style="background-color: #4f46e5; color: #ffffff; font-weight: bold; padding: 5px;">Nama Siswa</th>
                    <th style="background-color: #4f46e5; color: #ffffff; font-weight: bold; padding: 5px;">NIS</th>
                    <th style="background-color: #4f46e5; color: #ffffff; font-weight: bold; padding: 5px;">Kelas</th>
                    <th style="background-color: #4f46e5; color: #ffffff; font-weight: bold; padding: 5px;">Tanggal</th>
                    <th style="background-color: #4f46e5; color: #ffffff; font-weight: bold; padding: 5px;">Jam Scan</th>
                    <th style="background-color: #4f46e5; color: #ffffff; font-weight: bold; padding: 5px;">Status</th>
                </tr>
            </thead>
            <tbody>';

    $where_siswa = "";
    if ($kelas_export !== 'Semua') {
        $where_siswa = "WHERE s.kelas = '$kelas_export'";
    }

    $sql = "SELECT s.nama, s.nis, s.kelas, a.jam, a.status 
            FROM siswa s 
            LEFT JOIN absensi a ON s.id = a.siswa_id AND a.tanggal = '$tgl_export'
            $where_siswa 
            ORDER BY s.nama ASC";
    
    $result = $koneksi->query($sql);
    while ($row = $result->fetch_assoc()) {
        $jam = $row['jam'] ?? '-';
        $status = $row['status'] ?? 'Alpa';
        
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['nama']) . '</td>';
        echo '<td>' . htmlspecialchars($row['nis']) . '</td>';
        echo '<td>' . htmlspecialchars($row['kelas']) . '</td>';
        echo '<td>' . htmlspecialchars($tgl_export) . '</td>';
        echo '<td>' . htmlspecialchars($jam) . '</td>';
        echo '<td>' . htmlspecialchars($status) . '</td>';
        echo '</tr>';
    }
    
    echo '
            </tbody>
        </table>
    </body>
    </html>';
    exit;
}

// 4. GENERATE EXCEL (CSV) DIRECT DOWNLOAD
if (isset($_GET['export_csv'])) {
    $tgl_export = $koneksi->real_escape_string($_GET['tanggal']);
    $kelas_export = $koneksi->real_escape_string($_GET['kelas']);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Rekap_Absen_' . $tgl_export . '_Kelas_' . $kelas_export . '.csv');

    $output = fopen('php://output', 'w');
    // Header Kolom di Excel
    fputcsv($output, array('Nama Siswa', 'NIS', 'Kelas', 'Tanggal', 'Jam Scan', 'Status'));

    $where_siswa = "";
    if ($kelas_export !== 'Semua') {
        $where_siswa = "WHERE s.kelas = '$kelas_export'";
    }

    $sql = "SELECT s.nama, s.nis, s.kelas, a.jam, a.status 
            FROM siswa s 
            LEFT JOIN absensi a ON s.id = a.siswa_id AND a.tanggal = '$tgl_export'
            $where_siswa 
            ORDER BY s.nama ASC";
    
    $result = $koneksi->query($sql);
    while ($row = $result->fetch_assoc()) {
        $jam = $row['jam'] ?? '-';
        $status = $row['status'] ?? 'Alpa';
        fputcsv($output, array($row['nama'], $row['nis'], $row['kelas'], $tgl_export, $jam, $status));
    }
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Absensi - HadirQR</title>
    <link href="dist/output.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">

    <?php include 'sidebar.php'; ?>

    <!-- CONTENT -->
    <main class="flex-1 flex flex-col md:pl-64 min-h-screen">
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between no-print">
            <h2 class="text-xl font-bold text-slate-800">Laporan Kehadiran</h2>
            <a href="rekap_bulanan.php" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-xl flex items-center space-x-2 text-sm shadow transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2-2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                <span>Rekap Bulanan</span>
            </a>
        </header>

        <div class="p-6 space-y-6">
            <!-- Filter Form & Action Button -->
            <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">
                <form method="GET" action="rekap.php" class="flex flex-wrap items-center gap-3">
                    <!-- Input Tanggal -->
                    <input type="date" name="tanggal" value="<?= htmlspecialchars($filter_tanggal) ?>" class="border border-slate-200 bg-white px-3 py-2 rounded-xl text-sm font-medium text-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    
                    <!-- Pilihan Kelas -->
                    <select name="kelas" class="border border-slate-200 bg-white px-3 py-2 rounded-xl text-sm font-medium text-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="Semua" <?= $filter_kelas === 'Semua' ? 'selected' : '' ?>>Semua Kelas</option>
                        <option value="10-A" <?= $filter_kelas === '10-A' ? 'selected' : '' ?>>Kelas 10-A</option>
                        <option value="10-B" <?= $filter_kelas === '10-B' ? 'selected' : '' ?>>Kelas 10-B</option>
                        <option value="11-A" <?= $filter_kelas === '11-A' ? 'selected' : '' ?>>Kelas 11-A</option>
                        <option value="11-B" <?= $filter_kelas === '11-B' ? 'selected' : '' ?>>Kelas 11-B</option>
                        <option value="12-A" <?= $filter_kelas === '12-A' ? 'selected' : '' ?>>Kelas 12-A</option>
                        <option value="12-B" <?= $filter_kelas === '12-B' ? 'selected' : '' ?>>Kelas 12-B</option>
                    </select>

                    <button type="submit" class="bg-slate-800 text-white font-semibold py-2 px-4 rounded-xl text-sm hover:bg-slate-750 transition">Filter</button>
                </form>

                <!-- Tombol Ekspor Excel, CSV & Reset -->
                <div class="flex flex-wrap items-center gap-3">
                    <a href="rekap.php?tanggal=<?= $filter_tanggal ?>&kelas=<?= $filter_kelas ?>&export_excel=1" class="flex-1 lg:flex-initial bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-xl flex items-center justify-center space-x-2 text-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        <span>Cetak Excel (.xls)</span>
                    </a>
                    <a href="rekap.php?tanggal=<?= $filter_tanggal ?>&kelas=<?= $filter_kelas ?>&export_csv=1" class="flex-1 lg:flex-initial bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2 px-4 rounded-xl flex items-center justify-center space-x-2 text-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        <span>Ekspor CSV</span>
                    </a>
                    <a href="rekap.php?tanggal=<?= $filter_tanggal ?>&kelas=<?= $filter_kelas ?>&reset_absen=1" onclick="return confirm('Peringatan! Menghapus semua riwayat kehadiran di sistem secara permanen. Lanjutkan?')" class="bg-rose-50 text-rose-600 border border-rose-200 font-semibold py-2 px-4 rounded-xl text-sm transition">
                        <span>Reset Data</span>
                    </a>
                </div>
            </div>

            <!-- Tabel Rekap Absen -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Nama Siswa</th>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">NIS</th>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Kelas</th>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Jam Scan</th>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Status</th>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase text-right">Ubah Manual</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <?php
                            $where_siswa = "";
                            if ($filter_kelas !== 'Semua') {
                                $where_siswa = "WHERE s.kelas = '$filter_kelas'";
                            }

                            // Query gabungan untuk memuat semua siswa (agar ketahuan jika ada yang Alpa / tidak scan)
                            $query_rekap = "SELECT s.id as siswa_id, s.nama, s.nis, s.kelas, a.jam, a.status 
                                            FROM siswa s 
                                            LEFT JOIN absensi a ON s.id = a.siswa_id AND a.tanggal = '$filter_tanggal'
                                            $where_siswa 
                                            ORDER BY s.nama ASC";

                            $result_rekap = $koneksi->query($query_rekap);

                            if ($result_rekap && $result_rekap->num_rows > 0):
                                while ($row = $result_rekap->fetch_assoc()):
                                    $jam_scan = $row['jam'] ?? '-';
                                    $current_status = $row['status'] ?? 'Alpa';

                                    // Mengatur warna badge status
                                    if ($current_status === 'Hadir') {
                                        $badge = '<span class="px-2.5 py-1 text-xs font-semibold text-emerald-700 bg-emerald-50 rounded-full border border-emerald-100">Hadir</span>';
                                    } elseif ($current_status === 'Izin') {
                                        $badge = '<span class="px-2.5 py-1 text-xs font-semibold text-blue-700 bg-blue-50 rounded-full border border-blue-100">Izin</span>';
                                    } elseif ($current_status === 'Sakit') {
                                        $badge = '<span class="px-2.5 py-1 text-xs font-semibold text-amber-700 bg-amber-50 rounded-full border border-amber-100">Sakit</span>';
                                    } else {
                                        $badge = '<span class="px-2.5 py-1 text-xs font-semibold text-rose-700 bg-rose-50 rounded-full border border-rose-100">Alpa</span>';
                                    }
                            ?>
                                    <tr class="hover:bg-slate-50 transition">
                                        <td class="px-6 py-4 whitespace-nowrap font-semibold text-slate-800"><?= htmlspecialchars($row['nama']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-slate-500 font-mono text-sm"><?= htmlspecialchars($row['nis']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-slate-500 text-sm"><?= htmlspecialchars($row['kelas']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-slate-400 font-semibold font-mono text-sm"><?= $jam_scan ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?= $badge ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right">
                                            <!-- Select Dropdown untuk update status manual -->
                                            <select onchange="updateStatusManual(<?= $row['siswa_id'] ?>, '<?= $filter_tanggal ?>', this.value)" class="border border-slate-200 bg-white px-2.5 py-1.5 rounded-lg text-xs font-medium focus:ring-1 focus:ring-indigo-500">
                                                <option value="Alpa" <?= $current_status === 'Alpa' ? 'selected' : '' ?>>-- Alpa --</option>
                                                <option value="Hadir" <?= $current_status === 'Hadir' ? 'selected' : '' ?>>Hadir</option>
                                                <option value="Izin" <?= $current_status === 'Izin' ? 'selected' : '' ?>>Izin</option>
                                                <option value="Sakit" <?= $current_status === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="py-16 text-center text-slate-400">Tidak ada data siswa yang cocok dengan filter.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Ajax update status manual dari Dropdown ke Database PHP
        function updateStatusManual(siswaId, tanggal, status) {
            const formData = new FormData();
            formData.append('action', 'update_manual');
            formData.append('siswa_id', siswaId);
            formData.append('tanggal', tanggal);
            formData.append('status', status);

            fetch('rekap.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.text())
            .then(data => {
                if(data === 'success') {
                    // Muat ulang halaman dengan parameter filter yang sama agar UI terupdate
                    window.location.reload();
                } else {
                    alert('Gagal memperbarui status!');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Terjadi kesalahan koneksi sistem!');
            });
        }
    </script>
</body>
</html>