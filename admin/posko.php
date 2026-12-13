<?php
require_once '../config/database.php';
require_once '../config/auth.php';
cekLogin('admin');

$pesan = $_SESSION['flash_posko'] ?? '';
unset($_SESSION['flash_posko']);

// Deteksi otomatis kolom yang tersedia di tabel posko_evakuasi agar tidak error
$kolomPosko = $pdo->query("SHOW COLUMNS FROM posko_evakuasi")->fetchAll(PDO::FETCH_COLUMN);
$pkPosko    = $kolomPosko[0] ?? 'id_posko';

// 1. TAMBAH POSKO EVAKUASI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {
    $dataInsert = [];

    if (in_array('id_desa', $kolomPosko) && !empty($_POST['id_desa'])) {
        $dataInsert['id_desa'] = (int) $_POST['id_desa'];
    }
    if (in_array('nama_posko', $kolomPosko)) {
        $dataInsert['nama_posko'] = trim($_POST['nama_posko']);
    }
    if (in_array('alamat_posko', $kolomPosko)) {
        $dataInsert['alamat_posko'] = trim($_POST['alamat_posko']);
    } elseif (in_array('alamat', $kolomPosko)) {
        $dataInsert['alamat'] = trim($_POST['alamat_posko']);
    }
    if (in_array('kapasitas', $kolomPosko)) {
        $dataInsert['kapasitas'] = (int) $_POST['kapasitas'];
    }
    if (in_array('penanggung_jawab', $kolomPosko)) {
        $dataInsert['penanggung_jawab'] = trim($_POST['penanggung_jawab']);
    } elseif (in_array('kontak_pj', $kolomPosko)) {
        $dataInsert['kontak_pj'] = trim($_POST['penanggung_jawab']);
    }
    if (in_array('no_hp', $kolomPosko)) {
        $dataInsert['no_hp'] = trim($_POST['no_hp']);
    } elseif (in_array('telepon', $kolomPosko)) {
        $dataInsert['telepon'] = trim($_POST['no_hp']);
    }
    if (in_array('latitude', $kolomPosko)) {
        $dataInsert['latitude'] = $_POST['latitude'];
    }
    if (in_array('longitude', $kolomPosko)) {
        $dataInsert['longitude'] = $_POST['longitude'];
    }
    if (in_array('status_posko', $kolomPosko)) {
        $dataInsert['status_posko'] = $_POST['status_posko'] ?? 'Siaga';
    } elseif (in_array('status', $kolomPosko)) {
        $dataInsert['status'] = $_POST['status_posko'] ?? 'Siaga';
    }

    if (!empty($dataInsert)) {
        $fields = implode(', ', array_keys($dataInsert));
        $placeholders = implode(', ', array_fill(0, count($dataInsert), '?'));
        $stmt = $pdo->prepare("INSERT INTO posko_evakuasi ($fields) VALUES ($placeholders)");
        $stmt->execute(array_values($dataInsert));
        $_SESSION['flash_posko'] = "Titik Posko Evakuasi baru berhasil ditambahkan.";
    }
    header("Location: posko.php");
    exit;
}

// 2. HAPUS POSKO
if (isset($_GET['hapus'])) {
    $idHapus = (int) $_GET['hapus'];
    $stmt = $pdo->prepare("DELETE FROM posko_evakuasi WHERE $pkPosko = ?");
    $stmt->execute([$idHapus]);
    $_SESSION['flash_posko'] = "Data posko evakuasi berhasil dihapus.";
    header("Location: posko.php");
    exit;
}

