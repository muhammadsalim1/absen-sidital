<?php
session_start();
include "koneksi.php";
include "functions.php";
date_default_timezone_set('Asia/Jakarta');

// Cek session login
if (!isset($_SESSION['username'])) {
    header("Location: admin_login.php");
    exit;
}

// Ambil data pengaturan untuk ditampilkan di sidebar
$query_pengaturan = mysqli_query($koneksi, "SELECT * FROM pengaturan WHERE id=1");
if ($query_pengaturan && mysqli_num_rows($query_pengaturan) > 0) {
    $pengaturan = mysqli_fetch_assoc($query_pengaturan);
} else {
    $pengaturan = [
        'nama_sekolah' => 'SMP PERGURUAN IRA',
        'logo' => '',
        'alamat' => '',
        'telepon' => '',
        'email' => ''
    ];
}

// Ambil parameter filter
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$kelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$tanggal_cetak = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

// Nama bulan dalam bahasa Indonesia
$nama_bulan = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

// Ambil data siswa dengan rekap absensi
$query = "SELECT s.*, k.nama_kelas 
          FROM siswa1 s
          LEFT JOIN kelas k ON k.nama_kelas = s.kelas";

if (!empty($kelas)) {
    // Gunakan prepared statement atau escape string untuk keamanan
    $kelas = mysqli_real_escape_string($koneksi, $kelas);
    $query .= " WHERE s.kelas = '$kelas'";
}

$query .= " ORDER BY k.nama_kelas, s.nama";
$siswa = mysqli_query($koneksi, $query);

if (!$siswa) {
    die("Error query siswa: " . mysqli_error($koneksi));
}

// Ambil daftar kelas untuk filter
$kelas_list = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM siswa1 WHERE kelas IS NOT NULL AND kelas != '' ORDER BY kelas");
if (!$kelas_list) {
    $kelas_list = mysqli_query($koneksi, "SELECT nama_kelas as kelas FROM kelas ORDER BY nama_kelas");
}

// Hitung jumlah hari dalam bulan
$jumlah_hari = cal_days_in_month(CAL_GREGORIAN, (int)$bulan, (int)$tahun);

// Hitung statistik
$total_siswa = mysqli_num_rows($siswa);
$total_hadir_keseluruhan = 0;
$total_izin_keseluruhan = 0;
$total_sakit_keseluruhan = 0;
$total_alpha_keseluruhan = 0;

