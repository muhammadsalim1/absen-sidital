<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['username'])) {
    header("HTTP/1.1 401 Unauthorized");
    exit;
}

// Tandai semua notifikasi sebagai telah dibaca
mysqli_query($koneksi, "UPDATE notifikasi SET is_read=1 WHERE is_read=0 OR is_read IS NULL");

header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>