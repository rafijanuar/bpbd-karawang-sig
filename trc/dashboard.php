<?php
require_once '../config/database.php';
require_once '../config/auth.php';
cekLogin('trc');

$pesan = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

$uploadDir = __DIR__ . '/../public/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// 1. PROSES HAPUS DATA SURVEI
if (isset($_GET['hapus'])) {
    $idHapus = (int) $_GET['hapus'];
    $stmtCek = $pdo->prepare("SELECT foto_lokasi FROM wilayah_rawan WHERE id_rawan = ? AND id_petugas = ? AND status_verifikasi != 'Disetujui'");
    $stmtCek->execute([$idHapus, $_SESSION['user_id']]);
    $dataHapus = $stmtCek->fetch();

    if ($dataHapus) {
        if (!empty($dataHapus['foto_lokasi']) && $dataHapus['foto_lokasi'] !== 'default_bencana.jpg' && file_exists($uploadDir . $dataHapus['foto_lokasi'])) {
            unlink($uploadDir . $dataHapus['foto_lokasi']);
        }
        $stmtDel = $pdo->prepare("DELETE FROM wilayah_rawan WHERE id_rawan = ? AND id_petugas = ?");
        $stmtDel->execute([$idHapus, $_SESSION['user_id']]);
        $_SESSION['flash_success'] = "Data survei berhasil dihapus.";
    }
    header("Location: dashboard.php");
    exit;
}

// 2. PROSES EDIT DATA SURVEI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'edit') {
    $id_rawan     = (int) $_POST['id_rawan'];
    $id_bencana   = $_POST['id_bencana'];
    $nama_lokasi  = trim($_POST['nama_lokasi']);
    $kerawanan    = $_POST['tingkat_kerawanan'];
    $estimasi_kk  = (int) $_POST['estimasi_kk_terdampak'];
    $keterangan   = trim($_POST['keterangan_kondisi']);
    $id_petugas   = $_SESSION['user_id'];

    $stmtCek = $pdo->prepare("SELECT foto_lokasi FROM wilayah_rawan WHERE id_rawan = ? AND id_petugas = ? AND status_verifikasi != 'Disetujui'");
    $stmtCek->execute([$id_rawan, $id_petugas]);
    $lama = $stmtCek->fetch();

    if ($lama) {
        $namaFileBaru = $lama['foto_lokasi'];
        if (isset($_FILES['foto_lokasi']) && $_FILES['foto_lokasi']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto_lokasi']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($ext, $allowed)) {
                if (!empty($namaFileBaru) && $namaFileBaru !== 'default_bencana.jpg' && file_exists($uploadDir . $namaFileBaru)) {
                    unlink($uploadDir . $namaFileBaru);
                }
                $namaFileBaru = 'survei_' . time() . '_' . rand(100,999) . '.' . $ext;
                move_uploaded_file($_FILES['foto_lokasi']['tmp_name'], $uploadDir . $namaFileBaru);
            }
        }

        $stmtUpd = $pdo->prepare("UPDATE wilayah_rawan 
            SET id_bencana = ?, nama_lokasi = ?, tingkat_kerawanan = ?, estimasi_kk_terdampak = ?, keterangan_kondisi = ?, foto_lokasi = ?, status_verifikasi = 'Pending'
            WHERE id_rawan = ? AND id_petugas = ?");
        $stmtUpd->execute([$id_bencana, $nama_lokasi, $kerawanan, $estimasi_kk, $keterangan, $namaFileBaru, $id_rawan, $id_petugas]);
        $_SESSION['flash_success'] = "Perubahan data survei berhasil disimpan dan diajukan ulang untuk verifikasi.";
    }
    header("Location: dashboard.php");
    exit;
}

