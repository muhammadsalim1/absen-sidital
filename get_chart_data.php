<?php
session_start();
include "koneksi.php";
include "functions.php";

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$periode = $_GET['periode'] ?? 'bulan';
$bulan = date('m');
$tahun = date('Y');

switch($periode) {
    case 'minggu':
        $result = getGrafikMingguan($koneksi);
        break;
    case 'bulan':
        $result = getGrafikBulanan($koneksi, $bulan, $tahun);
        break;
    case 'tahun':
        $result = getGrafikTahunan($koneksi, $tahun);
        break;
    default:
        $result = getGrafikBulanan($koneksi, $bulan, $tahun);
}

echo json_encode($result);
?>