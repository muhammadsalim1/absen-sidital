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

// Ambil data guru untuk dropdown wali kelas
$guru_list = mysqli_query($koneksi, "SELECT id, nik, nama FROM guru ORDER BY nama");

// Ambil data tahun ajaran aktif
$tahun_ajaran = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status='Aktif' ORDER BY tahun DESC");

// Proses tambah kelas
if(isset($_POST['tambah'])) {
    $nama_kelas = mysqli_real_escape_string($koneksi, $_POST['nama_kelas']);
    $tingkat = mysqli_real_escape_string($koneksi, $_POST['tingkat']);
    $walikelas_id = $_POST['walikelas_id'] ?: 'NULL';
    $tahun_ajaran_id = mysqli_real_escape_string($koneksi, $_POST['tahun_ajaran_id']);
    $kapasitas = (int)$_POST['kapasitas'];
    
    // Ambil nama guru jika ada
    $nama_walikelas = 'NULL';
    if($walikelas_id != 'NULL') {
        $guru = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama FROM guru WHERE id='$walikelas_id'"));
        $nama_walikelas = "'" . mysqli_real_escape_string($koneksi, $guru['nama']) . "'";
    }
    
    $query = "INSERT INTO kelas (nama_kelas, tingkat, walikelas, walikelas_id, tahun_ajaran_id, kapasitas) 
              VALUES ('$nama_kelas', '$tingkat', $nama_walikelas, $walikelas_id, '$tahun_ajaran_id', '$kapasitas')";
    
    if(mysqli_query($koneksi, $query)) {
        tambahNotifikasi($koneksi, 'Kelas Baru', "Kelas $nama_kelas telah ditambahkan", 'success');
        header("Location: kelas.php?success=1");
        exit;
    } else {
        $error = "Error: " . mysqli_error($koneksi);
    }
}

// Proses edit kelas
if(isset($_POST['update'])) {
    $id = mysqli_real_escape_string($koneksi, $_POST['id']);
    $nama_kelas = mysqli_real_escape_string($koneksi, $_POST['nama_kelas']);
    $tingkat = mysqli_real_escape_string($koneksi, $_POST['tingkat']);
    $walikelas_id = $_POST['walikelas_id'] ?: 'NULL';
    $tahun_ajaran_id = mysqli_real_escape_string($koneksi, $_POST['tahun_ajaran_id']);
    $kapasitas = (int)$_POST['kapasitas'];
    
    // Ambil nama guru jika ada
    $nama_walikelas = 'NULL';
    if($walikelas_id != 'NULL') {
        $guru = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama FROM guru WHERE id='$walikelas_id'"));
        $nama_walikelas = "'" . mysqli_real_escape_string($koneksi, $guru['nama']) . "'";
    }
    
    $query = "UPDATE kelas SET 
              nama_kelas='$nama_kelas',
              tingkat='$tingkat',
              walikelas=$nama_walikelas,
              walikelas_id=$walikelas_id,
              tahun_ajaran_id='$tahun_ajaran_id',
              kapasitas='$kapasitas'
              WHERE id='$id'";
    
    if(mysqli_query($koneksi, $query)) {
        tambahNotifikasi($koneksi, 'Kelas Diupdate', "Data kelas $nama_kelas telah diperbarui", 'info');
        header("Location: kelas.php?updated=1");
        exit;
    } else {
        $error = "Error: " . mysqli_error($koneksi);
    }
}

// Proses hapus kelas
if(isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    $data_kelas = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama_kelas FROM kelas WHERE id='$id'"));
    
    // Cek apakah ada siswa di kelas ini
    $cek_siswa = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa1 WHERE kelas='{$data_kelas['nama_kelas']}'");
    $siswa = mysqli_fetch_assoc($cek_siswa);
    
    if($siswa['total'] > 0) {
        $error = "Tidak dapat menghapus kelas karena masih ada {$siswa['total']} siswa di kelas ini!";
    } else {
        // Hapus juga dari wali_kelas jika ada
        mysqli_query($koneksi, "DELETE FROM wali_kelas WHERE kelas_id='$id'");
        mysqli_query($koneksi, "DELETE FROM kelas WHERE id='$id'");
        tambahNotifikasi($koneksi, 'Kelas Dihapus', "Kelas {$data_kelas['nama_kelas']} telah dihapus", 'warning');
        header("Location: kelas.php?deleted=1");
        exit;
    }
}