// 3. PROSES TAMBAH DATA SURVEI BARU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? 'tambah') === 'tambah') {
    $id_desa      = $_POST['id_desa'];
    $id_bencana   = $_POST['id_bencana'];
    $nama_lokasi  = trim($_POST['nama_lokasi']);
    $latitude     = $_POST['latitude'];
    $longitude    = $_POST['longitude'];
    $kerawanan    = $_POST['tingkat_kerawanan'];
    $estimasi_kk  = (int) $_POST['estimasi_kk_terdampak'];
    $keterangan   = trim($_POST['keterangan_kondisi']);
    $id_petugas   = $_SESSION['user_id'];

    $namaFileBaru = 'default_bencana.jpg';
    if (isset($_FILES['foto_lokasi']) && $_FILES['foto_lokasi']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['foto_lokasi']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowed)) {
            $namaFileBaru = 'survei_' . time() . '_' . rand(100,999) . '.' . $ext;
            move_uploaded_file($_FILES['foto_lokasi']['tmp_name'], $uploadDir . $namaFileBaru);
        }
    }

    $stmt = $pdo->prepare("INSERT INTO wilayah_rawan 
        (id_desa, id_bencana, id_petugas, nama_lokasi, latitude, longitude, tingkat_kerawanan, estimasi_kk_terdampak, keterangan_kondisi, foto_lokasi, status_verifikasi)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
    $stmt->execute([$id_desa, $id_bencana, $id_petugas, $nama_lokasi, $latitude, $longitude, $kerawanan, $estimasi_kk, $keterangan, $namaFileBaru]);

    $_SESSION['flash_success'] = "Data survei berhasil disimpan dengan status PENDING menunggu verifikasi Pusdalops.";
    header("Location: dashboard.php");
    exit;
}

$kecamatanList = $pdo->query("SELECT * FROM kecamatan ORDER BY nama_kecamatan ASC")->fetchAll();
$bencanaList   = $pdo->query("SELECT * FROM jenis_bencana ORDER BY nama_bencana ASC")->fetchAll();

