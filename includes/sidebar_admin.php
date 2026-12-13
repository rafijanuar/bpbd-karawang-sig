<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$jmlPending = (int) $pdo->query("SELECT COUNT(*) FROM wilayah_rawan WHERE status_verifikasi = 'Pending'")->fetchColumn();
?>

<!-- HEADER RINGKAS KHUSUS LAYAR HP (Otomatis Hilang di Laptop/PC) -->
<div class="md:hidden bg-slate-900 text-white px-4 py-3 flex items-center justify-between sticky top-0 z-40 border-b border-slate-800 shadow-md print:hidden">
    <div class="flex items-center gap-2.5">
        <div class="w-9 h-9 bg-orange-500 rounded-xl flex items-center justify-center font-black text-xs shadow">
            BPBD
        </div>
        <div>
            <div class="text-[9px] uppercase tracking-widest text-orange-400 font-bold leading-none">Pemkab Karawang</div>
            <div class="font-extrabold text-sm leading-tight">PUSDALOPS PB</div>
        </div>
    </div>

    <button type="button" onclick="toggleSidebarAdmin()"
            class="flex items-center gap-2 bg-slate-800 hover:bg-slate-700 border border-slate-700 px-3 py-2 rounded-xl text-xs font-bold transition">
        <?php if ($jmlPending > 0): ?>
            <span class="bg-red-600 text-white text-[10px] font-extrabold px-1.5 py-0.5 rounded-full"><?= $jmlPending ?></span>
        <?php endif; ?>
        <span>&#9776; Menu</span>
    </button>
</div>

<!-- BACKDROP GELAP SAAT MENU DIBUKA DI HP -->
<div id="backdropAdmin" onclick="toggleSidebarAdmin()"
     class="fixed inset-0 bg-slate-950/70 z-40 hidden md:hidden backdrop-blur-xs transition-opacity"></div>

<!-- SIDEBAR UTAMA (Drawer Geser di HP, Tetap Sticky di Laptop/PC) -->
<aside id="sidebarAdmin"
       class="fixed inset-y-0 left-0 z-50 w-72 bg-slate-900 text-white transform -translate-x-full transition-transform duration-300 ease-in-out
              md:translate-x-0 md:sticky md:top-0 md:h-screen flex-shrink-0 flex flex-col justify-between border-r border-slate-800 shadow-2xl md:shadow-xl print:hidden">
    
    <!-- Bagian Atas (Identitas & Profil) -->
    <div>
        <div class="p-4 bg-gradient-to-r from-blue-950 to-slate-900 border-b border-slate-800 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 overflow-hidden">
                <div class="w-10 h-10 bg-orange-500 rounded-xl flex items-center justify-center font-black text-xs shadow-lg ring-2 ring-orange-400/40 flex-shrink-0">
                    BPBD
                </div>
                <div class="overflow-hidden">
                    <div class="text-[10px] uppercase tracking-widest text-orange-400 font-bold truncate">Pemerintah Kab. Karawang</div>
                    <div class="font-extrabold text-sm tracking-wide leading-tight">PUSDALOPS PB</div>
                    <div class="text-[11px] text-slate-400 truncate">Sistem Informasi Geografis</div>
                </div>
            </div>

            <!-- Tombol Tutup Khusus HP -->
            <button type="button" onclick="toggleSidebarAdmin()" class="md:hidden text-slate-400 hover:text-white text-xl font-bold px-1">
                &times;
            </button>
        </div>

        <div class="px-4 py-3 bg-slate-800/60 border-b border-slate-800 flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-blue-800 border border-blue-600 flex items-center justify-center font-bold text-xs text-blue-100 flex-shrink-0">
                <?= strtoupper(substr($_SESSION['nama_lengkap'] ?? 'AD', 0, 2)) ?>
            </div>
            <div class="overflow-hidden">
                <div class="text-[10px] text-slate-400">Verifikator Aktif:</div>
                <div class="text-xs font-bold text-white truncate"><?= e($_SESSION['nama_lengkap'] ?? 'Admin Pusdalops') ?></div>
            </div>
        </div>
    </div>

    <!-- Bagian Tengah: Daftar Menu -->
    <nav class="p-3 space-y-1 text-sm overflow-y-auto flex-1">
        <div class="text-[10px] uppercase tracking-wider text-slate-500 font-bold px-3 pb-1">Pusat Kendali</div>

        <a href="dashboard.php"
           class="flex items-center justify-between px-3 py-2.5 rounded-xl transition <?= $currentPage === 'dashboard.php' ? 'bg-orange-500 text-white font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
            <span class="flex items-center gap-2.5"><span>&#128202;</span> Command Center</span>
            <?php if ($jmlPending > 0): ?>
                <span class="bg-red-600 text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full"><?= $jmlPending ?></span>
            <?php endif; ?>
        </a>

        <a href="posko.php"
           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition <?= $currentPage === 'posko.php' ? 'bg-orange-500 text-white font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
            <span>&#9978;</span> Posko Evakuasi
        </a>

        <a href="kelola_user.php"
           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition <?= $currentPage === 'kelola_user.php' ? 'bg-orange-500 text-white font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
            <span>&#128101;</span> Personel TRC &amp; Admin
        </a>

        <button type="button" onclick="window.print()"
           class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition text-left">
            <span>&#128424;</span> Cetak Rekap Laporan
        </button>

        <div class="pt-3 mt-2 border-t border-slate-800 text-[10px] uppercase tracking-wider text-slate-500 font-bold px-3 pb-1">
            Portal Publik
        </div>

        <a href="../index.php"
           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition">
            <span>&#127758;</span> Peta Sebaran Publik
        </a>

        <a href="../edukasi.php"
           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition">
            <span>&#128218;</span> Edukasi Mitigasi
        </a>
    </nav>

    <!-- Bagian Bawah: Status & Logout -->
    <div class="p-3.5 border-t border-slate-800 bg-slate-900 space-y-2 mt-auto">
        <div class="text-[11px] text-center text-slate-400">
            Status Server: <span class="text-emerald-400 font-bold">&#9679; Siaga 24 Jam</span>
        </div>
        <a href="../logout.php"
           onclick="return confirm('Keluar dari Panel Admin Pusdalops?')"
           class="block w-full text-center bg-red-600/90 hover:bg-red-600 text-white text-xs font-bold py-2.5 rounded-xl transition shadow">
            Keluar / Logout
        </a>
    </div>
</aside>

<script>
    function toggleSidebarAdmin() {
        const sidebar  = document.getElementById('sidebarAdmin');
        const backdrop = document.getElementById('backdropAdmin');
        sidebar.classList.toggle('-translate-x-full');
        backdrop.classList.toggle('hidden');
    }
</script>