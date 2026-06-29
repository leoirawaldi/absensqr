<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['level'] !== 'admin') {
    header("Location: login.php");
    exit;
}
require_once 'koneksi.php';

$notifikasi = "";
$tipe_notif = "";

// 1. TAMBAH SISWA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_siswa'])) {
    $nama = $koneksi->real_escape_string(trim($_POST['nama']));
    $nis = $koneksi->real_escape_string(trim($_POST['nis']));
    $kelas = $koneksi->real_escape_string($_POST['kelas']);

    // Cek duplikasi NIS
    $cek_nis = $koneksi->query("SELECT id FROM siswa WHERE nis = '$nis'");
    if ($cek_nis->num_rows > 0) {
        $notifikasi = "Gagal! Nomor Induk Siswa (NIS) sudah terdaftar.";
        $tipe_notif = "error";
    } else {
        $insert = "INSERT INTO siswa (nama, nis, kelas) VALUES ('$nama', '$nis', '$kelas')";
        if ($koneksi->query($insert)) {
            $notifikasi = "Siswa baru bernama $nama berhasil didaftarkan!";
            $tipe_notif = "success";
        } else {
            $notifikasi = "Gagal menambahkan data ke database.";
            $tipe_notif = "error";
        }
    }
}

// 2. EDIT SISWA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_siswa'])) {
    $id = (int)$_POST['id_siswa'];
    $nama = $koneksi->real_escape_string(trim($_POST['nama']));
    $nis = $koneksi->real_escape_string(trim($_POST['nis']));
    $kelas = $koneksi->real_escape_string($_POST['kelas']);

    // Cek duplikasi NIS untuk siswa lain
    $cek_nis = $koneksi->query("SELECT id FROM siswa WHERE nis = '$nis' AND id != $id");
    if ($cek_nis->num_rows > 0) {
        $notifikasi = "Gagal! NIS sudah digunakan siswa lain.";
        $tipe_notif = "error";
    } else {
        $update = "UPDATE siswa SET nama = '$nama', nis = '$nis', kelas = '$kelas' WHERE id = $id";
        if ($koneksi->query($update)) {
            $notifikasi = "Data siswa $nama berhasil diperbarui.";
            $tipe_notif = "success";
        } else {
            $notifikasi = "Gagal memperbarui data siswa.";
            $tipe_notif = "error";
        }
    }
}

// 3. HAPUS SISWA
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    // Ambil nama siswa sebelum dihapus untuk ditaruh di notifikasi
    $res_nama = $koneksi->query("SELECT nama FROM siswa WHERE id = $id_hapus");
    if ($res_nama->num_rows > 0) {
        $nama_siswa = $res_nama->fetch_assoc()['nama'];
        $koneksi->query("DELETE FROM siswa WHERE id = $id_hapus");
        $notifikasi = "Siswa bernama $nama_siswa telah dihapus dari sistem.";
        $tipe_notif = "success";
    }
}

// Default query memuat list siswa
$search = "";
$where_clause = "";
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $koneksi->real_escape_string($_GET['search']);
    $where_clause = "WHERE nama LIKE '%$search%' OR nis LIKE '%$search%'";
}

