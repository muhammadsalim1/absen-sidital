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

$tanggal = date('Y-m-d');
$bulan = date('m');
$tahun = date('Y');

// Ambil data untuk grafik
$grafik_bulanan = getGrafikBulanan($koneksi, $bulan, $tahun);

// PERBAIKAN: Ambil notifikasi dengan periode lebih panjang (7 hari terakhir)
$notifikasi = getNotifikasi($koneksi, 10, 7); // Tambah parameter hari

// PERBAIKAN: Ambil absen terbaru dengan periode lebih panjang (3 hari terakhir)
$absen_terbaru = getAbsenTerbaru($koneksi, 15, 3); // Tambah parameter hari

$statistik_kelas = getStatistikKelas($koneksi, $tanggal);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            background:blue;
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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
            font-size: 32px;
            margin-bottom: 5px;
        }

        .stat-info p {
            color: #020a14;
            font-size: 12px;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .bg-blue { background: #dbeafe; color: #3b82f6; }
        .bg-green { background: #dcfce7; color: #22c55e; }
        .bg-yellow { background: #fef9c3; color: #eab308; }
        .bg-red { background: #fee2e2; color: #ef4444; }
        .bg-purple { background: #f3e8ff; color: #a855f7; }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            min-height: 400px;
            display: flex;
            flex-direction: column;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-shrink: 0;
        }

        .chart-header h3 {
            color: #1e293b;
            font-size: 18px;
            margin: 0;
        }

        .chart-header select {
            padding: 8px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            outline: none;
            font-size: 13px;
        }

        .chart-card canvas {
            width: 100% !important;
            height: 300px !important;
            flex: 1;
        }

        /* Recent Activity */
        .recent-activity {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .activity-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px;
            border-radius: 12px;
            transition: background 0.3s;
        }

        .activity-item:hover {
            background: #e2f913;
        }

        .activity-avatar {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            object-fit: cover;
        }

        .activity-info {
            flex: 1;
        }

        .activity-info h4 {
            color: #1e293b;
            margin-bottom: 5px;
            font-size: 14px;
        }

        .activity-info p {
            color: #06162d;
            font-size: 12px;
        }

        .activity-time {
            color: #020a16;
            font-size: 11px;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }

        .activity-date {
            font-size: 10px;
            color: #020810;
            margin-top: 2px;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
        }

        .badge-hadir { background: #13bc4e; color: #166534; }
        .badge-izin { background: #0561d8; color: #1e40af; }
        .badge-sakit { background: #fef9c3; color: #854d0e; }
        .badge-alpha { background: #fee2e2; color: #991b1b; }

        /* Notifications Panel */
        .notifications-panel {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .notification-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            border-bottom: 1px solid #254361;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-icon {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notification-content {
            flex: 1;
        }

        .notification-content h4 {
            font-size: 14px;
            margin-bottom: 3px;
        }

        .notification-content p {
            font-size: 12px;
            color: #64748b;
        }

        .notification-time {
            font-size: 11px;
            color: #94a3b8;
        }

        .notification-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #1369bf;
        }

        .view-all-link {
            color: #3b82f6;
            text-decoration: none;
            font-size: 12px;
        }

        /* Legend Chart */
        .chart-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            padding: 4px 10px;
            background: #f8fafc;
            border-radius: 20px;
        }

        .legend-color {
            width: 12px;
            height: 12px;
            border-radius: 4px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            color: #94a3b8;
            padding: 30px 20px;
        }

        .empty-state i {
            font-size: 40px;
            margin-bottom: 10px;
            opacity: 0.5;
        }

        .empty-state p {
            font-size: 14px;
        }

        /* Loading state */
        .chart-loading {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 300px;
            background: #1a5c9e;
            border-radius: 12px;
            color: #0d58c0;
            font-size: 14px;
        }

        .chart-loading i {
            margin-right: 8px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 0;
                display: none;
            }
            
            .topbar, .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <?php 
            $logo_path = 'logo.png';
            if (!empty($pengaturan['logo']) && file_exists('uploads/logo/'.$pengaturan['logo'])) {
                $logo_path = 'uploads/logo/'.$pengaturan['logo'];
            }
            ?>
            <img src="<?= $logo_path ?>" alt="Logo" onerror="this.src='logo.png'">
            <h3><?= htmlspecialchars($pengaturan['nama_sekolah'] ?? 'SMP PERGURUAN IRA') ?></h3>
            <p>Tahun Ajaran <?= getTahunAjaranAktif($koneksi) ?></p>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard_profesional.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'dashboard_profesional.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-pie"></i>
                <span>Dashboard</span>
            </a>
            <a href="absensi_siswa.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'absensi_siswa.php' ? 'active' : '' ?>">
                <i class="fas fa-fingerprint"></i>
                <span>Absensi Harian</span>
            </a>
            <a href="data_siswa.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'data_siswa.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Data Siswa</span>
            </a>
            <a href="kelas.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'kelas.php' ? 'active' : '' ?>">
                <i class="fas fa-school"></i>
                <span>Data Kelas</span>
            </a>
            <a href="data_guru.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'data_guru.php' ? 'active' : '' ?>">
                <i class="fas fa-user-tie"></i>
                <span>Data Guru</span>
            </a>
            <a href="izin_sakit.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'izin_sakit.php' ? 'active' : '' ?>">
                <i class="fas fa-notes-medical"></i>
                <span>Izin & Sakit</span>
                <?php if(function_exists('getJumlahIzinPending') && getJumlahIzinPending($koneksi) > 0): ?>
                <span class="badge-menu"><?= getJumlahIzinPending($koneksi) ?></span>
                <?php endif; ?>
            </a>
            <a href="rekap_absensi.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'rekap_absensi.php' ? 'active' : '' ?>">
                <i class="fas fa-file-alt"></i>
                <span>Rekap Absensi</span>
            </a>
            <a href="pengaturan_sistem.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'pengaturan_sistem.php' ? 'active' : '' ?>">
                <i class="fas fa-cog"></i>
                <span>Pengaturan</span>
            </a>
        </div>
    </div>

    <!-- Topbar -->
    <div class="topbar">
        <h1 class="page-title">DASHBOARD</h1>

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
            <?php
            $total_siswa = getTotalSiswa($koneksi);
            $hadir_hari_ini = getJumlahStatusHariIni($koneksi, 'Hadir');
            $izin_hari_ini = getJumlahStatusHariIni($koneksi, 'Izin');
            $sakit_hari_ini = getJumlahStatusHariIni($koneksi, 'Sakit');
            $alpha_hari_ini = max(0, $total_siswa - ($hadir_hari_ini + $izin_hari_ini + $sakit_hari_ini));
            ?>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Total Siswa</h4>
                    <h2><?= $total_siswa ?></h2>
                    <p>Aktif tahun ini</p>
                </div>
                <div class="stat-icon bg-blue">
                    <i class="fas fa-user-graduate"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h4>Hadir Hari Ini</h4>
                    <h2><?= $hadir_hari_ini ?></h2>
                    <p><?= $total_siswa > 0 ? round(($hadir_hari_ini/$total_siswa)*100, 1) : 0 ?>% dari total</p>
                </div>
                <div class="stat-icon bg-green">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h4>Izin & Sakit</h4>
                    <h2><?= $izin_hari_ini + $sakit_hari_ini ?></h2>
                    <p>Izin: <?= $izin_hari_ini ?> | Sakit: <?= $sakit_hari_ini ?></p>
                </div>
                <div class="stat-icon bg-yellow">
                    <i class="fas fa-clock"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h4>Alpha</h4>
                    <h2><?= $alpha_hari_ini ?></h2>
                    <p>Tanpa keterangan</p>
                </div>
                <div class="stat-icon bg-red">
                    <i class="fas fa-times-circle"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h4>Kehadiran Bulan Ini</h4>
                    <h2><?= function_exists('getRataRataKehadiranBulanan') ? getRataRataKehadiranBulanan($koneksi) : '0' ?>%</h2>
                    <p>Rata-rata per hari</p>
                </div>
                <div class="stat-icon bg-purple">
                    <i class="fas fa-chart-bar"></i>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="charts-grid">
            <!-- Grafik Harian -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Grafik Absensi Bulan <?= date('F Y') ?></h3>
                    <select onchange="updateChart(this.value)">
                        <option value="minggu">Minggu Ini</option>
                        <option value="bulan" selected>Bulan Ini</option>
                        <option value="tahun">Tahun Ini</option>
                    </select>
                </div>
                <canvas id="absensiChart" style="width:100%; max-height:300px;"></canvas>
            </div>

            <!-- Statistik per Kelas -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Statistik per Kelas - <?= date('d/m/Y') ?></h3>
                </div>
                <div class="chart-legend">
                    <span class="legend-item">
                        <span class="legend-color" style="background: #22c55e;"></span> Hadir
                    </span>
                    <span class="legend-item">
                        <span class="legend-color" style="background: #eab308;"></span> Izin
                    </span>
                    <span class="legend-item">
                        <span class="legend-color" style="background: #3b82f6;"></span> Sakit
                    </span>
                    <span class="legend-item">
                        <span class="legend-color" style="background: #ef4444;"></span> Alpha
                    </span>
                </div>
                <div id="kelasChartContainer" style="position: relative; height: 300px; width: 100%;">
                    <canvas id="kelasChart"></canvas>
                </div>
            </div>
        </div>

     <!-- Recent Activity & Notifications -->
<div class="charts-grid">
    <!-- Absen Terbaru -->
    <div class="recent-activity">
        <div class="activity-header">
            <h3>Absen Terbaru</h3>
            <a href="absensi_siswa.php" class="view-all-link">Lihat Semua</a>
        </div>
        <div class="activity-list">
            <?php 
            if ($absen_terbaru && mysqli_num_rows($absen_terbaru) > 0) {
                while($absen = mysqli_fetch_assoc($absen_terbaru)): 
                    // Format tanggal
                    $tanggal_absen = isset($absen['tanggal']) ? date('d/m/Y', strtotime($absen['tanggal'])) : '';
                    $jam_absen = isset($absen['jam_masuk']) ? date('H:i', strtotime($absen['jam_masuk'])) : '-';
                    
                    // Tentukan badge class berdasarkan status
                    $badge_class = 'badge-hadir';
                    $status = $absen['status'] ?? 'Hadir';
                    if ($status == 'Izin') $badge_class = 'badge-izin';
                    elseif ($status == 'Sakit') $badge_class = 'badge-sakit';
                    elseif ($status == 'Alpha') $badge_class = 'badge-alpha';
                    
                    // ===== PERBAIKAN PATH FOTO =====
                    // Cek apakah ada foto
                    $foto_url = 'https://via.placeholder.com/50x60?text=No+Photo';
                    $inisial = '';
                    
                    if (!empty($absen['foto'])) {
                        // Path yang benar: uploads/siswa/nama_file
                        $foto_path = 'uploads/siswa/' . $absen['foto'];
                        
                        // Cek apakah file benar-benar ada
                        if (file_exists($foto_path)) {
                            $foto_url = $foto_path . '?t=' . time(); // Tambah timestamp untuk cache busting
                        } else {
                            // Coba cek di path alternatif
                            $alt_path = 'uploads/' . $absen['foto'];
                            if (file_exists($alt_path)) {
                                $foto_url = $alt_path . '?t=' . time();
                            } else {
                                // Buat inisial untuk placeholder
                                if (!empty($absen['nama'])) {
                                    $nama_parts = explode(' ', $absen['nama']);
                                    if (count($nama_parts) >= 2) {
                                        $inisial = strtoupper(substr($nama_parts[0], 0, 1) . substr(end($nama_parts), 0, 1));
                                    } else {
                                        $inisial = strtoupper(substr($absen['nama'], 0, 2));
                                    }
                                }
                            }
                        }
                    } else {
                        // Buat inisial jika tidak ada foto
                        if (!empty($absen['nama'])) {
                            $nama_parts = explode(' ', $absen['nama']);
                            if (count($nama_parts) >= 2) {
                                $inisial = strtoupper(substr($nama_parts[0], 0, 1) . substr(end($nama_parts), 0, 1));
                            } else {
                                $inisial = strtoupper(substr($absen['nama'], 0, 2));
                            }
                        }
                    }
                    ?>
                    
                    <div class="activity-item">
                        <?php if (!empty($inisial)): ?>
                            <!-- Tampilkan inisial jika foto tidak ada -->
                            <div class="activity-avatar" style="background: linear-gradient(135deg, #3b82f6, #1e40af); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 18px;">
                                <?= $inisial ?>
                            </div>
                        <?php else: ?>
                            <!-- Tampilkan foto jika ada -->
                            <img src="<?= $foto_url ?>" 
                                 class="activity-avatar" 
                                 alt="Foto <?= htmlspecialchars($absen['nama']) ?>"
                                 onerror="this.style.display='none'; this.parentNode.innerHTML += '<div class=\'activity-avatar\' style=\'background: linear-gradient(135deg, #3b82f6, #1e40af); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 18px;\'><?= $inisial ?: '?' ?></div>';">
                        <?php endif; ?>
                        
                        <div class="activity-info">
                            <h4><?= htmlspecialchars($absen['nama'] ?? 'Unknown') ?></h4>
                            <p><?= htmlspecialchars($absen['kelas'] ?? '-') ?></p>
                        </div>
                        <span class="status-badge <?= $badge_class ?>">
                            <?= $status ?>
                        </span>
                        <span class="activity-time">
                            <?= $jam_absen ?>
                            <?php if($tanggal_absen && $tanggal_absen != date('d/m/Y')): ?>
                            <span class="activity-date"><?= $tanggal_absen ?></span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php 
                endwhile;
            } else {
                echo '<div class="empty-state">';
                echo '<i class="fas fa-inbox"></i>';
                echo '<p>Belum ada data absensi</p>';
                echo '</div>';
            }
            ?>
        </div>
        <div class="notification-footer">
            <span class="notification-time">Menampilkan 15 data terbaru</span>
        </div>
    </div>


            <!-- Notifikasi -->
            <div class="notifications-panel">
                <div class="activity-header">
                    <h3>Notifikasi</h3>
                    <?php if($notifikasi && mysqli_num_rows($notifikasi) > 0): ?>
                    <a href="#" onclick="markAllRead()" class="view-all-link">Tandai Dibaca</a>
                    <?php endif; ?>
                </div>
                <div class="activity-list">
                    <?php 
                    if ($notifikasi && mysqli_num_rows($notifikasi) > 0) {
                        while($notif = mysqli_fetch_assoc($notifikasi)): 
                            // Tentukan warna icon
                            $notif_tipe = $notif['tipe'] ?? 'info';
                            $notif_warna = '#3b82f6'; // default blue
                            $notif_icon = 'fa-info-circle';
                            
                            if ($notif_tipe == 'success') {
                                $notif_warna = '#22c55e';
                                $notif_icon = 'fa-check-circle';
                            } elseif ($notif_tipe == 'warning') {
                                $notif_warna = '#eab308';
                                $notif_icon = 'fa-exclamation-triangle';
                            } elseif ($notif_tipe == 'error') {
                                $notif_warna = '#ef4444';
                                $notif_icon = 'fa-times-circle';
                            }
                            
                            // Format waktu
                            $waktu_notif = isset($notif['created_at']) ? waktuLalu($notif['created_at']) : '';
                    ?>
                    <div class="notification-item">
                        <div class="notification-icon" style="background: <?= $notif_warna ?>20; color: <?= $notif_warna ?>">
                            <i class="fas <?= $notif_icon ?>"></i>
                        </div>
                        <div class="notification-content">
                            <h4><?= htmlspecialchars($notif['judul'] ?? 'Notifikasi') ?></h4>
                            <p><?= htmlspecialchars($notif['pesan'] ?? '') ?></p>
                            <span class="notification-time"><?= $waktu_notif ?></span>
                        </div>
                        <?php if(!isset($notif['is_read']) || !$notif['is_read']): ?>
                        <span class="status-badge badge-hadir" style="background: #3b82f6; color: white; font-size: 10px;">Baru</span>
                        <?php endif; ?>
                    </div>
                    <?php 
                        endwhile;
                    } else {
                        echo '<div class="empty-state">';
                        echo '<i class="fas fa-bell-slash"></i>';
                        echo '<p>Tidak ada notifikasi</p>';
                        echo '</div>';
                    }
                    ?>
                </div>
                <?php if($notifikasi && mysqli_num_rows($notifikasi) > 0): ?>
                <div class="notification-footer">
                    <span class="notification-time">Menampilkan 10 notifikasi terbaru (7 hari)</span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Fungsi untuk membuat chart kelas
        function createKelasChart(ctx, data) {
            if (!data || !data.labels || data.labels.length === 0) {
                const container = document.getElementById('kelasChartContainer');
                container.innerHTML = '<div class="empty-state"><i class="fas fa-chart-bar"></i><p>Tidak ada data statistik kelas</p></div>';
                return;
            }

            // Hapus pesan loading jika ada
            const container = document.getElementById('kelasChartContainer');
            container.innerHTML = '<canvas id="kelasChart"></canvas>';
            
            // Dapatkan context baru
            ctx = document.getElementById('kelasChart').getContext('2d');

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Hadir',
                            data: data.hadir || [],
                            backgroundColor: '#22c55e',
                            borderRadius: 6,
                            barPercentage: 0.7,
                            categoryPercentage: 0.8
                        },
                        {
                            label: 'Izin',
                            data: data.izin || [],
                            backgroundColor: '#eab308',
                            borderRadius: 6,
                            barPercentage: 0.7,
                            categoryPercentage: 0.8
                        },
                        {
                            label: 'Sakit',
                            data: data.sakit || [],
                            backgroundColor: '#3b82f6',
                            borderRadius: 6,
                            barPercentage: 0.7,
                            categoryPercentage: 0.8
                        },
                        {
                            label: 'Alpha',
                            data: data.alpha || [],
                            backgroundColor: '#ef4444',
                            borderRadius: 6,
                            barPercentage: 0.7,
                            categoryPercentage: 0.8
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            backgroundColor: '#1e293b',
                            titleColor: '#f1f5f9',
                            bodyColor: '#cbd5e1',
                            borderColor: '#334155',
                            borderWidth: 1,
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    let value = context.raw || 0;
                                    return label + ': ' + value + ' siswa';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            stacked: false,
                            ticks: {
                                font: {
                                    size: 11,
                                    weight: '500'
                                }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.05)',
                                drawBorder: false
                            },
                            title: {
                                display: true,
                                text: 'Jumlah Siswa',
                                font: {
                                    size: 11,
                                    weight: '500'
                                },
                                color: '#64748b'
                            },
                            ticks: {
                                stepSize: 1,
                                font: {
                                    size: 11
                                },
                                callback: function(value) {
                                    return value + ' siswa';
                                }
                            }
                        }
                    }
                }
            });
        }

        // Inisialisasi grafik absensi
        document.addEventListener('DOMContentLoaded', function() {
            // Grafik Absensi
            const ctx = document.getElementById('absensiChart').getContext('2d');
            
            // Data dari PHP
            const chartLabels = <?= isset($grafik_bulanan['labels']) ? json_encode($grafik_bulanan['labels']) : '[]' ?>;
            const chartHadir = <?= isset($grafik_bulanan['hadir']) ? json_encode($grafik_bulanan['hadir']) : '[]' ?>;
            const chartIzin = <?= isset($grafik_bulanan['izin']) ? json_encode($grafik_bulanan['izin']) : '[]' ?>;
            const chartSakit = <?= isset($grafik_bulanan['sakit']) ? json_encode($grafik_bulanan['sakit']) : '[]' ?>;
            const chartAlpha = <?= isset($grafik_bulanan['alpha']) ? json_encode($grafik_bulanan['alpha']) : '[]' ?>; // TAMBAHKAN ALPHA
            
            const absensiChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartLabels,
                    datasets: [
                        {
                            label: 'Hadir',
                            data: chartHadir,
                            borderColor: '#22c55e',
                            backgroundColor: 'rgba(34, 197, 94, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#22c55e',
                            pointBorderColor: 'white',
                            pointBorderWidth: 2,
                            pointRadius: 4
                        },
                        {
                            label: 'Izin',
                            data: chartIzin,
                            borderColor: '#eab308',
                            backgroundColor: 'rgba(234, 179, 8, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#eab308',
                            pointBorderColor: 'white',
                            pointBorderWidth: 2,
                            pointRadius: 4
                        },
                        {
                            label: 'Sakit',
                            data: chartSakit,
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#3b82f6',
                            pointBorderColor: 'white',
                            pointBorderWidth: 2,
                            pointRadius: 4
                        },
                        {
                            label: 'Alpha', // TAMBAHKAN DATASET ALPHA
                            data: chartAlpha,
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#ef4444',
                            pointBorderColor: 'white',
                            pointBorderWidth: 2,
                            pointRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                padding: 15,
                                font: { size: 11 }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0,0,0,0.05)' },
                            ticks: { stepSize: 1 }
                        }
                    }
                }
            });

            // Grafik Kelas
            const kelasData = <?= isset($statistik_kelas) ? json_encode($statistik_kelas) : '[]' ?>;
            createKelasChart(null, kelasData);

            // Simpan chart instance untuk update nanti
            window.absensiChart = absensiChart;
        });

        // Fungsi update chart
        function updateChart(periode) {
            fetch('get_chart_data.php?periode=' + periode)
                .then(response => response.json())
                .then(data => {
                    if (window.absensiChart) {
                        window.absensiChart.data.labels = data.labels || [];
                        window.absensiChart.data.datasets[0].data = data.hadir || [];
                        window.absensiChart.data.datasets[1].data = data.izin || [];
                        window.absensiChart.data.datasets[2].data = data.sakit || [];
                        window.absensiChart.data.datasets[3].data = data.alpha || []; // TAMBAHKAN ALPHA
                        window.absensiChart.update();
                    }
                })
                .catch(error => console.log('Error:', error));
        }

        // Fungsi mark all read untuk notifikasi
        function markAllRead() {
            fetch('mark_notifications_read.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                })
                .catch(() => {
                    // Fallback: reload page
                    location.reload();
                });
        }

        // Fungsi toggle user menu
        function toggleUserMenu() {
            document.getElementById("userMenu").classList.toggle("show");
        }

        // Jam realtime
        setInterval(function() {
            const now = new Date();
            const jamElement = document.getElementById("jam");
            if (jamElement) {
                jamElement.innerHTML = now.toLocaleTimeString('id-ID');
            }
        }, 1000);

        // Click outside to close user menu
        document.addEventListener('click', function(e) {
            const userMenu = document.getElementById('userMenu');
            const userBtn = document.querySelector('.user-btn');
            
            if (userMenu && userBtn && !userBtn.contains(e.target) && !userMenu.contains(e.target)) {
                userMenu.classList.remove('show');
            }
        });
    </script>
</body>
</html>