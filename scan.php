<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['level'] !== 'admin') {
    header("Location: login.php");
    exit;
}
require_once 'koneksi.php';

// Menangani permintaan POST Ajax untuk pencatatan absensi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nis'])) {
    header('Content-Type: application/json');
    $nis = $koneksi->real_escape_string(trim($_POST['nis']));
    $hari_ini = date('Y-m-d');
    $jam_sekarang = date('H:i:s');

    // 1. Cari siswa berdasarkan NIS
    $query_siswa = "SELECT * FROM siswa WHERE nis = '$nis'";
    $res_siswa = $koneksi->query($query_siswa);

    if ($res_siswa->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'NIS tidak terdaftar di sistem!']);
        exit;
    }

    $siswa = $res_siswa->fetch_assoc();
    $siswa_id = $siswa['id'];

    // 2. Cek apakah sudah melakukan absensi hari ini
    $query_cek = "SELECT * FROM absensi WHERE siswa_id = $siswa_id AND tanggal = '$hari_ini'";
    $res_cek = $koneksi->query($query_cek);

    if ($res_cek->num_rows > 0) {
        $absen = $res_cek->fetch_assoc();
        echo json_encode([
            'status' => 'already',
            'message' => 'Siswa sudah melakukan absensi hari ini!',
            'nama' => $siswa['nama'],
            'kelas' => $siswa['kelas'],
            'nis' => $siswa['nis'],
            'jam' => $absen['jam']
        ]);
        exit;
    }

    // 3. Simpan absensi baru ke database
    $query_insert = "INSERT INTO absensi (siswa_id, tanggal, jam, status) VALUES ($siswa_id, '$hari_ini', '$jam_sekarang', 'Hadir')";
    if ($koneksi->query($query_insert)) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Absensi berhasil dicatat!',
            'nama' => $siswa['nama'],
            'kelas' => $siswa['kelas'],
            'nis' => $siswa['nis'],
            'jam' => $jam_sekarang
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan absensi ke database!']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR Code - HadirQR</title>
    <link href="dist/output.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- QR Code Scanner Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">

    <?php include 'sidebar.php'; ?>

    <!-- CONTENT -->
    <main class="flex-1 flex flex-col md:pl-64 min-h-screen">
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between">
            <h2 class="text-xl font-bold text-slate-800">Scanner Kehadiran Siswa</h2>
            <div id="camera-badge" class="bg-rose-50 border border-rose-200 text-rose-700 text-xs px-2.5 py-1 rounded-full font-medium flex items-center">
                <span id="camera-pulse" class="w-2 h-2 rounded-full bg-rose-500 mr-2"></span>
                <span id="camera-status">Kamera Mati</span>
            </div>
        </header>

        <div class="p-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Sisi Kiri: Scanner Kamera -->
            <div class="lg:col-span-7 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <h3 class="font-bold text-slate-800 text-lg mb-1">Arahkan QR Code Siswa</h3>
                    <p class="text-slate-400 text-xs mb-4">Posisikan QR Code di tengah kotak scanner.</p>
                </div>

                <!-- Box Kamera -->
                <div class="relative bg-slate-900 rounded-xl overflow-hidden aspect-video flex items-center justify-center border border-slate-800 shadow-inner">
                    <div id="qr-reader" class="w-full h-full max-w-lg"></div>
                    <div id="reader-placeholder" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 p-6 text-center space-y-3 z-10">
                        <div class="w-16 h-16 rounded-full bg-slate-800 flex items-center justify-center border border-slate-700">
                            <svg class="w-8 h-8 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                        </div>
                        <h4 class="font-bold text-slate-200">Kamera Belum Aktif</h4>
                        <p class="text-xs max-w-xs text-slate-500 leading-relaxed">Klik tombol di bawah ini untuk mengaktifkan pemindaian.</p>
                    </div>
                </div>

                <!-- Kontrol Kamera -->
                <div class="mt-4 flex flex-col sm:flex-row gap-3">
                    <button id="start-btn" onclick="startScanning()" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-4 rounded-xl flex items-center justify-center space-x-2 shadow transition">
                        <span>Aktifkan Kamera</span>
                    </button>
                    <button id="stop-btn" onclick="stopScanning()" disabled class="flex-1 bg-slate-200 text-slate-700 font-semibold py-3 px-4 rounded-xl flex items-center justify-center space-x-2 transition disabled:opacity-50">
                        <span>Matikan Kamera</span>
                    </button>
                </div>
            </div>

            <!-- Sisi Kanan: Panel Profil Siswa setelah Ter-scan -->
            <div class="lg:col-span-5 flex flex-col space-y-6">
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex-1 flex flex-col justify-between min-h-[350px]">
                    <div>
                        <h3 class="font-bold text-slate-800 mb-4">Hasil Scan Terbaru</h3>
                        
                        <!-- Box Profile Siswa (Ditampilkan dinamis melalui JS) -->
                        <div id="profile-box" class="hidden flex flex-col items-center py-6 text-center">
                            <div class="w-24 h-24 rounded-full bg-indigo-50 flex items-center justify-center border-4 border-emerald-100 shadow-sm">
                                <span id="p-initials" class="text-3xl font-bold text-indigo-600">AB</span>
                            </div>
                            <h4 id="p-nama" class="font-bold text-xl text-slate-800 mt-4">Nama Siswa</h4>
                            <p id="p-nis" class="text-sm font-medium text-slate-500 mt-1">NIS: ---------</p>
                            <p id="p-kelas" class="text-sm font-semibold text-indigo-600 bg-indigo-50 px-3 py-1 rounded-full border border-indigo-100 mt-2">Kelas --</p>
                            
                            <div id="status-alert" class="mt-6 w-full p-3 rounded-xl flex items-center justify-center space-x-2 border">
                                <span id="status-alert-text" class="font-bold text-sm">-- STATUS --</span>
                            </div>
                            <p id="p-waktu" class="text-xs text-slate-400 mt-2">Terdaftar jam: --:--</p>
                        </div>

                        <!-- Placeholder jika belum ada scan -->
                        <div id="scan-placeholder" class="flex flex-col items-center justify-center py-12 text-center text-slate-400">
                            <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center text-slate-300 mb-4">
                                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                            </div>
                            <h4 class="font-semibold text-slate-700">Menunggu Scan</h4>
                            <p class="text-xs max-w-xs mt-1">Harap aktifkan kamera dan tempatkan QR Code siswa di depannya.</p>
                        </div>
                    </div>

                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wide">Petunjuk Keamanan</h4>
                        <p class="text-xs text-slate-400 mt-1 leading-relaxed">Gunakan browser dengan fitur HTTPS atau localhost agar izin akses kamera disetujui secara aman oleh sistem keamanan web.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- AUDIO NOTIFIKASI -->
    <audio id="success-sound" src="https://assets.mixkit.co/active_storage/sfx/2568/2568-84.wav" preload="auto"></audio>
    <audio id="error-sound" src="https://assets.mixkit.co/active_storage/sfx/2869/2869-84.wav" preload="auto"></audio>

    <script>
        let html5QrScanner = null;
        let isCooldown = false;
        let lastNisScanned = "";

        function startScanning() {
            document.getElementById('reader-placeholder').classList.add('hidden');
            
            // Perbarui UI status
            document.getElementById('camera-badge').className = "bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs px-2.5 py-1 rounded-full font-medium flex items-center";
            document.getElementById('camera-pulse').className = "w-2 h-2 rounded-full bg-emerald-500 mr-2 animate-pulse";
            document.getElementById('camera-status').textContent = "Scanning Aktif";
            
            document.getElementById('start-btn').disabled = true;
            document.getElementById('start-btn').classList.add('opacity-50');
            document.getElementById('stop-btn').disabled = false;

            if (!html5QrScanner) {
                html5QrScanner = new Html5Qrcode("qr-reader");
            }

            const config = { fps: 15, qrbox: { width: 250, height: 250 } };

            html5QrScanner.start(
                { facingMode: "environment" }, 
                config,
                (decodedText) => {
                    prosesAbsensi(decodedText.trim());
                }
            ).catch(err => {
                console.error("Gagal menyalakan kamera: ", err);
                alert("Gagal mengakses kamera. Mohon berikan akses izin kamera.");
                stopScanning();
            });
        }

        function stopScanning() {
            if (html5QrScanner && html5QrScanner.isScanning) {
                html5QrScanner.stop().then(() => {
                    resetCameraUI();
                }).catch(err => {
                    console.error("Error mematikan kamera: ", err);
                });
            } else {
                resetCameraUI();
            }
        }

        function resetCameraUI() {
            document.getElementById('reader-placeholder').classList.remove('hidden');
            
            document.getElementById('camera-badge').className = "bg-rose-50 border border-rose-200 text-rose-700 text-xs px-2.5 py-1 rounded-full font-medium flex items-center";
            document.getElementById('camera-pulse').className = "w-2 h-2 rounded-full bg-rose-500 mr-2";
            document.getElementById('camera-status').textContent = "Kamera Mati";

            document.getElementById('start-btn').disabled = false;
            document.getElementById('start-btn').classList.remove('opacity-50');
            document.getElementById('stop-btn').disabled = true;
        }

        function prosesAbsensi(nis) {
            // Beri perlindungan cooldown agar scan tidak terbaca berulang kali
            if (isCooldown && lastNisScanned === nis) {
                return;
            }

            isCooldown = true;
            lastNisScanned = nis;
            
            setTimeout(() => {
                isCooldown = false;
            }, 3000); // 3 detik jeda scan untuk siswa yang sama

            // Kirim data ke database dengan PHP Ajax Post
            const formData = new FormData();
            formData.append('nis', nis);

            fetch('scan.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('scan-placeholder').classList.add('hidden');
                const profileBox = document.getElementById('profile-box');
                profileBox.classList.remove('hidden');

                // Set data profil
                document.getElementById('p-nama').textContent = data.nama || 'Tidak Dikenal';
                document.getElementById('p-nis').textContent = `NIS: ${data.nis || nis}`;
                document.getElementById('p-kelas').textContent = data.kelas ? `Kelas ${data.kelas}` : '--';
                document.getElementById('p-waktu').textContent = data.jam ? `Jam Catat: ${data.jam} WIB` : '';

                // Ambil inisial nama
                if (data.nama) {
                    const initials = data.nama.split(" ").map(n => n[0]).slice(0, 2).join("").toUpperCase();
                    document.getElementById('p-initials').textContent = initials;
                } else {
                    document.getElementById('p-initials').textContent = '??';
                }

                // Desain alert status sesuai respon backend
                const alertBox = document.getElementById('status-alert');
                const alertText = document.getElementById('status-alert-text');

                if (data.status === 'success') {
                    document.getElementById('success-sound').play().catch(()=>{});
                    alertBox.className = "mt-6 w-full p-3 rounded-xl flex items-center justify-center space-x-2 border bg-emerald-50 border-emerald-200 text-emerald-800";
                    alertText.textContent = "ABSENSI BERHASIL DICATAT";
                } else if (data.status === 'already') {
                    document.getElementById('error-sound').play().catch(()=>{});
                    alertBox.className = "mt-6 w-full p-3 rounded-xl flex items-center justify-center space-x-2 border bg-amber-50 border-amber-200 text-amber-800";
                    alertText.textContent = "SUDAH ABSEN HARI INI";
                } else {
                    document.getElementById('error-sound').play().catch(()=>{});
                    alertBox.className = "mt-6 w-full p-3 rounded-xl flex items-center justify-center space-x-2 border bg-rose-50 border-rose-200 text-rose-800";
                    alertText.textContent = data.message || "GAGAL";
                }
            })
            .catch(error => {
                console.error('Error saat mengirim request absensi:', error);
                document.getElementById('error-sound').play().catch(()=>{});
            });
        }
    </script>
</body>
</html>