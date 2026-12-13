<?php
session_start();
require_once 'config/database.php';

// Jika sudah login, langsung arahkan ke dashboard sesuai role
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    header("Location: " . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'trc/dashboard.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']      = $user['id_user'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['username']     = $user['username'];
        $_SESSION['role']         = $user['role'];

        if ($user['role'] === 'admin') {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: trc/dashboard.php");
        }
        exit;
    } else {
        $error = "Username atau Password yang Anda masukkan tidak sesuai.";
    }
}

// Ambil statistik singkat dari database untuk ditampilkan di panel kiri
$totalTitik = (int) $pdo->query("SELECT COUNT(*) FROM wilayah_rawan WHERE status_verifikasi = 'Disetujui'")->fetchColumn();
$totalPosko = (int) $pdo->query("SELECT COUNT(*) FROM posko_evakuasi")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Sistem Internal - BPBD Kabupaten Karawang</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }

        /* Tekstur Garis Peta Topografi / Grid Halus */
        .bg-grid-pattern {
            background-image: 
                linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 36px 36px;
        }

        /* Animasi Cahaya Mengambang Lembut */
        @keyframes floatGlow {
            0%, 100% { transform: translateY(0px) scale(1); }
            50% { transform: translateY(-18px) scale(1.05); }
        }
        .animate-glow {
            animation: floatGlow 7s ease-in-out infinite;
        }
        .animate-glow-delay {
            animation: floatGlow 9s ease-in-out 2s infinite;
        }
    </style>
