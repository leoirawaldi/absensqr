<?php
require_once 'koneksi.php';
$result_siswa = $koneksi->query("SELECT * FROM siswa ORDER BY nama ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Semua Kartu Absensi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        @media print {
            @page {
                size: A4;
                margin: 10mm;
            }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; background: white; }
            .no-print { display: none; }
            
            /* Grid 2x2 untuk 4 kartu per halaman */
            #container-kartu {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                grid-template-rows: repeat(2, 1fr);
                gap: 10mm;
                height: 277mm; /* Tinggi efektif A4 dikurangi margin */
            }
            .card {
                page-break-inside: avoid;
                margin: 0 !important;
                width: 90mm; /* Lebar yang pas untuk 2 kolom */
                height: 125mm; /* Tinggi yang pas untuk 2 baris */
                border: 2px solid #334155;
            }
            /* Pindah halaman setiap 4 kartu */
            .card:nth-child(4n) {
                page-break-after: always;
            }
        }
        
        /* Tampilan Layar */
.card { 
    width: 320px; 
    height: 450px; 
    border: 2px solid #334155; 
    border-radius: 20px; 
    padding: 15px; 
    display: flex; 
    flex-direction: column; /* PENTING: Menyusun elemen secara vertikal */
    align-items: center;
    background: white; 
    margin: 10px;
    box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
    overflow: hidden; /* Mencegah konten keluar dari kotak */
}
    </style>
</head>
<body class="bg-slate-100 p-8">
    <div class="no-print mb-8 flex justify-between items-center max-w-5xl mx-auto">
        <h1 class="text-2xl font-bold text-slate-800 no-print">Cetak Kartu Siswa</h1>
        <button onclick="window.print()" class="no-print bg-indigo-600 text-white px-6 py-2 rounded-lg font-semibold hover:bg-indigo-700 shadow-lg">Print Kartu</button>
    </div>

    <div class="flex flex-wrap justify-center max-w-5xl mx-auto" id="container-kartu">
        <?php while ($row = $result_siswa->fetch_assoc()): ?>
            <div class="card" data-nis="<?= htmlspecialchars($row['nis']) ?>">
                <div class="w-full text-center border-b-2 border-slate-200 pb-3 mb-4">
                    <h2 class="text-sm font-black text-slate-500 uppercase tracking-widest">Kartu Identitas Siswa</h2>
                </div>
                
                <div class="qr-code-target p-2 bg-white border-2 border-slate-300 rounded-xl mb-6 shadow-inner"></div>
                
                <div class="text-center w-full mt-auto">
                    <p class="text-2xl font-black text-slate-900 leading-tight mb-1"><?= htmlspecialchars($row['nama']) ?></p>
                    <p class="text-md text-slate-600 font-mono">NIS: <?= htmlspecialchars($row['nis']) ?></p>
                    <div class="mt-3">
                        <span class="inline-block bg-indigo-600 text-white text-md font-bold px-6 py-1.5 rounded-lg">
                            Kelas: <?= htmlspecialchars($row['kelas']) ?>
                        </span>
                    </div>
                </div>
                
                <div class="mt-6 pt-3 border-t border-slate-200 text-[10px] text-slate-400 text-center w-full uppercase font-bold">
                    HadirQR - Sistem Absensi Berbasis QR Code
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <script>
        document.querySelectorAll('.card').forEach(card => {
            new QRCode(card.querySelector('.qr-code-target'), {
                text: card.getAttribute('data-nis'),
                width: 170,
                height: 170,
                correctLevel : QRCode.CorrectLevel.H
            });
        });
    </script>
</body>
</html>