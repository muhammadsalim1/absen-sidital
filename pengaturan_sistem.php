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

// Proses update pengaturan
if(isset($_POST['simpan'])) {
    // Validasi input
    $nama_sekolah = mysqli_real_escape_string($koneksi, trim($_POST['nama_sekolah']));
    $alamat = mysqli_real_escape_string($koneksi, trim($_POST['alamat']));
    $telepon = mysqli_real_escape_string($koneksi, trim($_POST['telepon']));
    $email = mysqli_real_escape_string($koneksi, trim($_POST['email']));
    $jam_masuk = mysqli_real_escape_string($koneksi, $_POST['jam_masuk']);
    $jam_pulang = mysqli_real_escape_string($koneksi, $_POST['jam_pulang']);
    $toleransi = (int)$_POST['toleransi'];
    $kepsek = mysqli_real_escape_string($koneksi, trim($_POST['kepsek']));
    
    // Validasi jam
    if(empty($jam_masuk)) $jam_masuk = '07:00:00';
    if(empty($jam_pulang)) $jam_pulang = '14:00:00';
    if($toleransi < 0) $toleransi = 15;
    
    // Upload logo
    if(!empty($_FILES['logo']['name'])) {
        $folder = "uploads/logo/";
        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }
        
        // Validasi file
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['logo']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if(in_array($ext, $allowed)) {
            $logo = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "_", $filename);
            
            if(move_uploaded_file($_FILES['logo']['tmp_name'], $folder . $logo)) {
                // Hapus logo lama
                $result = mysqli_query($koneksi, "SELECT logo FROM pengaturan WHERE id=1");
                if($result && mysqli_num_rows($result) > 0) {
                    $old = mysqli_fetch_assoc($result);
                    if(!empty($old['logo']) && file_exists($folder . $old['logo'])) {
                        unlink($folder . $old['logo']);
                    }
                }
                
                mysqli_query($koneksi, "UPDATE pengaturan SET logo='$logo' WHERE id=1");
            }
        } else {
            $error = "Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau GIF.";
        }
    }
    
    // Update pengaturan
    $query = "UPDATE pengaturan SET 
              nama_sekolah='$nama_sekolah',
              alamat='$alamat',
              telepon='$telepon',
              email='$email',
              jam_masuk='$jam_masuk',
              jam_pulang='$jam_pulang',
              toleransi_keterlambatan='$toleransi',
              kepsek='$kepsek'
              WHERE id=1";
    
    if(mysqli_query($koneksi, $query)) {
        if(function_exists('tambahNotifikasi')) {
            tambahNotifikasi($koneksi, 'Pengaturan Diperbarui', 'Pengaturan sistem telah diperbarui', 'info');
        }
        header("Location: pengaturan_sistem.php?success=1");
        exit;
    } else {
        $error = "Error: " . mysqli_error($koneksi);
    }
}

// Proses tambah tahun ajaran
if(isset($_POST['tambah_tahun'])) {
    $tahun = mysqli_real_escape_string($koneksi, trim($_POST['tahun']));
    $semester = mysqli_real_escape_string($koneksi, $_POST['semester']);
    $tanggal_mulai = mysqli_real_escape_string($koneksi, $_POST['tanggal_mulai']);
    $tanggal_selesai = mysqli_real_escape_string($koneksi, $_POST['tanggal_selesai']);
    
    // Validasi
    if(empty($tahun) || empty($semester) || empty($tanggal_mulai) || empty($tanggal_selesai)) {
        $error = "Semua field harus diisi!";
    } elseif(strtotime($tanggal_selesai) < strtotime($tanggal_mulai)) {
        $error = "Tanggal selesai harus setelah tanggal mulai!";
    } else {
        // Nonaktifkan semua tahun ajaran sebelumnya
        mysqli_query($koneksi, "UPDATE tahun_ajaran SET status='Tidak Aktif'");
        
        $query = "INSERT INTO tahun_ajaran (tahun, semester, tanggal_mulai, tanggal_selesai, status) 
                  VALUES ('$tahun', '$semester', '$tanggal_mulai', '$tanggal_selesai', 'Aktif')";
        
        if(mysqli_query($koneksi, $query)) {
            if(function_exists('tambahNotifikasi')) {
                tambahNotifikasi($koneksi, 'Tahun Ajaran Baru', "Tahun ajaran $tahun $semester telah ditambahkan", 'success');
            }
            header("Location: pengaturan_sistem.php?tahun_success=1");
            exit;
        } else {
            $error = "Error: " . mysqli_error($koneksi);
        }
    }
}