$stmtRiwayat = $pdo->prepare("SELECT w.*, d.nama_desa, k.nama_kecamatan, jb.nama_bencana 
                              FROM wilayah_rawan w
                              JOIN desa d ON w.id_desa = d.id_desa
                              JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
                              JOIN jenis_bencana jb ON w.id_bencana = jb.id_bencana
                              WHERE w.id_petugas = ? ORDER BY w.tgl_survei DESC");
$stmtRiwayat->execute([$_SESSION['user_id']]);
$riwayatSurvei = $stmtRiwayat->fetchAll();

// Hitung Statistik Kinerja Petugas
$totalSaya     = count($riwayatSurvei);
$pendingSaya   = count(array_filter($riwayatSurvei, fn($r) => $r['status_verifikasi'] === 'Pending'));
$disetujuiSaya = count(array_filter($riwayatSurvei, fn($r) => $r['status_verifikasi'] === 'Disetujui'));
$revisiSaya    = count(array_filter($riwayatSurvei, fn($r) => $r['status_verifikasi'] === 'Revisi'));
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Petugas TRC - BPBD Karawang</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800">
    <div class="min-h-screen flex flex-col md:flex-row">
        <?php include '../includes/sidebar_trc.php'; ?>

        <main class="flex-1 p-4 md:p-7 space-y-6 overflow-x-hidden">
            <!-- Topbar Operasional TRC -->
            <div data-aos="fade-down" class="bg-white rounded-2xl border border-slate-200 px-6 py-4 shadow-sm flex flex-wrap justify-between items-center gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-md bg-orange-500 text-white text-[10px] font-bold uppercase tracking-wider">Unit Lapangan TRC</span>
                        <span class="text-xs text-slate-400">BPBD Kabupaten Karawang</span>
                    </div>
                    <h1 class="text-xl md:text-2xl font-extrabold text-slate-900 mt-1">Pelaporan &amp; Pemetaan Wilayah Rawan Bencana</h1>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right hidden sm:block">
                        <div id="jamTrc" class="text-sm font-extrabold text-blue-950">--:--:-- WIB</div>
                        <div class="text-[11px] text-slate-500"><?= date('d F Y') ?></div>
                    </div>
                    <a href="#formSurvei" class="bg-blue-950 hover:bg-blue-900 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow transition">
                        + Input Titik Baru
                    </a>
                </div>
            </div>

            <?php if ($pesan): ?>
                <div data-aos="fade-in" class="bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900 px-4 py-3.5 rounded-xl text-sm font-semibold shadow-sm flex justify-between items-center">
                    <span>&#9989; <?= e($pesan) ?></span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 font-bold text-lg">&times;</button>
                </div>
            <?php endif; ?>

            <!-- 4 Kartu Ringkasan Kinerja Petugas -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div data-aos="fade-up" data-aos-delay="0" class="bg-gradient-to-br from-blue-950 to-blue-900 text-white p-5 rounded-2xl shadow-md relative overflow-hidden">
                    <div class="text-xs uppercase tracking-wider text-blue-200 font-semibold">Total Laporan Saya</div>
                    <div class="text-3xl font-black mt-1"><?= $totalSaya ?></div>
                    <div class="text-[11px] text-blue-200 mt-2">Titik survei yang dikirim</div>
                    <div class="absolute right-4 bottom-3 text-4xl opacity-15">&#128205;</div>
                </div>

                <div data-aos="fade-up" data-aos-delay="100" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="text-xs uppercase tracking-wider text-amber-600 font-bold">Menunggu Verifikasi</div>
                    <div class="text-3xl font-black text-slate-900 mt-1"><?= $pendingSaya ?></div>
                    <div class="text-[11px] text-slate-500 mt-2">Sedang ditinjau Pusdalops</div>
                    <div class="absolute right-4 bottom-3 text-4xl opacity-15">&#9203;</div>
                </div>

                <div data-aos="fade-up" data-aos-delay="200" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="text-xs uppercase tracking-wider text-emerald-700 font-bold">Disetujui &amp; Tayang</div>
                    <div class="text-3xl font-black text-emerald-600 mt-1"><?= $disetujuiSaya ?></div>
                    <div class="text-[11px] text-slate-500 mt-2">Sudah tampil di peta publik</div>
                    <div class="absolute right-4 bottom-3 text-4xl opacity-15">&#9989;</div>
                </div>

                <div data-aos="fade-up" data-aos-delay="300" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="text-xs uppercase tracking-wider text-red-600 font-bold">Perlu Revisi</div>
                    <div class="text-3xl font-black text-red-600 mt-1"><?= $revisiSaya ?></div>
                    <div class="text-[11px] text-slate-500 mt-2">Segera perbaiki catatan admin</div>
                    <div class="absolute right-4 bottom-3 text-4xl opacity-15">&#128221;</div>
                </div>
            </div>

            <!-- Form Input Survei -->
            <div id="formSurvei" data-aos="fade-up" data-aos-delay="100" class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap justify-between items-center gap-2">
                    <div>
                        <h2 class="font-extrabold text-lg text-slate-900">Input Data Survei Wilayah Rawan Bencana</h2>
                        <p class="text-xs text-slate-500">Lengkapi data lokasi, koordinat GPS akurat, serta foto kondisi lapangan terkini.</p>
                    </div>
                    <span class="text-[11px] font-bold px-3 py-1 rounded-full bg-blue-100 text-blue-900">Formulir Kaji Cepat</span>
                </div>

                <form method="POST" enctype="multipart/form-data" class="p-6 grid grid-cols-1 lg:grid-cols-2 gap-7">
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Kecamatan *</label>
                                <select id="kecamatanSelect" required class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-blue-800">
                                    <option value="">-- Pilih Kecamatan --</option>
                                    <?php foreach ($kecamatanList as $k): ?>
                                        <option value="<?= $k['id_kecamatan'] ?>"><?= e($k['nama_kecamatan']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Desa / Kelurahan *</label>
                                <select name="id_desa" id="desaSelect" required class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-blue-800">
                                    <option value="">-- Pilih Desa --</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Jenis Ancaman Bencana *</label>
                            <select name="id_bencana" required class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-blue-800">
                                <?php foreach ($bencanaList as $b): ?>
                                    <option value="<?= $b['id_bencana'] ?>"><?= e($b['nama_bencana']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lokasi / Dusun / RT-RW *</label>
                            <input type="text" name="nama_lokasi" required placeholder="Contoh: Dusun Pangasinan RT 02/01"
                                   class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-blue-800">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Tingkat Kerawanan *</label>
                                <select name="tingkat_kerawanan" required class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-blue-800">
                                    <option value="Tinggi">Tinggi (Prioritas Darurat)</option>
                                    <option value="Sedang">Sedang (Waspada)</option>
                                    <option value="Rendah">Rendah (Siaga)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Estimasi KK Terdampak</label>
                                <input type="number" name="estimasi_kk_terdampak" value="0" min="0"
                                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-blue-800">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Keterangan Kondisi Lapangan *</label>
                            <textarea name="keterangan_kondisi" rows="3" required placeholder="Deskripsikan kondisi tanggul, ketinggian air, akses jalan, atau potensi ancaman..."
                                      class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-blue-800"></textarea>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="flex flex-wrap justify-between items-center gap-2">
                            <label class="text-xs font-bold text-slate-700">Titik Koordinat GPS (Geser Pin pada Peta)</label>
                            <button type="button" onclick="ambilGPS()" class="bg-sky-600 hover:bg-sky-700 text-white text-xs px-3.5 py-1.5 rounded-xl font-bold shadow-sm flex items-center gap-1.5 transition">
                                <span>&#128225;</span> Ambil Lokasi GPS Saya
                            </button>
                        </div>

                        <div id="miniMap" class="w-full h-52 rounded-xl border border-slate-300 shadow-inner z-10"></div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Latitude *</label>
                                <input type="text" name="latitude" id="latInput" value="-6.32270000" required readonly
                                       class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-sm font-mono text-slate-600">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Longitude *</label>
                                <input type="text" name="longitude" id="lngInput" value="107.33760000" required readonly
                                       class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-sm font-mono text-slate-600">
                            </div>
                        </div>

                        <div class="bg-slate-50 border border-dashed border-slate-300 rounded-xl p-3.5">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Unggah Foto Kondisi Lapangan (JPG/PNG) *</label>
                            <input type="file" name="foto_lokasi" id="inputFotoBaru" accept="image/*" required onchange="previewFoto(this)"
                                   class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-950 file:text-white hover:file:bg-blue-900 cursor-pointer">
                            <div id="boxPreviewFoto" class="hidden mt-3">
                                <img id="imgPreviewFoto" src="" alt="Pratinjau Foto" class="h-32 w-auto rounded-lg border border-slate-300 object-cover shadow-sm">
                            </div>
                        </div>

                        <button type="submit" class="w-full bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-extrabold py-3 rounded-xl shadow-md transition">
                            &#128640; Simpan &amp; Kirim Data Survei
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tabel Riwayat Input TRC -->
            <div id="riwayatSurvei" data-aos="fade-up" data-aos-delay="150" class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50/70 flex flex-wrap justify-between items-center gap-4">
                    <div>
                        <h2 class="font-extrabold text-lg text-slate-900">Riwayat Laporan Survei Anda</h2>
                        <p class="text-xs text-slate-500">Pantau status verifikasi Pusdalops dan perbaiki data jika terdapat catatan revisi.</p>
                    </div>

                    <!-- Filter Status Cepat -->
                    <div class="flex flex-wrap gap-1 bg-slate-200/80 p-1 rounded-xl text-xs font-bold">
                        <button type="button" onclick="filterRiwayat('ALL', this)" class="tab-trc px-3 py-1.5 rounded-lg bg-blue-950 text-white shadow-sm">Semua (<?= $totalSaya ?>)</button>
                        <button type="button" onclick="filterRiwayat('Pending', this)" class="tab-trc px-3 py-1.5 rounded-lg text-slate-700 hover:bg-white">Pending (<?= $pendingSaya ?>)</button>
                        <button type="button" onclick="filterRiwayat('Disetujui', this)" class="tab-trc px-3 py-1.5 rounded-lg text-slate-700 hover:bg-white">Disetujui (<?= $disetujuiSaya ?>)</button>
                        <button type="button" onclick="filterRiwayat('Revisi', this)" class="tab-trc px-3 py-1.5 rounded-lg text-slate-700 hover:bg-white">Revisi (<?= $revisiSaya ?>)</button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-100 text-slate-600 text-xs uppercase tracking-wider border-b">
                                <th class="p-4">Lokasi &amp; Wilayah</th>
                                <th class="p-4">Bencana</th>
                                <th class="p-4">Kerawanan</th>
                                <th class="p-4">Status Verifikasi</th>
                                <th class="p-4">Catatan Pusdalops</th>
                                <th class="p-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($riwayatSurvei)): ?>
                                <tr>
                                    <td colspan="6" class="p-8 text-center text-slate-400 text-sm">Belum ada laporan survei yang Anda kirimkan.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($riwayatSurvei as $r): ?>
                            <tr class="baris-trc hover:bg-blue-50/40 transition" data-status="<?= e($r['status_verifikasi']) ?>">
                                <td class="p-4">
                                    <div class="font-extrabold text-slate-900"><?= e($r['nama_lokasi']) ?></div>
                                    <div class="text-xs font-semibold text-blue-800 mt-0.5">Desa <?= e($r['nama_desa']) ?>, Kec. <?= e($r['nama_kecamatan']) ?></div>
                                    <div class="text-[11px] text-slate-400 mt-0.5"><?= date('d M Y, H:i', strtotime($r['tgl_survei'])) ?> WIB</div>
                                </td>
                                <td class="p-4 font-semibold text-slate-800"><?= e($r['nama_bencana']) ?></td>
                                <td class="p-4">
                                    <span class="px-2.5 py-0.5 rounded text-xs font-bold
                                        <?= $r['tingkat_kerawanan'] === 'Tinggi' ? 'bg-red-100 text-red-700' :
                                           ($r['tingkat_kerawanan'] === 'Sedang' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700') ?>">
                                        <?= e($r['tingkat_kerawanan']) ?>
                                    </span>
                                    <div class="text-[11px] text-slate-500 mt-1"><?= (int)$r['estimasi_kk_terdampak'] ?> KK</div>
                                </td>
                                <td class="p-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold
                                        <?= $r['status_verifikasi'] === 'Disetujui' ? 'bg-emerald-100 text-emerald-800' : 
                                           ($r['status_verifikasi'] === 'Revisi' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') ?>">
                                        <?= e($r['status_verifikasi']) ?>
                                    </span>
                                </td>
                                <td class="p-4 text-xs text-red-600 font-medium"><?= e($r['catatan_revisi'] ?: '-') ?></td>
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                        <?php if (!empty($r['foto_lokasi']) && $r['foto_lokasi'] !== 'default_bencana.jpg'): ?>
                                            <button type="button"
                                                    data-url="../public/uploads/<?= e($r['foto_lokasi']) ?>"
                                                    data-lokasi="<?= e($r['nama_lokasi']) ?>"
                                                    onclick="bukaModalFoto(this)"
                                                    class="bg-sky-100 text-sky-800 hover:bg-sky-200 text-xs font-bold px-2.5 py-1.5 rounded-lg transition">
                                                &#128247; Foto
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($r['status_verifikasi'] !== 'Disetujui'): ?>
                                            <button type="button"
                                                    data-id="<?= $r['id_rawan'] ?>"
                                                    data-bencana="<?= $r['id_bencana'] ?>"
                                                    data-lokasi="<?= e($r['nama_lokasi']) ?>"
                                                    data-kerawanan="<?= e($r['tingkat_kerawanan']) ?>"
                                                    data-kk="<?= (int)$r['estimasi_kk_terdampak'] ?>"
                                                    data-keterangan="<?= e($r['keterangan_kondisi']) ?>"
                                                    onclick="bukaModalEdit(this)"
                                                    class="bg-amber-100 text-amber-800 hover:bg-amber-200 text-xs font-bold px-2.5 py-1.5 rounded-lg transition">
                                                Edit
                                            </button>
                                            <a href="?hapus=<?= $r['id_rawan'] ?>"
                                               onclick="return confirm('Yakin ingin menghapus data laporan di lokasi <?= e($r['nama_lokasi']) ?>?')"
                                               class="bg-red-100 text-red-700 hover:bg-red-200 text-xs font-bold px-2.5 py-1.5 rounded-lg transition">
                                                Hapus
                                            </a>
                                        <?php else: ?>
                                            <span class="text-xs text-slate-400 italic">&#128274; Terkunci</span>
                                        <?php endif; ?>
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

    <!-- Modal Pratinjau Foto -->
    <div id="modalFoto" class="fixed inset-0 bg-slate-950/80 hidden items-center justify-center z-50 p-4" onclick="tutupModalFoto()">
        <div class="bg-white rounded-2xl max-w-2xl w-full overflow-hidden shadow-2xl" onclick="event.stopPropagation()">
            <div class="flex justify-between items-center px-5 py-3.5 border-b bg-slate-50">
                <h3 id="judulModalFoto" class="font-extrabold text-sm text-slate-800">Dokumentasi Lapangan</h3>
                <button type="button" onclick="tutupModalFoto()" class="bg-red-600 hover:bg-red-700 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg">
                    &larr; Tutup
                </button>
            </div>
            <div class="p-4 bg-slate-900 flex justify-center">
                <img id="imgModalFoto" src="" alt="Foto Dokumentasi" class="max-h-[75vh] w-auto rounded-lg object-contain">
            </div>
        </div>
    </div>

    <!-- Modal Edit Data Survei -->
    <div id="modalEdit" class="fixed inset-0 bg-slate-950/80 hidden items-center justify-center z-50 p-4" onclick="tutupModalEdit()">
        <div class="bg-white rounded-2xl max-w-lg w-full overflow-hidden shadow-2xl" onclick="event.stopPropagation()">
            <div class="flex justify-between items-center px-5 py-3.5 border-b bg-slate-50">
                <h3 class="font-extrabold text-base text-slate-800">Edit Data Laporan Survei</h3>
                <button type="button" onclick="tutupModalEdit()" class="text-slate-500 hover:text-slate-800 font-bold text-xl">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_rawan" id="editIdRawan">

                <div>
                    <label class="block text-xs font-bold mb-1">Jenis Bencana *</label>
                    <select name="id_bencana" id="editIdBencana" required class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm">
                        <?php foreach ($bencanaList as $b): ?>
                            <option value="<?= $b['id_bencana'] ?>"><?= e($b['nama_bencana']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Nama Lokasi / Dusun / RT-RW *</label>
                    <input type="text" name="nama_lokasi" id="editNamaLokasi" required class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Tingkat Kerawanan *</label>
                        <select name="tingkat_kerawanan" id="editKerawanan" required class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm">
                            <option value="Tinggi">Tinggi</option>
                            <option value="Sedang">Sedang</option>
                            <option value="Rendah">Rendah</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Estimasi KK Terdampak</label>
                        <input type="number" name="estimasi_kk_terdampak" id="editKk" min="0" class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Keterangan Kondisi Lapangan *</label>
                    <textarea name="keterangan_kondisi" id="editKeterangan" rows="3" required class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Ganti Foto Lapangan (Kosongkan jika tidak diganti)</label>
                    <input type="file" name="foto_lokasi" accept="image/*" class="w-full border border-slate-300 rounded-xl px-3 py-1.5 text-sm">
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t">
                    <button type="button" onclick="tutupModalEdit()" class="px-4 py-2 text-xs font-bold bg-slate-200 rounded-xl hover:bg-slate-300">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 text-xs font-bold bg-orange-500 text-white rounded-xl hover:bg-orange-600 shadow">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ duration: 650, once: true, offset: 40 });

        function updateJamTrc() {
            const now = new Date();
            document.getElementById('jamTrc').textContent = now.toLocaleTimeString('id-ID') + ' WIB';
        }
        setInterval(updateJamTrc, 1000);
        updateJamTrc();

        const miniMap = L.map('miniMap').setView([-6.3227, 107.3376], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(miniMap);

        const marker = L.marker([-6.3227, 107.3376], { draggable: true }).addTo(miniMap);
        marker.on('dragend', function() {
            const pos = marker.getLatLng();
            document.getElementById('latInput').value = pos.lat.toFixed(8);
            document.getElementById('lngInput').value = pos.lng.toFixed(8);
        });

        function ambilGPS() {
            if (!navigator.geolocation) return alert("Browser tidak mendukung GPS.");
            navigator.geolocation.getCurrentPosition(pos => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                marker.setLatLng([lat, lng]);
                miniMap.setView([lat, lng], 16);
                document.getElementById('latInput').value = lat.toFixed(8);
                document.getElementById('lngInput').value = lng.toFixed(8);
            }, () => alert("Gagal mengambil lokasi GPS. Pastikan izin lokasi aktif."));
        }

        function previewFoto(input) {
            const box = document.getElementById('boxPreviewFoto');
            const img = document.getElementById('imgPreviewFoto');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    img.src = e.target.result;
                    box.classList.remove('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function filterRiwayat(status, btn) {
            document.querySelectorAll('.tab-trc').forEach(el => {
                el.classList.remove('bg-blue-950', 'text-white', 'shadow-sm');
                el.classList.add('text-slate-700');
            });
            btn.classList.add('bg-blue-950', 'text-white', 'shadow-sm');
            btn.classList.remove('text-slate-700');

            document.querySelectorAll('.baris-trc').forEach(tr => {
                tr.style.display = (status === 'ALL' || tr.dataset.status === status) ? '' : 'none';
            });
        }

        document.getElementById('kecamatanSelect').addEventListener('change', async function() {
            const desaSelect = document.getElementById('desaSelect');
            desaSelect.innerHTML = '<option value="">Memuat...</option>';
            const res = await fetch(`../api/get_desa.php?id_kecamatan=${this.value}`);
            const list = await res.json();
            desaSelect.innerHTML = '<option value="">-- Pilih Desa --</option>';
            list.forEach(d => {
                desaSelect.innerHTML += `<option value="${d.id_desa}">${d.nama_desa}</option>`;
            });
        });

        function bukaModalFoto(btn) {
            document.getElementById('imgModalFoto').src = btn.getAttribute('data-url');
            document.getElementById('judulModalFoto').textContent = 'Foto Lokasi: ' + btn.getAttribute('data-lokasi');
            const modal = document.getElementById('modalFoto');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function tutupModalFoto() {
            const modal = document.getElementById('modalFoto');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.getElementById('imgModalFoto').src = '';
        }

        function bukaModalEdit(btn) {
            document.getElementById('editIdRawan').value = btn.getAttribute('data-id');
            document.getElementById('editIdBencana').value = btn.getAttribute('data-bencana');
            document.getElementById('editNamaLokasi').value = btn.getAttribute('data-lokasi');
            document.getElementById('editKerawanan').value = btn.getAttribute('data-kerawanan');
            document.getElementById('editKk').value = btn.getAttribute('data-kk');
            document.getElementById('editKeterangan').value = btn.getAttribute('data-keterangan');
            const modal = document.getElementById('modalEdit');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function tutupModalEdit() {
            const modal = document.getElementById('modalEdit');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                tutupModalFoto();
                tutupModalEdit();
            }
        });
    </script>
</body>
</html>