// Hitung total keseluruhan jika ada siswa
if ($total_siswa > 0) {
    mysqli_data_seek($siswa, 0);
    while($s = mysqli_fetch_assoc($siswa)) {
        for($i = 1; $i <= $jumlah_hari; $i++) {
            $tanggal = sprintf("%04d-%02d-%02d", $tahun, $bulan, $i);
            $query_absen = mysqli_query($koneksi, "SELECT status FROM absensi1 WHERE nisn='{$s['nisn']}' AND tanggal='$tanggal'");
            
            if ($query_absen) {
                $absen = mysqli_fetch_assoc($query_absen);
                $status = isset($absen['status']) ? $absen['status'] : '';
                
                if($status == 'Hadir') $total_hadir_keseluruhan++;
                elseif($status == 'Izin') $total_izin_keseluruhan++;
                elseif($status == 'Sakit') $total_sakit_keseluruhan++;
                else {
                    $dayOfWeek = date('N', strtotime($tanggal));
                    if($dayOfWeek < 6) $total_alpha_keseluruhan++;
                }
            }
        }
    }
    // Reset pointer data siswa
    mysqli_data_seek($siswa, 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Absensi Bulanan - <?= htmlspecialchars($pengaturan['nama_sekolah']) ?></title>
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
            transition: all 0.3s;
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
            object-fit: cover;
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

        .stat-info p {
            color: #94a3b8;
            font-size: 12px;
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
            min-width: 150px;
        }

        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            background: white;
        }

        .filter-group select:focus,
        .filter-group input:focus {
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
            border-bottom: 2px solid #f1f5f9;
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
            min-width: 1200px;
        }

        th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 600;
            padding: 12px;
            text-align: center;
            font-size: 12px;
            border-bottom: 2px solid #e2e8f0;
        }

        td {
            padding: 10px;
            border-bottom: 1px solid #f1f5f9;
            text-align: center;
            font-size: 13px;
        }

        tr:hover {
            background: #f8fafc;
        }

        .status-cell {
            width: 30px;
            height: 30px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 12px;
        }
        
        .hadir { background: #22c55e; color: white; }
        .izin { background: #eab308; color: white; }
        .sakit { background: #3b82f6; color: white; }
        .alpha { background: #ef4444; color: white; }
        .libur { background: #94a3b8; color: white; }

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

        .info-text {
            color: #64748b;
            font-size: 14px;
            background: #f8fafc;
            padding: 5px 10px;
            border-radius: 20px;
        }

        .text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .nomor-col {
            width: 50px;
            text-align: center;
        }

        /* Print Styles */
        @media print {
            .sidebar, .topbar, .filter-section, .btn, .stats-grid, .card-header .info-text {
                display: none !important;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
                padding: 15px;
            }
            
            table {
                font-size: 10px;
            }
            
            th {
                background: #f0f0f0 !important;
                color: black !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .status-cell {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .hadir { background: #22c55e !important; }
            .izin { background: #eab308 !important; }
            .sakit { background: #3b82f6 !important; }
            .alpha { background: #ef4444 !important; }
            .libur { background: #94a3b8 !important; }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="<?= isset($pengaturan['logo']) && !empty($pengaturan['logo']) ? 'uploads/logo/'.htmlspecialchars($pengaturan['logo']) : 'logo.png' ?>" alt="Logo" onerror="this.src='logo.png'">
            <h3><?= htmlspecialchars($pengaturan['nama_sekolah'] ?? 'SMP PERGURUAN IRA') ?></h3>
            <p>Tahun Ajaran <?= htmlspecialchars(getTahunAjaranAktif($koneksi)) ?></p>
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
            <a href="kelas.php" class="menu-item">
                <i class="fas fa-school"></i> Data Kelas
            </a>
            <a href="data_guru.php" class="menu-item">
                <i class="fas fa-user-tie"></i>
                <span>Data Guru</span>
            </a>
            <a href="izin_sakit.php" class="menu-item">
                <i class="fas fa-notes-medical"></i> Izin & Sakit
                <?php 
                $jumlah_izin = function_exists('getJumlahIzinPending') ? getJumlahIzinPending($koneksi) : 0;
                if($jumlah_izin > 0): 
                ?>
                <span class="badge-menu"><?= $jumlah_izin ?></span>
                <?php endif; ?>
            </a>
            <a href="rekap_absensi.php" class="menu-item active">
                <i class="fas fa-file-alt"></i> Rekap Absensi
            </a>
            <a href="pengaturan_sistem.php" class="menu-item">
                <i class="fas fa-cog"></i> Pengaturan
            </a>
        </div>
    </div>

    <!-- Topbar -->
    <div class="topbar">
        <h1 class="page-title">REKAP ABSENSI</h1>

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
                    <?= htmlspecialchars($_SESSION['username'] ?? 'Administrator'); ?>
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
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Total Siswa</h4>
                    <h2><?= $total_siswa ?></h2>
                    <p>Yang direkap</p>
                </div>
                <div class="stat-icon bg-blue">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Total Hadir</h4>
                    <h2><?= $total_hadir_keseluruhan ?></h2>
                    <p>Selama <?= isset($nama_bulan[$bulan]) ? $nama_bulan[$bulan] : $bulan ?></p>
                </div>
                <div class="stat-icon bg-green">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Izin & Sakit</h4>
                    <h2><?= $total_izin_keseluruhan + $total_sakit_keseluruhan ?></h2>
                    <p>I:<?= $total_izin_keseluruhan ?> S:<?= $total_sakit_keseluruhan ?></p>
                </div>
                <div class="stat-icon bg-yellow">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Alpha</h4>
                    <h2><?= $total_alpha_keseluruhan ?></h2>
                    <p>Tanpa keterangan</p>
                </div>
                <div class="stat-icon bg-red">
                    <i class="fas fa-times-circle"></i>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-group">
                <select id="bulan">
                    <?php foreach($nama_bulan as $bln => $nm): ?>
                    <option value="<?= $bln ?>" <?= $bulan == $bln ? 'selected' : '' ?>><?= $nm ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <select id="tahun">
                    <?php for($th = date('Y'); $th >= 2020; $th--): ?>
                    <option value="<?= $th ?>" <?= $tahun == $th ? 'selected' : '' ?>><?= $th ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <select id="kelas">
                    <option value="">Semua Kelas</option>
                    <?php 
                    if ($kelas_list && mysqli_num_rows($kelas_list) > 0) {
                        mysqli_data_seek($kelas_list, 0);
                        while($k = mysqli_fetch_assoc($kelas_list)): 
                            $nilai_kelas = isset($k['kelas']) ? $k['kelas'] : (isset($k['nama_kelas']) ? $k['nama_kelas'] : '');
                            if (!empty($nilai_kelas)):
                    ?>
                    <option value="<?= htmlspecialchars($nilai_kelas) ?>" <?= $kelas == $nilai_kelas ? 'selected' : '' ?>>
                        <?= htmlspecialchars($nilai_kelas) ?>
                    </option>
                    <?php 
                            endif;
                        endwhile; 
                    }
                    ?>
                </select>
            </div>
            
            <div class="filter-group" style="flex: 0 0 auto;">
                <button class="btn btn-primary" onclick="filterData()">
                    <i class="fas fa-search"></i> Tampilkan
                </button>
            </div>
            
            <div class="filter-group" style="flex: 0 0 auto;">
                <button class="btn btn-success" onclick="exportExcel()">
                    <i class="fas fa-file-excel"></i> Excel
                </button>
            </div>
            
            <div class="filter-group" style="flex: 0 0 auto;">
                <button class="btn btn-warning" onclick="window.print()">
                    <i class="fas fa-print"></i> Cetak
                </button>
            </div>
        </div>

        <!-- Header Print -->
        <div style="text-align: center; margin-bottom: 30px; display: none;" id="printHeader">
            <h2><?= htmlspecialchars(getPengaturan($koneksi, 'nama_sekolah') ?: $pengaturan['nama_sekolah']) ?></h2>
            <h3>REKAP ABSENSI BULANAN</h3>
            <p>Bulan: <?= isset($nama_bulan[$bulan]) ? $nama_bulan[$bulan] : $bulan ?> <?= $tahun ?></p>
            <p>Kelas: <?= !empty($kelas) ? htmlspecialchars($kelas) : 'Semua Kelas' ?></p>
            <hr style="margin: 15px 0;">
        </div>

        <!-- Tabel Rekap -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-calendar-alt"></i> Rekap Absensi <?= isset($nama_bulan[$bulan]) ? $nama_bulan[$bulan] : $bulan ?> <?= $tahun ?></h3>
                <span class="info-text"><i class="fas fa-database"></i> Total: <?= $total_siswa ?> siswa</span>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th rowspan="2" class="nomor-col">No</th>
                            <th rowspan="2">NISN</th>
                            <th rowspan="2">Nama</th>
                            <th rowspan="2">Kelas</th>
                            <th colspan="<?= $jumlah_hari ?>">Tanggal</th>
                            <th rowspan="2">H</th>
                            <th rowspan="2">I</th>
                            <th rowspan="2">S</th>
                            <th rowspan="2">A</th>
                        </tr>
                        <tr>
                            <?php for($i = 1; $i <= $jumlah_hari; $i++): ?>
                            <th><?= $i ?></th>
                            <?php endfor; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        if ($total_siswa > 0) {
                            mysqli_data_seek($siswa, 0);
                            while($s = mysqli_fetch_assoc($siswa)): 
                                $total_hadir = 0;
                                $total_izin = 0;
                                $total_sakit = 0;
                                $total_alpha = 0;
                        ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td><?= htmlspecialchars($s['nisn']) ?></td>
                            <td class="text-left"><?= htmlspecialchars($s['nama']) ?></td>
                            <td><?= htmlspecialchars($s['kelas'] ?? '-') ?></td>
                            
                            <?php for($i = 1; $i <= $jumlah_hari; $i++): 
                                $tanggal = sprintf("%04d-%02d-%02d", $tahun, $bulan, $i);
                                
                                $query_absen = mysqli_query($koneksi, "SELECT status FROM absensi1 WHERE nisn='{$s['nisn']}' AND tanggal='$tanggal'");
                                $absen = $query_absen ? mysqli_fetch_assoc($query_absen) : null;
                                
                                $status = isset($absen['status']) ? $absen['status'] : '';
                                $dayOfWeek = date('N', strtotime($tanggal));
                                
                                if($status == 'Hadir') {
                                    $class = 'hadir';
                                    $label = 'H';
                                    $total_hadir++;
                                } elseif($status == 'Izin') {
                                    $class = 'izin';
                                    $label = 'I';
                                    $total_izin++;
                                } elseif($status == 'Sakit') {
                                    $class = 'sakit';
                                    $label = 'S';
                                    $total_sakit++;
                                } elseif($dayOfWeek >= 6) {
                                    $class = 'libur';
                                    $label = 'L';
                                } else {
                                    $class = 'alpha';
                                    $label = 'A';
                                    $total_alpha++;
                                }
                            ?>
                            <td>
                                <span class="status-cell <?= $class ?>"><?= $label ?></span>
                            </td>
                            <?php endfor; ?>
                            
                            <td><strong><?= $total_hadir ?></strong></td>
                            <td><strong><?= $total_izin ?></strong></td>
                            <td><strong><?= $total_sakit ?></strong></td>
                            <td><strong><?= $total_alpha ?></strong></td>
                        </tr>
                        <?php 
                            endwhile;
                        } else { 
                        ?>
                        <tr>
                            <td colspan="<?= 9 + $jumlah_hari ?>" class="text-center" style="color: #94a3b8; padding: 40px;">
                                <i class="fas fa-inbox" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>
                                Tidak ada data siswa untuk ditampilkan
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Footer Print -->
        <div style="display: flex; justify-content: space-between; margin-top: 30px; display: none;" id="printFooter">
            <div style="text-align: center; width: 200px;">
                <p>Mengetahui,<br>Kepala Sekolah</p>
                <br><br><br>
                <p><?= htmlspecialchars(getPengaturan($koneksi, 'kepsek') ?: '____________________') ?></p>
            </div>
            <div style="text-align: center; width: 200px;">
                <p>Petugas,</p>
                <br><br><br>
                <p><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></p>
            </div>
        </div>
    </div>

    <script>
        // ================= TOGGLE USER MENU =================
        function toggleUserMenu() {
            document.getElementById("userMenu").classList.toggle("show");
        }

        // Tutup dropdown jika klik di luar
        window.onclick = function(event) {
            if (!event.target.matches('.user-btn') && !event.target.matches('.user-btn *')) {
                var dropdowns = document.getElementsByClassName("dropdown-menu");
                for (var i = 0; i < dropdowns.length; i++) {
                    var openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }

        // ================= JAM REALTIME =================
        function updateJam() {
            const now = new Date();
            const options = { 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit',
                hour12: false 
            };
            document.getElementById("jam").innerHTML = now.toLocaleTimeString('id-ID', options);
        }
        updateJam();
        setInterval(updateJam, 1000);

        // ================= FILTER FUNCTION =================
        function filterData() {
            let bulan = document.getElementById('bulan').value;
            let tahun = document.getElementById('tahun').value;
            let kelas = document.getElementById('kelas').value;
            
            window.location.href = `rekap_absensi.php?bulan=${bulan}&tahun=${tahun}&kelas=${encodeURIComponent(kelas)}`;
        }
        
        // ================= EXPORT EXCEL =================
        function exportExcel() {
            let bulan = document.getElementById('bulan').value;
            let tahun = document.getElementById('tahun').value;
            let kelas = document.getElementById('kelas').value;
            
            window.location.href = `export_excel.php?bulan=${bulan}&tahun=${tahun}&kelas=${encodeURIComponent(kelas)}`;
        }

        // ================= SEARCH WITH ENTER =================
        document.getElementById('bulan').addEventListener('change', filterData);
        document.getElementById('tahun').addEventListener('change', filterData);
        document.getElementById('kelas').addEventListener('change', filterData);

        // ================= PRINT HEADER/FOOTER =================
        window.onbeforeprint = function() {
            document.getElementById('printHeader').style.display = 'block';
            document.getElementById('printFooter').style.display = 'flex';
        };

        window.onafterprint = function() {
            document.getElementById('printHeader').style.display = 'none';
            document.getElementById('printFooter').style.display = 'none';
        };

        // ================= KEYBOARD SHORTCUT =================
        document.addEventListener('keydown', function(e) {
            // Ctrl+F untuk fokus ke filter bulan
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.getElementById('bulan').focus();
            }
            // Ctrl+P untuk print
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
        });
    </script>
</body>
</html>