// Proses aktifkan tahun ajaran
if(isset($_GET['aktifkan_tahun'])) {
    $id = (int)$_GET['aktifkan_tahun'];
    
    if($id > 0) {
        // Nonaktifkan semua
        mysqli_query($koneksi, "UPDATE tahun_ajaran SET status='Tidak Aktif'");
        // Aktifkan yang dipilih
        mysqli_query($koneksi, "UPDATE tahun_ajaran SET status='Aktif' WHERE id=$id");
        
        $result = mysqli_query($koneksi, "SELECT tahun, semester FROM tahun_ajaran WHERE id=$id");
        if($result && mysqli_num_rows($result) > 0) {
            $ta = mysqli_fetch_assoc($result);
            if(function_exists('tambahNotifikasi')) {
                tambahNotifikasi($koneksi, 'Tahun Ajaran Aktif', "Tahun ajaran {$ta['tahun']} {$ta['semester']} diaktifkan", 'info');
            }
        }
        
        header("Location: pengaturan_sistem.php?aktif_success=1");
        exit;
    }
}

// Proses hapus tahun ajaran
if(isset($_GET['hapus_tahun'])) {
    $id = (int)$_GET['hapus_tahun'];
    
    if($id > 0) {
        $result = mysqli_query($koneksi, "SELECT tahun, semester, status FROM tahun_ajaran WHERE id=$id");
        if($result && mysqli_num_rows($result) > 0) {
            $ta = mysqli_fetch_assoc($result);
            
            if($ta['status'] == 'Aktif') {
                $error = "Tidak dapat menghapus tahun ajaran yang sedang aktif!";
            } else {
                mysqli_query($koneksi, "DELETE FROM tahun_ajaran WHERE id=$id");
                if(function_exists('tambahNotifikasi')) {
                    tambahNotifikasi($koneksi, 'Tahun Ajaran Dihapus', "Tahun ajaran {$ta['tahun']} {$ta['semester']} telah dihapus", 'warning');
                }
                header("Location: pengaturan_sistem.php?hapus_success=1");
                exit;
            }
        }
    }
}

// Ambil data pengaturan
$query_pengaturan = mysqli_query($koneksi, "SELECT * FROM pengaturan WHERE id=1");
if($query_pengaturan && mysqli_num_rows($query_pengaturan) > 0) {
    $pengaturan = mysqli_fetch_assoc($query_pengaturan);
} else {
    // Insert default jika belum ada
    mysqli_query($koneksi, "INSERT INTO pengaturan (nama_sekolah) VALUES ('SMP PERGURUAN IRA')");
    $pengaturan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan WHERE id=1"));
}

// Set default values
$pengaturan['alamat'] = $pengaturan['alamat'] ?? '';
$pengaturan['telepon'] = $pengaturan['telepon'] ?? '';
$pengaturan['email'] = $pengaturan['email'] ?? '';
$pengaturan['jam_masuk'] = $pengaturan['jam_masuk'] ?? '07:00:00';
$pengaturan['jam_pulang'] = $pengaturan['jam_pulang'] ?? '14:00:00';
$pengaturan['toleransi_keterlambatan'] = $pengaturan['toleransi_keterlambatan'] ?? 15;
$pengaturan['kepsek'] = $pengaturan['kepsek'] ?? '';

// Ambil tahun ajaran
$tahun_ajaran = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran ORDER BY 
    CASE status WHEN 'Aktif' THEN 0 ELSE 1 END, id DESC");

