<?php
session_start();
include "koneksi.php";
include "functions.php";
date_default_timezone_set('Asia/Jakarta');

// Buat folder uploads/siswa jika belum ada
if (!file_exists('uploads/siswa')) {
    mkdir('uploads/siswa', 0777, true);
}

// Ambil data pengaturan untuk ditampilkan di sidebar
$query_pengaturan = mysqli_query($koneksi, "SELECT * FROM pengaturan WHERE id=1");
$pengaturan = mysqli_fetch_assoc($query_pengaturan);
if(!$pengaturan) {
    $pengaturan = [
        'nama_sekolah' => 'SMP PERGURUAN IRA',
        'logo' => '',
        'alamat' => '',
        'telepon' => '',
        'email' => ''
    ];
}
if (!isset($_SESSION['username'])) {
    header("Location: admin_login.php");
    exit;
}

// ================= FILTER KELAS =================
$kelas_filter = $_GET['kelas'] ?? '';

// ================= UPDATE =================
if(isset($_POST['update'])){
    $id = mysqli_real_escape_string($koneksi, $_POST['id']);
    $nisn = mysqli_real_escape_string($koneksi, $_POST['nisn']);
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $agama = mysqli_real_escape_string($koneksi, $_POST['agama']);
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $jenis_kelamin = mysqli_real_escape_string($koneksi, $_POST['jenis_kelamin']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $tgl_lahir = mysqli_real_escape_string($koneksi, $_POST['tgl_lahir']);
    
    // Cek apakah ada file foto yang diupload
    if (!empty($_FILES['foto']['name'])) {
        // Validasi file
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            // Ambil foto lama untuk dihapus
            $q_foto = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT foto FROM siswa1 WHERE id='$id'"));
            if ($q_foto['foto'] && file_exists("uploads/siswa/".$q_foto['foto'])) {
                unlink("uploads/siswa/".$q_foto['foto']); // Hapus foto lama
            }
            
            // Upload foto baru
            $folder = "uploads/siswa/";
            if (!is_dir($folder)) mkdir($folder, 0777, true);
            
            // Bersihkan nama file
            $foto = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $filename);
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $folder . $foto)) {
                // Update dengan foto baru
                $query = "UPDATE siswa1 SET
                    nisn='$nisn',
                    nama='$nama',
                    agama='$agama',
                    kelas='$kelas',
                    jenis_kelamin='$jenis_kelamin',
                    alamat='$alamat',
                    tgl_lahir='$tgl_lahir',
                    foto='$foto'
                    WHERE id='$id'
                ";
                mysqli_query($koneksi, $query);
            }
        }
    } else {
        // Update tanpa mengubah foto
        $query = "UPDATE siswa1 SET
            nisn='$nisn',
            nama='$nama',
            agama='$agama',
            kelas='$kelas',
            jenis_kelamin='$jenis_kelamin',
            alamat='$alamat',
            tgl_lahir='$tgl_lahir'
            WHERE id='$id'
        ";
        mysqli_query($koneksi, $query);
    }
    
    tambahNotifikasi($koneksi, 'Data Siswa Diupdate', "Data siswa $nama telah diperbarui", 'info');
    header("Location: data_siswa.php?updated=1" . ($kelas_filter ? "&kelas=$kelas_filter" : ""));
    exit;
}

// ================= TAMBAH DATA =================
if (isset($_POST['tambah'])) {
    $nisn = mysqli_real_escape_string($koneksi, $_POST['nisn']);
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $tgl_lahir = mysqli_real_escape_string($koneksi, $_POST['tgl_lahir']);
    $agama = mysqli_real_escape_string($koneksi, $_POST['agama']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $jenis_kelamin = mysqli_real_escape_string($koneksi, $_POST['jenis_kelamin']);

    $foto = "";
    if (!empty($_FILES['foto']['name'])) {
        // Validasi file
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $folder = "uploads/siswa/";
            if (!is_dir($folder)) mkdir($folder, 0777, true);

            // Bersihkan nama file
            $foto = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $filename);
            move_uploaded_file($_FILES['foto']['tmp_name'], $folder . $foto);
        }
    }

    $query = "INSERT INTO siswa1 
        (nisn, nama, tgl_lahir, agama, alamat, kelas, jenis_kelamin, foto)
        VALUES 
        ('$nisn', '$nama', '$tgl_lahir', '$agama', '$alamat', '$kelas', '$jenis_kelamin', '$foto')
    ";
    mysqli_query($koneksi, $query);

    tambahNotifikasi($koneksi, 'Siswa Baru', "Siswa baru $nama telah ditambahkan", 'success');
    header("Location: data_siswa.php?success=1" . ($kelas_filter ? "&kelas=$kelas_filter" : ""));
    exit;
}