</head>
<body class="min-h-screen bg-slate-950 text-slate-800 flex items-center justify-center p-0 md:p-6 overflow-x-hidden">

    <!-- Container Utama Split-Screen -->
    <div class="w-full max-w-6xl min-h-screen md:min-h-[640px] bg-white md:rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-12 border border-slate-800/60">

        <!-- PANEL KIRI: Identitas Pemerintah & Informasi Command Center -->
        <div data-aos="fade-right" data-aos-duration="800"
             class="lg:col-span-6 bg-gradient-to-br from-slate-950 via-blue-950 to-slate-900 text-white p-8 md:p-12 flex flex-col justify-between relative overflow-hidden bg-grid-pattern">

            <!-- Dekorasi Cahaya Ambient -->
            <div class="w-72 h-72 bg-orange-500/20 rounded-full blur-3xl absolute -top-16 -left-16 animate-glow pointer-events-none"></div>
            <div class="w-80 h-80 bg-blue-500/20 rounded-full blur-3xl absolute -bottom-20 -right-10 animate-glow-delay pointer-events-none"></div>

            <!-- Header Instansi -->
            <div class="relative z-10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 bg-gradient-to-br from-orange-500 to-orange-600 rounded-2xl flex items-center justify-center font-black text-base shadow-lg ring-4 ring-orange-500/20">
                        BPBD
                    </div>
                    <div>
                        <div class="text-[11px] uppercase tracking-widest text-orange-400 font-extrabold">Pemerintah Kab. Karawang</div>
                        <div class="font-extrabold text-base tracking-wide">PUSDALOPS PB</div>
                    </div>
                </div>

                <!-- Indikator Status Siaga Berdenyut -->
                <div class="hidden sm:flex items-center gap-2 bg-white/10 backdrop-blur-md border border-white/15 px-3 py-1.5 rounded-full text-[11px] font-semibold">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                    </span>
                    Siaga 24 Jam
                </div>
            </div>

            <!-- Konten Tengah Hero -->
            <div class="relative z-10 my-10 space-y-5">
                <div class="inline-block px-3 py-1 rounded-lg bg-blue-900/70 border border-blue-700/60 text-blue-200 text-xs font-semibold">
                    Sistem Informasi Geografis Kebencanaan
                </div>
                <h1 class="text-2xl md:text-4xl font-extrabold leading-tight tracking-tight">
                    Portal Kendali Data <span class="text-orange-400">Wilayah Rawan Bencana</span>
                </h1>
                <p class="text-sm text-slate-300 leading-relaxed max-w-md">
                    Platform terintegrasi bagi <strong class="text-white">Admin Pusdalops</strong> dan <strong class="text-white">Tim Reaksi Cepat (TRC)</strong> dalam memetakan, memvalidasi, dan memantau titik kerawanan bencana di Kabupaten Karawang.
                </p>

                <!-- Kartu Statistik Mini Glassmorphism -->
                <div class="grid grid-cols-2 gap-3.5 pt-2 max-w-md">
                    <div class="bg-white/5 backdrop-blur-md border border-white/10 rounded-2xl p-4">
                        <div class="text-2xl font-black text-orange-400"><?= $totalTitik ?></div>
                        <div class="text-xs text-slate-300 mt-0.5">Titik Rawan Tervalidasi</div>
                    </div>
                    <div class="bg-white/5 backdrop-blur-md border border-white/10 rounded-2xl p-4">
                        <div class="text-2xl font-black text-sky-400"><?= $totalPosko ?></div>
                        <div class="text-xs text-slate-300 mt-0.5">Posko Evakuasi Siaga</div>
                    </div>
                </div>
            </div>

            <!-- Footer Panel Kiri -->
            <div class="relative z-10 pt-4 border-t border-white/10 flex flex-wrap justify-between items-center gap-2 text-xs text-slate-400">
                <span>&copy; <?= date('Y') ?> BPBD Kabupaten Karawang</span>
                <span class="font-mono text-[11px] text-slate-400">Call Center Darurat: <strong class="text-white">112</strong></span>
            </div>
        </div>

        <!-- PANEL KANAN: Formulir Login -->
        <div data-aos="fade-left" data-aos-duration="800"
             class="lg:col-span-6 p-8 md:p-14 flex flex-col justify-center bg-white relative">

            <div class="max-w-md w-full mx-auto space-y-7">
                <div>
                    <span class="text-xs font-extrabold uppercase tracking-wider text-orange-600">Autentikasi Petugas</span>
                    <h2 class="text-2xl md:text-3xl font-extrabold text-slate-900 mt-1">Selamat Datang Kembali</h2>
                    <p class="text-sm text-slate-500 mt-1.5">Silakan masuk menggunakan akun resmi Admin Pusdalops atau Petugas Lapangan TRC.</p>
                </div>

                <?php if ($error): ?>
                    <div data-aos="shake" class="bg-red-50 border-l-4 border-red-600 text-red-800 px-4 py-3 rounded-xl text-xs font-semibold flex items-center gap-2.5">
                        <span class="text-base">&#9888;</span>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" id="formLogin" class="space-y-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Username Petugas</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-sm">&#128100;</span>
                            <input type="text" name="username" required autofocus
                                   placeholder="Masukkan username Anda..."
                                   class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-300 rounded-xl text-sm font-medium text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-900/20 focus:border-blue-900 transition">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Kata Sandi / Password</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-sm">&#128274;</span>
                            <input type="password" name="password" id="inputPassword" required
                                   placeholder="Masukkan password..."
                                   class="w-full pl-10 pr-11 py-3 bg-slate-50 border border-slate-300 rounded-xl text-sm font-medium text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-900/20 focus:border-blue-900 transition">
                            <button type="button" onclick="togglePassword()"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-700 text-xs font-bold"
                                    title="Tampilkan / Sembunyikan Password">
                                <span id="ikonMata">&#128065;</span>
                            </button>
                        </div>
                    </div>

                    <button type="submit" id="btnSubmit"
                            class="w-full bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-extrabold py-3.5 rounded-xl shadow-lg shadow-orange-500/25 transition transform active:scale-[0.99] flex items-center justify-center gap-2 text-sm">
                        <span>Masuk ke Sistem</span>
                        <span>&rarr;</span>
                    </button>
                </form>

                <!-- Info Hak Akses & Navigasi Publik -->
                <div class="pt-5 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                    <a href="index.php" class="text-blue-900 hover:text-orange-600 font-bold flex items-center gap-1.5 transition">
                        <span>&larr;</span> Kembali ke Peta Portal Publik
                    </a>
                    <span class="text-slate-400">Akses Terenkripsi &bull; BPBD</span>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ once: true });

        function togglePassword() {
            const input = document.getElementById('inputPassword');
            const ikon  = document.getElementById('ikonMata');
            if (input.type === 'password') {
                input.type = 'text';
                ikon.textContent = '🙈';
            } else {
                input.type = 'password';
                ikon.textContent = '👁';
            }
        }

        document.getElementById('formLogin').addEventListener('submit', function() {
            const btn = document.getElementById('btnSubmit');
            btn.disabled = true;
            btn.innerHTML = `<svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> Memverifikasi Akses...`;
        });
    </script>
</body>
</html>