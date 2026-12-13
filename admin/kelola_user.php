<?php
require_once '../config/database.php';
require_once '../config/auth.php';
cekLogin('admin');

$pesan = $_SESSION['flash_user'] ?? '';
$error = $_SESSION['flash_user_err'] ?? '';
unset($_SESSION['flash_user'], $_SESSION['flash_user_err']);

// 1. TAMBAH PERSONEL BARU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah_user') {
    $nama     = trim($_POST['nama_lengkap']);
    $nip_nrp  = trim($_POST['nip_nrp']);
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = $_POST['role'] === 'admin' ? 'admin' : 'trc';
    $no_hp    = trim($_POST['no_hp']);

    $cek = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $cek->execute([$username]);

    if ($cek->fetchColumn() > 0) {
        $_SESSION['flash_user_err'] = "Username '$username' sudah digunakan. Silakan pilih username lain.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (nama_lengkap, nip_nrp, username, password, role, no_hp) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nama, $nip_nrp, $username, $password, $role, $no_hp]);
        $_SESSION['flash_user'] = "Akun personel baru ($nama) berhasil ditambahkan.";
    }
    header("Location: kelola_user.php");
    exit;
}

// 2. RESET PASSWORD PERSONEL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'reset_pass') {
    $id_user  = (int) $_POST['id_user'];
    $passBaru = password_hash($_POST['password_baru'], PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
    $stmt->execute([$passBaru, $id_user]);
    $_SESSION['flash_user'] = "Password personel berhasil diperbarui.";
    header("Location: kelola_user.php");
    exit;
}

// 3. HAPUS AKUN PERSONEL
if (isset($_GET['hapus'])) {
    $idHapus = (int) $_GET['hapus'];
    if ($idHapus === (int) $_SESSION['user_id']) {
        $_SESSION['flash_user_err'] = "Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif login.";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id_user = ?");
            $stmt->execute([$idHapus]);
            $_SESSION['flash_user'] = "Akun personel berhasil dihapus.";
        } catch (PDOException $e) {
            $_SESSION['flash_user_err'] = "Akun tidak dapat dihapus karena masih memiliki riwayat laporan survei lapangan.";
        }
    }
    header("Location: kelola_user.php");
    exit;
}

$daftarUser = $pdo->query("SELECT * FROM users ORDER BY role ASC, created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Personel TRC &amp; Admin - BPBD Karawang</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
                    <span class="px-2.5 py-0.5 rounded-md bg-blue-950 text-white text-[10px] font-bold uppercase tracking-wider">Kepegawaian &amp; Akses</span>
                    <h1 class="text-xl md:text-2xl font-extrabold text-slate-900 mt-1">Manajemen Personel TRC &amp; Admin Pusdalops</h1>
                </div>
                <div class="bg-slate-100 border border-slate-200 px-4 py-2 rounded-xl text-xs font-bold text-slate-700">
                    Total Akun Aktif: <?= count($daftarUser) ?> Personel
                </div>
            </div>

            <?php if ($pesan): ?>
                <div class="bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900 px-4 py-3.5 rounded-xl text-sm font-semibold shadow-sm flex justify-between items-center">
                    <span>&#9989; <?= e($pesan) ?></span>
                    <button type="button" onclick="this.parentElement.remove()" class="font-bold text-lg">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-600 text-red-900 px-4 py-3.5 rounded-xl text-sm font-semibold shadow-sm flex justify-between items-center">
                    <span>&#9888; <?= e($error) ?></span>
                    <button type="button" onclick="this.parentElement.remove()" class="font-bold text-lg">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Form Registrasi Personel Baru -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <h2 class="font-extrabold text-base text-slate-900 mb-4">Registrasi Akun Petugas TRC / Admin Baru</h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <input type="hidden" name="aksi" value="tambah_user">

                    <div>
                        <label class="block text-xs font-bold mb-1">Nama Lengkap &amp; Gelar *</label>
                        <input type="text" name="nama_lengkap" required placeholder="Contoh: Ahmad Fauzi (TRC Wilayah II)"
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold mb-1">NIP / NRP Petugas *</label>
                        <input type="text" name="nip_nrp" required placeholder="Contoh: TRC KRW 015 / 1998..."
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold mb-1">Nomor HP / WhatsApp *</label>
                        <input type="text" name="no_hp" required placeholder="0812xxxxxxxx"
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold mb-1">Username Login *</label>
                        <input type="text" name="username" required placeholder="Tanpa spasi (misal: trc_ahmad)"
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold mb-1">Password Awal *</label>
                        <input type="text" name="password" required value="password123"
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold mb-1">Hak Akses / Role *</label>
                        <div class="flex gap-2">
                            <select name="role" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm">
                                <option value="trc">Petugas TRC (Lapangan)</option>
                                <option value="admin">Admin Pusdalops (Verifikator)</option>
                            </select>
                            <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white font-bold px-5 py-2 rounded-xl text-xs whitespace-nowrap shadow transition">
                                + Buat Akun
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Tabel Daftar Akun Personel -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50/70">
                    <h2 class="font-extrabold text-base text-slate-900">Daftar Akun Personel BPBD Karawang</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-100 text-slate-600 text-xs uppercase tracking-wider border-b">
                                <th class="p-4">Nama Personel</th>
                                <th class="p-4">NIP / NRP</th>
                                <th class="p-4">Username &amp; Kontak</th>
                                <th class="p-4">Role</th>
                                <th class="p-4">Reset Password</th>
                                <th class="p-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($daftarUser as $u): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="p-4 font-extrabold text-slate-900"><?= e($u['nama_lengkap']) ?></td>
                                <td class="p-4 text-xs font-mono text-slate-600"><?= e($u['nip_nrp']) ?></td>
                                <td class="p-4 text-xs">
                                    <div class="font-bold text-blue-900">@<?= e($u['username']) ?></div>
                                    <div class="text-slate-500"><?= e($u['no_hp']) ?></div>
                                </td>
                                <td class="p-4">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold uppercase
                                        <?= $u['role'] === 'admin' ? 'bg-blue-100 text-blue-900' : 'bg-orange-100 text-orange-800' ?>">
                                        <?= $u['role'] === 'admin' ? 'Admin Pusdalops' : 'Petugas TRC' ?>
                                    </span>
                                </td>
                                <td class="p-4">
                                    <form method="POST" class="flex gap-1.5 max-w-[210px]">
                                        <input type="hidden" name="aksi" value="reset_pass">
                                        <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">
                                        <input type="text" name="password_baru" required placeholder="Password baru..."
                                               class="border border-slate-300 rounded-lg px-2.5 py-1 text-xs w-full">
                                        <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold px-2.5 py-1 rounded-lg">
                                            Ganti
                                        </button>
                                    </form>
                                </td>
                                <td class="p-4 text-center">
                                    <?php if ((int)$u['id_user'] !== (int)$_SESSION['user_id']): ?>
                                        <a href="?hapus=<?= $u['id_user'] ?>"
                                           onclick="return confirm('Hapus akun personel <?= e($u['nama_lengkap']) ?>?')"
                                           class="inline-block bg-red-100 hover:bg-red-600 text-red-700 hover:text-white text-xs font-bold px-3 py-1.5 rounded-lg transition">
                                            Hapus
                                        </a>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400 italic">Sedang Aktif</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>