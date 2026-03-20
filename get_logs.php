<?php
header('Content-Type: application/json');

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'absensi_db';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die(json_encode([]));
}

$tanggal = date('Y-m-d');

// Ambil log absensi hari ini
$sql = "SELECT a.*, s.nama, s.kelas, s.foto 
        FROM absensi1 a 
        JOIN siswa1 s ON a.nisn = s.nisn 
        WHERE a.tanggal = ? 
        ORDER BY a.id DESC 
        LIMIT 50";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $tanggal);
$stmt->execute();
$result = $stmt->get_result();

$logs = [];
while ($row = $result->fetch_assoc()) {
    // Tentukan aksi berdasarkan jam yang terisi
    if (!empty($row['jam_pulang'])) {
        $row['aksi'] = 'pulang';
        $row['jam'] = $row['jam_pulang'];
    } elseif (!empty($row['jam_masuk'])) {
        $row['aksi'] = 'masuk';
        $row['jam'] = $row['jam_masuk'];
    } else {
        continue; // Skip jika tidak ada jam
    }
    
    $logs[] = $row;
}

echo json_encode($logs);
$conn->close();
?>