<?php
require_once 'config/database.php';
require_once 'config/auth.php';

$kecamatanList = $pdo->query("SELECT * FROM kecamatan ORDER BY nama_kecamatan ASC")->fetchAll();
$bencanaList   = $pdo->query("SELECT * FROM jenis_bencana ORDER BY nama_bencana ASC")->fetchAll();

// Ambil titik berstatus Kerawanan Tinggi untuk Ticker Peringatan Dini
$titikTinggi = $pdo->query("SELECT w.nama_lokasi, d.nama_desa, k.nama_kecamatan, jb.nama_bencana 
                            FROM wilayah_rawan w
                            JOIN desa d ON w.id_desa = d.id_desa
                            JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
                            JOIN jenis_bencana jb ON w.id_bencana = jb.id_bencana
                            WHERE w.status_verifikasi = 'Disetujui' AND w.tingkat_kerawanan = 'Tinggi'
                            ORDER BY w.tgl_survei DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIG Wilayah Rawan Bencana - BPBD Kabupaten Karawang</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }

        /* Animasi Marquee / Running Ticker Peringatan Dini */
        @keyframes marqueeRun {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
        .animate-ticker {
            display: inline-block;
            white-space: nowrap;
            animation: marqueeRun 28s linear infinite;
        }
        .animate-ticker:hover {
            animation-play-state: paused;
        }

        /* Animasi Stagger untuk Daftar Cepat Sidebar */
        @keyframes staggerFadeUp {
            from {
                opacity: 0;
                transform: translateY(14px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .stagger-item {
            opacity: 0;
            animation: staggerFadeUp 0.5s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 flex flex-col min-h-screen overflow-x-hidden">

    <!-- 1. NAVBAR UTAMA -->
    <header class="bg-blue-950 text-white shadow-lg sticky top-0 z-40 border-b border-blue-900">
        <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 flex items-center justify-center font-black text-base shadow-md ring-2 ring-orange-400/30">
                    BPBD
                </div>
                <div>
                    <h1 class="font-extrabold text-sm sm:text-base md:text-lg leading-tight tracking-tight">
                        SISTEM INFORMASI WILAYAH RAWAN BENCANA
                    </h1>
                    <p class="text-[11px] sm:text-xs text-blue-200">Badan Penanggulangan Bencana Daerah Kabupaten Karawang</p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3">
                <nav class="hidden lg:flex items-center gap-5 text-xs font-bold text-blue-100 mr-2">
                    <a href="#areaPeta" class="hover:text-orange-400 transition">Peta Sebaran</a>
                    <a href="#panduanMitigasi" class="hover:text-orange-400 transition">Edukasi Mitigasi</a>
                    <a href="#kontakDarurat" class="hover:text-orange-400 transition">Kontak Darurat</a>
                </nav>

                <span class="hidden md:inline-flex items-center gap-1.5 text-xs bg-red-600/95 px-3 py-1.5 rounded-full font-bold shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-white animate-ping"></span>
                    Pusdalops: 112 / (0267) 8405677
                </span>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?= $_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'trc/dashboard.php' ?>" 
                       class="bg-orange-500 hover:bg-orange-600 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition shadow">
                        Dashboard (<?= e(strtoupper($_SESSION['role'])) ?>)
                    </a>
                <?php else: ?>
                    <a href="login.php" class="bg-orange-500 hover:bg-orange-600 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition shadow">
                        Login Petugas
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2. TICKER / RUNNING ALERT BAR PERINGATAN DINI -->
        <div class="bg-slate-900 border-t border-blue-900/80 text-xs py-1.5 px-4 overflow-hidden flex items-center gap-3">
            <span class="bg-amber-500 text-slate-950 font-extrabold px-2.5 py-0.5 rounded text-[10px] uppercase tracking-wider flex-shrink-0 z-10">
                &#9888; Info Siaga
            </span>
            <div class="overflow-hidden flex-1">
                <div class="animate-ticker text-slate-200 font-medium">
                    Selamat datang di Portal Resmi Informasi Kebencanaan BPBD Kabupaten Karawang &bull;
                    <?php if (count($titikTinggi) > 0): ?>
                        Status Waspada Tinggi terpantau di:
                        <?php foreach ($titikTinggi as $tt): ?>
                            <strong class="text-orange-400"><?= e($tt['nama_lokasi']) ?> (Desa <?= e($tt['nama_desa']) ?>, Kec. <?= e($tt['nama_kecamatan']) ?> - <?= e($tt['nama_bencana']) ?>)</strong> &bull;
                        <?php endforeach; ?>
                    <?php else: ?>
                        Seluruh wilayah terpantau dalam kondisi terkendali. Laporkan potensi darurat melalui Call Center 112 &bull;
                    <?php endif; ?>
                    Data diperbarui secara real-time oleh Tim Reaksi Cepat (TRC) &amp; Pusdalops BPBD Karawang.
                </div>
            </div>
        </div>
    </header>

    <!-- 3. FILTER BAR WILAYAH & JENIS BENCANA -->
    <section id="areaPeta" data-aos="fade-down" data-aos-duration="600" class="bg-white border-b border-slate-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 py-3.5 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3">
            <select id="filterKecamatan" class="border border-slate-300 rounded-xl px-3 py-2 text-sm bg-slate-50 focus:bg-white focus:outline-none focus:border-blue-900">
                <option value="">-- Semua Kecamatan --</option>
                <?php foreach ($kecamatanList as $k): ?>
                    <option value="<?= $k['id_kecamatan'] ?>"><?= e($k['nama_kecamatan']) ?></option>
                <?php endforeach; ?>
            </select>

            <select id="filterDesa" class="border border-slate-300 rounded-xl px-3 py-2 text-sm bg-slate-50 focus:bg-white focus:outline-none focus:border-blue-900">
                <option value="">-- Semua Desa --</option>
            </select>

            <select id="filterBencana" class="border border-slate-300 rounded-xl px-3 py-2 text-sm bg-slate-50 focus:bg-white focus:outline-none focus:border-blue-900">
                <option value="">-- Semua Jenis Bencana --</option>
                <?php foreach ($bencanaList as $b): ?>
                    <option value="<?= $b['id_bencana'] ?>"><?= e($b['nama_bencana']) ?></option>
                <?php endforeach; ?>
            </select>

            <select id="filterKerawanan" class="border border-slate-300 rounded-xl px-3 py-2 text-sm bg-slate-50 focus:bg-white focus:outline-none focus:border-blue-900">
                <option value="">-- Semua Tingkat Kerawanan --</option>
                <option value="Tinggi">Kerawanan Tinggi</option>
                <option value="Sedang">Kerawanan Sedang</option>
                <option value="Rendah">Kerawanan Rendah</option>
            </select>

            <button onclick="resetFilter()" class="bg-slate-200 hover:bg-slate-300 text-slate-800 rounded-xl px-4 py-2 text-sm font-bold transition">
                Reset Filter
            </button>
        </div>
    </section>

    <!-- 4. AREA PETA INTERAKTIF & SIDEBAR STAGGERED -->
    <section class="max-w-7xl mx-auto w-full px-4 py-5 grid grid-cols-1 lg:grid-cols-4 gap-5">
        <!-- Sidebar Kiri (Staggered Reveal) -->
        <aside class="lg:col-span-1 space-y-4">
            <!-- Kartu 1: Ringkasan Data -->
            <div data-aos="fade-right" data-aos-delay="0" class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="font-extrabold text-xs text-slate-500 uppercase tracking-wider mb-3">Ringkasan Data Publik</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-red-50 border border-red-100 p-3 rounded-xl">
                        <div id="statRawan" class="text-2xl font-black text-red-600">0</div>
                        <div class="text-xs font-semibold text-slate-600">Titik Rawan</div>
                    </div>
                    <div class="bg-sky-50 border border-sky-100 p-3 rounded-xl">
                        <div id="statPosko" class="text-2xl font-black text-sky-600">0</div>
                        <div class="text-xs font-semibold text-slate-600">Posko Siaga</div>
                    </div>
                </div>

                <!-- Tombol Aksi GPS Masyarakat -->
                <button type="button" onclick="cariPoskoDariLokasiSaya()"
                        class="mt-3 w-full bg-blue-950 hover:bg-blue-900 text-white text-xs font-bold py-2.5 px-3 rounded-xl shadow-sm flex items-center justify-center gap-2 transition">
                    <span>&#128225;</span> Posko Terdekat dari Lokasi Saya
                </button>
            </div>

            <!-- Kartu 2: Legenda Peta -->
            <div data-aos="fade-right" data-aos-delay="100" class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
                <h2 class="font-extrabold text-xs text-slate-500 uppercase tracking-wider mb-3">Legenda Peta</h2>
                <ul class="space-y-2 text-xs font-semibold text-slate-700">
                    <li class="flex items-center gap-2.5"><span class="w-3.5 h-3.5 rounded-full bg-red-600 ring-2 ring-red-200 inline-block"></span> Kerawanan Tinggi (Prioritas)</li>
                    <li class="flex items-center gap-2.5"><span class="w-3.5 h-3.5 rounded-full bg-amber-500 ring-2 ring-amber-200 inline-block"></span> Kerawanan Sedang (Waspada)</li>
                    <li class="flex items-center gap-2.5"><span class="w-3.5 h-3.5 rounded-full bg-emerald-600 ring-2 ring-emerald-200 inline-block"></span> Kerawanan Rendah (Siaga)</li>
                    <li class="flex items-center gap-2.5"><span class="w-4 h-4 rounded bg-sky-600 text-white text-[10px] font-bold inline-flex items-center justify-center">P</span> Posko Evakuasi Terdekat</li>
                </ul>
            </div>

            <!-- Kartu 3: Daftar Titik Prioritas (Klik untuk Zoom ke Peta) -->
            <div data-aos="fade-right" data-aos-delay="200" class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
                <div class="flex items-center justify-between mb-2.5">
                    <h2 class="font-extrabold text-xs text-slate-500 uppercase tracking-wider">Titik Rawan Terkini</h2>
                    <span class="text-[10px] font-bold text-blue-800">Klik lokasi</span>
                </div>
                <div id="listCepatLokasi" class="space-y-2 max-h-48 overflow-y-auto pr-1 text-xs">
                    <p class="text-slate-400 italic">Memuat daftar titik...</p>
                </div>
            </div>

            <!-- Kartu Dinamis Rekomendasi Posko Terdekat -->
            <div id="panelPoskoTerdekat" class="hidden bg-gradient-to-br from-sky-900 to-blue-950 text-white p-4 rounded-2xl shadow-lg border border-sky-700">
                <h3 class="font-extrabold text-xs text-sky-300 uppercase tracking-wider mb-1">Rekomendasi Posko Terdekat</h3>
                <div id="detailPoskoTerdekat" class="text-sm space-y-1"></div>
            </div>
        </aside>

        <!-- Kontainer Peta Leaflet -->
        <div data-aos="zoom-in" data-aos-delay="100" class="lg:col-span-3 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden min-h-[540px] relative">
            <div id="map" class="w-full h-full min-h-[540px] z-10"></div>
        </div>
    </section>

    <!-- 5. PANDUAN KESIAPSIAGAAN & MITIGASI (3 KARTU STAGGERED) -->
    <section id="panduanMitigasi" class="bg-white border-t border-slate-200 py-10 px-4 mt-2">
        <div class="max-w-7xl mx-auto space-y-6">
            <div data-aos="fade-up" class="text-center max-w-2xl mx-auto">
                <span class="text-xs font-extrabold uppercase tracking-wider text-orange-600">Edukasi Masyarakat</span>
                <h2 class="text-2xl font-extrabold text-slate-900 mt-1">Langkah Kesiapsiagaan Menghadapi Bencana</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1.5">Panduan ringkas mitigasi banjir, cuaca ekstrem, dan pergerakan tanah di wilayah Kabupaten Karawang.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div data-aos="fade-up" data-aos-delay="0" class="bg-slate-50 border border-slate-200 rounded-2xl p-6 space-y-3">
                    <div class="w-11 h-11 rounded-xl bg-blue-950 text-white flex items-center justify-center font-black text-base shadow">01</div>
                    <h3 class="font-extrabold text-base text-slate-900">Pra-Bencana (Siaga Dini)</h3>
                    <ul class="text-xs text-slate-600 space-y-2 leading-relaxed">
                        <li>&bull; Siapkan <strong>Tas Siaga Bencana</strong> berisi dokumen penting, obat-obatan, senter, dan pakaian ganti.</li>
                        <li>&bull; Bersihkan saluran air/drainase di lingkungan RT/RW sebelum puncak musim hujan.</li>
                        <li>&bull; Simpan nomor darurat Pusdalops BPBD Karawang (<strong>112</strong>).</li>
                    </ul>
                </div>

                <div data-aos="fade-up" data-aos-delay="150" class="bg-slate-50 border border-slate-200 rounded-2xl p-6 space-y-3">
                    <div class="w-11 h-11 rounded-xl bg-orange-500 text-white flex items-center justify-center font-black text-base shadow">02</div>
                    <h3 class="font-extrabold text-base text-slate-900">Saat Terjadi Bencana</h3>
                    <ul class="text-xs text-slate-600 space-y-2 leading-relaxed">
                        <li>&bull; Matikan aliran listrik utama (MCB) dan lepaskan regulator gas sebelum mengungsi.</li>
                        <li>&bull; Ikuti arahan petugas TRC menuju <strong>Posko Evakuasi</strong> terdekat pada peta.</li>
                        <li>&bull; Hindari melintasi arus air deras maupun berteduh di bawah pohon besar/baliho.</li>
                    </ul>
                </div>

                <div data-aos="fade-up" data-aos-delay="300" class="bg-slate-50 border border-slate-200 rounded-2xl p-6 space-y-3">
                    <div class="w-11 h-11 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-black text-base shadow">03</div>
                    <h3 class="font-extrabold text-base text-slate-900">Pasca-Bencana (Pemulihan)</h3>
                    <ul class="text-xs text-slate-600 space-y-2 leading-relaxed">
                        <li>&bull; Pastikan kondisi bangunan aman dari kerusakan struktur atau hewan berbisa sebelum masuk rumah.</li>
                        <li>&bull; Gunakan air bersih untuk kebutuhan konsumsi dan waspadai penyakit pasca-banjir.</li>
                        <li>&bull; Laporkan kerusakan infrastruktur lingkungan kepada aparat desa/TRC setempat.</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- 6. FOOTER RESMI BPBD KARAWANG -->
    <footer id="kontakDarurat" class="bg-slate-950 text-slate-300 border-t border-slate-800 mt-auto">
        <div class="max-w-7xl mx-auto px-4 py-10 grid grid-cols-1 md:grid-cols-3 gap-8 text-xs">
            <div class="space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-orange-500 text-white flex items-center justify-center font-black text-sm">BPBD</div>
                    <div>
                        <div class="font-extrabold text-white text-sm">BPBD Kabupaten Karawang</div>
                        <div class="text-slate-400">Pusat Pengendalian Operasi (Pusdalops)</div>
                    </div>
                </div>
                <p class="text-slate-400 leading-relaxed">
                    Sistem Informasi Geografis Pendataan Wilayah Rawan Bencana sebagai sarana keterbukaan informasi dan percepatan respon darurat masyarakat.
                </p>
            </div>

            <div class="space-y-2.5">
                <h4 class="font-extrabold text-white uppercase tracking-wider">Kontak &amp; Markas Komando</h4>
                <p class="text-slate-400">Jl. Jenderal Ahmad Yani, Nagasari, Kec. Karawang Barat, Kabupaten Karawang, Jawa Barat 41314</p>
                <p>Call Center Darurat: <strong class="text-orange-400">112 / (0267) 8405677</strong></p>
                <p>Layanan Siaga: <span class="text-emerald-400 font-bold">24 Jam Non-Stop</span></p>
            </div>

            <div class="space-y-2.5">
                <h4 class="font-extrabold text-white uppercase tracking-wider">Navigasi Portal</h4>
                <ul class="space-y-1.5 text-slate-400">
                    <li><a href="#areaPeta" class="hover:text-white transition">&rarr; Peta Interaktif Wilayah Rawan</a></li>
                    <li><a href="#panduanMitigasi" class="hover:text-white transition">&rarr; Panduan Kesiapsiagaan Bencana</a></li>
                    <li><a href="login.php" class="text-orange-400 hover:underline font-bold">&rarr; Login Internal (Admin &amp; TRC)</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-slate-900 py-4 px-4 text-center text-[11px] text-slate-500">
            &copy; <?= date('Y') ?> Badan Penanggulangan Bencana Daerah (BPBD) Kabupaten Karawang. Hak Cipta Dilindungi.
        </div>
    </footer>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 650,
            once: true,
            offset: 40
        });

        const map = L.map('map').setView([-6.3227, 107.3376], 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap | BPBD Kab. Karawang'
        }).addTo(map);

        let layerRawan = L.layerGroup().addTo(map);
        let layerPosko = L.layerGroup().addTo(map);
        let layerRute  = L.layerGroup().addTo(map);
        let dataPoskoGlobal = [];

        function getWarnaKerawanan(tingkat) {
            if (tingkat === 'Tinggi') return '#DC2626';
            if (tingkat === 'Sedang') return '#F59E0B';
            return '#16A34A';
        }

        function hitungJarakKm(lat1, lon1, lat2, lon2) {
            const R = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                      Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                      Math.sin(dLon/2) * Math.sin(dLon/2);
            return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
        }

        function cariPoskoDariLokasiSaya() {
            if (!navigator.geolocation) {
                return alert("Browser Anda tidak mendukung fitur deteksi lokasi GPS.");
            }
            navigator.geolocation.getCurrentPosition(pos => {
                const latUser = pos.coords.latitude;
                const lngUser = pos.coords.longitude;
                L.circleMarker([latUser, lngUser], {
                    radius: 8, fillColor: '#2563EB', color: '#ffffff', weight: 2, fillOpacity: 1
                }).addTo(layerRute).bindPopup("<b>Posisi Anda Saat Ini</b>").openPopup();

                cariPoskoTerdekat(latUser, lngUser, "Posisi GPS Anda");
            }, () => {
                alert("Gagal mendeteksi lokasi Anda. Pastikan izin lokasi (GPS) diaktifkan pada browser.");
            });
        }

        function cariPoskoTerdekat(latRawan, lngRawan, namaLokasi) {
            layerRute.clearLayers();
            if (dataPoskoGlobal.length === 0) return;

            let terdekat = null;
            let jarakMin = Infinity;

            dataPoskoGlobal.forEach(p => {
                const d = hitungJarakKm(latRawan, lngRawan, parseFloat(p.latitude), parseFloat(p.longitude));
                if (d < jarakMin) {
                    jarakMin = d;
                    terdekat = p;
                }
            });

            if (terdekat) {
                const poskoLatLng = [parseFloat(terdekat.latitude), parseFloat(terdekat.longitude)];
                L.polyline([[latRawan, lngRawan], poskoLatLng], {
                    color: '#0284C7', weight: 4, dashArray: '8, 8'
                }).addTo(layerRute);

                map.flyTo(poskoLatLng, 14);
                document.getElementById('panelPoskoTerdekat').classList.remove('hidden');
                document.getElementById('detailPoskoTerdekat').innerHTML = `
                    <p class="font-extrabold text-base text-white">${terdekat.nama_posko}</p>
                    <p class="text-xs text-sky-200">${terdekat.alamat_lengkap}</p>
                    <p class="text-xs mt-2">Jarak lurus dari <b>${namaLokasi}</b>: <span class="font-bold text-amber-300">${jarakMin.toFixed(2)} km</span></p>
                    <p class="text-xs">Kapasitas: <b>${terdekat.kapasitas_jiwa} Jiwa</b> (${terdekat.status_posko})</p>
                    <a href="https://www.google.com/maps/dir/?api=1&origin=${latRawan},${lngRawan}&destination=${terdekat.latitude},${terdekat.longitude}" 
                       target="_blank" class="inline-block mt-2 bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold px-3.5 py-2 rounded-xl transition">
                       Buka Rute Google Maps &rarr;
                    </a>
                `;
            }
        }

        async function loadPetaData() {
            const kec = document.getElementById('filterKecamatan').value;
            const desa = document.getElementById('filterDesa').value;
            const benc = document.getElementById('filterBencana').value;
            const ker = document.getElementById('filterKerawanan').value;

            const res = await fetch(`api/get_peta_data.php?kecamatan=${kec}&desa=${desa}&bencana=${benc}&kerawanan=${ker}`);
            const json = await res.json();

            layerRawan.clearLayers();
            layerPosko.clearLayers();
            layerRute.clearLayers();
            dataPoskoGlobal = json.posko_evakuasi;

            document.getElementById('statRawan').innerText = json.wilayah_rawan.length;
            document.getElementById('statPosko').innerText = json.posko_evakuasi.length;

            const listCepat = document.getElementById('listCepatLokasi');
            listCepat.innerHTML = '';

            if (json.wilayah_rawan.length === 0) {
                listCepat.innerHTML = '<p class="text-slate-400 italic">Tidak ada titik sesuai filter.</p>';
            }

            json.wilayah_rawan.forEach((item, index) => {
                const warna = getWarnaKerawanan(item.tingkat_kerawanan);
                const marker = L.circleMarker([item.latitude, item.longitude], {
                    radius: 10, fillColor: warna, color: '#ffffff', weight: 2, opacity: 1, fillOpacity: 0.9
                }).addTo(layerRawan);

                marker.bindPopup(`
                    <div class="w-64 text-xs space-y-1.5">
                        <span class="px-2 py-0.5 rounded text-white font-bold" style="background:${warna}">
                            Kerawanan ${item.tingkat_kerawanan}
                        </span>
                        <h4 class="font-bold text-sm text-slate-900">${item.nama_lokasi}</h4>
                        <p class="text-slate-600">Desa ${item.nama_desa}, Kec. ${item.nama_kecamatan}</p>
                        <p><b>Bencana:</b> ${item.nama_bencana}</p>
                        <p><b>Estimasi Terdampak:</b> ± ${item.estimasi_kk_terdampak} KK</p>
                        <p class="text-slate-600 italic">"${item.keterangan_kondisi}"</p>
                        <button onclick="cariPoskoTerdekat(${item.latitude}, ${item.longitude}, '${item.nama_lokasi.replace(/'/g, "\'")}')"
                                class="w-full mt-2 bg-sky-600 hover:bg-sky-700 text-white font-semibold py-1.5 px-2 rounded">
                            Arahkan ke Posko Terdekat
                        </button>
                    </div>
                `);

                // Batasi maksimal 6 titik teratas di daftar cepat sidebar agar tidak memakan ruang
                if (index < 6) {
                    const btnItem = document.createElement('button');
                    btnItem.type = 'button';
                    btnItem.className = 'stagger-item w-full text-left p-2.5 rounded-xl border border-slate-100 hover:border-blue-300 hover:bg-blue-50/50 transition flex items-start justify-between gap-2';
                    btnItem.style.animationDelay = `${index * 80}ms`;
                    btnItem.onclick = () => {
                        map.flyTo([item.latitude, item.longitude], 15);
                        marker.openPopup();
                    };
                    btnItem.innerHTML = `
                        <div class="overflow-hidden">
                            <div class="font-bold text-slate-800 truncate">${item.nama_lokasi}</div>
                            <div class="text-[11px] text-slate-500 truncate">${item.nama_bencana} &bull; Kec. ${item.nama_kecamatan}</div>
                        </div>
                        <span class="w-2.5 h-2.5 rounded-full mt-1 flex-shrink-0" style="background:${warna}"></span>
                    `;
                    listCepat.appendChild(btnItem);
                }
            });

            json.posko_evakuasi.forEach(p => {
                const poskoIcon = L.divIcon({
                    html: `<div style="background:#0284C7;color:white;width:26px;height:26px;border-radius:6px;display:flex;align-items:center;justify-content:center;border:2px solid white;font-weight:bold;font-size:12px;box-shadow:0 2px 6px rgba(0,0,0,0.25);">P</div>`,
                    className: ''
                });
                L.marker([p.latitude, p.longitude], { icon: poskoIcon })
                    .addTo(layerPosko)
                    .bindPopup(`
                        <div class="text-xs space-y-1">
                            <span class="bg-sky-100 text-sky-800 px-2 py-0.5 rounded font-bold">POSKO EVAKUASI (${p.status_posko})</span>
                            <h4 class="font-bold text-sm">${p.nama_posko}</h4>
                            <p>${p.alamat_lengkap}</p>
                            <p><b>Kapasitas:</b> ${p.kapasitas_jiwa} Jiwa</p>
                            <p><b>Fasilitas:</b> ${p.fasilitas}</p>
                        </div>
                    `);
            });
        }

        document.getElementById('filterKecamatan').addEventListener('change', async function() {
            const desaSelect = document.getElementById('filterDesa');
            desaSelect.innerHTML = '<option value="">-- Semua Desa --</option>';
            if (this.value) {
                const res = await fetch(`api/get_desa.php?id_kecamatan=${this.value}`);
                const list = await res.json();
                list.forEach(d => {
                    desaSelect.innerHTML += `<option value="${d.id_desa}">${d.nama_desa}</option>`;
                });
            }
            loadPetaData();
        });

        ['filterDesa', 'filterBencana', 'filterKerawanan'].forEach(id => {
            document.getElementById(id).addEventListener('change', loadPetaData);
        });

        function resetFilter() {
            document.getElementById('filterKecamatan').value = '';
            document.getElementById('filterDesa').innerHTML = '<option value="">-- Semua Desa --</option>';
            document.getElementById('filterBencana').value = '';
            document.getElementById('filterKerawanan').value = '';
            document.getElementById('panelPoskoTerdekat').classList.add('hidden');
            map.setView([-6.3227, 107.3376], 11);
            loadPetaData();
        }

        loadPetaData();
    </script>
</body>
</html>