$query_siswa = "SELECT * FROM siswa $where_clause ORDER BY nama ASC";
$result_siswa = $koneksi->query($query_siswa);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Siswa - HadirQR</title>
    <link href="dist/output.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- QR Code Generator -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">

    <?php include 'sidebar.php'; ?>

    <!-- CONTENT -->
    <main class="flex-1 flex flex-col md:pl-64 min-h-screen">
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between rounded-t-2xl">
            <h2 class="text-xl font-bold text-slate-800">Manajemen Data Siswa</h2>
            
            <!-- Tombol dikelompokkan dengan flex gap-3 agar rapat -->
            <div class="flex items-center gap-3">
                <button onclick="bukaModalTambah()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-xl flex items-center text-sm shadow transition">
                    Tambah Siswa
                </button>
                <a href="cetak_semua.php" target="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2 px-4 rounded-xl flex items-center text-sm shadow transition">
                    Cetak Semua Kartu
                </a>
            </div>
        </header>

        <div class="p-6 space-y-6">

            <!-- Notifikasi Dinamis PHP -->
            <?php if (!empty($notifikasi)): ?>
                <div class="p-4 rounded-xl border <?= $tipe_notif === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?> flex items-center justify-between">
                    <span class="text-sm font-semibold"><?= htmlspecialchars($notifikasi) ?></span>
                    <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Toolbar Pencarian -->
            <form method="GET" action="siswa.php" class="relative max-w-md">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari berdasarkan nama atau NIS..." class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white text-sm">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </span>
            </form>

            <!-- Tabel Siswa -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Nama Siswa</th>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">NIS</th>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Kelas</th>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase text-center">QR Code</th>
                                <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <?php if ($result_siswa && $result_siswa->num_rows > 0): ?>
                                <?php while ($siswa = $result_siswa->fetch_assoc()): ?>
                                    <tr class="hover:bg-slate-50 transition">
                                        <td class="px-6 py-4 whitespace-nowrap font-semibold text-slate-800"><?= htmlspecialchars($siswa['nama']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-slate-600 font-mono text-sm"><?= htmlspecialchars($siswa['nis']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2.5 py-1 text-xs font-semibold text-slate-700 bg-slate-100 rounded-full border border-slate-200">
                                                Kelas <?= htmlspecialchars($siswa['kelas']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <button onclick="bukaModalQR('<?= $siswa['nama'] ?>', '<?= $siswa['nis'] ?>', '<?= $siswa['kelas'] ?>')" class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center justify-center space-x-1 mx-auto">
                                                <span>Lihat QR</span>
                                            </button>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right space-x-2">
                                            <button onclick="bukaModalEdit(<?= $siswa['id'] ?>, '<?= addslashes($siswa['nama']) ?>', '<?= $siswa['nis'] ?>', '<?= $siswa['kelas'] ?>')" 
                                                    class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                                Edit
                                            </button>
                                            
                                            <a href="siswa.php?hapus=<?= $siswa['id'] ?>" 
                                            onclick="return confirm('Apakah Anda yakin ingin menghapus data siswa ini?')" 
                                            class="bg-rose-50 hover:bg-rose-100 text-rose-600 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                                Hapus
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="py-16 text-center text-slate-400">Belum ada data siswa. Silakan klik tambah siswa baru.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- MODAL POPUP FORM TAMBAH / EDIT SISWA -->
    <div id="modal-form" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md transform transition-all flex flex-col overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <h3 id="modal-title" class="font-bold text-lg text-slate-900">Form Siswa</h3>
                <button onclick="tutupModalForm()" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            
            <form method="POST" action="siswa.php">
                <input type="hidden" id="id-siswa" name="id_siswa">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-1.5">Nama Lengkap Siswa</label>
                        <input type="text" id="siswa-nama" name="nama" required class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-1.5">Nomor Induk Siswa (NIS)</label>
                        <input type="text" id="siswa-nis" name="nis" required class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-1.5">Kelas</label>
                        <select id="siswa-kelas" name="kelas" required class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                            <option value="10-A">Kelas 10-A</option>
                            <option value="10-B">Kelas 10-B</option>
                            <option value="11-A">Kelas 11-A</option>
                            <option value="11-B">Kelas 11-B</option>
                            <option value="12-A">Kelas 12-A</option>
                            <option value="12-B">Kelas 12-B</option>
                        </select>
                    </div>
                </div>
                <div class="bg-slate-50 p-6 border-t border-slate-100 flex items-center justify-end space-x-3">
                    <button type="button" onclick="tutupModalForm()" class="px-4 py-2 text-sm font-semibold text-slate-600">Batal</button>
                    <button type="submit" id="btn-submit" name="tambah_siswa" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL POPUP QR CODE -->
    <div id="modal-qr" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm flex flex-col overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-900">QR Code Siswa</h3>
                <button onclick="tutupModalQR()" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <div class="p-6 flex flex-col items-center">
                <div id="print-area" class="bg-gradient-to-br from-indigo-50 to-slate-50 border border-indigo-100 p-6 rounded-2xl flex flex-col items-center text-center w-full shadow-inner">
                    <h4 class="font-extrabold text-sm text-indigo-900 tracking-wider mb-4">KARTU ABSENSI</h4>
                    <div id="canvas-qr" class="p-4 bg-white rounded-2xl shadow-md inline-block mb-4"></div>
                    <h3 id="qr-nama" class="font-bold text-lg text-slate-800 leading-tight">-- NAMA --</h3>
                    <p id="qr-nis" class="text-xs text-slate-500 font-semibold mt-1">NIS: --</p>
                    <span id="qr-kelas" class="mt-2 inline-block text-xs font-semibold bg-indigo-100 text-indigo-800 px-3 py-1 rounded-full">Kelas --</span>
                </div>
            </div>
            <div class="bg-slate-50 p-6 border-t border-slate-100 grid grid-cols-2 gap-3">
                <button onclick="downloadQR()" class="bg-slate-900 text-white py-2.5 rounded-xl text-sm font-semibold">Download</button>
                <button onclick="printCard()" class="bg-indigo-600 text-white py-2.5 rounded-xl text-sm font-semibold">Cetak</button>
            </div>
        </div>
    </div>

    <script>
        // FORM MODAL CONTROLLER
        function bukaModalTambah() {
            document.getElementById('id-siswa').value = '';
            document.getElementById('siswa-nama').value = '';
            document.getElementById('siswa-nis').value = '';
            document.getElementById('siswa-kelas').value = '10-A';
            document.getElementById('modal-title').textContent = "Tambah Siswa Baru";
            document.getElementById('btn-submit').name = "tambah_siswa";
            document.getElementById('modal-form').classList.remove('hidden');
        }

        function bukaModalEdit(id, nama, nis, kelas) {
            document.getElementById('id-siswa').value = id;
            document.getElementById('siswa-nama').value = nama;
            document.getElementById('siswa-nis').value = nis;
            document.getElementById('siswa-kelas').value = kelas;
            document.getElementById('modal-title').textContent = "Edit Data Siswa";
            document.getElementById('btn-submit').name = "edit_siswa";
            document.getElementById('modal-form').classList.remove('hidden');
        }

        function tutupModalForm() {
            document.getElementById('modal-form').classList.add('hidden');
        }

        // QR CODE MODAL CONTROLLER
        let qrSiswaNis = '';
        let qrSiswaNama = '';

        function bukaModalQR(nama, nis, kelas) {
            qrSiswaNis = nis;
            qrSiswaNama = nama;
            document.getElementById('qr-nama').textContent = nama;
            document.getElementById('qr-nis').textContent = `NIS: ${nis}`;
            document.getElementById('qr-kelas').textContent = `Kelas ${kelas}`;

            const canvas = document.getElementById('canvas-qr');
            canvas.innerHTML = '';

            new QRCode(canvas, {
                text: nis,
                width: 200,
                height: 200,
                colorDark : "#0f172a",
                colorLight : "#ffffff",
                correctLevel : QRCode.CorrectLevel.H
            });

            document.getElementById('modal-qr').classList.remove('hidden');
        }

        function tutupModalQR() {
            document.getElementById('modal-qr').classList.add('hidden');
        }

        function downloadQR() {
            const canvasElement = document.getElementById('canvas-qr').querySelector('canvas');
            if (!canvasElement) return;

            const imageURL = canvasElement.toDataURL("image/png");
            const link = document.createElement('a');
            link.href = imageURL;
            link.download = `QR_${qrSiswaNis}_${qrSiswaNama.replace(/\s+/g, '_')}.png`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

// Ganti fungsi printCard Anda dengan yang ini
function printCard() {
    // Ambil elemen QR
    const canvasElement = document.getElementById('canvas-qr').querySelector('canvas');
    if (!canvasElement) return;

    const qrDataUrl = canvasElement.toDataURL("image/png");
    const nama = document.getElementById('qr-nama').textContent;
    const nis = document.getElementById('qr-nis').textContent.replace('NIS: ', '');
    const kelas = document.getElementById('qr-kelas').textContent.replace('Kelas ', '');

    const printWindow = window.open('', '_blank', 'width=600,height=800');
    printWindow.document.write(`
        <html>
        <head>
            <title>Cetak Kartu - ${nama}</title>
            <script src="https://cdn.tailwindcss.com"><\/script>
            <style>
                @media print { 
                    @page { size: A4; margin: 0; }
                    body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                }
                .card { 
                    width: 350px; 
                    height: 480px; 
                    border: 2px solid #334155; 
                    border-radius: 20px; 
                    padding: 30px; 
                    display: flex; 
                    flex-direction: column; 
                    align-items: center;
                    background: white;
                    margin: 20px;
                }
            </style>
        </head>
        <body class="flex justify-center items-center h-screen bg-slate-100">
            <div class="card">
                <div class="w-full text-center border-b-2 border-slate-200 pb-3 mb-4">
                    <h2 class="text-sm font-black text-slate-500 uppercase tracking-widest">Kartu Identitas Siswa</h2>
                </div>
                
                <img src="${qrDataUrl}" class="p-2 bg-white border-2 border-slate-300 rounded-xl mb-6 shadow-inner" style="width: 180px; height: 180px;" />
                
                <div class="text-center w-full mt-auto">
                    <p class="text-2xl font-black text-slate-900 leading-tight mb-1">${nama}</p>
                    <p class="text-md text-slate-600 font-mono">NIS: ${nis}</p>
                    <div class="mt-3">
                        <span class="inline-block bg-indigo-600 text-white text-md font-bold px-6 py-1.5 rounded-lg">
                            Kelas: ${kelas}
                        </span>
                    </div>
                </div>

            </div>
            <script>
                window.onload = function() {
                    window.print();
                    setTimeout(() => window.close(), 500);
                }
            <\/script>
        </body>
        </html>
    `);
    printWindow.document.close();
}

    </script>
</body>
</html>