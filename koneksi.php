<?php
$host = "sql208.infinityfree.com";      // Biasanya localhost
$user = "if0_41438633";           // Username default XAMPP
$pass = "JGZqbwJpADBelIc";               // Password default XAMPP kosong
$db   = "if0_41438633_uas_mhd_salim";  // Ganti sesuai nama database kamu

$koneksi = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
