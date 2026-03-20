<?php
header('Content-Type: application/json');

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'absensi_db';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die(json_encode(['masuk' => 0, 'pulang' => 0]));
}

$tanggal = date('Y-m-d');

// Hitung jumlah yang sudah absen masuk
$sql_masuk = "SELECT COUNT(*) as total FROM absensi WHERE tanggal = ? AND jam_masuk IS NOT NULL";
$stmt = $conn->prepare($sql_masuk);
$stmt->bind_param("s", $tanggal);
$stmt->execute();
$masuk = $stmt->get_result()->fetch_assoc()['total'];

// Hitung jumlah yang sudah absen pulang
$sql_pulang = "SELECT COUNT(*) as total FROM absensi WHERE tanggal = ? AND jam_pulang IS NOT NULL";
$stmt = $conn->prepare($sql_pulang);
$stmt->bind_param("s", $tanggal);
$stmt->execute();
$pulang = $stmt->get_result()->fetch_assoc()['total'];

echo json_encode([
    'masuk' => intval($masuk),
    'pulang' => intval($pulang)
]);

$conn->close();
?>