// ================= HAPUS =================
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    $q = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT foto, nama FROM siswa1 WHERE id='$id'"));
    if ($q['foto'] && file_exists("uploads/siswa/".$q['foto'])) {
        unlink("uploads/siswa/".$q['foto']);
    }
    mysqli_query($koneksi, "DELETE FROM siswa1 WHERE id='$id'");
    
    tambahNotifikasi($koneksi, 'Data Dihapus', "Data siswa {$q['nama']} telah dihapus", 'warning');
    header("Location: data_siswa.php?deleted=1" . ($kelas_filter ? "&kelas=$kelas_filter" : ""));
    exit;
}

// Query dengan filter kelas
$query = "SELECT * FROM siswa1";
if ($kelas_filter) {
    $query .= " WHERE kelas = '$kelas_filter'";
}
$query .= " ORDER BY id DESC";
$data = mysqli_query($koneksi, $query);

// Hitung statistik
$total_siswa = getTotalSiswa($koneksi);
$total_laki = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa1 WHERE jenis_kelamin='Laki-laki'"))['total'];
$total_perempuan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa1 WHERE jenis_kelamin='Perempuan'"))['total'];

// Ambil daftar kelas untuk filter
$kelas_list = [];
$kelas_query = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM siswa1 WHERE kelas IS NOT NULL AND kelas != '' ORDER BY kelas");
while ($k = mysqli_fetch_assoc($kelas_query)) {
    $kelas_list[] = $k['kelas'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Siswa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        
        body {
            background: #f3f5fdf0;
        }

        /* Sidebar Modern */
        .sidebar {
            width: 280px;
            height: 100vh;
            position: fixed;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: white;
            overflow-y: auto;
            z-index: 10;
        }

        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3px solid #3b82f6;
            padding: 3px;
            margin-bottom: 15px;
        }

        .sidebar-header h3 {
            font-size: 18px;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            font-size: 12px;
            color: #94a3b8;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 25px;
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.3s;
        }

        .menu-item:hover {
            background: rgba(59, 130, 246, 0.1);
            color: white;
        }

        .menu-item.active {
            background: linear-gradient(90deg, #3b82f6, transparent);
            color: white;
            border-left: 4px solid #3b82f6;
        }

        .menu-item i {
            width: 20px;
            font-size: 18px;
        }

        .badge-menu {
            background: #ef4444;
            color: white;
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 10px;
            margin-left: auto;
        }

        /* Topbar */
        .topbar {
            margin-left: 280px;
            background: blue;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 5;
        }

        .page-title {
            font-size: 24px;
            font-weight: 600;
            color: #1e293b;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        /* Tanggal & Jam */
        .datetime-box {
            text-align: right;
            font-size: 14px;
            color: #334155;
        }

        .datetime-box i {
            margin-right: 5px;
        }

        .time {
            margin-top: 3px;
        }

        /* Dropdown User */
        .user-dropdown {
            position: relative;
        }

        .user-btn {
            background: #f1f5f9;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .user-btn:hover {
            background: #e2e8f0;
        }

        .dropdown-menu {
            position: absolute;
            right: 0;
            top: 45px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            width: 160px;
            display: none;
            flex-direction: column;
            overflow: hidden;
            z-index: 100;
        }

        .dropdown-menu a {
            padding: 10px 15px;
            text-decoration: none;
            color: #334155;
            display: block;
            font-size: 14px;
        }

        .dropdown-menu a:hover {
            background: #f1f5f9;
        }

        .show {
            display: flex !important;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 30px;
        }

        /* Alert */
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background: #2563eb;
        }

        .btn-add {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            color: white;
        }

        .btn-add:hover {
            background: #0f172a;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #03070c;
        }

        .card-header h3 {
            color: #1e293b;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-header h3 i {
            color: #020a17;
        }

        /* Table */
        .table-responsive {
            overflow-x: auto;
            border-radius: 17px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        th {
            background: #f8fafc;
            color: #01050a;
            font-weight: 600;
            padding: 12px;
            text-align: left;
            font-size: 13px;
            border-bottom: 2px solid #e2e8f0;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #f1f5f9;
        }

        tr:hover {
            background: #e2f913;
        }

        .action-btns {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .action-btn {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            cursor: pointer;
            border: none;
        }

        .action-btn:hover {
            transform: scale(1.1);
        }

        .btn-detail { background: #3b82f6; }
        .btn-edit { background: #eab308; }
        .btn-delete { background: #ef4444; }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 20px;
            width: 600px;
            max-width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .modal-header h3 {
            color: #1e293b;
            font-size: 20px;
        }

        .close {
            font-size: 28px;
            cursor: pointer;
            color: #94a3b8;
        }

        .close:hover {
            color: #64748b;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #64748b;
            font-size: 13px;
            font-weight: 500;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
        }

        .form-group textarea {
            grid-column: span 2;
            height: 80px;
            resize: vertical;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            transition: all 0.3s;
            grid-column: span 2;
        }

        .btn-submit i {
            margin-right: 8px;
        }

        .btn-save {
            background: #22c55e;
            color: white;
        }

        .btn-update {
            background: #eab308;
            color: white;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Quick Stats */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .quick-stat {
            background: white;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .quick-stat .value {
            font-size: 24px;
            font-weight: bold;
            color: #1e293b;
        }

        .quick-stat .label {
            font-size: 12px;
            color: #64748b;
            margin-top: 5px;
        }

        .info-text {
            color: #64748b;
            font-size: 14px;
            background: #f8fafc;
            padding: 5px 10px;
            border-radius: 20px;
        }

        .text-center {
            text-align: center;
        }

        .foto-thumb {
            width: 60px;
            height: 70px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #0f0e0e;
        }

        .nomor-col {
            width: 60px;
            text-align: center;
        }

        .foto-col {
            width: 10px;
            text-align: center;
        }

        .aksi-col {
            width: 10px;
            text-align: center;
        }

        /* KTP Card */
        .ktp-card {
            display: flex;
            gap: 25px;
            background: linear-gradient(135deg, #1e3a8a, #2563eb);
            color: white;
            padding: 25px;
            border-radius: 20px;
        }

        .ktp-photo {
            width: 130px;
            height: 160px;
            border-radius: 12px;
            object-fit: cover;
            border: 4px solid white;
        }

        .ktp-title {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 15px;
        }

        .ktp-info table {
            min-width: auto;
        }

        .ktp-info td {
            padding: 5px 10px;
            border: none;
            color: white;
        }

        .ktp-info td:first-child {
            font-weight: 500;
            opacity: 0.9;
        }

        /* Filter Info */
        .filter-info {
            background: #e6f7ff;
            border: 1px solid #91d5ff;
            border-radius: 8px;
            padding: 10px 15px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="<?= isset($pengaturan['logo']) && $pengaturan['logo'] ? 'uploads/logo/'.$pengaturan['logo'] : 'logo.png' ?>" alt="Logo">
            <h3><?= htmlspecialchars($pengaturan['nama_sekolah'] ?? 'SMP PERGURUAN IRA') ?></h3>
            <p>Tahun Ajaran <?= getTahunAjaranAktif($koneksi) ?></p>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard_profesional.php" class="menu-item">
                <i class="fas fa-chart-pie"></i> Dashboard
            </a>
            <a href="absensi_siswa.php" class="menu-item">
                <i class="fas fa-fingerprint"></i> Absensi Harian
            </a>
            <a href="data_siswa.php" class="menu-item active">
                <i class="fas fa-users"></i> Data Siswa
            </a>
            <a href="kelas.php" class="menu-item">
                <i class="fas fa-school"></i> Data Kelas
            </a>
            <a href="data_guru.php" class="menu-item">
                <i class="fas fa-user-tie"></i> Data Guru
            </a>
            <a href="izin_sakit.php" class="menu-item">
                <i class="fas fa-notes-medical"></i> Izin & Sakit
                <?php if(getJumlahIzinPending($koneksi) > 0): ?>
                <span class="badge-menu"><?= getJumlahIzinPending($koneksi) ?></span>
                <?php endif; ?>
            </a>
            <a href="rekap_absensi.php" class="menu-item">
                <i class="fas fa-file-alt"></i> Rekap Absensi
            </a>
            <a href="pengaturan_sistem.php" class="menu-item">
                <i class="fas fa-cog"></i> Pengaturan
            </a>
        </div>
    </div>

    <!-- TOPBAR -->
    <div class="topbar">
        <h1 class="page-title">DATA SISWA</h1>

        <div class="topbar-right">
            <!-- Tanggal & Jam -->
            <div class="datetime-box">
                <div class="date">
                    <i class="fas fa-calendar-alt"></i>
                    <?= date('l, d/m/Y'); ?>
                </div>
                <div class="time">
                    <i class="far fa-clock"></i>
                    <span id="jam"></span>
                </div>
            </div>

            <!-- Dropdown User -->
            <div class="user-dropdown">
                <button class="user-btn" onclick="toggleUserMenu()">
                    <i class="fas fa-user-circle"></i>
                    <?= $_SESSION['username'] ?? 'Administrator'; ?>
                    <i class="fas fa-caret-down"></i>
                </button>

                <div class="dropdown-menu" id="userMenu">
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Alert Messages -->
        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Data siswa berhasil ditambahkan!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['updated'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Data siswa berhasil diperbarui!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['deleted'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Data siswa berhasil dihapus!
            </div>
        <?php endif; ?>

        <!-- Filter Info -->
        <?php if($kelas_filter): ?>
        <div class="filter-info">
            <i class="fas fa-filter" style="color: #1890ff;"></i>
            <span>Menampilkan data siswa kelas <strong><?= htmlspecialchars($kelas_filter) ?></strong></span>
            <a href="data_siswa.php" style="margin-left: auto; color: #1890ff; text-decoration: none;">
                <i class="fas fa-times"></i> Reset Filter
            </a>
        </div>
        <?php endif; ?>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-group">
                <input type="text" id="searchInput" placeholder="Cari NISN atau Nama...">
            </div>
            <div class="filter-group">
                <select id="kelasFilter" onchange="filterByKelas(this.value)">
                    <option value="">Semua Kelas</option>
                    <?php
                    foreach($kelas_list as $kls) {
                        $selected = ($kelas_filter == $kls) ? 'selected' : '';
                        echo "<option value=\"$kls\" $selected>$kls</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="filter-group" style="flex: 0 0 auto;">
                <button class="btn btn-primary" onclick="filterData()">
                    <i class="fas fa-search"></i> Cari
                </button>
            </div>
            <div style="flex: 1;"></div>
            <button class="btn btn-add" onclick="openModal()">
                <i class="fas fa-plus"></i> Tambah Siswa
            </button>
        </div>

        <!-- Tabel Data Siswa -->
        <div class="card">
            <div class="card-header">
                <h3>
                    <i class="fas fa-list"></i> 
                    Daftar Siswa 
                    <?php if($kelas_filter): ?>
                        - Kelas <?= htmlspecialchars($kelas_filter) ?>
                    <?php endif; ?>
                </h3>
                <span class="info-text">
                    <i class="fas fa-database"></i> 
                    Total: <?= mysqli_num_rows($data) ?> data
                </span>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th class="nomor-col">No</th>
                            <th>NISN</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Jenis Kelamin</th>
                            <th>Agama</th>
                            <th>Tgl Lahir</th>
                            <th>Alamat</th>
                            <th class="foto-col">Foto</th>
                            <th class="aksi-col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php 
                        $no = 1;
                        if (mysqli_num_rows($data) > 0) {
                            while($s = mysqli_fetch_assoc($data)) { 
                        ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td><?= htmlspecialchars($s['nisn']) ?></td>
                            <td><?= htmlspecialchars($s['nama']) ?></td>
                            <td><?= htmlspecialchars($s['kelas'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($s['jenis_kelamin'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($s['agama'] ?? '-') ?></td>
                            <td><?= $s['tgl_lahir'] ? date('d/m/Y', strtotime($s['tgl_lahir'])) : '-' ?></td>
                            <td><?= htmlspecialchars($s['alamat'] ?? '-') ?></td>
                            <td class="text-center">
                                <?php if($s['foto'] && file_exists("uploads/siswa/".$s['foto'])): ?>
                                    <img src="uploads/siswa/<?= $s['foto'] ?>?t=<?= time() ?>" class="foto-thumb" alt="Foto" onerror="this.onerror=null; this.src='https://via.placeholder.com/50x60?text=Error';">
                                <?php else: ?>
                                    <i class="fas fa-user-circle" style="font-size: 30px; color: #94a3b8;"></i>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="action-btns">
                                    <button class="action-btn btn-detail" onclick='detail(<?= json_encode($s) ?>)' title="Detail">
                                        <i class="fas fa-id-card"></i>
                                    </button>
                                    <button class="action-btn btn-edit" onclick='edit(<?= json_encode($s) ?>)' title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="?hapus=<?= $s['id'] ?><?= $kelas_filter ? '&kelas='.urlencode($kelas_filter) : '' ?>" 
                                       class="action-btn btn-delete" 
                                       onclick="return confirm('Yakin ingin menghapus data <?= htmlspecialchars($s['nama']) ?>?')" 
                                       title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else { 
                        ?>
                        <tr>
                            <td colspan="10" class="text-center" style="color: #94a3b8; padding: 40px;">
                                <i class="fas fa-inbox" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>
                                <?php if($kelas_filter): ?>
                                    Belum ada data siswa untuk kelas <?= htmlspecialchars($kelas_filter) ?>
                                <?php else: ?>
                                    Belum ada data siswa
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL TAMBAH -->
    <div id="modalForm" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle"></i> Tambah Siswa Baru</h3>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            
            <form method="post" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> NISN *</label>
                        <input type="text" name="nisn" placeholder="Masukkan NISN" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nama Lengkap *</label>
                        <input type="text" name="nama" placeholder="Masukkan Nama" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Tanggal Lahir</label>
                        <input type="date" name="tgl_lahir">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-school"></i> Kelas</label>
                        <input type="text" name="kelas" placeholder="Contoh: 7A" value="<?= $kelas_filter ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-venus-mars"></i> Jenis Kelamin</label>
                        <select name="jenis_kelamin">
                            <option value="">- Pilih -</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-pray"></i> Agama</label>
                        <input type="text" name="agama" placeholder="Agama">
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-map-marker-alt"></i> Alamat</label>
                        <textarea name="alamat" placeholder="Alamat lengkap"></textarea>
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-camera"></i> Foto</label>
                        <input type="file" name="foto" accept="image/*">
                        <small style="color: #64748b;">Format: JPG, PNG. Maks: 2MB</small>
                    </div>
                </div>
                
                <button type="submit" name="tambah" class="btn-submit btn-save">
                    <i class="fas fa-save"></i> Simpan Data
                </button>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT (DENGAN UPLOAD FOTO) -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Data Siswa</h3>
                <span class="close" onclick="closeEdit()">&times;</span>
            </div>
            
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="id" id="eId">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> NISN *</label>
                        <input type="text" name="nisn" id="enisn" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nama Lengkap *</label>
                        <input type="text" name="nama" id="enama" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Tanggal Lahir</label>
                        <input type="date" name="tgl_lahir" id="eTgl">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-school"></i> Kelas</label>
                        <input type="text" name="kelas" id="ekelas">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-venus-mars"></i> Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="ejenis_kelamin">
                            <option value="">- Pilih -</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-pray"></i> Agama</label>
                        <input type="text" name="agama" id="eagama">
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-map-marker-alt"></i> Alamat</label>
                        <textarea name="alamat" id="ealamat"></textarea>
                    </div>
                    
                    <!-- TAMBAHAN: Field untuk upload foto -->
                    <div class="form-group full-width">
                        <label><i class="fas fa-camera"></i> Ganti Foto</label>
                        <input type="file" name="foto" accept="image/*">
                        <small style="color: #64748b;">Kosongkan jika tidak ingin mengganti foto</small>
                        <!-- Preview foto lama -->
                        <div id="fotoPreview" style="margin-top: 10px; display: none;">
                            <img id="currentFoto" src="" style="width: 80px; height: 100px; object-fit: cover; border-radius: 8px; border: 2px solid #e2e8f0;">
                            <span style="margin-left: 10px; color: #64748b;">Foto saat ini</span>
                        </div>
                    </div>
                </div>
                
                <button type="submit" name="update" class="btn-submit btn-update">
                    <i class="fas fa-save"></i> Update Data
                </button>
            </form>
        </div>
    </div>

    <!-- MODAL DETAIL -->
    <div id="detailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-id-card"></i> Kartu Data Siswa</h3>
                <span class="close" onclick="closeDetail()">&times;</span>
            </div>
            
            <div class="ktp-card">
                <img id="dFoto" class="ktp-photo" src="https://via.placeholder.com/130x160" alt="Foto">
                
                <div class="ktp-info">
                    <div class="ktp-title">KARTU DATA SISWA</div>
                    <table>
                        <tr><td>NISN</td><td>: <span id="dnisn"></span></td></tr>
                        <tr><td>Nama</td><td>: <span id="dnama"></span></td></tr>
                        <tr><td>Lahir</td><td>: <span id="dtgl"></span></td></tr>
                        <tr><td>Agama</td><td>: <span id="dagama"></span></td></tr>
                        <tr><td>Kelas</td><td>: <span id="dkelas"></span></td></tr>
                        <tr><td>Jenis Kelamin</td><td>: <span id="djenis_kelamin"></span></td></tr>
                        <tr><td>Alamat</td><td>: <span id="dalamat"></span></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // ================= MODAL FUNCTIONS =================
        function openModal() {
            document.getElementById('modalForm').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('modalForm').style.display = 'none';
        }
        
        function closeEdit() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        function closeDetail() {
            document.getElementById('detailModal').style.display = 'none';
        }

        // ================= DETAIL FUNCTION =================
        function detail(d) {
            if (d.foto) {
                document.getElementById('dFoto').src = 'uploads/siswa/' + d.foto + '?t=' + new Date().getTime();
            } else {
                document.getElementById('dFoto').src = 'https://via.placeholder.com/130x160?text=No+Photo';
            }
            
            document.getElementById('dnisn').innerText = d.nisn || '-';
            document.getElementById('dnama').innerText = d.nama || '-';
            document.getElementById('dtgl').innerText = d.tgl_lahir || '-';
            document.getElementById('dagama').innerText = d.agama || '-';
            document.getElementById('dkelas').innerText = d.kelas || '-';
            document.getElementById('djenis_kelamin').innerText = d.jenis_kelamin || '-';
            document.getElementById('dalamat').innerText = d.alamat || '-';
            
            document.getElementById('detailModal').style.display = 'flex';
        }

        // ================= EDIT FUNCTION (DENGAN PREVIEW FOTO) =================
        function edit(d) {
            document.getElementById('eId').value = d.id || '';
            document.getElementById('enisn').value = d.nisn || '';
            document.getElementById('enama').value = d.nama || '';
            document.getElementById('eTgl').value = d.tgl_lahir || '';
            document.getElementById('eagama').value = d.agama || '';
            document.getElementById('ekelas').value = d.kelas || '';
            document.getElementById('ejenis_kelamin').value = d.jenis_kelamin || '';
            document.getElementById('ealamat').value = d.alamat || '';
            
            // Tampilkan preview foto jika ada
            const fotoPreview = document.getElementById('fotoPreview');
            const currentFoto = document.getElementById('currentFoto');
            
            if (d.foto) {
                currentFoto.src = 'uploads/siswa/' + d.foto + '?t=' + new Date().getTime();
                fotoPreview.style.display = 'block';
            } else {
                fotoPreview.style.display = 'none';
            }
            
            document.getElementById('editModal').style.display = 'flex';
        }

        // ================= FILTER FUNCTIONS =================
        function filterData() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('#tableBody tr');
            
            rows.forEach(row => {
                if (row.cells.length > 1) {
                    const nisn = row.cells[1].innerText.toLowerCase();
                    const nama = row.cells[2].innerText.toLowerCase();
                    
                    const matchSearch = nisn.includes(searchText) || nama.includes(searchText);
                    
                    row.style.display = matchSearch ? '' : 'none';
                }
            });
        }

        function filterByKelas(kelas) {
            if (kelas) {
                window.location.href = 'data_siswa.php?kelas=' + encodeURIComponent(kelas);
            } else {
                window.location.href = 'data_siswa.php';
            }
        }

        // ================= SEARCH WITH ENTER =================
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                filterData();
            }
        });
        
        // ================= CLOSE MODAL WHEN CLICKING OUTSIDE =================
        window.onclick = function(e) {
            const modals = ['modalForm', 'editModal', 'detailModal'];
            modals.forEach(id => {
                const modal = document.getElementById(id);
                if (e.target == modal) {
                    modal.style.display = 'none';
                }
            });
        }

        // ================= KEYBOARD SHORTCUT =================
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.getElementById('searchInput').focus();
            }
        });

        function toggleUserMenu() {
            document.getElementById("userMenu").classList.toggle("show");
        }

        // Jam realtime
        setInterval(function() {
            const now = new Date();
            document.getElementById("jam").innerHTML =
                now.toLocaleTimeString('id-ID');
        }, 1000);

        // Click outside to close user menu
        window.addEventListener('click', function(e) {
            if (!e.target.matches('.user-btn')) {
                const dropdowns = document.getElementsByClassName("dropdown-menu");
                for (let i = 0; i < dropdowns.length; i++) {
                    const openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        });
    </script>
</body>
</html>