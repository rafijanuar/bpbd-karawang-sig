<?php
require_once '../config/database.php';
require_once '../config/auth.php';
cekLogin('admin');

$pesan = $_SESSION['flash_admin'] ?? '';
unset($_SESSION['flash_admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $id_rawan = (int) $_POST['id_rawan'];
    $id_admin = $_SESSION['user_id'];

    if ($_POST['aksi'] === 'setujui') {
        $stmt = $pdo->prepare("UPDATE wilayah_rawan SET status_verifikasi = 'Disetujui', id_verifikator = ?, catatan_revisi = NULL WHERE id_rawan = ?");
        $stmt->execute([$id_admin, $id_rawan]);
        $_SESSION['flash_admin'] = "Laporan berhasil DISETUJUI dan otomatis dipublikasikan ke Portal Peta Publik.";
    } elseif ($_POST['aksi'] === 'revisi') {
        $catatan = trim($_POST['catatan_revisi']);
        $stmt = $pdo->prepare("UPDATE wilayah_rawan SET status_verifikasi = 'Revisi', id_verifikator = ?, catatan_revisi = ? WHERE id_rawan = ?");
        $stmt->execute([$id_admin, $catatan, $id_rawan]);
        $_SESSION['flash_admin'] = "Laporan dikembalikan dengan status REVISI kepada petugas TRC.";
    } elseif ($_POST['aksi'] === 'hapus') {
        $stmtCek = $pdo->prepare("SELECT foto_lokasi FROM wilayah_rawan WHERE id_rawan = ?");
        $stmtCek->execute([$id_rawan]);
        $foto = $stmtCek->fetchColumn();
        $uploadDir = __DIR__ . '/../public/uploads/';
        if ($foto && $foto !== 'default_bencana.jpg' && file_exists($uploadDir . $foto)) {
            unlink($uploadDir . $foto);
        }
        $stmtDel = $pdo->prepare("DELETE FROM wilayah_rawan WHERE id_rawan = ?");
        $stmtDel->execute([$id_rawan]);
        $_SESSION['flash_admin'] = "Data laporan survei telah dihapus permanen.";
    }

    header("Location: dashboard.php?sukses=1");
    exit;
}

$dataSurvei = $pdo->query("SELECT w.*, d.nama_desa, k.nama_kecamatan, jb.nama_bencana, 
                                  u.nama_lengkap AS nama_petugas,
                                  v.nama_lengkap AS nama_verifikator
                           FROM wilayah_rawan w
                           JOIN desa d ON w.id_desa = d.id_desa
                           JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
                           JOIN jenis_bencana jb ON w.id_bencana = jb.id_bencana
                           JOIN users u ON w.id_petugas = u.id_user
                           LEFT JOIN users v ON w.id_verifikator = v.id_user
                           ORDER BY FIELD(w.status_verifikasi, 'Pending', 'Revisi', 'Disetujui'), w.tgl_survei DESC")->fetchAll();

// Hitung Ringkasan KPI
$totalLaporan = count($dataSurvei);
$totalPending = count(array_filter($dataSurvei, fn($r) => $r['status_verifikasi'] === 'Pending'));
$totalTinggi  = count(array_filter($dataSurvei, fn($r) => $r['tingkat_kerawanan'] === 'Tinggi'));
$totalSedang  = count(array_filter($dataSurvei, fn($r) => $r['tingkat_kerawanan'] === 'Sedang'));
$totalRendah  = count(array_filter($dataSurvei, fn($r) => $r['tingkat_kerawanan'] === 'Rendah'));
$totalKK      = array_sum(array_column($dataSurvei, 'estimasi_kk_terdampak'));

// Statistik per Jenis Bencana untuk Chart.js
$statBencana = $pdo->query("SELECT jb.nama_bencana, COUNT(w.id_rawan) AS jumlah
                            FROM jenis_bencana jb
                            LEFT JOIN wilayah_rawan w ON jb.id_bencana = w.id_bencana
                            GROUP BY jb.id_bencana")->fetchAll();
$labelBencana  = array_column($statBencana, 'nama_bencana');
$jumlahBencana = array_map('intval', array_column($statBencana, 'jumlah'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Command Center Pusdalops - BPBD Karawang</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            [data-aos] { opacity: 1 !important; transform: none !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800">
    <div class="min-h-screen flex flex-col md:flex-row">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="flex-1 p-4 md:p-7 space-y-6 overflow-x-hidden">
            <!-- Header Kop Resmi saat Cetak -->
            <div class="hidden print:block border-b-4 border-double border-slate-900 pb-4 mb-6 text-center">
                <div class="text-sm font-bold uppercase">Pemerintah Kabupaten Karawang</div>
                <div class="text-xl font-black uppercase">Badan Penanggulangan Bencana Daerah (BPBD)</div>
                <div class="text-xs text-slate-600">Laporan Rekapitulasi Data Wilayah Rawan Bencana Kabupaten Karawang</div>
            </div>

            <!-- Topbar Command Center -->
            <div data-aos="fade-down" class="bg-white rounded-2xl border border-slate-200 px-6 py-4 shadow-sm flex flex-wrap justify-between items-center gap-4 no-print">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-md bg-blue-950 text-white text-[10px] font-bold uppercase tracking-wider">Command Center</span>
                        <span class="text-xs text-slate-400">BPBD Kabupaten Karawang</span>
                    </div>
                    <h1 class="text-xl md:text-2xl font-extrabold text-slate-900 mt-1">Pusat Pengendalian Operasi &amp; Validasi Data</h1>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right hidden sm:block">
                        <div id="jamServer" class="text-sm font-extrabold text-blue-950">--:--:-- WIB</div>
                        <div class="text-[11px] text-slate-500"><?= date('d F Y') ?></div>
                    </div>
                    <button type="button" onclick="window.print()"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow flex items-center gap-2 transition">
                        <span>&#128424;</span> Cetak Laporan
                    </button>
                </div>
            </div>

            <?php if ($pesan): ?>
                <div data-aos="fade-in" class="bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900 px-4 py-3.5 rounded-xl text-sm font-semibold shadow-sm flex justify-between items-center no-print">
                    <span>&#9989; <?= e($pesan) ?></span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 font-bold text-lg">&times;</button>
                </div>
            <?php endif; ?>

            <!-- 4 Kartu KPI Eksekutif dengan Rolling Numbers -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div data-aos="fade-up" data-aos-delay="0" class="bg-gradient-to-br from-blue-950 to-blue-900 text-white p-5 rounded-2xl shadow-md relative overflow-hidden">
                    <div class="text-xs uppercase tracking-wider text-blue-200 font-semibold">Total Titik Survei</div>
                    <div class="text-3xl font-black mt-1 tabular-nums rolling-number" data-target="<?= (int)$totalLaporan ?>">0</div>
                    <div class="text-[11px] text-blue-200 mt-2">Wilayah terdata di Karawang</div>
                    <div class="absolute right-4 bottom-3 text-4xl opacity-15">&#128205;</div>
                </div>

                <div data-aos="fade-up" data-aos-delay="100" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="text-xs uppercase tracking-wider text-amber-600 font-bold">Menunggu Verifikasi</div>
                    <div class="text-3xl font-black text-slate-900 mt-1 tabular-nums rolling-number" data-target="<?= (int)$totalPending ?>">0</div>
                    <div class="text-[11px] text-slate-500 mt-2">Perlu tinjauan Pusdalops</div>
                    <div class="absolute right-4 bottom-3 text-4xl opacity-15">&#9203;</div>
                </div>

                <div data-aos="fade-up" data-aos-delay="200" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="text-xs uppercase tracking-wider text-red-600 font-bold">Kerawanan Tinggi</div>
                    <div class="text-3xl font-black text-red-600 mt-1 tabular-nums rolling-number" data-target="<?= (int)$totalTinggi ?>">0</div>
                    <div class="text-[11px] text-slate-500 mt-2">Prioritas kesiapsiagaan</div>
                    <div class="absolute right-4 bottom-3 text-4xl opacity-15">&#9888;</div>
                </div>

                <div data-aos="fade-up" data-aos-delay="300" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="text-xs uppercase tracking-wider text-emerald-700 font-bold">Estimasi Terdampak</div>
                    <div class="text-3xl font-black text-slate-900 mt-1 tabular-nums">
                        <span class="rolling-number" data-target="<?= (int)$totalKK ?>">0</span>
                        <span class="text-sm font-bold text-slate-500">KK</span>
                    </div>
                    <div class="text-[11px] text-slate-500 mt-2">Akumulasi kepala keluarga</div>
                    <div class="absolute right-4 bottom-3 text-4xl opacity-15">&#127968;</div>
                </div>
            </div>

            <!-- Baris Analitik: Peta Komando + Grafik Chart.js (Animasi Diperlambat & Selaras) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 no-print">
                <!-- Peta Sebaran Seluruh Titik -->
                <div data-aos="fade-up" data-aos-delay="250" data-aos-duration="900" class="lg:col-span-6 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div class="flex justify-between items-center mb-3">
                        <div>
                            <h2 class="font-bold text-base text-slate-900">Peta Monitoring Wilayah Rawan</h2>
                            <p class="text-xs text-slate-500">Sebaran titik koordinat hasil survei lapangan TRC</p>
                        </div>
                        <div class="flex gap-1.5 text-[11px] font-bold">
                            <span class="px-2 py-0.5 rounded bg-red-100 text-red-700">Tinggi</span>
                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-700">Sedang</span>
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700">Rendah</span>
                        </div>
                    </div>
                    <div id="petaAdmin" class="w-full h-64 rounded-xl border border-slate-200 z-10"></div>
                </div>

                <!-- Grafik Jenis Bencana (Animasi Diperlambat) -->
                <div data-aos="fade-up" data-aos-delay="450" data-aos-duration="1100" class="lg:col-span-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <h2 class="font-bold text-base text-slate-900">Sebaran Jenis Bencana</h2>
                        <p class="text-xs text-slate-500">Jumlah titik per kategori ancaman</p>
                    </div>
                    <div class="h-60 flex items-center justify-center pt-2">
                        <canvas id="chartBencana"></canvas>
                    </div>
                </div>

                <!-- Grafik Tingkat Kerawanan (Animasi Diperlambat) -->
                <div data-aos="fade-up" data-aos-delay="650" data-aos-duration="1100" class="lg:col-span-2 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <h2 class="font-bold text-base text-slate-900">Tingkat Risiko</h2>
                        <p class="text-xs text-slate-500">Proporsi status</p>
                    </div>
                    <div class="h-60 flex items-center justify-center pt-2">
                        <canvas id="chartKerawanan"></canvas>
                    </div>
                </div>
            </div>

            <!-- Tabel Validasi & Verifikasi -->
            <div data-aos="fade-up" data-aos-delay="200" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-200 flex flex-wrap justify-between items-center gap-4 bg-slate-50/70 no-print">
                    <div>
                        <h2 class="font-extrabold text-lg text-slate-900">Validasi &amp; Verifikasi Data Survei Wilayah Rawan</h2>
                        <p class="text-xs text-slate-500">Tinjau bukti foto dan kelengkapan survei sebelum dipublikasikan ke peta masyarakat.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Kotak Pencarian Cepat -->
                        <input type="text" id="cariLokasi" onkeyup="cariTabel()" placeholder="Cari desa / lokasi / bencana..."
                               class="border border-slate-300 rounded-xl px-3 py-1.5 text-xs bg-white focus:outline-none focus:border-blue-800">

                        <!-- Filter Status Cepat -->
                        <div class="flex gap-1 bg-slate-200/80 p-1 rounded-xl text-xs font-bold">
                            <button type="button" onclick="filterTabel('ALL', this)" class="tab-filter px-3 py-1 rounded-lg bg-blue-950 text-white shadow-sm">Semua</button>
                            <button type="button" onclick="filterTabel('Pending', this)" class="tab-filter px-3 py-1 rounded-lg text-slate-700 hover:bg-white">Pending</button>
                            <button type="button" onclick="filterTabel('Disetujui', this)" class="tab-filter px-3 py-1 rounded-lg text-slate-700 hover:bg-white">Disetujui</button>
                            <button type="button" onclick="filterTabel('Revisi', this)" class="tab-filter px-3 py-1 rounded-lg text-slate-700 hover:bg-white">Revisi</button>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left border-collapse" id="tabelVerifikasi">
                        <thead>
                            <tr class="bg-slate-100 text-slate-600 text-xs uppercase tracking-wider border-b">
                                <th class="p-4">Lokasi &amp; Desa</th>
                                <th class="p-4">Bencana &amp; Kerawanan</th>
                                <th class="p-4">Koordinat &amp; Bukti</th>
                                <th class="p-4">Petugas TRC</th>
                                <th class="p-4">Status &amp; Verifikator</th>
                                <th class="p-4 text-center no-print">Aksi Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($dataSurvei as $row): ?>
                            <tr class="baris-data hover:bg-blue-50/40 transition align-top" data-status="<?= e($row['status_verifikasi']) ?>">
                                <td class="p-4 max-w-xs">
                                    <div class="font-extrabold text-slate-900"><?= e($row['nama_lokasi']) ?></div>
                                    <div class="text-xs font-semibold text-blue-800 mt-0.5">Desa <?= e($row['nama_desa']) ?>, Kec. <?= e($row['nama_kecamatan']) ?></div>
                                    <p class="text-xs text-slate-500 mt-1"><?= e($row['keterangan_kondisi']) ?></p>
                                </td>

                                <td class="p-4">
                                    <div class="font-bold text-slate-800"><?= e($row['nama_bencana']) ?></div>
                                    <div class="mt-1 flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded text-[11px] font-bold
                                            <?= $row['tingkat_kerawanan'] === 'Tinggi' ? 'bg-red-100 text-red-700' :
                                               ($row['tingkat_kerawanan'] === 'Sedang' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700') ?>">
                                            <?= e($row['tingkat_kerawanan']) ?>
                                        </span>
                                        <span class="text-xs text-slate-600 font-semibold">(<?= (int)$row['estimasi_kk_terdampak'] ?> KK)</span>
                                    </div>
                                </td>

                                <td class="p-4">
                                    <div class="text-xs font-mono text-slate-600"><?= e($row['latitude']) ?>,<br><?= e($row['longitude']) ?></div>
                                    <?php if (!empty($row['foto_lokasi']) && $row['foto_lokasi'] !== 'default_bencana.jpg'): ?>
                                        <button type="button"
                                                data-url="../public/uploads/<?= e($row['foto_lokasi']) ?>"
                                                data-lokasi="<?= e($row['nama_lokasi']) ?>"
                                                data-ket="<?= e($row['keterangan_kondisi']) ?>"
                                                onclick="bukaModalBukti(this)"
                                                class="mt-1.5 inline-flex items-center gap-1 bg-sky-100 hover:bg-sky-200 text-sky-800 text-[11px] font-bold px-2.5 py-1 rounded-lg transition no-print">
                                            &#128247; Lihat Foto
                                        </button>
                                    <?php endif; ?>
                                </td>

                                <td class="p-4">
                                    <div class="font-bold text-xs text-slate-800"><?= e($row['nama_petugas']) ?></div>
                                    <div class="text-[11px] text-slate-500"><?= date('d/m/Y H:i', strtotime($row['tgl_survei'])) ?></div>
                                </td>

                                <td class="p-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold
                                        <?= $row['status_verifikasi'] === 'Disetujui' ? 'bg-emerald-100 text-emerald-800' : 
                                           ($row['status_verifikasi'] === 'Revisi' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') ?>">
                                        <?= e($row['status_verifikasi']) ?>
                                    </span>

                                    <?php if (!empty($row['nama_verifikator']) && $row['status_verifikasi'] !== 'Pending'): ?>
                                        <div class="text-[11px] text-slate-600 mt-1.5 font-medium">
                                            Oleh: <strong class="text-slate-800"><?= e($row['nama_verifikator']) ?></strong>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($row['catatan_revisi'])): ?>
                                        <div class="text-[11px] text-red-600 mt-1 max-w-[160px]">Catatan: <?= e($row['catatan_revisi']) ?></div>
                                    <?php endif; ?>
                                </td>

                                <td class="p-4 no-print">
                                    <div class="flex flex-col gap-1.5 min-w-[200px]">
                                        <div class="flex gap-1.5">
                                            <form method="POST" class="flex-1">
                                                <input type="hidden" name="id_rawan" value="<?= $row['id_rawan'] ?>">
                                                <input type="hidden" name="aksi" value="setujui">
                                                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3 py-1.5 rounded-lg transition shadow-sm">
                                                    &#10003; Setujui &amp; Publikasikan
                                                </button>
                                            </form>
                                            <form method="POST" onsubmit="return confirm('Hapus permanen data survei ini?')">
                                                <input type="hidden" name="id_rawan" value="<?= $row['id_rawan'] ?>">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <button type="submit" class="bg-slate-200 hover:bg-red-600 hover:text-white text-slate-700 text-xs font-bold px-2.5 py-1.5 rounded-lg transition" title="Hapus Data">
                                                    &#128465;
                                                </button>
                                            </form>
                                        </div>

                                        <form method="POST" class="flex gap-1">
                                            <input type="hidden" name="id_rawan" value="<?= $row['id_rawan'] ?>">
                                            <input type="hidden" name="aksi" value="revisi">
                                            <input type="text" name="catatan_revisi" required placeholder="Alasan revisi..."
                                                   class="border border-slate-300 rounded-lg px-2.5 py-1 text-xs w-full focus:outline-none focus:border-amber-500">
                                            <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold px-3 py-1 rounded-lg transition">
                                                Revisi
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Pratinjau Foto Lapangan -->
    <div id="modalBukti" class="fixed inset-0 bg-slate-950/80 hidden items-center justify-center z-50 p-4" onclick="tutupModalBukti()">
        <div class="bg-white rounded-2xl max-w-2xl w-full overflow-hidden shadow-2xl" onclick="event.stopPropagation()">
            <div class="flex justify-between items-center px-5 py-3.5 border-b bg-slate-50">
                <div>
                    <h3 id="judulBukti" class="font-extrabold text-sm text-slate-900">Dokumentasi Lapangan</h3>
                    <p id="ketBukti" class="text-xs text-slate-500 mt-0.5"></p>
                </div>
                <button type="button" onclick="tutupModalBukti()" class="bg-red-600 hover:bg-red-700 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg">
                    &larr; Tutup
                </button>
            </div>
            <div class="p-4 bg-slate-900 flex justify-center">
                <img id="imgBukti" src="" alt="Foto Dokumentasi" class="max-h-[75vh] w-auto rounded-lg object-contain">
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // 0. Inisialisasi AOS (Animate On Scroll)
        AOS.init({
            duration: 750,
            once: true,
            offset: 40
        });

        // 0.5 Animasi Rolling Numbers pada 4 Kartu KPI
        document.querySelectorAll('.rolling-number').forEach(el => {
            const target = parseInt(el.getAttribute('data-target'), 10) || 0;
            const durasi = 1400; // 1.4 detik
            const waktuMulai = performance.now();

            function updateAngka(waktuSekarang) {
                const progres = Math.min((waktuSekarang - waktuMulai) / durasi, 1);
                const easeOut = 1 - Math.pow(1 - progres, 4);
                const nilaiSaatIni = Math.floor(easeOut * target);

                el.textContent = nilaiSaatIni.toLocaleString('id-ID');

                if (progres < 1) {
                    requestAnimationFrame(updateAngka);
                } else {
                    el.textContent = target.toLocaleString('id-ID');
                }
            }

            requestAnimationFrame(updateAngka);
        });

        // 1. Jam Server Real-Time
        function updateJam() {
            const now = new Date();
            document.getElementById('jamServer').textContent = now.toLocaleTimeString('id-ID') + ' WIB';
        }
        setInterval(updateJam, 1000);
        updateJam();

        // 2. Peta Komando Leaflet
        const petaAdmin = L.map('petaAdmin').setView([-6.3227, 107.3376], 10);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: 'OSM' }).addTo(petaAdmin);

        const dataPeta = <?= json_encode($dataSurvei) ?>;
        dataPeta.forEach(item => {
            const warna = item.tingkat_kerawanan === 'Tinggi' ? '#dc2626' : (item.tingkat_kerawanan === 'Sedang' ? '#f59e0b' : '#16a34a');
            L.circleMarker([parseFloat(item.latitude), parseFloat(item.longitude)], {
                radius: 8, fillColor: warna, color: '#ffffff', weight: 2, opacity: 1, fillOpacity: 0.9
            }).addTo(petaAdmin).bindPopup(`
                <div class="text-xs space-y-1">
                    <div class="font-bold text-slate-900">${item.nama_lokasi}</div>
                    <div>Desa ${item.nama_desa}, Kec. ${item.nama_kecamatan}</div>
                    <div><b>${item.nama_bencana}</b> (${item.tingkat_kerawanan})</div>
                    <div>Status: <b>${item.status_verifikasi}</b></div>
                </div>
            `);
        });

        // 3. Grafik Batang Jenis Bencana (Animasi Diperlambat & Stagger per Batang)
        new Chart(document.getElementById('chartBencana'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($labelBencana) ?>,
                datasets: [{
                    label: 'Jumlah Titik',
                    data: <?= json_encode($jumlahBencana) ?>,
                    backgroundColor: '#1e3a8a',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1800,
                    easing: 'easeOutQuart',
                    delay: (ctx) => ctx.dataIndex * 180 + 400
                },
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });

        // 4. Grafik Donat Tingkat Kerawanan (Animasi Putar Lambat & Halus)
        new Chart(document.getElementById('chartKerawanan'), {
            type: 'doughnut',
            data: {
                labels: ['Tinggi', 'Sedang', 'Rendah'],
                datasets: [{
                    data: [<?= $totalTinggi ?>, <?= $totalSedang ?>, <?= $totalRendah ?>],
                    backgroundColor: ['#dc2626', '#f59e0b', '#16a34a'],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    animateRotate: true,
                    animateScale: true,
                    duration: 2000,
                    easing: 'easeOutQuart',
                    delay: 600
                },
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } }
            }
        });

        // 5. Filter & Pencarian Tabel
        function filterTabel(status, btn) {
            document.querySelectorAll('.tab-filter').forEach(el => {
                el.classList.remove('bg-blue-950', 'text-white', 'shadow-sm');
                el.classList.add('text-slate-700');
            });
            btn.classList.add('bg-blue-950', 'text-white', 'shadow-sm');
            btn.classList.remove('text-slate-700');

            document.querySelectorAll('.baris-data').forEach(tr => {
                tr.style.display = (status === 'ALL' || tr.dataset.status === status) ? '' : 'none';
            });
        }

        function cariTabel() {
            const q = document.getElementById('cariLokasi').value.toLowerCase();
            document.querySelectorAll('.baris-data').forEach(tr => {
                tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        }

        // 6. Modal Foto Bukti
        function bukaModalBukti(btn) {
            document.getElementById('imgBukti').src = btn.getAttribute('data-url');
            document.getElementById('judulBukti').textContent = btn.getAttribute('data-lokasi');
            document.getElementById('ketBukti').textContent = btn.getAttribute('data-ket');
            const m = document.getElementById('modalBukti');
            m.classList.remove('hidden');
            m.classList.add('flex');
        }

        function tutupModalBukti() {
            const m = document.getElementById('modalBukti');
            m.classList.add('hidden');
            m.classList.remove('flex');
            document.getElementById('imgBukti').src = '';
        }

        document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupModalBukti(); });
    </script>
</body>
</html>