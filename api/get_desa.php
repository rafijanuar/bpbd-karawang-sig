<?php
header('Content-Type: application/json');
require_once '../config/database.php';

$id_kecamatan = $_GET['id_kecamatan'] ?? 0;
$stmt = $pdo->prepare("SELECT id_desa, nama_desa FROM desa WHERE id_kecamatan = ? ORDER BY nama_desa ASC");
$stmt->execute([$id_kecamatan]);
echo json_encode($stmt->fetchAll());
?>
