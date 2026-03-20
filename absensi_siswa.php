<?php
session_start();
include "koneksi.php";
include "functions.php";
date_default_timezone_set('Asia/Jakarta');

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

$tanggal_hari_ini = date('Y-m-d');
$tabel = "absensi1";
$nisn_get = $_GET['nisn'] ?? '';
$kelas_filter = $_GET['kelas'] ?? '';

// Ambil data siswa untuk dropdown dengan filter kelas
$siswa_query = "SELECT nisn, nama, kelas FROM siswa1 ORDER BY kelas, nama";
$siswa_list = mysqli_query($koneksi, $siswa_query);

// Ambil data siswa dengan filter kelas jika ada
if ($kelas_filter) {
    $siswa_filtered = mysqli_query($koneksi, "SELECT nisn, nama, kelas FROM siswa1 WHERE kelas='$kelas_filter' ORDER BY nama");
} else {
    $siswa_filtered = $siswa_list;
}

$siswa = null;
if ($nisn_get) {
    $siswa = mysqli_fetch_assoc(
        mysqli_query($koneksi,"
            SELECT nisn, nama, foto, kelas 
            FROM siswa1 
            WHERE nisn='$nisn_get'
        ")
    );
}

$log = [];
if ($nisn_get) {
    $log = mysqli_query($koneksi,"
        SELECT status, tanggal, jam_masuk, jam_pulang
        FROM absensi1 
        WHERE nisn='$nisn_get'
        ORDER BY id DESC
        LIMIT 5
    ");
}

/* ================= TAMBAH DATA ================= */
if (isset($_POST['simpan'])) {
    $nisn = $_POST['nisn'];
    $nama = $_POST['nama'];
    $status = $_POST['status'];
    $tanggal = $_POST['tanggal'];
    $jam_masuk = $_POST['jam_masuk'] ?: NULL;
    $jam_pulang = $_POST['jam_pulang'] ?: NULL;
    
    // Cek apakah siswa dengan NISN tersebut ada
    $cek_siswa = mysqli_query($koneksi, "SELECT * FROM siswa1 WHERE nisn='$nisn'");
    if (mysqli_num_rows($cek_siswa) == 0) {
        $error = "Siswa dengan NISN $nisn tidak ditemukan di database!";
    } else {
        // Cek apakah sudah ada absensi untuk tanggal tersebut
        $cek_absensi = mysqli_query($koneksi, "SELECT * FROM $tabel WHERE nisn='$nisn' AND tanggal='$tanggal'");
        if (mysqli_num_rows($cek_absensi) > 0) {
            $error = "Siswa sudah memiliki absensi untuk tanggal $tanggal!";
        } else {
            $query = "INSERT INTO $tabel (nisn, nama, status, tanggal, jam_masuk, jam_pulang) 
                      VALUES ('$nisn', '$nama', '$status', '$tanggal', " . 
                      ($jam_masuk ? "'$jam_masuk'" : "NULL") . ", " . 
                      ($jam_pulang ? "'$jam_pulang'" : "NULL") . ")";
            
            if (mysqli_query($koneksi, $query)) {
                tambahNotifikasi($koneksi, 'Absensi Baru', 
                                 "Absensi atas nama $nama telah ditambahkan", 'success');
                header("Location: absensi_siswa.php?success=1" . ($kelas_filter ? "&kelas=$kelas_filter" : ""));
                exit;
            } else {
                $error = "Error: " . mysqli_error($koneksi);
            }
        }
    }
}

/* ================= HAPUS ================= */
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $data_hapus = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama FROM $tabel WHERE id='$id'"));
    
    if (mysqli_query($koneksi, "DELETE FROM $tabel WHERE id='$id'")) {
        tambahNotifikasi($koneksi, 'Data Dihapus', 
                         "Data absensi {$data_hapus['nama']} telah dihapus", 'warning');
        header("Location: absensi_siswa.php?deleted=1" . ($kelas_filter ? "&kelas=$kelas_filter" : ""));
        exit;
    }
}

/* ================= EDIT ================= */
$edit = null;
if (isset($_GET['edit'])) {
    $edit = mysqli_fetch_assoc(
        mysqli_query($koneksi, "SELECT * FROM $tabel WHERE id='$_GET[edit]'")
    );
}

/* ================= UPDATE ================= */
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $nisn = $_POST['nisn'];
    $nama = $_POST['nama'];
    $status = $_POST['status'];
    $tanggal = $_POST['tanggal'];
    $jam_masuk = $_POST['jam_masuk'] ?: NULL;
    $jam_pulang = $_POST['jam_pulang'] ?: NULL;
    
    // Cek apakah siswa dengan NISN tersebut ada
    $cek_siswa = mysqli_query($koneksi, "SELECT * FROM siswa1 WHERE nisn='$nisn'");
    if (mysqli_num_rows($cek_siswa) == 0) {
        $error = "Siswa dengan NISN $nisn tidak ditemukan di database!";
    } else {
        // Cek duplikat kecuali data sendiri
        $cek_absensi = mysqli_query($koneksi, 
            "SELECT * FROM $tabel WHERE nisn='$nisn' AND tanggal='$tanggal' AND id != '$id'");
        
        if (mysqli_num_rows($cek_absensi) > 0) {
            $error = "Siswa sudah memiliki absensi untuk tanggal $tanggal!";
        } else {
            $query = "UPDATE $tabel SET 
                      nisn='$nisn',
                      nama='$nama',
                      status='$status',
                      tanggal='$tanggal',
                      jam_masuk=" . ($jam_masuk ? "'$jam_masuk'" : "NULL") . ",
                      jam_pulang=" . ($jam_pulang ? "'$jam_pulang'" : "NULL") . "
                      WHERE id='$id'";
            
            if (mysqli_query($koneksi, $query)) {
                tambahNotifikasi($koneksi, 'Data Diupdate', 
                                 "Data absensi $nama telah diperbarui", 'info');
                header("Location: absensi_siswa.php?updated=1" . ($kelas_filter ? "&kelas=$kelas_filter" : ""));
                exit;
            } else {
                $error = "Error: " . mysqli_error($koneksi);
            }
        }
    }
}

/* ================= PENCARIAN ================= */
$keyword = $_GET['cari'] ?? '';
$tanggal_filter = $_GET['tanggal'] ?? $tanggal_hari_ini;

$where = "WHERE a.tanggal = '$tanggal_filter'";

if ($keyword != '') {
    $where .= " AND (a.nisn LIKE '%$keyword%' OR a.nama LIKE '%$keyword%')";
}

if ($kelas_filter != '') {
    $where .= " AND s.kelas = '$kelas_filter'";
}

// Query dengan JOIN ke siswa1 untuk mendapatkan kelas
$data = mysqli_query($koneksi,"
    SELECT a.*, s.kelas 
    FROM $tabel a
    JOIN siswa1 s ON s.nisn = a.nisn
    $where
    ORDER BY a.jam_masuk DESC, a.id DESC
");

/* ================= AMBIL DATA KELAS ================= */
// Ambil daftar semua kelas dari database
$kelas_list = [];
$kelas_query = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM siswa1 WHERE kelas IS NOT NULL AND kelas != '' ORDER BY kelas");
while ($k = mysqli_fetch_assoc($kelas_query)) {
    $kelas_list[] = $k['kelas'];
}

// Jika tidak ada data kelas, buat daftar kelas default
if (empty($kelas_list)) {
    $kelas_list = [
        '7A', '7B', '7C', '7D',
        '8A', '8B', '8C', '8D',
        '9A', '9B', '9C', '9D'
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Absensi Siswa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            transition: all 0.3s;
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
            position: relative;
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

        .btn-success {
            background: #22c55e;
            color: white;
        }

        .btn-success:hover {
            background: #16a34a;
        }

        .btn-warning {
            background: #eab308;
            color: white;
        }

        .btn-warning:hover {
            background: #ca8a04;
        }

        .btn-excel {
            background: #10b981;
            color: white;
        }

        .btn-excel:hover {
            background: #059669;
        }

        .btn-print {
            background: #8b5cf6;
            color: white;
        }

        .btn-print:hover {
            background: #7c3aed;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-left: auto;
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
            border-bottom: 2px solid #000408;
        }

        .card-header h3 {
            color: #1e293b;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-header h3 i {
            color: #3b82f6;
        }

        /* Class Filter Buttons */
        .class-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
            padding: 15px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .class-btn {
            padding: 8px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            background: white;
            color: #64748b;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .class-btn:hover {
            background: #f1f5f9;
            border-color: #3b82f6;
            transform: translateY(-2px);
        }

        .class-btn.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .class-btn.all {
            background: #1e293b;
            color: white;
            border-color: #1e293b;
        }

        .class-btn.all:hover {
            background: #0f172a;
        }

        /* Table */
        .table-responsive {
            overflow-x: auto;
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        th {
            background: #f8fafc;
            color: #01050b;
            font-weight: 600;
            padding: 15px;
            text-align: left;
            font-size: 13px;
            border-bottom: 2px solid #e2e8f0;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #f1f5f9;
        }

        tr:hover {
            background: #e2f913;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
            text-align: center;
            min-width: 70px;
        }

        .badge-hadir { background: #dcfce7; color: #166534; }
        .badge-izin { background: #dbeafe; color: #1e40af; }
        .badge-sakit { background: #fef9c3; color: #854d0e; }
        .badge-alpa { background: #fee2e2; color: #991b1b; }

        .action-btns {
            display: flex;
            gap: 8px;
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
        }

        .action-btn:hover {
            transform: scale(1.1);
        }

        .btn-edit { background: #eab308; }
        .btn-delete { background: #ef4444; }

        /* Student Profile */
        .student-profile {
            display: flex;
            gap: 20px;
            align-items: center;
            margin-bottom: 20px;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 16px;
            color: white;
        }

        .student-photo {
            width: 100px;
            height: 120px;
            border-radius: 12px;
            object-fit: cover;
            border: 4px solid white;
        }

        .student-info h4 {
            font-size: 20px;
            margin-bottom: 5px;
        }

        .student-info p {
            opacity: 0.9;
            margin: 3px 0;
        }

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
            width: 500px;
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #64748b;
            font-size: 13px;
            font-weight: 500;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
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

        .nomor-col {
            width: 60px;
            text-align: center;
        }

        .aksi-col {
            width: 100px;
            text-align: center;
        }

        .status-col {
            width: 100px;
        }

        .jam-col {
            width: 80px;
        }

        /* Export Buttons */
        .export-section {
            display: flex;
            gap: 10px;
            margin-left: auto;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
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
            <a href="absensi_siswa.php" class="menu-item active">
                <i class="fas fa-fingerprint"></i> Absensi Harian
            </a>
            <a href="data_siswa.php" class="menu-item">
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
        <h1 class="page-title">ABSENSI SISWA</h1>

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
                <i class="fas fa-check-circle"></i> Data absensi berhasil ditambahkan!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['updated'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Data absensi berhasil diperbarui!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['deleted'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Data absensi berhasil dihapus!
            </div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-group">
                <input type="text" id="searchInput" placeholder="Cari NISN atau Nama..." value="<?= htmlspecialchars($keyword) ?>">
            </div>
            <div class="filter-group">
                <input type="date" id="tanggalFilter" value="<?= $tanggal_filter ?>">
            </div>
            <div class="filter-group">
                <select id="kelasFilter" onchange="filterByKelas()">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($kelas_list as $kls): ?>
                    <option value="<?= $kls ?>" <?= ($kelas_filter == $kls) ? 'selected' : '' ?>>
                        Kelas <?= $kls ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group" style="flex: 0 0 auto;">
                <button class="btn btn-primary" onclick="filterData()">
                    <i class="fas fa-search"></i> Cari
                </button>
            </div>
            <div class="export-section">
                <button class="btn btn-excel" onclick="exportToExcel()">
                    <i class="fas fa-file-excel"></i> Excel
                </button>
                <button class="btn btn-print" onclick="printData()">
                    <i class="fas fa-print"></i> Cetak
                </button>
                <button class="btn btn-add" onclick="openModal()">
                    <i class="fas fa-plus"></i> Tambah
                </button>
            </div>
        </div>

        <!-- Class Filter Buttons -->
        <div class="class-filter">
            <a href="absensi_siswa.php?tanggal=<?= $tanggal_filter ?>" 
               class="class-btn <?= !$kelas_filter ? 'active' : '' ?>">
                <i class="fas fa-users"></i> Semua Kelas
            </a>
            <?php 
            // Kelas 7
            for($i = 1; $i <= 4; $i++): 
                $kelas = "7" . chr(64 + $i); // 7A, 7B, 7C, 7D
            ?>
            <a href="absensi_siswa.php?kelas=<?= $kelas ?>&tanggal=<?= $tanggal_filter ?>" 
               class="class-btn <?= ($kelas_filter == $kelas) ? 'active' : '' ?>">
                Kelas <?= $kelas ?>
            </a>
            <?php endfor; ?>
            
            <?php for($i = 1; $i <= 4; $i++): 
                $kelas = "8" . chr(64 + $i); // 8A, 8B, 8C, 8D
            ?>
            <a href="absensi_siswa.php?kelas=<?= $kelas ?>&tanggal=<?= $tanggal_filter ?>" 
               class="class-btn <?= ($kelas_filter == $kelas) ? 'active' : '' ?>">
                Kelas <?= $kelas ?>
            </a>
            <?php endfor; ?>
            
            <?php for($i = 1; $i <= 4; $i++): 
                $kelas = "9" . chr(64 + $i); // 9A, 9B, 9C, 9D
            ?>
            <a href="absensi_siswa.php?kelas=<?= $kelas ?>&tanggal=<?= $tanggal_filter ?>" 
               class="class-btn <?= ($kelas_filter == $kelas) ? 'active' : '' ?>">
                Kelas <?= $kelas ?>
            </a>
            <?php endfor; ?>
        </div>
    
        <!-- Daftar Absensi -->
        <div class="card">
            <div class="card-header">
                <h3>
                    <i class="fas fa-list"></i> 
                    Daftar Absensi <?= date('d/m/Y', strtotime($tanggal_filter)) ?>
                    <?php if($kelas_filter): ?>
                        - Kelas <?= $kelas_filter ?>
                    <?php endif; ?>
                </h3>
                <span class="info-text"><i class="fas fa-database"></i> Total: <?= mysqli_num_rows($data) ?> data</span>
            </div>
            
            <div class="table-responsive">
                <table id="dataTable">
                    <thead>
                        <tr>
                            <th class="nomor-col">No</th>
                            <th>NISN</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th class="status-col">Status</th>
                            <th>Tanggal</th>
                            <th class="jam-col">Masuk</th>
                            <th class="jam-col">Pulang</th>
                            <th class="aksi-col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        if (mysqli_num_rows($data) > 0) {
                            while($a = mysqli_fetch_assoc($data)) { 
                        ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td><?= htmlspecialchars($a['nisn']) ?></td>
                            <td><?= htmlspecialchars($a['nama']) ?></td>
                            <td><?= htmlspecialchars($a['kelas'] ?? '-') ?></td>
                            <td>
                                <span class="badge badge-<?= strtolower($a['status']) ?>">
                                    <?= $a['status'] ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($a['tanggal'])) ?></td>
                            <td class="text-center"><?= $a['jam_masuk'] ? substr($a['jam_masuk'], 0, 5) : '-' ?></td>
                            <td class="text-center"><?= $a['jam_pulang'] ? substr($a['jam_pulang'], 0, 5) : '-' ?></td>
                            <td class="text-center">
                                <div class="action-btns" style="justify-content: center;">
                                    <a href="?edit=<?= $a['id'] ?>&cari=<?= urlencode($keyword) ?>&tanggal=<?= $tanggal_filter ?><?= $kelas_filter ? '&kelas='.urlencode($kelas_filter) : '' ?>" 
                                       class="action-btn btn-edit" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?hapus=<?= $a['id'] ?>&cari=<?= urlencode($keyword) ?>&tanggal=<?= $tanggal_filter ?><?= $kelas_filter ? '&kelas='.urlencode($kelas_filter) : '' ?>" 
                                       class="action-btn btn-delete" 
                                       onclick="return confirm('Yakin ingin menghapus data ini?')" 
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
                            <td colspan="9" class="text-center" style="color: #94a3b8; padding: 40px;">
                                <i class="fas fa-inbox" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>
                                Belum ada data absensi untuk tanggal ini
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL FORM -->
    <div id="modalForm" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas <?= $edit ? 'fa-edit' : 'fa-plus-circle' ?>"></i> 
                    <?= $edit ? 'Edit Absensi' : 'Tambah Absensi' ?>
                </h3>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            
            <form method="post">
                <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
                
                <div class="form-group">
                    <label><i class="fas fa-id-card"></i> NISN</label>
                    <select name="nisn" id="nisnSelect" required onchange="loadNamaSiswa()">
                        <option value="">- Pilih NISN -</option>
                        <?php 
                        mysqli_data_seek($siswa_filtered, 0);
                        while($s = mysqli_fetch_assoc($siswa_filtered)) { 
                        ?>
                        <option value="<?= $s['nisn'] ?>" 
                                data-nama="<?= htmlspecialchars($s['nama']) ?>"
                                data-kelas="<?= htmlspecialchars($s['kelas']) ?>"
                                <?= ($edit && $edit['nisn'] == $s['nisn']) ? 'selected' : '' ?>>
                            <?= $s['nisn'] ?> - <?= htmlspecialchars($s['nama']) ?> (Kelas <?= $s['kelas'] ?>)
                        </option>
                        <?php } ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nama Lengkap</label>
                    <input type="text" name="nama" id="namaInput" placeholder="Nama akan terisi otomatis" 
                           readonly required value="<?= $edit['nama'] ?? '' ?>">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Status Absensi</label>
                    <select name="status" required>
                        <option value="">- Pilih Status -</option>
                        <?php 
                        $status_list = ['Hadir', 'Izin', 'Sakit', 'Alpa'];
                        foreach($status_list as $s) { 
                        ?>
                        <option value="<?= $s ?>" <?= ($edit && $edit['status'] == $s) ? 'selected' : '' ?>>
                            <?= $s ?>
                        </option>
                        <?php } ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Tanggal</label>
                    <input type="date" name="tanggal" value="<?= $edit['tanggal'] ?? $tanggal_hari_ini ?>" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Jam Masuk</label>
                    <input type="time" name="jam_masuk" value="<?= $edit['jam_masuk'] ?? '' ?>">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Jam Pulang</label>
                    <input type="time" name="jam_pulang" value="<?= $edit['jam_pulang'] ?? '' ?>">
                </div>
                
                <?php if($edit) { ?>
                <button type="submit" name="update" class="btn-submit btn-update">
                    <i class="fas fa-save"></i> Update Data
                </button>
                <?php } else { ?>
                <button type="submit" name="simpan" class="btn-submit btn-save">
                    <i class="fas fa-save"></i> Simpan Data
                </button>
                <?php } ?>
            </form>
        </div>
    </div>

    <script>
        // Modal functions
        function openModal() {
            document.getElementById('modalForm').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('modalForm').style.display = 'none';
        }
        
        // Load nama siswa otomatis
        function loadNamaSiswa() {
            const select = document.getElementById('nisnSelect');
            const namaInput = document.getElementById('namaInput');
            const selectedOption = select.options[select.selectedIndex];
            
            if (selectedOption && selectedOption.value) {
                namaInput.value = selectedOption.getAttribute('data-nama');
            } else {
                namaInput.value = '';
            }
        }
        
        // Open modal if editing
        <?php if($edit) { ?>
            openModal();
            setTimeout(loadNamaSiswa, 100);
        <?php } ?>
        
        // Close modal when clicking outside
        window.onclick = function(e) {
            const modal = document.getElementById('modalForm');
            if (e.target == modal) {
                closeModal();
            }
        }

        // Filter functions
        function filterData() {
            const keyword = document.getElementById('searchInput').value;
            const tanggal = document.getElementById('tanggalFilter').value;
            const kelas = document.getElementById('kelasFilter').value;
            
            let url = 'absensi_siswa.php?';
            if (keyword) url += 'cari=' + encodeURIComponent(keyword) + '&';
            if (tanggal) url += 'tanggal=' + tanggal + '&';
            if (kelas) url += 'kelas=' + encodeURIComponent(kelas);
            
            window.location.href = url;
        }

        function filterByKelas() {
            const kelas = document.getElementById('kelasFilter').value;
            const tanggal = document.getElementById('tanggalFilter').value;
            
            if (kelas) {
                window.location.href = 'absensi_siswa.php?kelas=' + encodeURIComponent(kelas) + '&tanggal=' + tanggal;
            } else {
                window.location.href = 'absensi_siswa.php?tanggal=' + tanggal;
            }
        }

        // Search with Enter key
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                filterData();
            }
        });

        // Auto filter when date changes
        document.getElementById('tanggalFilter').addEventListener('change', function() {
            filterData();
        });

        // Toggle user menu
        function toggleUserMenu() {
            document.getElementById("userMenu").classList.toggle("show");
        }

        // Jam realtime
        setInterval(function() {
            const now = new Date();
            document.getElementById("jam").innerHTML =
                now.toLocaleTimeString('id-ID');
        }, 1000);

        // Keyboard shortcut Ctrl+F
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.getElementById('searchInput').focus();
            }
        });

        // Export to Excel (menggunakan export_absensi.php)
        function exportToExcel() {
            const tanggal = document.getElementById('tanggalFilter').value;
            const kelas = document.getElementById('kelasFilter').value;
            
            let url = 'export_absensi.php?tanggal=' + tanggal;
            if (kelas) url += '&kelas=' + encodeURIComponent(kelas);
            
            window.location.href = url;
        }

        // Print Data (menggunakan print_absensi.php)
        function printData() {
            const tanggal = document.getElementById('tanggalFilter').value;
            const kelas = document.getElementById('kelasFilter').value;
            
            let url = 'print_absensi.php?tanggal=' + tanggal;
            if (kelas) url += '&kelas=' + encodeURIComponent(kelas);
            
            window.open(url, '_blank');
        }
    </script>
</body>
</html>