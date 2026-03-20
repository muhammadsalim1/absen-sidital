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

// ==================== CEK DAN BUAT TABEL JIKA BELUM ADA ====================
$cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'izin_sakit'");
if (mysqli_num_rows($cek_tabel) == 0) {
    mysqli_query($koneksi, 
        "CREATE TABLE IF NOT EXISTS izin_sakit (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nisn VARCHAR(20) NOT NULL,
            nama VARCHAR(100) NOT NULL,
            jenis ENUM('Izin','Sakit') NOT NULL,
            tanggal DATE NOT NULL,
            keterangan TEXT,
            surat_keterangan VARCHAR(255),
            status ENUM('Pending','Disetujui','Ditolak') DEFAULT 'Pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (nisn),
            INDEX (tanggal),
            INDEX (status)
        )");
}

// ==================== PROSES FORM ====================
if(isset($_POST['tambah'])) {
    $nisn = mysqli_real_escape_string($koneksi, $_POST['nisn']);
    $jenis = mysqli_real_escape_string($koneksi, $_POST['jenis']);
    $tanggal = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $keterangan = mysqli_real_escape_string($koneksi, $_POST['keterangan']);
    
    if(strtotime($tanggal) < strtotime(date('Y-m-d'))) {
        $error = "Tanggal tidak boleh kurang dari hari ini!";
    } else {
        $cek_siswa = mysqli_query($koneksi, "SELECT * FROM siswa1 WHERE nisn='$nisn'");
        if(mysqli_num_rows($cek_siswa) == 0) {
            $error = "Siswa dengan NISN $nisn tidak ditemukan!";
        } else {
            $surat = "";
            if(!empty($_FILES['surat']['name'])) {
                $folder = "uploads/surat/";
                if (!is_dir($folder)) mkdir($folder, 0777, true);
                
                $file_ext = strtolower(pathinfo($_FILES['surat']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg','jpeg','png','pdf'];
                
                if(in_array($file_ext, $allowed)) {
                    $surat = time() . '_' . $_FILES['surat']['name'];
                    move_uploaded_file($_FILES['surat']['tmp_name'], $folder . $surat);
                } else {
                    $error = "Format file harus JPG, PNG, atau PDF!";
                }
            }
            
            if(!isset($error)) {
                $siswa = mysqli_fetch_assoc($cek_siswa);
                $nama = $siswa['nama'];
                
                $cek_izin = mysqli_query($koneksi, 
                    "SELECT * FROM izin_sakit WHERE nisn='$nisn' AND tanggal='$tanggal' AND status='Pending'");
                
                if(mysqli_num_rows($cek_izin) > 0) {
                    $error = "Sudah ada pengajuan untuk tanggal $tanggal yang masih pending!";
                } else {
                    $cek_absen = mysqli_query($koneksi, "SELECT * FROM absensi1 WHERE nisn='$nisn' AND tanggal='$tanggal'");
                    if(mysqli_num_rows($cek_absen) > 0) {
                        $error = "Siswa sudah melakukan absensi pada tanggal $tanggal!";
                    } else {
                        mysqli_query($koneksi,
                            "INSERT INTO izin_sakit (nisn, nama, jenis, tanggal, keterangan, surat_keterangan)
                             VALUES ('$nisn', '$nama', '$jenis', '$tanggal', '$keterangan', '$surat')");
                        
                        header("Location: izin_sakit.php?success=1");
                        exit;
                    }
                }
            }
        }
    }
}

if(isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    $data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM izin_sakit WHERE id='$id'"));
    
    if($data) {
        mysqli_query($koneksi, "UPDATE izin_sakit SET status='Disetujui' WHERE id='$id'");
        
        $cek_absen = mysqli_query($koneksi, 
            "SELECT * FROM absensi1 WHERE nisn='{$data['nisn']}' AND tanggal='{$data['tanggal']}'");
        
        if(mysqli_num_rows($cek_absen) == 0) {
            $siswa = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama FROM siswa1 WHERE nisn='{$data['nisn']}'"));
            $nama = $siswa['nama'] ?? $data['nama'];
            
            mysqli_query($koneksi,
                "INSERT INTO absensi1 (nisn, nama, status, tanggal, jam_masuk, keterangan)
                 VALUES ('{$data['nisn']}', '$nama', '{$data['jenis']}', '{$data['tanggal']}', 
                         '00:00:00', '{$data['keterangan']}')");
        }
        
        header("Location: izin_sakit.php?approved=1");
        exit;
    }
}

if(isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    mysqli_query($koneksi, "UPDATE izin_sakit SET status='Ditolak' WHERE id='$id'");
    header("Location: izin_sakit.php?rejected=1");
    exit;
}

if(isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT surat_keterangan FROM izin_sakit WHERE id='$id'"));
    
    if($data && $data['surat_keterangan'] && file_exists("uploads/surat/".$data['surat_keterangan'])) {
        unlink("uploads/surat/".$data['surat_keterangan']);
    }
    
    mysqli_query($koneksi, "DELETE FROM izin_sakit WHERE id='$id'");
    header("Location: izin_sakit.php?deleted=1");
    exit;
}

// ==================== AMBIL DATA KELAS UNTUK FILTER ====================
$kelas_list = [];
$query_kelas = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM siswa1 WHERE kelas IS NOT NULL AND kelas != '' ORDER BY kelas");
while($k = mysqli_fetch_assoc($query_kelas)) {
    $kelas_list[] = $k['kelas'];
}

// ==================== AMBIL DATA DENGAN FILTER ====================
$where = "1=1";

if(isset($_GET['search']) && !empty($_GET['search'])) {
    $search = mysqli_real_escape_string($koneksi, $_GET['search']);
    $where .= " AND (i.nisn LIKE '%$search%' OR i.nama LIKE '%$search%' OR i.keterangan LIKE '%$search%')";
}

if(isset($_GET['kelas']) && !empty($_GET['kelas'])) {
    $kelas_filter = mysqli_real_escape_string($koneksi, $_GET['kelas']);
    $where .= " AND s.kelas = '$kelas_filter'";
}

if(isset($_GET['status']) && !empty($_GET['status'])) {
    $status = mysqli_real_escape_string($koneksi, $_GET['status']);
    $where .= " AND i.status = '$status'";
}

if(isset($_GET['jenis']) && !empty($_GET['jenis'])) {
    $jenis = mysqli_real_escape_string($koneksi, $_GET['jenis']);
    $where .= " AND i.jenis = '$jenis'";
}

if(isset($_GET['tanggal_awal']) && !empty($_GET['tanggal_awal'])) {
    $tanggal_awal = mysqli_real_escape_string($koneksi, $_GET['tanggal_awal']);
    $where .= " AND i.tanggal >= '$tanggal_awal'";
}
if(isset($_GET['tanggal_akhir']) && !empty($_GET['tanggal_akhir'])) {
    $tanggal_akhir = mysqli_real_escape_string($koneksi, $_GET['tanggal_akhir']);
    $where .= " AND i.tanggal <= '$tanggal_akhir'";
}

$total_pending = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM izin_sakit WHERE status='Pending'"))['total'];

$izin = mysqli_query($koneksi,
    "SELECT i.*, s.foto, s.kelas 
     FROM izin_sakit i
     LEFT JOIN siswa1 s ON s.nisn = i.nisn
     WHERE $where
     ORDER BY 
        CASE i.status 
            WHEN 'Pending' THEN 1 
            WHEN 'Disetujui' THEN 2 
            ELSE 3 
        END, i.tanggal DESC, i.created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Izin & Sakit - <?= htmlspecialchars($pengaturan['nama_sekolah'] ?? 'SMP PERGURUAN IRA') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        
        body {
            background:#f3f5fdf0;
        }

        .sidebar {
            width: 280px;
            height: 100vh;
            position: fixed;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: white;
            overflow-y: auto;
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
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .date-indicator {
            font-size: 14px;
            color: #64748b;
            font-weight: normal;
            background: #f1f5f9;
            padding: 5px 12px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 5px;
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
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 8px;
        }

        .datetime-box:hover {
            background: #f1f5f9;
        }

        .datetime-box i {
            margin-right: 5px;
        }

        .time {
            margin-top: 3px;
            font-weight: 500;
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

        .main-content {
            margin-left: 280px;
            padding: 30px;
        }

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

        .filter-section {
            background: white;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .filter-row {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 150px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 5px;
            color: #64748b;
            font-size: 12px;
            font-weight: 500;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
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

        .btn-outline {
            background: white;
            border: 1px solid #e2e8f0;
            color: #64748b;
        }

        .btn-outline:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }

        .btn-add {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            color: white;
        }

        .btn-add:hover {
            background: #0f172a;
        }

        .card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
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

        .info-text {
            color: #64748b;
            font-size: 14px;
            background: #f8fafc;
            padding: 5px 10px;
            border-radius: 20px;
        }

        .table-responsive {
            overflow-x: auto;
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1300px;
        }

        th {
            background: #f8fafc;
            color: #64748b;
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
            background: #f8fafc;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
            display: inline-block;
        }

        .badge-pending { background: #fef9c3; color: #854d0e; }
        .badge-approved { background: #dcfce7; color: #166534; }
        .badge-rejected { background: #fee2e2; color: #991b1b; }
        .badge-izin { background: #dbeafe; color: #1e40af; }
        .badge-sakit { background: #fef9c3; color: #854d0e; }
        
        .badge-kelas {
            background: #f1f5f9;
            color: #334155;
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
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

        .btn-approve { background: #22c55e; }
        .btn-reject { background: #ef4444; }
        .btn-delete { background: #ef4444; }
        .btn-file { background: #3b82f6; }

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
        .form-group select,
        .form-group textarea {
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

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .text-center {
            text-align: center;
        }

        .foto-thumb {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid #e2e8f0;
        }

        .empty-state {
            text-align: center;
            color: #94a3b8;
            padding: 40px;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 10px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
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
            <a href="dashboard_profesional.php" class="menu-item"><i class="fas fa-chart-pie"></i> Dashboard</a>
            <a href="absensi_siswa.php" class="menu-item"><i class="fas fa-fingerprint"></i> Absensi Harian</a>
            <a href="data_siswa.php" class="menu-item"><i class="fas fa-users"></i> Data Siswa</a>
            <a href="kelas.php" class="menu-item"><i class="fas fa-school"></i> Data Kelas</a>
            <a href="data_guru.php" class="menu-item"><i class="fas fa-user-tie"></i> Data Guru</a>
            <a href="izin_sakit.php" class="menu-item active"><i class="fas fa-notes-medical"></i> Izin & Sakit
                <?php if($total_pending > 0): ?>
                <span class="badge-menu"><?= $total_pending ?></span>
                <?php endif; ?>
            </a>
            <a href="rekap_absensi.php" class="menu-item"><i class="fas fa-file-alt"></i> Rekap Absensi</a>
            <a href="pengaturan_sistem.php" class="menu-item"><i class="fas fa-cog"></i> Pengaturan</a>
        </div>
    </div>

    <div class="topbar">
        <div class="page-title">
            IZIN & SAKIT
    
        </div>

        <div class="topbar-right">
            <div class="datetime-box" onclick="location.reload()" title="Klik untuk refresh">
                <div class="date"><i class="fas fa-calendar-alt"></i> <span id="currentDate"></span></div>
                <div class="time"><i class="far fa-clock"></i> <span id="jam"></span></div>
            </div>

            <div class="user-dropdown">
                <button class="user-btn" onclick="toggleUserMenu()">
                    <i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['username'] ?? 'Administrator'); ?> <i class="fas fa-caret-down"></i>
                </button>
                <div class="dropdown-menu" id="userMenu">
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </div>

    <div class="main-content">
        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> Pengajuan berhasil ditambahkan!</div>
        <?php endif; ?>
        
        <?php if(isset($_GET['approved'])): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> Pengajuan berhasil disetujui dan ditambahkan ke absensi!</div>
        <?php endif; ?>
        
        <?php if(isset($_GET['rejected'])): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> Pengajuan berhasil ditolak!</div>
        <?php endif; ?>
        
        <?php if(isset($_GET['deleted'])): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> Data pengajuan berhasil dihapus!</div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <div class="filter-section">
            <form method="GET" action="" id="filterForm">
                <div class="filter-row">
                    <div class="filter-group">
                        <label><i class="fas fa-search"></i> Pencarian</label>
                        <input type="text" name="search" placeholder="Cari NISN, Nama, atau Keterangan..." value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="fas fa-school"></i> Kelas</label>
                        <select name="kelas">
                            <option value="">Semua Kelas</option>
                            <?php 
                            $kelas_options = ['7A', '7B', '8A', '8B', '9A', '9B'];
                            foreach($kelas_options as $kls): 
                            ?>
                                <option value="<?= $kls ?>" <?= (isset($_GET['kelas']) && $_GET['kelas'] == $kls) ? 'selected' : '' ?>><?= $kls ?></option>
                            <?php endforeach; ?>
                            
                            <?php foreach($kelas_list as $kls): 
                                if(!in_array($kls, $kelas_options)): 
                            ?>
                                <option value="<?= $kls ?>" <?= (isset($_GET['kelas']) && $_GET['kelas'] == $kls) ? 'selected' : '' ?>><?= $kls ?></option>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="fas fa-tag"></i> Status</label>
                        <select name="status">
                            <option value="">Semua Status</option>
                            <option value="Pending" <?= (isset($_GET['status']) && $_GET['status'] == 'Pending') ? 'selected' : '' ?>>Pending</option>
                            <option value="Disetujui" <?= (isset($_GET['status']) && $_GET['status'] == 'Disetujui') ? 'selected' : '' ?>>Disetujui</option>
                            <option value="Ditolak" <?= (isset($_GET['status']) && $_GET['status'] == 'Ditolak') ? 'selected' : '' ?>>Ditolak</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="fas fa-filter"></i> Jenis</label>
                        <select name="jenis">
                            <option value="">Semua Jenis</option>
                            <option value="Izin" <?= (isset($_GET['jenis']) && $_GET['jenis'] == 'Izin') ? 'selected' : '' ?>>Izin</option>
                            <option value="Sakit" <?= (isset($_GET['jenis']) && $_GET['jenis'] == 'Sakit') ? 'selected' : '' ?>>Sakit</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="fas fa-calendar-start"></i> Tanggal Awal</label>
                        <input type="date" name="tanggal_awal" value="<?= isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : '' ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="fas fa-calendar-end"></i> Tanggal Akhir</label>
                        <input type="date" name="tanggal_akhir" value="<?= isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : '' ?>">
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                        <button type="button" class="btn btn-outline" onclick="window.location.href='izin_sakit.php'"><i class="fas fa-undo"></i> Reset</button>
                        <button type="button" class="btn btn-add" onclick="openModal()"><i class="fas fa-plus"></i> Tambah</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> Daftar Pengajuan Izin & Sakit</h3>
                <span class="info-text"><i class="fas fa-database"></i> Total: <?= mysqli_num_rows($izin) ?> data</span>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Foto</th>
                            <th>NISN</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Jenis</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Status</th>
                            <th>File</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($izin) > 0): ?>
                            <?php $no = 1; while($row = mysqli_fetch_assoc($izin)): ?>
                            <tr <?= ($row['tanggal'] < date('Y-m-d') && $row['status'] == 'Pending') ? 'style="opacity: 0.7;"' : '' ?>>
                                <td class="text-center"><?= $no++ ?></td>
                                <td class="text-center">
                                    <?php 
                                    // Buat inisial dari nama
                                    $inisial = '';
                                    if (!empty($row['nama'])) {
                                        $nama_parts = explode(' ', $row['nama']);
                                        if (count($nama_parts) >= 2) {
                                            $inisial = strtoupper(substr($nama_parts[0], 0, 1) . substr(end($nama_parts), 0, 1));
                                        } else {
                                            $inisial = strtoupper(substr($row['nama'], 0, 2));
                                        }
                                    }
                                    
                                    // Cek apakah foto ada di folder siswa
                                    $foto_path = '';
                                    if (!empty($row['foto'])) {
                                        if (file_exists('uploads/siswa/' . $row['foto'])) {
                                            $foto_path = 'uploads/siswa/' . $row['foto'] . '?t=' . time();
                                        } elseif (file_exists('uploads/' . $row['foto'])) {
                                            $foto_path = 'uploads/' . $row['foto'] . '?t=' . time();
                                        }
                                    }
                                    
                                    if ($foto_path): ?>
                                        <img src="<?= $foto_path ?>" class="foto-thumb" alt="Foto <?= htmlspecialchars($row['nama']) ?>" onerror="this.src='https://via.placeholder.com/50?text=<?= urlencode($inisial ?: '?') ?>'">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/50?text=<?= urlencode($inisial ?: '?') ?>" class="foto-thumb" alt="Foto <?= htmlspecialchars($row['nama']) ?>">
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['nisn']) ?></td>
                                <td><?= htmlspecialchars($row['nama']) ?></td>
                                <td>
                                    <?php if(!empty($row['kelas'])): ?>
                                        <span class="badge-kelas"><?= htmlspecialchars($row['kelas']) ?></span>
                                    <?php else: ?>
                                        <span style="color: #94a3b8;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?= $row['jenis'] == 'Izin' ? 'badge-izin' : 'badge-sakit' ?>"><?= $row['jenis'] ?></span></td>
                                <td>
                                    <?= date('d/m/Y', strtotime($row['tanggal'])) ?>
                                    <?php if($row['tanggal'] > date('Y-m-d')): ?><br><small style="color: #3b82f6;">(Akan datang)</small>
                                    <?php elseif($row['tanggal'] == date('Y-m-d')): ?><br><small style="color: #22c55e;">(Hari ini)</small><?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['keterangan'] ?: '-') ?></td>
                                <td>
                                    <?php if($row['status'] == 'Pending'): ?><span class="badge badge-pending">Pending</span>
                                    <?php elseif($row['status'] == 'Disetujui'): ?><span class="badge badge-approved">Disetujui</span>
                                    <?php else: ?><span class="badge badge-rejected">Ditolak</span><?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if($row['surat_keterangan']): ?>
                                        <a href="uploads/surat/<?= $row['surat_keterangan'] ?>" target="_blank" class="action-btn btn-file" title="Lihat Surat"><i class="fas fa-file-pdf"></i></a>
                                    <?php else: ?><span style="color: #94a3b8;">-</span><?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="action-btns">
                                        <?php if($row['status'] == 'Pending' && $row['tanggal'] >= date('Y-m-d')): ?>
                                            <a href="?approve=<?= $row['id'] ?>&<?= http_build_query($_GET) ?>" class="action-btn btn-approve" onclick="return confirm('Setujui pengajuan ini?')" title="Setujui"><i class="fas fa-check"></i></a>
                                            <a href="?reject=<?= $row['id'] ?>&<?= http_build_query($_GET) ?>" class="action-btn btn-reject" onclick="return confirm('Tolak pengajuan ini?')" title="Tolak"><i class="fas fa-times"></i></a>
                                        <?php endif; ?>
                                        <a href="?hapus=<?= $row['id'] ?>&<?= http_build_query($_GET) ?>" class="action-btn btn-delete" onclick="return confirm('Yakin ingin menghapus data ini?')" title="Hapus"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="11"><div class="empty-state"><i class="fas fa-inbox"></i><p>Belum ada data pengajuan izin/sakit</p><?php if(isset($_GET['search']) || isset($_GET['kelas']) || isset($_GET['status']) || isset($_GET['jenis']) || isset($_GET['tanggal_awal'])): ?><small><a href="izin_sakit.php" style="color: #3b82f6;">Reset filter</a></small><?php endif; ?></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal" id="modalIzin">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle"></i> Tambah Pengajuan Izin/Sakit</h3>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            
            <form method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label><i class="fas fa-id-card"></i> NISN *</label>
                    <input type="text" name="nisn" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Jenis *</label>
                    <select name="jenis" required>
                        <option value="">- Pilih Jenis -</option>
                        <option value="Izin">Izin</option>
                        <option value="Sakit">Sakit</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Tanggal *</label>
                    <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Keterangan</label>
                    <textarea name="keterangan" rows="3" placeholder="Alasan izin/sakit..."></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-file"></i> Surat Keterangan (opsional)</label>
                    <input type="file" name="surat" accept=".jpg,.jpeg,.png,.pdf">
                </div>
                
                <button type="submit" name="tambah" class="btn-submit btn-save"><i class="fas fa-paper-plane"></i> Ajukan</button>
            </form>
        </div>
    </div>

    <script>
        function openModal() { document.getElementById('modalIzin').style.display = 'flex'; }
        function closeModal() { document.getElementById('modalIzin').style.display = 'none'; }

        function toggleUserMenu() { document.getElementById("userMenu").classList.toggle("show"); }

        document.addEventListener('click', function(e) {
            const userMenu = document.getElementById('userMenu');
            const userBtn = document.querySelector('.user-btn');
            if (userMenu && userBtn && !userBtn.contains(e.target) && !userMenu.contains(e.target)) userMenu.classList.remove('show');
        });

        window.onclick = function(e) {
            const modal = document.getElementById('modalIzin');
            if (e.target == modal) modal.style.display = 'none';
        }

        function updateDateTime() {
            const now = new Date();
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            document.getElementById('currentDate').innerHTML = now.toLocaleDateString('id-ID', options);
            document.getElementById('jam').innerHTML = now.toLocaleTimeString('id-ID');
        }
        setInterval(updateDateTime, 1000);
        updateDateTime();

        document.querySelectorAll('.filter-group select, .filter-group input[type="date"]').forEach(el => {
            el.addEventListener('change', function() { document.getElementById('filterForm').submit(); });
        });

        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'n') { e.preventDefault(); openModal(); }
            if (e.ctrlKey && e.key === 'f') { e.preventDefault(); document.querySelector('input[name="search"]').focus(); }
        });

        setTimeout(() => { document.querySelectorAll('.alert').forEach(a => a.remove()); }, 5000);
    </script>
</body>
</html>