// Ambil data kelas dengan join ke guru
$kelas = mysqli_query($koneksi,
    "SELECT k.*, ta.tahun, ta.semester, g.nik as guru_nik, g.nama as guru_nama
     FROM kelas k
     LEFT JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id
     LEFT JOIN guru g ON g.id = k.walikelas_id
     ORDER BY k.tingkat, k.nama_kelas");

// Hitung statistik
$total_kelas = mysqli_num_rows($kelas);
$total_tingkat_7 = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kelas WHERE tingkat='VII'"))['total'];
$total_tingkat_8 = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kelas WHERE tingkat='VIII'"))['total'];
$total_tingkat_9 = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kelas WHERE tingkat='IX'"))['total'];

// Data untuk edit
$edit = null;
if(isset($_GET['edit'])) {
    $edit = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM kelas WHERE id='{$_GET['edit']}'"));
}

// Hitung total siswa aktif
$total_siswa_aktif = getTotalSiswa($koneksi);

// Fungsi untuk mendapatkan jumlah siswa per kelas
function getJumlahSiswaPerKelas($koneksi, $nama_kelas) {
    $query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa1 WHERE kelas='$nama_kelas'");
    $result = mysqli_fetch_assoc($query);
    return $result['total'] ?? 0;
}

// Fungsi untuk mendapatkan kapasitas kelas
function getKapasitasKelas($koneksi, $id_kelas) {
    $query = mysqli_query($koneksi, "SELECT kapasitas FROM kelas WHERE id='$id_kelas'");
    $result = mysqli_fetch_assoc($query);
    return $result['kapasitas'] ?? 32;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Kelas</title>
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
            margin: 0;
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
            font-size: 14px;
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .stat-info h4 {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .stat-info h2 {
            color: #1e293b;
            font-size: 28px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .bg-blue { background: #dbeafe; color: #3b82f6; }
        .bg-green { background: #dcfce7; color: #22c55e; }
        .bg-yellow { background: #fef9c3; color: #eab308; }
        .bg-red { background: #fee2e2; color: #ef4444; }
        .bg-purple { background: #f3e8ff; color: #a855f7; }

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
            border-bottom: 2px solid #00050a;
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

        /* Table */
        .table-responsive {
            overflow-x: auto;
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        th {
            background: #f8fafc;
            color: #010205;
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
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
            display: inline-block;
        }

        .badge-success {
            background: #dcfce7;
            color: #166534;
        }

        .badge-warning {
            background: #fef9c3;
            color: #854d0e;
        }

        .badge-info {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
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

        .btn-edit { background: #eab308; }
        .btn-delete { background: #ef4444; }
        .btn-detail { background: #3b82f6; }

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

        .form-group input[type="number"] {
            -moz-appearance: textfield;
        }

        .form-group input[type="number"]::-webkit-outer-spin-button,
        .form-group input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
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

        /* Progress Bar */
        .progress-container {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: #22c55e;
            border-radius: 4px;
            transition: width 0.3s;
        }

        .progress-fill.warning {
            background: #eab308;
        }

        .progress-fill.danger {
            background: #ef4444;
        }

        .progress-text {
            font-size: 12px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
        }

        .jumlah-siswa {
            font-weight: 600;
            color: #1e293b;
        }

        .kapasitas {
            color: #64748b;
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
            width: 120px;
            text-align: center;
        }

        .guru-info {
            display: flex;
            flex-direction: column;
        }

        .guru-nama {
            font-weight: 500;
            color: #1e293b;
        }

        .guru-nip {
            font-size: 11px;
            color: #64748b;
        }

        /* Quick Stats */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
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

        /* Tooltip */
        .tooltip {
            position: relative;
            display: inline-block;
        }

        .tooltip .tooltip-text {
            visibility: hidden;
            width: 120px;
            background: #1e293b;
            color: white;
            text-align: center;
            border-radius: 6px;
            padding: 5px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -60px;
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 11px;
        }

        .tooltip:hover .tooltip-text {
            visibility: visible;
            opacity: 1;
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
            <a href="absensi_siswa.php" class="menu-item">
                <i class="fas fa-fingerprint"></i> Absensi Harian
            </a>
            <a href="data_siswa.php" class="menu-item">
                <i class="fas fa-users"></i> Data Siswa
            </a>
            <a href="kelas.php" class="menu-item active">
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

    <!-- ================= TOPBAR ================= -->
    <div class="topbar">
        <h1 class="page-title">DATA KELAS</h1>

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

    <script>
    function toggleUserMenu() {
        document.getElementById("userMenu").classList.toggle("show");
    }

    // Jam realtime
    setInterval(function() {
        const now = new Date();
        document.getElementById("jam").innerHTML =
            now.toLocaleTimeString('id-ID');
    }, 1000);

    // Tutup dropdown jika klik di luar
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
    <!-- ================= END TOPBAR ================= -->

    <!-- Main Content -->
    <div class="main-content">
        <!-- Alert Messages -->
        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Data kelas berhasil ditambahkan!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['updated'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Data kelas berhasil diperbarui!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['deleted'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Data kelas berhasil dihapus!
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
                <input type="text" id="searchInput" placeholder="Cari nama kelas atau wali kelas...">
            </div>
            <div class="filter-group">
                <select id="tingkatFilter">
                    <option value="">Semua Tingkat</option>
                    <option value="VII">Kelas VII</option>
                    <option value="VIII">Kelas VIII</option>
                    <option value="IX">Kelas IX</option>
                </select>
            </div>
            <div class="filter-group">
                <select id="waliFilter">
                    <option value="">Semua Status</option>
                    <option value="ada">Dengan Wali Kelas</option>
                    <option value="tidak">Tanpa Wali Kelas</option>
                </select>
            </div>
            <div class="filter-group">
                <select id="kapasitasFilter">
                    <option value="">Semua Kapasitas</option>
                    <option value="penuh">Penuh (>90%)</option>
                    <option value="tersedia">Tersedia (<90%)</option>
                </select>
            </div>
            <div class="filter-group" style="flex: 0 0 auto;">
                <button class="btn btn-primary" onclick="filterData()">
                    <i class="fas fa-search"></i> Cari
                </button>
            </div>
            
            <button class="btn btn-add" onclick="openModal()">
                <i class="fas fa-plus"></i> Tambah Kelas
            </button>
        </div>

        <!-- Tabel Data Kelas -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> Daftar Kelas</h3>
                <span class="info-text"><i class="fas fa-database"></i> Total: <?= $total_kelas ?> kelas | <i class="fas fa-users"></i> Total Siswa: <?= $total_siswa_aktif ?></span>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th class="nomor-col">No</th>
                            <th>Nama Kelas</th>
                            <th>Tingkat</th>
                            <th>Wali Kelas</th>
                            <th>Tahun Ajaran</th>
                            <th>Jumlah Siswa</th>
                            <th>Kapasitas</th>
                            <th>Keterangan</th>
                            <th class="aksi-col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php 
                        $no = 1;
                        mysqli_data_seek($kelas, 0);
                        if (mysqli_num_rows($kelas) > 0) {
                            while($k = mysqli_fetch_assoc($kelas)): 
                                // Hitung jumlah siswa per kelas
                                $jml_siswa = getJumlahSiswaPerKelas($koneksi, $k['nama_kelas']);
                                
                                // Ambil kapasitas kelas
                                $kapasitas = $k['kapasitas'] ?: 32;
                                
                                // Hitung persentase
                                $persen = $kapasitas > 0 ? round(($jml_siswa / $kapasitas) * 100, 1) : 0;
                                
                                // Tentukan warna progress bar
                                $progress_class = '';
                                if ($persen >= 100) {
                                    $progress_class = 'danger';
                                } elseif ($persen >= 90) {
                                    $progress_class = 'warning';
                                }
                                
                                // Tentukan status keterangan
                                $status_kelas = '';
                                if ($jml_siswa >= $kapasitas) {
                                    $status_kelas = '<span class="badge badge-danger">Penuh</span>';
                                } elseif ($jml_siswa >= ($kapasitas * 0.9)) {
                                    $status_kelas = '<span class="badge badge-warning">Hampir Penuh</span>';
                                } elseif ($jml_siswa == 0) {
                                    $status_kelas = '<span class="badge badge-info">Kosong</span>';
                                } else {
                                    $status_kelas = '<span class="badge badge-success">Tersedia</span>';
                                }
                        ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td><strong><?= htmlspecialchars($k['nama_kelas']) ?></strong></td>
                            <td>Kelas <?= htmlspecialchars($k['tingkat']) ?></td>
                            <td>
                                <?php if($k['walikelas_id']): ?>
                                <div class="guru-info">
                                    <span class="guru-nama"><?= htmlspecialchars($k['guru_nama']) ?></span>
                                    <span class="guru-nip">NIk. <?= htmlspecialchars($k['guru_nik'] ?? '-') ?></span>
                                </div>
                                <?php else: ?>
                                <span style="color: #94a3b8;">- Belum ada -</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($k['tahun']): ?>
                                    <span class="badge badge-success"><?= $k['tahun'] ?> <?= $k['semester'] ?></span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="jumlah-siswa"><?= $jml_siswa ?></span>
                            </td>
                            <td class="text-center">
                                <span class="kapasitas"><?= $kapasitas ?></span>
                            </td>
                            <td>
                                <div class="progress-container">
                                    <div class="progress-bar">
                                        <div class="progress-fill <?= $progress_class ?>" style="width: <?= min($persen, 100) ?>%;"></div>
                                    </div>
                                    <div class="progress-text">
                                        <span><?= $persen ?>%</span>
                                        <span><?= $status_kelas ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="action-btns">
                                    <a href="?edit=<?= $k['id'] ?>" class="action-btn btn-edit tooltip" title="Edit Kelas">
                                        <i class="fas fa-edit"></i>
                                        <span class="tooltip-text">Edit Kelas</span>
                                    </a>
                                    <a href="?hapus=<?= $k['id'] ?>" class="action-btn btn-delete tooltip" 
                                       onclick="return confirm('Yakin ingin menghapus kelas <?= htmlspecialchars($k['nama_kelas']) ?>?\nPastikan tidak ada siswa di kelas ini.')" 
                                       title="Hapus Kelas">
                                        <i class="fas fa-trash"></i>
                                        <span class="tooltip-text">Hapus Kelas</span>
                                    </a>
                                    <a href="data_siswa.php?kelas=<?= urlencode($k['nama_kelas']) ?>" class="action-btn btn-detail tooltip" title="Lihat Siswa">
                                        <i class="fas fa-users"></i>
                                        <span class="tooltip-text">Lihat Siswa</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php 
                            endwhile;
                        } else { 
                        ?>
                        <tr>
                            <td colspan="9" class="text-center" style="color: #94a3b8; padding: 40px;">
                                <i class="fas fa-inbox" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>
                                Belum ada data kelas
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
                <h3><i class="fas fa-plus-circle"></i> Tambah Kelas Baru</h3>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            
            <form method="post">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Nama Kelas *</label>
                    <input type="text" name="nama_kelas" placeholder="Contoh: 7A, 8B, 9C" required>
                    <small style="color: #64748b;">Contoh: VII-A, VIII-B, IX-C</small>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-layer-group"></i> Tingkat *</label>
                    <select name="tingkat" required>
                        <option value="">- Pilih Tingkat -</option>
                        <option value="VII">VII (Kelas 7)</option>
                        <option value="VIII">VIII (Kelas 8)</option>
                        <option value="IX">IX (Kelas 9)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user-tie"></i> Wali Kelas</label>
                    <select name="walikelas_id">
                        <option value="">- Pilih Wali Kelas -</option>
                        <?php 
                        mysqli_data_seek($guru_list, 0);
                        while($g = mysqli_fetch_assoc($guru_list)): 
                        ?>
                        <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['nama']) ?> (<?= $g['nip'] ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Tahun Ajaran *</label>
                    <select name="tahun_ajaran_id" required>
                        <option value="">- Pilih Tahun Ajaran -</option>
                        <?php 
                        mysqli_data_seek($tahun_ajaran, 0);
                        while($ta = mysqli_fetch_assoc($tahun_ajaran)): 
                        ?>
                        <option value="<?= $ta['id'] ?>">
                            <?= $ta['tahun'] . ' - ' . $ta['semester'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-chair"></i> Kapasitas Kelas *</label>
                    <input type="number" name="kapasitas" min="1" max="50" value="32" required>
                    <small style="color: #64748b;">Maksimal jumlah siswa per kelas</small>
                </div>
                
                <button type="submit" name="tambah" class="btn-submit btn-save">
                    <i class="fas fa-save"></i> Simpan Data
                </button>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT -->
    <?php if($edit): ?>
    <div id="editModal" class="modal" style="display: flex;">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Kelas</h3>
                <span class="close" onclick="closeEdit()">&times;</span>
            </div>
            
            <form method="post">
                <input type="hidden" name="id" value="<?= $edit['id'] ?>">
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Nama Kelas *</label>
                    <input type="text" name="nama_kelas" value="<?= htmlspecialchars($edit['nama_kelas']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-layer-group"></i> Tingkat *</label>
                    <select name="tingkat" required>
                        <option value="">- Pilih Tingkat -</option>
                        <option value="VII" <?= $edit['tingkat'] == 'VII' ? 'selected' : '' ?>>VII (Kelas 7)</option>
                        <option value="VIII" <?= $edit['tingkat'] == 'VIII' ? 'selected' : '' ?>>VIII (Kelas 8)</option>
                        <option value="IX" <?= $edit['tingkat'] == 'IX' ? 'selected' : '' ?>>IX (Kelas 9)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user-tie"></i> Wali Kelas</label>
                    <select name="walikelas_id">
                        <option value="">- Pilih Wali Kelas -</option>
                        <?php 
                        mysqli_data_seek($guru_list, 0);
                        while($g = mysqli_fetch_assoc($guru_list)): 
                        ?>
                        <option value="<?= $g['id'] ?>" <?= $edit['walikelas_id'] == $g['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($g['nama']) ?> (<?= $g['nik'] ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Tahun Ajaran *</label>
                    <select name="tahun_ajaran_id" required>
                        <option value="">- Pilih Tahun Ajaran -</option>
                        <?php 
                        mysqli_data_seek($tahun_ajaran, 0);
                        while($ta = mysqli_fetch_assoc($tahun_ajaran)): 
                        ?>
                        <option value="<?= $ta['id'] ?>" <?= $edit['tahun_ajaran_id'] == $ta['id'] ? 'selected' : '' ?>>
                            <?= $ta['tahun'] . ' - ' . $ta['semester'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-chair"></i> Kapasitas Kelas *</label>
                    <input type="number" name="kapasitas" min="1" max="50" value="<?= $edit['kapasitas'] ?: 32 ?>" required>
                </div>
                
                <button type="submit" name="update" class="btn-submit btn-update">
                    <i class="fas fa-save"></i> Update Data
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        // ================= MODAL FUNCTIONS =================
        function openModal() {
            document.getElementById('modalForm').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('modalForm').style.display = 'none';
        }
        
        function closeEdit() {
            window.location.href = 'kelas.php';
        }

        // ================= FILTER FUNCTION =================
        function filterData() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const tingkatFilter = document.getElementById('tingkatFilter').value;
            const waliFilter = document.getElementById('waliFilter').value;
            const kapasitasFilter = document.getElementById('kapasitasFilter').value;
            const rows = document.querySelectorAll('#tableBody tr');
            
            rows.forEach(row => {
                if (row.cells.length > 1) {
                    const namaKelas = row.cells[1].innerText.toLowerCase();
                    const waliKelas = row.cells[3].innerText.toLowerCase();
                    const tingkat = row.cells[2].innerText.replace('Kelas ', '');
                    const adaWali = waliKelas !== '- belum ada -' && !waliKelas.includes('-');
                    
                    // Ambil data kapasitas
                    const jumlahSiswa = parseInt(row.cells[5].innerText);
                    const kapasitas = parseInt(row.cells[6].innerText);
                    const persen = kapasitas > 0 ? (jumlahSiswa / kapasitas) * 100 : 0;
                    
                    const matchSearch = namaKelas.includes(searchText) || waliKelas.includes(searchText);
                    const matchTingkat = tingkatFilter === '' || tingkat === tingkatFilter;
                    
                    let matchWali = true;
                    if (waliFilter === 'ada') {
                        matchWali = adaWali;
                    } else if (waliFilter === 'tidak') {
                        matchWali = !adaWali;
                    }
                    
                    let matchKapasitas = true;
                    if (kapasitasFilter === 'penuh') {
                        matchKapasitas = persen >= 90;
                    } else if (kapasitasFilter === 'tersedia') {
                        matchKapasitas = persen < 90;
                    }
                    
                    row.style.display = matchSearch && matchTingkat && matchWali && matchKapasitas ? '' : 'none';
                }
            });
        }

        // ================= SEARCH WITH ENTER =================
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                filterData();
            }
        });

        // ================= FILTER ON CHANGE =================
        document.getElementById('tingkatFilter').addEventListener('change', filterData);
        document.getElementById('waliFilter').addEventListener('change', filterData);
        document.getElementById('kapasitasFilter').addEventListener('change', filterData);
        
        // ================= CLOSE MODAL WHEN CLICKING OUTSIDE =================
        window.onclick = function(e) {
            const modalForm = document.getElementById('modalForm');
            if (e.target == modalForm) {
                modalForm.style.display = 'none';
            }
            
            const editModal = document.getElementById('editModal');
            if (e.target == editModal) {
                closeEdit();
            }
        }

        // ================= KEYBOARD SHORTCUT =================
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.getElementById('searchInput').focus();
            }
        });
    </script>
</body>
</html>