$kecamatanList = $pdo->query("SELECT * FROM kecamatan ORDER BY nama_kecamatan ASC")->fetchAll();
$daftarPosko   = $pdo->query("SELECT * FROM posko_evakuasi ORDER BY $pkPosko DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Posko Evakuasi - BPBD Karawang</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-100 text-slate-800">
    <div class="min-h-screen flex flex-col md:flex-row">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="flex-1 p-4 md:p-7 space-y-6 overflow-x-hidden">
            <!-- Header Halaman -->
            <div class="bg-white rounded-2xl border border-slate-200 px-6 py-4 shadow-sm flex flex-wrap justify-between items-center gap-4">
                <div>
                    <span class="px-2.5 py-0.5 rounded-md bg-orange-500 text-white text-[10px] font-bold uppercase tracking-wider">Logistik &amp; Pengungsian</span>
                    <h1 class="text-xl md:text-2xl font-extrabold text-slate-900 mt-1">Manajemen Posko Evakuasi Bencana</h1>
                </div>
                <div class="bg-blue-50 border border-blue-200 px-4 py-2 rounded-xl text-xs font-bold text-blue-950">
                    Total Posko Terdaftar: <?= count($daftarPosko) ?> Lokasi
                </div>
            </div>

            <?php if ($pesan): ?>
                <div class="bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900 px-4 py-3.5 rounded-xl text-sm font-semibold shadow-sm flex justify-between items-center">
                    <span>&#9989; <?= e($pesan) ?></span>
                    <button type="button" onclick="this.parentElement.remove()" class="font-bold text-lg">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Form Tambah Posko -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <h2 class="font-extrabold text-base text-slate-900 mb-4">Tambah Titik Posko Evakuasi / Pengungsian Baru</h2>
                <form method="POST" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <input type="hidden" name="aksi" value="tambah">

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold mb-1">Nama Posko Evakuasi *</label>
                            <input type="text" name="nama_posko" required placeholder="Contoh: Posko Utama GOR Panatayudha / Aula Kec. Telukjambe"
                                   class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm">
                        </div>

                        <?php if (in_array('id_desa', $kolomPosko)): ?>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold mb-1">Kecamatan *</label>
                                <select id="kecamatanPosko" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm">
                                    <option value="">-- Pilih Kecamatan --</option>
                                    <?php foreach ($kecamatanList as $k): ?>
                                        <option value="<?= $k['id_kecamatan'] ?>"><?= e($k['nama_kecamatan']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold mb-1">Desa / Kelurahan *</label>
                                <select name="id_desa" id="desaPosko" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm">
                                    <option value="">-- Pilih Desa --</option>
                                </select>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div>
                            <label class="block text-xs font-bold mb-1">Alamat Lengkap / Patokan Lokasi *</label>
                            <textarea name="alamat_posko" rows="2" required placeholder="Jl. Raya / Dusun / Fasilitas Umum..."
                                      class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm"></textarea>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-bold mb-1">Kapasitas (Jiwa)</label>
                                <input type="number" name="kapasitas" value="100" min="1"
                                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold mb-1">Penanggung Jawab</label>
                                <input type="text" name="penanggung_jawab" placeholder="Nama Koordinator"
                                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold mb-1">No. HP / Kontak</label>
                                <input type="text" name="no_hp" placeholder="0812..."
                                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm">
                            </div>
                        </div>

                        <?php if (in_array('status_posko', $kolomPosko) || in_array('status', $kolomPosko)): ?>
                        <div>
                            <label class="block text-xs font-bold mb-1">Status Operasional Posko</label>
                            <select name="status_posko" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm">
                                <option value="Siaga">Siaga / Tersedia</option>
                                <option value="Aktif">Aktif Menampung Pengungsi</option>
                                <option value="Penuh">Kapasitas Penuh</option>
                            </select>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <label class="text-xs font-bold">Titik Koordinat Posko (Geser Pin di Peta)</label>
                            <span class="text-[11px] text-slate-500">Klik atau seret marker biru</span>
                        </div>

                        <div id="mapPosko" class="w-full h-52 rounded-xl border border-slate-300 z-10"></div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold mb-1">Latitude *</label>
                                <input type="text" name="latitude" id="latPosko" value="-6.30540000" required readonly
                                       class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-sm font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-bold mb-1">Longitude *</label>
                                <input type="text" name="longitude" id="lngPosko" value="107.29860000" required readonly
                                       class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-sm font-mono">
                            </div>
                        </div>

                        <button type="submit" class="w-full bg-blue-950 hover:bg-blue-900 text-white font-bold py-2.5 rounded-xl shadow transition">
                            + Simpan Titik Posko Evakuasi
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tabel Daftar Posko -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50/70">
                    <h2 class="font-extrabold text-base text-slate-900">Daftar Posko Evakuasi Terdaftar</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-100 text-slate-600 text-xs uppercase tracking-wider border-b">
                                <th class="p-4">Nama Posko &amp; Alamat</th>
                                <th class="p-4">Kapasitas</th>
                                <th class="p-4">Koordinator / Kontak</th>
                                <th class="p-4">Koordinat GPS</th>
                                <th class="p-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($daftarPosko)): ?>
                                <tr>
                                    <td colspan="5" class="p-6 text-center text-slate-400 text-sm">Belum ada data posko evakuasi yang ditambahkan.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($daftarPosko as $p): ?>
                                <?php
                                $idRow     = $p[$pkPosko];
                                $alamatRow = $p['alamat_posko'] ?? ($p['alamat'] ?? '-');
                                $pjRow     = $p['penanggung_jawab'] ?? ($p['kontak_pj'] ?? '-');
                                $hpRow     = $p['no_hp'] ?? ($p['telepon'] ?? '');
                                $statusRow = $p['status_posko'] ?? ($p['status'] ?? 'Siaga');
                                ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="p-4">
                                        <div class="font-extrabold text-slate-900"><?= e($p['nama_posko'] ?? 'Posko Evakuasi') ?></div>
                                        <div class="text-xs text-slate-500 mt-0.5"><?= e($alamatRow) ?></div>
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            Status: <?= e($statusRow) ?>
                                        </span>
                                    </td>
                                    <td class="p-4 font-bold text-slate-800"><?= (int)($p['kapasitas'] ?? 0) ?> Jiwa</td>
                                    <td class="p-4 text-xs">
                                        <div class="font-bold text-slate-800"><?= e($pjRow) ?></div>
                                        <div class="text-slate-500"><?= e($hpRow) ?></div>
                                    </td>
                                    <td class="p-4 text-xs font-mono text-slate-600">
                                        <?= e($p['latitude'] ?? '-') ?>,<br><?= e($p['longitude'] ?? '-') ?>
                                    </td>
                                    <td class="p-4 text-center">
                                        <a href="?hapus=<?= $idRow ?>"
                                           onclick="return confirm('Hapus titik posko evakuasi ini?')"
                                           class="inline-block bg-red-100 hover:bg-red-600 text-red-700 hover:text-white text-xs font-bold px-3 py-1.5 rounded-lg transition">
                                            Hapus
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        const mapPosko = L.map('mapPosko').setView([-6.3054, 107.2986], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(mapPosko);

        const markerPosko = L.marker([-6.3054, 107.2986], { draggable: true }).addTo(mapPosko);
        markerPosko.on('dragend', () => {
            const pos = markerPosko.getLatLng();
            document.getElementById('latPosko').value = pos.lat.toFixed(8);
            document.getElementById('lngPosko').value = pos.lng.toFixed(8);
        });

        const kecSel = document.getElementById('kecamatanPosko');
        if (kecSel) {
            kecSel.addEventListener('change', async function() {
                const desaSel = document.getElementById('desaPosko');
                desaSel.innerHTML = '<option value="">Memuat...</option>';
                const res = await fetch(`../api/get_desa.php?id_kecamatan=${this.value}`);
                const list = await res.json();
                desaSel.innerHTML = '<option value="">-- Pilih Desa --</option>';
                list.forEach(d => desaSel.innerHTML += `<option value="${d.id_desa}">${d.nama_desa}</option>`);
            });
        }
    </script>
</body>
</html>