// Hitung statistik
$total_siswa = function_exists('getTotalSiswa') ? getTotalSiswa($koneksi) : 0;
$result_guru = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM guru");
$total_guru = ($result_guru && mysqli_num_rows($result_guru) > 0) ? mysqli_fetch_assoc($result_guru)['total'] : 0;
$result_kelas = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kelas");
$total_kelas = ($result_kelas && mysqli_num_rows($result_kelas) > 0) ? mysqli_fetch_assoc($result_kelas)['total'] : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Sistem - <?= htmlspecialchars($pengaturan['nama_sekolah']) ?></title>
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

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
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

        /* Settings Grid */
        .settings-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .card-header h3 {
            color: #1e293b;
            font-size: 18px;
        }

        .card-header i {
            color: #3b82f6;
            font-size: 20px;
        }

        /* Form */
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
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
            background: white;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #94a3b8;
            font-size: 12px;
        }

        /* Buttons */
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
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59,130,246,0.3);
        }

        .btn-success {
            background: #22c55e;
            color: white;
        }

        .btn-success:hover {
            background: #16a34a;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(34,197,94,0.3);
        }

        .btn-warning {
            background: #eab308;
            color: white;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        /* Table */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8fafc;
            color: #64748b;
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
            background: #f8fafc;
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

        .badge-secondary {
            background: #f1f5f9;
            color: #475569;
        }

        /* Info Table */
        .info-table {
            width: 100%;
        }

        .info-table td {
            padding: 8px 0;
            border: none;
        }

        .info-table td:first-child {
            color: #64748b;
            width: 120px;
        }

        .info-table td:last-child {
            color: #1e293b;
            font-weight: 500;
        }

        /* Logo Preview */
        .logo-preview {
            margin-bottom: 15px;
            text-align: center;
        }

        .logo-preview img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 3px solid #3b82f6;
            padding: 3px;
            object-fit: cover;
        }

        hr {
            margin: 20px 0;
            border: none;
            border-top: 1px solid #f1f5f9;
        }

        .action-btns {
            display: flex;
            gap: 5px;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 0;
                overflow: hidden;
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
            <img src="<?= !empty($pengaturan['logo']) ? 'uploads/logo/'.htmlspecialchars($pengaturan['logo']) : 'logo.png' ?>" 
                 alt="Logo" 
                 onerror="this.src='logo.png'">
            <h3><?= htmlspecialchars($pengaturan['nama_sekolah']) ?></h3>
            <p>Tahun Ajaran <?= htmlspecialchars(function_exists('getTahunAjaranAktif') ? getTahunAjaranAktif($koneksi) : '-') ?></p>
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
                if(function_exists('getJumlahIzinPending')) {
                    $jumlah_izin = getJumlahIzinPending($koneksi);
                    if($jumlah_izin > 0): 
                ?>
                <span class="badge-menu"><?= $jumlah_izin ?></span>
                <?php 
                    endif;
                } 
                ?>
            </a>
            <a href="rekap_absensi.php" class="menu-item">
                <i class="fas fa-file-alt"></i> Rekap Absensi
            </a>
            <a href="pengaturan_sistem.php" class="menu-item active">
                <i class="fas fa-cog"></i> Pengaturan
            </a>
        </div>
    </div>

    <!-- Topbar -->
    <div class="topbar">
        <h1 class="page-title">Pengaturan Sistem</h1>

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
        <!-- Alert Messages -->
        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Pengaturan berhasil disimpan!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['tahun_success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Tahun ajaran baru berhasil ditambahkan!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['aktif_success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Tahun ajaran berhasil diaktifkan!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['hapus_success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Tahun ajaran berhasil dihapus!
            </div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Quick Stats -->
        <div class="quick-stats">
            <div class="quick-stat">
                <div class="value"><?= $total_siswa ?></div>
                <div class="label">Total Siswa</div>
            </div>
            <div class="quick-stat">
                <div class="value"><?= $total_guru ?></div>
                <div class="label">Total Guru</div>
            </div>
            <div class="quick-stat">
                <div class="value"><?= $total_kelas ?></div>
                <div class="label">Total Kelas</div>
            </div>
        </div>

        <!-- Settings Grid -->
        <div class="settings-grid">
            <!-- Kiri: Pengaturan Umum -->
            <div>
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-building"></i>
                        <h3>Pengaturan Umum</h3>
                    </div>
                    
                    <div class="logo-preview">
                        <img src="<?= !empty($pengaturan['logo']) ? 'uploads/logo/'.htmlspecialchars($pengaturan['logo']) : 'logo.png' ?>" 
                             alt="Logo Sekolah"
                             id="logoPreview"
                             onerror="this.src='logo.png'">
                    </div>
                    
                    <form method="post" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Nama Sekolah</label>
                            <input type="text" name="nama_sekolah" value="<?= htmlspecialchars($pengaturan['nama_sekolah']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Alamat</label>
                            <textarea name="alamat" rows="3"><?= htmlspecialchars($pengaturan['alamat']) ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Telepon</label>
                            <input type="text" name="telepon" value="<?= htmlspecialchars($pengaturan['telepon']) ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($pengaturan['email']) ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Logo Sekolah</label>
                            <input type="file" name="logo" accept="image/*" id="logoInput">
                            <small>Kosongkan jika tidak ingin mengubah logo. Format: JPG, JPEG, PNG, GIF</small>
                        </div>
                        
                        <hr>
                        
                        <div class="card-header" style="margin-top: 10px;">
                            <i class="fas fa-clock"></i>
                            <h3>Pengaturan Waktu</h3>
                        </div>
                        
                        <div class="form-group">
                            <label>Jam Masuk</label>
                            <input type="time" name="jam_masuk" value="<?= htmlspecialchars($pengaturan['jam_masuk']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Jam Pulang</label>
                            <input type="time" name="jam_pulang" value="<?= htmlspecialchars($pengaturan['jam_pulang']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Toleransi Keterlambatan (menit)</label>
                            <input type="number" name="toleransi" value="<?= htmlspecialchars($pengaturan['toleransi_keterlambatan']) ?>" min="0" max="120" required>
                        </div>
                        
                        <hr>
                        
                        <div class="card-header" style="margin-top: 10px;">
                            <i class="fas fa-user-tie"></i>
                            <h3>Kepala Sekolah</h3>
                        </div>
                        
                        <div class="form-group">
                            <label>Nama Kepala Sekolah</label>
                            <input type="text" name="kepsek" value="<?= htmlspecialchars($pengaturan['kepsek']) ?>">
                        </div>
                        
                        <button type="submit" name="simpan" class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-save"></i> Simpan Pengaturan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Kanan: Tahun Ajaran & Info Sistem -->
            <div>
                <!-- Tahun Ajaran -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-calendar-alt"></i>
                        <h3>Tahun Ajaran</h3>
                    </div>
                    
                    <form method="post" style="margin-bottom: 20px;" onsubmit="return validateTahunAjaran()">
                        <div class="form-group">
                            <label>Tahun Ajaran</label>
                            <input type="text" name="tahun" placeholder="Contoh: 2024/2025" id="tahunAjaran" required>
                            <small>Format: YYYY/YYYY</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Semester</label>
                            <select name="semester" required>
                                <option value="Ganjil">Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Tanggal Mulai</label>
                            <input type="date" name="tanggal_mulai" id="tanggalMulai" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Tanggal Selesai</label>
                            <input type="date" name="tanggal_selesai" id="tanggalSelesai" required>
                        </div>
                        
                        <button type="submit" name="tambah_tahun" class="btn btn-success" style="width: 100%;">
                            <i class="fas fa-plus"></i> Tambah Tahun Ajaran
                        </button>
                    </form>
                    
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tahun</th>
                                    <th>Semester</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($tahun_ajaran && mysqli_num_rows($tahun_ajaran) > 0): ?>
                                    <?php while($ta = mysqli_fetch_assoc($tahun_ajaran)): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($ta['tahun']) ?></td>
                                        <td><?= htmlspecialchars($ta['semester']) ?></td>
                                        <td>
                                            <?php if($ta['status'] == 'Aktif'): ?>
                                                <span class="badge badge-success">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Tidak Aktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-btns">
                                                <?php if($ta['status'] != 'Aktif'): ?>
                                                    <a href="?aktifkan_tahun=<?= $ta['id'] ?>" 
                                                       class="btn btn-success btn-sm" 
                                                       onclick="return confirm('Aktifkan tahun ajaran ini?')"
                                                       title="Aktifkan">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                    <a href="?hapus_tahun=<?= $ta['id'] ?>" 
                                                       class="btn btn-danger btn-sm"
                                                       onclick="return confirm('Yakin ingin menghapus tahun ajaran ini?')"
                                                       title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge badge-success">Aktif</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; color: #94a3b8; padding: 20px;">
                                            Belum ada tahun ajaran
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Informasi Sistem -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-info-circle"></i>
                        <h3>Informasi Sistem</h3>
                    </div>
                    
                    <table class="info-table">
                        <tr>
                            <td>Versi Aplikasi</td>
                            <td><strong>2.0.0</strong></td>
                        </tr>
                        <tr>
                            <td>PHP Version</td>
                            <td><strong><?= phpversion() ?></strong></td>
                        </tr>
                        <tr>
                            <td>Database</td>
                            <td><strong>MySQL</strong></td>
                        </tr>
                        <tr>
                            <td>Server</td>
                            <td><strong><?= htmlspecialchars($_SERVER['SERVER_SOFTWARE'] ?? 'Localhost') ?></strong></td>
                        </tr>
                        <tr>
                            <td>Last Update</td>
                            <td><strong><?= date('d M Y H:i') ?></strong></td>
                        </tr>
                        <tr>
                            <td>Timezone</td>
                            <td><strong>Asia/Jakarta (WIB)</strong></td>
                        </tr>
                    </table>
                    
                    <hr>
                    
                    <div style="text-align: center; color: #64748b; font-size: 12px;">
                        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($pengaturan['nama_sekolah']) ?></p>
                        <p>Developed by Tim IT</p>
                    </div>
                </div>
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
            const jamElement = document.getElementById("jam");
            if (jamElement) {
                jamElement.innerHTML = now.toLocaleTimeString('id-ID', options);
            }
        }
        updateJam();
        setInterval(updateJam, 1000);

        // ================= PREVIEW LOGO =================
        document.getElementById('logoInput')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('logoPreview').src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        });

        // ================= VALIDASI TAHUN AJARAN =================
        function validateTahunAjaran() {
            const tahun = document.getElementById('tahunAjaran').value;
            const pattern = /^\d{4}\/\d{4}$/;
            
            if (!pattern.test(tahun)) {
                alert('Format tahun ajaran harus YYYY/YYYY (contoh: 2024/2025)');
                return false;
            }
            
            const tahunMulai = parseInt(tahun.split('/')[0]);
            const tahunSelesai = parseInt(tahun.split('/')[1]);
            
            if (tahunSelesai !== tahunMulai + 1) {
                alert('Tahun selesai harus tahun mulai + 1');
                return false;
            }
            
            const tanggalMulai = document.getElementById('tanggalMulai').value;
            const tanggalSelesai = document.getElementById('tanggalSelesai').value;
            
            if (new Date(tanggalSelesai) < new Date(tanggalMulai)) {
                alert('Tanggal selesai harus setelah tanggal mulai');
                return false;
            }
            
            return true;
        }

        // ================= SET DEFAULT DATES =================
        window.addEventListener('load', function() {
            const today = new Date();
            const nextYear = new Date(today);
            nextYear.setFullYear(today.getFullYear() + 1);
            
            const formatDate = (date) => {
                return date.toISOString().split('T')[0];
            };
            
            const tanggalMulai = document.getElementById('tanggalMulai');
            const tanggalSelesai = document.getElementById('tanggalSelesai');
            
            if (tanggalMulai && !tanggalMulai.value) {
                tanggalMulai.value = formatDate(today);
            }
            
            if (tanggalSelesai && !tanggalSelesai.value) {
                tanggalSelesai.value = formatDate(nextYear);
            }
        });

        // ================= SHORTCUT KEYBOARD =================
        document.addEventListener('keydown', function(e) {
            // Ctrl+S untuk submit form
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                const form = document.querySelector('form[enctype="multipart/form-data"]');
                if (form) {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.click();
                    }
                }
            }
        });
    </script>
</body>
</html>