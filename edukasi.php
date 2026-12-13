<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$roleAktif = $_SESSION['role'] ?? null;
$linkDashboard = null;
$labelDashboard = '';

if ($roleAktif === 'admin') {
    $linkDashboard = 'admin/dashboard.php';
    $labelDashboard = '← Kembali ke Dashboard Admin';
} elseif ($roleAktif === 'trc') {
    $linkDashboard = 'trc/dashboard.php';
    $labelDashboard = '← Kembali ke Dashboard TRC';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edukasi &amp; Mitigasi Bencana - BPBD Kabupaten Karawang</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800">
    <!-- Navbar Publik -->
    <nav class="bg-blue-950 text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 py-3.5 flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-orange-500 rounded-xl flex items-center justify-center font-extrabold text-sm">BPBD</div>
                <div>
                    <div class="font-bold text-sm md:text-base">BPBD KABUPATEN KARAWANG</div>
                    <div class="text-xs text-blue-200">Pusat Edukasi Mitigasi &amp; Kesiapsiagaan Bencana</div>
                </div>
            </div>
            <div class="flex items-center gap-2 text-xs md:text-sm font-semibold">
                <a href="index.php" class="px-3 py-2 rounded-lg hover:bg-blue-900 transition">Peta Rawan Bencana</a>
                <a href="edukasi.php" class="px-3 py-2 rounded-lg bg-orange-500 text-white">Panduan Mitigasi</a>
                <?php if ($linkDashboard): ?>
                    <a href="<?= $linkDashboard ?>" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow transition">
                        <?= $labelDashboard ?>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="px-3 py-2 rounded-lg bg-blue-800 hover:bg-blue-700 transition">Login Petugas</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Banner Darurat -->
    <section class="bg-gradient-to-r from-blue-900 to-blue-950 text-white py-10 px-4">
        <div class="max-w-6xl mx-auto grid md:grid-cols-3 gap-6 items-center">
            <div class="md:col-span-2 space-y-2">
                <span class="inline-block bg-orange-500 text-xs font-bold px-3 py-1 rounded-full uppercase">Siaga Bencana Karawang</span>
                <h1 class="text-2xl md:text-3xl font-extrabold">Kenali Ancamannya, Kurangi Risikonya</h1>
                <p class="text-sm text-blue-100 leading-relaxed">
                    Panduan praktis kesiapsiagaan menghadapi potensi banjir luapan Sungai Citarum/Cibeet, angin puting beliung, kekeringan, dan tanah longsor di wilayah Kabupaten Karawang.
                </p>
            </div>
            <div class="bg-red-600/95 border border-red-400 rounded-2xl p-5 shadow-lg text-center">
                <div class="text-xs uppercase font-bold tracking-wider text-red-100">Pusdalops PB Karawang 24 Jam</div>
                <div class="text-3xl font-black my-1">112 / (0267) 405252</div>
                <div class="text-xs text-red-100">Hubungi segera saat terjadi keadaan darurat bencana</div>
            </div>
        </div>
    </section>

    <!-- Konten Panduan Interaktif -->
    <main class="max-w-6xl mx-auto px-4 py-8 space-y-8">
        <!-- Kartu Langkah Mitigasi -->
        <div class="grid md:grid-cols-3 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-2xl font-bold">&#127754;</div>
                <h2 class="font-bold text-lg text-slate-800">Saat Menghadapi Banjir</h2>
                <ul class="text-sm text-slate-600 space-y-2 list-disc pl-4">
                    <li>Matikan aliran listrik dari MCB utama dan cabut peralatan elektronik.</li>
                    <li>Amankan dokumen penting dalam plastik kedap air di tempat tinggi.</li>
                    <li>Pantau tinggi muka air dan segera menuju Posko Evakuasi terdekat jika air terus naik.</li>
                </ul>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-2xl font-bold">&#127786;</div>
                <h2 class="font-bold text-lg text-slate-800">Saat Angin Puting Beliung</h2>
                <ul class="text-sm text-slate-600 space-y-2 list-disc pl-4">
                    <li>Masuk ke dalam bangunan permanen yang kokoh dan jauhi jendela kaca.</li>
                    <li>Hindari berteduh di bawah pohon besar, baliho, atau tiang listrik.</li>
                    <li>Jika berada di kendaraan, segera menepi dan cari bangunan terdekat.</li>
                </ul>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-2xl font-bold">&#127890;</div>
                <h2 class="font-bold text-lg text-slate-800">Isi Tas Siaga Bencana</h2>
                <ul class="text-sm text-slate-600 space-y-2 list-disc pl-4">
                    <li>Air minum &amp; makanan tahan lama untuk kebutuhan minimal 3 hari.</li>
                    <li>Kotak P3K, obat-obatan pribadi, masker, dan senter beserta baterai cadangan.</li>
                    <li>Salinan KTP, Kartu Keluarga, surat tanah, serta uang tunai secukupnya.</li>
                </ul>
            </div>
        </div>

        <!-- Checklist Kesiapsiagaan Keluarga -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="flex flex-wrap justify-between items-center gap-2 mb-4">
                <div>
                    <h3 class="font-bold text-lg text-slate-800">Simulasi Checklist Kesiapsiagaan Keluarga Anda</h3>
                    <p class="text-xs text-slate-500">Centang item di bawah untuk mengukur tingkat kesiapan keluarga menghadapi bencana.</p>
                </div>
                <div id="skorSiaga" class="bg-blue-100 text-blue-800 font-bold text-xs px-3 py-1.5 rounded-full">
                    Kesiapan: 0 / 5 (0%)
                </div>
            </div>
            <div class="grid md:grid-cols-2 gap-3 text-sm">
                <label class="flex items-center gap-3 p-3 border rounded-xl hover:bg-slate-50 cursor-pointer">
                    <input type="checkbox" class="cek-siaga w-4 h-4 accent-orange-500" onchange="hitungSiaga()">
                    <span>Mengetahui jalur evakuasi &amp; lokasi titik kumpul aman terdekat</span>
                </label>
                <label class="flex items-center gap-3 p-3 border rounded-xl hover:bg-slate-50 cursor-pointer">
                    <input type="checkbox" class="cek-siaga w-4 h-4 accent-orange-500" onchange="hitungSiaga()">
                    <span>Menyimpan nomor darurat Pusdalops BPBD Karawang di ponsel</span>
                </label>
                <label class="flex items-center gap-3 p-3 border rounded-xl hover:bg-slate-50 cursor-pointer">
                    <input type="checkbox" class="cek-siaga w-4 h-4 accent-orange-500" onchange="hitungSiaga()">
                    <span>Memiliki Tas Siaga Bencana di tempat yang mudah dijangkau</span>
                </label>
                <label class="flex items-center gap-3 p-3 border rounded-xl hover:bg-slate-50 cursor-pointer">
                    <input type="checkbox" class="cek-siaga w-4 h-4 accent-orange-500" onchange="hitungSiaga()">
                    <span>Seluruh anggota keluarga tahu cara mematikan listrik &amp; gas saat darurat</span>
                </label>
                <label class="flex items-center gap-3 p-3 border rounded-xl hover:bg-slate-50 cursor-pointer md:col-span-2">
                    <input type="checkbox" class="cek-siaga w-4 h-4 accent-orange-500" onchange="hitungSiaga()">
                    <span>Rutin membersihkan saluran air / drainase di sekitar lingkungan rumah</span>
                </label>
            </div>
        </div>
    </main>

    <script>
        function hitungSiaga() {
            const total = document.querySelectorAll('.cek-siaga').length;
            const tercentang = document.querySelectorAll('.cek-siaga:checked').length;
            const persen = Math.round((tercentang / total) * 100);
            const badge = document.getElementById('skorSiaga');
            badge.textContent = `Kesiapan: ${tercentang} / ${total} (${persen}%)`;
            badge.className = persen === 100
                ? 'bg-emerald-100 text-emerald-800 font-bold text-xs px-3 py-1.5 rounded-full'
                : 'bg-blue-100 text-blue-800 font-bold text-xs px-3 py-1.5 rounded-full';
        }
    </script>
</body>
</html>