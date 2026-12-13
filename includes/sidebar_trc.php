<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$stmtRev = $pdo->prepare("SELECT COUNT(*) FROM wilayah_rawan WHERE id_petugas = ? AND status_verifikasi = 'Revisi'");
$stmtRev->execute([$_SESSION['user_id']]);
$jmlRevisi = (int) $stmtRev->fetchColumn();
?>
<aside class="w-full md:w-72 bg-slate-900 text-white md:sticky md:top-0 md:h-screen flex-shrink-0 flex flex-col justify-between border-r border-slate-800 shadow-xl z-30">
    <!-- Bagian Atas (Tetap) -->
    <div>
        <div class="p-4 bg-gradient-to-r from-blue-950 to-slate-900 border-b border-slate-800 flex items-center gap-3">
            <div class="w-10 h-10 bg-orange-500 rounded-xl flex items-center justify-center font-black text-xs shadow-lg ring-2 ring-orange-400/40 flex-shrink-0">
                TRC
            </div>
            <div class="overflow-hidden">
                <div class="text-[10px] uppercase tracking-widest text-orange-400 font-bold truncate">BPBD Kab. Karawang</div>
                <div class="font-extrabold text-sm tracking-wide leading-tight">TIM REAKSI CEPAT</div>
                <div class="text-[11px] text-slate-400 truncate">Sistem Survei Lapangan</div>
            </div>
        </div>

        <div class="px-4 py-3 bg-slate-800/60 border-b border-slate-800 flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-orange-600 border border-orange-400 flex items-center justify-center font-bold text-xs text-white flex-shrink-0">
                <?= strtoupper(substr($_SESSION['nama_lengkap'] ?? 'TR', 0, 2)) ?>
            </div>
            <div class="overflow-hidden">
                <div class="text-[10px] text-slate-400">Petugas Bertugas:</div>
                <div class="text-xs font-bold text-white truncate"><?= e($_SESSION['nama_lengkap'] ?? 'Petugas TRC') ?></div>
            </div>
        </div>
    </div>

    <!-- Bagian Tengah: Menu Navigasi -->
    <nav class="p-3 space-y-1 text-sm overflow-y-auto flex-1">
        <div class="text-[10px] uppercase tracking-wider text-slate-500 font-bold px-3 pb-1">Operasional Lapangan</div>

        <a href="dashboard.php"
           class="flex items-center justify-between px-3 py-2 rounded-xl transition <?= $currentPage === 'dashboard.php' ? 'bg-orange-500 text-white font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
            <span class="flex items-center gap-2.5"><span>&#128221;</span> Input &amp; Riwayat Survei</span>
            <?php if ($jmlRevisi > 0): ?>
                <span class="bg-red-600 text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full" title="Laporan Perlu Revisi"><?= $jmlRevisi ?> Revisi</span>
            <?php endif; ?>
        </a>

        <a href="#formSurvei"
           class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition">
            <span>&#128205;</span> Form Titik Rawan Baru
        </a>

        <a href="#riwayatSurvei"
           class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition">
            <span>&#128203;</span> Daftar Laporan Saya
        </a>

        <div class="pt-3 mt-2 border-t border-slate-800 text-[10px] uppercase tracking-wider text-slate-500 font-bold px-3 pb-1">
            Portal Informasi
        </div>

        <a href="../index.php"
           class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition">
            <span>&#127758;</span> Peta Sebaran Publik
        </a>

        <a href="../edukasi.php"
           class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition">
            <span>&#128218;</span> Panduan Mitigasi
        </a>
    </nav>

    <!-- Bagian Bawah: Status & Logout -->
    <div class="p-3.5 border-t border-slate-800 bg-slate-900 space-y-2 mt-auto">
        <div class="text-[11px] text-center text-slate-400">
            GPS &amp; Koneksi: <span class="text-emerald-400 font-bold">&#9679; Siap Kirim</span>
        </div>
        <a href="../logout.php"
           onclick="return confirm('Keluar dari Panel Petugas TRC?')"
           class="block w-full text-center bg-red-600/90 hover:bg-red-600 text-white text-xs font-bold py-2.5 rounded-xl transition shadow">
            Keluar / Logout
        </a>
    </div>
</aside>