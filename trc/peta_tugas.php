<?php
require_once '../config/database.php';
require_once '../config/auth.php';
cekLogin('trc');

$stmt = $pdo->query("SELECT w.*, d.nama_desa, k.nama_kecamatan, jb.nama_bencana, u.nama_lengkap AS petugas
                     FROM wilayah_rawan w
                     JOIN desa d ON w.id_desa = d.id_desa
                     JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
                     JOIN jenis_bencana jb ON w.id_bencana = jb.id_bencana
                     JOIN users u ON w.id_petugas = u.id_user
                     ORDER BY w.tgl_survei DESC");
$titikList = $stmt->fetchAll();

$totalTitik   = count($titikList);
$totalPending = count(array_filter($titikList, fn($x) => $x['status_verifikasi'] === 'Pending'));
$totalSetuju  = count(array_filter($titikList, fn($x) => $x['status_verifikasi'] === 'Disetujui'));
$totalTinggi  = count(array_filter($titikList, fn($x) => $x['tingkat_kerawanan'] === 'Tinggi'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Sebaran Tugas TRC - BPBD Karawang</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body class="bg-slate-100 text-slate-800">
    <div class="min-h-screen flex flex-col md:flex-row">
        <?php include '../includes/sidebar_trc.php'; ?>

        <main class="flex-1 p-4 md:p-6 space-y-6">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Peta Sebaran &amp; Monitoring Survei Lapangan</h1>
                <p class="text-xs text-slate-500">Pantau seluruh titik laporan TRC beserta status verifikasi Pusdalops.</p>
            </div>

            <!-- Kartu Statistik -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs text-slate-500 font-semibold">Total Titik Survei</div>
                    <div class="text-2xl font-extrabold text-blue-900 mt-1"><?= $totalTitik ?></div>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs text-slate-500 font-semibold">Kerawanan Tinggi</div>
                    <div class="text-2xl font-extrabold text-red-600 mt-1"><?= $totalTinggi ?></div>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs text-slate-500 font-semibold">Menunggu Verifikasi</div>
                    <div class="text-2xl font-extrabold text-amber-500 mt-1"><?= $totalPending ?></div>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs text-slate-500 font-semibold">Sudah Dipublikasi</div>
                    <div class="text-2xl font-extrabold text-emerald-600 mt-1"><?= $totalSetuju ?></div>
                </div>
            </div>

            <!-- Peta Interaktif Multi-Layer -->
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-3">
                <div class="flex flex-wrap justify-between items-center gap-2">
                    <div class="flex gap-3 text-xs font-semibold">
                        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-red-600 inline-block"></span> Tinggi</span>
                        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span> Sedang</span>
                        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-600 inline-block"></span> Rendah</span>
                    </div>
                    <span class="text-xs text-slate-400">Gunakan kontrol lapisan di pojok kanan atas peta untuk mode Satelit</span>
                </div>
                <div id="petaTugas" class="w-full h-[500px] rounded-xl border border-slate-300 z-10"></div>
            </div>
        </main>
    </div>

    <script>
        const jalan = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: 'OSM' });
        const satelit = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: 'Esri Satelit' });

        const map = L.map('petaTugas', { center: [-6.3227, 107.3376], zoom: 11, layers: [jalan] });
        L.control.layers({ "Peta Jalan": jalan, "Citra Satelit": satelit }).addTo(map);

        const dataTitik = <?= json_encode($titikList) ?>;

        dataTitik.forEach(item => {
            const warna = item.tingkat_kerawanan === 'Tinggi' ? '#dc2626' : (item.tingkat_kerawanan === 'Sedang' ? '#f59e0b' : '#16a34a');
            const marker = L.circleMarker([parseFloat(item.latitude), parseFloat(item.longitude)], {
                radius: 9, fillColor: warna, color: '#ffffff', weight: 2, opacity: 1, fillOpacity: 0.9
            }).addTo(map);

            marker.bindPopup(`
                <div class="text-xs space-y-1 min-w-[200px]">
                    <div class="font-bold text-sm text-slate-800">${item.nama_lokasi}</div>
                    <div class="text-slate-500">Desa ${item.nama_desa}, Kec. ${item.nama_kecamatan}</div>
                    <div><b>Bencana:</b> ${item.nama_bencana} (${item.tingkat_kerawanan})</div>
                    <div><b>Status:</b> <span class="font-bold">${item.status_verifikasi}</span></div>
                    <div><b>Petugas:</b> ${item.petugas}</div>
                </div>
            `);
        });
    </script>
</body>
</html>