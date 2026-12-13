<?php
header('Content-Type: application/json');
require_once '../config/database.php';

$id_kecamatan = $_GET['kecamatan'] ?? '';
$id_desa      = $_GET['desa'] ?? '';
$id_bencana   = $_GET['bencana'] ?? '';
$kerawanan    = $_GET['kerawanan'] ?? '';

$sql = "SELECT w.*, d.nama_desa, k.id_kecamatan, k.nama_kecamatan, 
               jb.nama_bencana, jb.warna_marker
        FROM wilayah_rawan w
        JOIN desa d ON w.id_desa = d.id_desa
        JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
        JOIN jenis_bencana jb ON w.id_bencana = jb.id_bencana
        WHERE w.status_verifikasi = 'Disetujui'";

$params = [];
if ($id_kecamatan !== '') {
    $sql .= " AND k.id_kecamatan = ?";
    $params[] = $id_kecamatan;
}
if ($id_desa !== '') {
    $sql .= " AND d.id_desa = ?";
    $params[] = $id_desa;
}
if ($id_bencana !== '') {
    $sql .= " AND jb.id_bencana = ?";
    $params[] = $id_bencana;
}
if ($kerawanan !== '') {
    $sql .= " AND w.tingkat_kerawanan = ?";
    $params[] = $kerawanan;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$wilayah = $stmt->fetchAll();

// Ambil data posko evakuasi
$stmtPosko = $pdo->query("SELECT p.*, d.nama_desa, k.nama_kecamatan 
                          FROM posko_evakuasi p
                          JOIN desa d ON p.id_desa = d.id_desa
                          JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan");
$posko = $stmtPosko->fetchAll();

echo json_encode([
    'status' => 'success',
    'wilayah_rawan' => $wilayah,
    'posko_evakuasi' => $posko
]);
?>
