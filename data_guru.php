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

// ================= TAMBAH DATA GURU =================
if (isset($_POST['tambah'])) {
    // Escape string untuk keamanan
    $nik = mysqli_real_escape_string($koneksi, $_POST['nik']);
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $jenis_kelamin = mysqli_real_escape_string($koneksi, $_POST['jenis_kelamin']);
    $agama = mysqli_real_escape_string($koneksi, $_POST['agama']);
    $tempat_lahir = mysqli_real_escape_string($koneksi, $_POST['tempat_lahir']);
    $tanggal_lahir = mysqli_real_escape_string($koneksi, $_POST['tanggal_lahir']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $no_telepon = mysqli_real_escape_string($koneksi, $_POST['no_telepon']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $pendidikan_terakhir = mysqli_real_escape_string($koneksi, $_POST['pendidikan_terakhir']);
    $jabatan = mysqli_real_escape_string($koneksi, $_POST['jabatan']);
    $mata_pelajaran = mysqli_real_escape_string($koneksi, $_POST['mata_pelajaran']);

    // Upload foto
    $foto = "";
    if (!empty($_FILES['foto']['name'])) {
        $folder = "uploads/guru/";
        if (!is_dir($folder)) mkdir($folder, 0777, true);
        
        // Validasi file
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $foto = time() . "_" . preg_replace('/[^a-zA-Z0-9.]/', '_', $filename);
            move_uploaded_file($_FILES['foto']['tmp_name'], $folder . $foto);
        }
    }

    // Cek duplikasi NIk
    $cek = mysqli_query($koneksi, "SELECT id FROM guru WHERE nik='$nik'");
    if (mysqli_num_rows($cek) > 0) {
        $error = "NIP sudah terdaftar!";
    } else {
        $query = "INSERT INTO guru (nik, nama, jenis_kelamin, agama, tempat_lahir, tanggal_lahir, alamat, no_telepon, email, pendidikan_terakhir, jabatan, mata_pelajaran, foto) 
                  VALUES ('$nik', '$nama', '$jenis_kelamin', '$agama', '$tempat_lahir', '$tanggal_lahir', '$alamat', '$no_telepon', '$email', '$pendidikan_terakhir', '$jabatan', '$mata_pelajaran', '$foto')";
        
        if (mysqli_query($koneksi, $query)) {
            tambahNotifikasi($koneksi, 'Guru Baru', "Guru $nama telah ditambahkan", 'success');
            header("Location: data_guru.php?success=1");
            exit;
        } else {
            $error = "Error: " . mysqli_error($koneksi);
        }
    }
}

// ================= UPDATE DATA GURU =================
if (isset($_POST['update'])) {
    $id = mysqli_real_escape_string($koneksi, $_POST['id']);
    $nik = mysqli_real_escape_string($koneksi, $_POST['nik']);
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $jenis_kelamin = mysqli_real_escape_string($koneksi, $_POST['jenis_kelamin']);
    $agama = mysqli_real_escape_string($koneksi, $_POST['agama']);
    $tempat_lahir = mysqli_real_escape_string($koneksi, $_POST['tempat_lahir']);
    $tanggal_lahir = mysqli_real_escape_string($koneksi, $_POST['tanggal_lahir']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $no_telepon = mysqli_real_escape_string($koneksi, $_POST['no_telepon']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $pendidikan_terakhir = mysqli_real_escape_string($koneksi, $_POST['pendidikan_terakhir']);
    $jabatan = mysqli_real_escape_string($koneksi, $_POST['jabatan']);
    $mata_pelajaran = mysqli_real_escape_string($koneksi, $_POST['mata_pelajaran']);

    // Cek duplikasi NIP kecuali data sendiri
    $cek = mysqli_query($koneksi, "SELECT id FROM guru WHERE nik='$nik' AND id != '$id'");
    if (mysqli_num_rows($cek) > 0) {
        $error = "NIP sudah terdaftar!";
    } else {
        // Upload foto baru jika ada
        $foto_query = "";
        if (!empty($_FILES['foto']['name'])) {
            $folder = "uploads/guru/";
            if (!is_dir($folder)) mkdir($folder, 0777, true);
            
            // Validasi file
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['foto']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $foto = time() . "_" . preg_replace('/[^a-zA-Z0-9.]/', '_', $filename);
                move_uploaded_file($_FILES['foto']['tmp_name'], $folder . $foto);
                
                // Hapus foto lama
                $old = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT foto FROM guru WHERE id='$id'"));
                if ($old['foto'] && file_exists("uploads/guru/".$old['foto'])) {
                    unlink("uploads/guru/".$old['foto']);
                }
                $foto_query = ", foto='$foto'";
            }
        }

        $query = "UPDATE guru SET 
                  nik='$nik',
                  nama='$nama',
                  jenis_kelamin='$jenis_kelamin',
                  agama='$agama',
                  tempat_lahir='$tempat_lahir',
                  tanggal_lahir='$tanggal_lahir',
                  alamat='$alamat',
                  no_telepon='$no_telepon',
                  email='$email',
                  pendidikan_terakhir='$pendidikan_terakhir',
                  jabatan='$jabatan',
                  mata_pelajaran='$mata_pelajaran'
                  $foto_query
                  WHERE id='$id'";
        
        if (mysqli_query($koneksi, $query)) {
            tambahNotifikasi($koneksi, 'Data Guru Diupdate', "Data guru $nama telah diperbarui", 'info');
            header("Location: data_guru.php?updated=1");
            exit;
        } else {
            $error = "Error: " . mysqli_error($koneksi);
        }
    }
}

// ================= HAPUS GURU =================
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    
    // Cek apakah guru menjadi wali kelas
    $cek_wali = mysqli_query($koneksi, "SELECT * FROM wali_kelas WHERE guru_id='$id'");
    if (mysqli_num_rows($cek_wali) > 0) {
        $error = "Tidak dapat menghapus guru karena masih menjadi wali kelas!";
    } else {
        $data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT foto, nama FROM guru WHERE id='$id'"));
        
        // Hapus foto
        if ($data && $data['foto'] && file_exists("uploads/guru/".$data['foto'])) {
            unlink("uploads/guru/".$data['foto']);
        }
        
        mysqli_query($koneksi, "DELETE FROM guru WHERE id='$id'");
        tambahNotifikasi($koneksi, 'Guru Dihapus', "Data guru {$data['nama']} telah dihapus", 'warning');
        header("Location: data_guru.php?deleted=1");
        exit;
    }
}

// ================= TUGASKAN WALI KELAS =================
if (isset($_POST['tugaskan_wali'])) {
    $guru_id = mysqli_real_escape_string($koneksi, $_POST['guru_id']);
    $kelas_id = mysqli_real_escape_string($koneksi, $_POST['kelas_id']);
    $tahun_ajaran_id = mysqli_real_escape_string($koneksi, $_POST['tahun_ajaran_id']);
    
    // Cek apakah sudah ada wali untuk kelas ini
    $cek = mysqli_query($koneksi, "SELECT * FROM wali_kelas WHERE kelas_id='$kelas_id' AND tahun_ajaran_id='$tahun_ajaran_id'");
    if (mysqli_num_rows($cek) > 0) {
        // Update
        mysqli_query($koneksi, "UPDATE wali_kelas SET guru_id='$guru_id' WHERE kelas_id='$kelas_id' AND tahun_ajaran_id='$tahun_ajaran_id'");
    } else {
        // Insert
        mysqli_query($koneksi, "INSERT INTO wali_kelas (guru_id, kelas_id, tahun_ajaran_id) VALUES ('$guru_id', '$kelas_id', '$tahun_ajaran_id')");
    }
    
    // Update wali kelas di tabel kelas
    $nama_kelas = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama_kelas FROM kelas WHERE id='$kelas_id'"));
    $nama_guru = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama FROM guru WHERE id='$guru_id'"));
    
    if ($nama_kelas && $nama_guru) {
        mysqli_query($koneksi, "UPDATE kelas SET walikelas='{$nama_guru['nama']}' WHERE id='$kelas_id'");
        tambahNotifikasi($koneksi, 'Wali Kelas', "{$nama_guru['nama']} ditugaskan sebagai wali kelas {$nama_kelas['nama_kelas']}", 'success');
    }
    
    header("Location: data_guru.php?wali=1");
    exit;
}

// ================= HAPUS WALI KELAS =================
if (isset($_GET['hapus_wali'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['hapus_wali']);
    $wali = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT w.*, k.nama_kelas FROM wali_kelas w JOIN kelas k ON k.id=w.kelas_id WHERE w.id='$id'"));
    
    if ($wali) {
        mysqli_query($koneksi, "DELETE FROM wali_kelas WHERE id='$id'");
        mysqli_query($koneksi, "UPDATE kelas SET walikelas=NULL WHERE id='{$wali['kelas_id']}'");
    }
    
    header("Location: data_guru.php?wali_hapus=1");
    exit;
}

// Ambil data guru
$guru = mysqli_query($koneksi, "SELECT * FROM guru ORDER BY id DESC");

// Ambil data kelas untuk dropdown
$kelas_list = mysqli_query($koneksi, "SELECT * FROM kelas ORDER BY tingkat, nama_kelas");

// Ambil data tahun ajaran aktif
$tahun_ajaran_aktif = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status='Aktif' ORDER BY id DESC");

// Ambil data wali kelas
$wali_kelas = mysqli_query($koneksi,
    "SELECT w.*, g.nama as nama_guru, g.nik, k.nama_kelas, k.tingkat, ta.tahun, ta.semester
     FROM wali_kelas w
     JOIN guru g ON g.id = w.guru_id
     JOIN kelas k ON k.id = w.kelas_id
     JOIN tahun_ajaran ta ON ta.id = w.tahun_ajaran_id
     ORDER BY k.tingkat, k.nama_kelas");

// Data untuk edit
$edit = null;
if (isset($_GET['edit'])) {
    $edit_id = mysqli_real_escape_string($koneksi, $_GET['edit']);
    $edit = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM guru WHERE id='$edit_id'"));
}

// Hitung statistik
$total_guru = mysqli_num_rows($guru);
$total_laki = 0;
$total_perempuan = 0;

if ($total_guru > 0) {
    $stat_laki = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM guru WHERE jenis_kelamin='Laki-laki'");
    if ($stat_laki) {
        $total_laki = mysqli_fetch_assoc($stat_laki)['total'];
    }
    
    $stat_perempuan = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM guru WHERE jenis_kelamin='Perempuan'");
    if ($stat_perempuan) {
        $total_perempuan = mysqli_fetch_assoc($stat_perempuan)['total'];
    }
}

$total_wali = mysqli_num_rows($wali_kelas);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Guru - Sistem Absensi Sekolah</title>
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
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .quick-stat {
            background: white;
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .quick-stat .value {
            font-size: 28px;
            font-weight: bold;
            color: #1e293b;
        }

        .quick-stat .label {
            font-size: 14px;
            color: #64748b;
            margin-top: 5px;
        }

        /* Tabs */
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 10px;
        }

        .tab {
            padding: 10px 20px;
            border-radius: 8px 8px 0 0;
            cursor: pointer;
            font-weight: 500;
            color: #64748b;
            transition: all 0.3s;
        }

        .tab.active {
            background: #3b82f6;
            color: white;
        }

        .tab i {
            margin-right: 8px;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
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

        .text-center {
            text-align: center;
        }

        .nomor-col {
            width: 60px;
            text-align: center;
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
        .btn-wali { background: #8b5cf6; }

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

        .profile-card {
            display: flex;
            gap: 15px;
            align-items: center;
            padding: 10px;
            background: #f8fafc;
            border-radius: 12px;
            margin-bottom: 15px;
        }

        .profile-photo {
            width: 60px;
            height: 70px;
            border-radius: 8px;
            object-fit: cover;
        }

        .profile-info h4 {
            font-size: 14px;
            margin-bottom: 3px;
        }

        .profile-info p {
            font-size: 12px;
            color: #64748b;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 0;
                display: none;
            }
            
            .topbar, .main-content {
                margin-left: 0;
            }
            
            .quick-stats {
                grid-template-columns: 1fr 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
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
            <a href="data_guru.php" class="menu-item active">
                <i class="fas fa-user-tie"></i>
                <span>Data Guru</span>
            </a>
            <a href="izin_sakit.php" class="menu-item">
                <i class="fas fa-notes-medical"></i> Izin & Sakit
                <?php if(function_exists('getJumlahIzinPending') && getJumlahIzinPending($koneksi) > 0): ?>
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

    <!-- Topbar -->
    <div class="topbar">
        <h1 class="page-title">DATA GURU</h1>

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
                <i class="fas fa-check-circle"></i> Data guru berhasil ditambahkan!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['updated'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Data guru berhasil diperbarui!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['deleted'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Data guru berhasil dihapus!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['wali'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Wali kelas berhasil ditugaskan!
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['wali_hapus'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Wali kelas berhasil dihapus!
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
                <div class="value"><?= $total_guru ?></div>
                <div class="label">Total Guru</div>
            </div>
            <div class="quick-stat">
                <div class="value"><?= $total_laki ?></div>
                <div class="label">Laki-laki</div>
            </div>
            <div class="quick-stat">
                <div class="value"><?= $total_perempuan ?></div>
                <div class="label">Perempuan</div>
            </div>
            <div class="quick-stat">
                <div class="value"><?= $total_wali ?></div>
                <div class="label">Wali Kelas</div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <div class="tab active" onclick="showTab('guru')">
                <i class="fas fa-chalkboard-teacher"></i> Data Guru
            </div>
            <div class="tab" onclick="showTab('wali')">
                <i class="fas fa-user-tie"></i> Wali Kelas
            </div>
        </div>

        <!-- Tab Data Guru -->
        <div id="tabGuru" class="tab-content active">
            <!-- Filter Section -->
            <div class="filter-section">
                <div class="filter-group">
                    <input type="text" id="searchInput" placeholder="Cari NIk, Nama, atau Mata Pelajaran...">
                </div>
                <div class="filter-group">
                    <select id="jkFilter">
                        <option value="">Semua Jenis Kelamin</option>
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
                <div class="filter-group" style="flex: 0 0 auto;">
                    <button class="btn btn-primary" onclick="filterGuru()">
                        <i class="fas fa-search"></i> Cari
                    </button>
                </div>
                <div style="flex: 1;"></div>
                <button class="btn btn-add" onclick="openModal()">
                    <i class="fas fa-plus"></i> Tambah Guru
                </button>
            </div>

            <!-- Tabel Data Guru -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Daftar Guru</h3>
                    <span class="info-text"><i class="fas fa-database"></i> Total: <?= $total_guru ?> guru</span>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th class="nomor-col">No</th>
                                <th>NIk</th>
                                <th>Nama</th>
                                <th>Jenis Kelamin</th>
                                <th>Jabatan</th>
                                <th>Mata Pelajaran</th>
                                <th>Telepon</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tableGuru">
                            <?php 
                            $no = 1;
                            mysqli_data_seek($guru, 0);
                            if ($guru && mysqli_num_rows($guru) > 0) {
                                while($g = mysqli_fetch_assoc($guru)) { 
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td><?= htmlspecialchars($g['nik'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($g['nama'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($g['jenis_kelamin'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($g['jabatan'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($g['mata_pelajaran'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($g['no_telepon'] ?? '-') ?></td>
                                <td class="text-center">
                                    <div class="action-btns">
                                        <button class="action-btn btn-detail" onclick='detail(<?= json_encode($g) ?>)' title="Detail">
                                            <i class="fas fa-id-card"></i>
                                        </button>
                                        <a href="?edit=<?= $g['id'] ?>" class="action-btn btn-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button class="action-btn btn-wali" onclick='tugaskanWali(<?= json_encode($g) ?>)' title="Tugaskan sebagai Wali Kelas">
                                            <i class="fas fa-user-tie"></i>
                                        </button>
                                        <a href="?hapus=<?= $g['id'] ?>" class="action-btn btn-delete" 
                                           onclick="return confirm('Yakin ingin menghapus data <?= htmlspecialchars($g['nama']) ?>?')" 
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
                                <td colspan="8" class="text-center" style="color: #94a3b8; padding: 40px;">
                                    <i class="fas fa-inbox" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>
                                    Belum ada data guru
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab Wali Kelas -->
        <div id="tabWali" class="tab-content">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-user-tie"></i> Daftar Wali Kelas</h3>
                    <span class="info-text"><i class="fas fa-database"></i> Total: <?= $total_wali ?> wali kelas</span>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th class="nomor-col">No</th>
                                <th>NIk</th>
                                <th>Nama Guru</th>
                                <th>Kelas</th>
                                <th>Tingkat</th>
                                <th>Tahun Ajaran</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            if ($wali_kelas && mysqli_num_rows($wali_kelas) > 0) {
                                while($w = mysqli_fetch_assoc($wali_kelas)) { 
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td><?= htmlspecialchars($w['nik'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($w['nama_guru'] ?? '-') ?></td>
                                <td><strong><?= htmlspecialchars($w['nama_kelas'] ?? '-') ?></strong></td>
                                <td>Kelas <?= htmlspecialchars($w['tingkat'] ?? '-') ?></td>
                                <td><span class="badge badge-info"><?= htmlspecialchars($w['tahun'] ?? '-') ?> <?= htmlspecialchars($w['semester'] ?? '-') ?></span></td>
                                <td class="text-center">
                                    <div class="action-btns">
                                        <a href="?hapus_wali=<?= $w['id'] ?>" class="action-btn btn-delete" 
                                           onclick="return confirm('Yakin ingin menghapus wali kelas ini?')" 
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
                                <td colspan="7" class="text-center" style="color: #94a3b8; padding: 40px;">
                                    <i class="fas fa-inbox" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>
                                    Belum ada wali kelas
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL TAMBAH GURU -->
    <div id="modalForm" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle"></i> Tambah Guru Baru</h3>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            
            <form method="post" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> NIk *</label>
                        <input type="text" name="nik" placeholder="Masukkan NIk" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nama Lengkap *</label>
                        <input type="text" name="nama" placeholder="Masukkan Nama" required>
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
                    
                    <div class="form-group">
                        <label><i class="fas fa-map-pin"></i> Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" placeholder="Tempat lahir">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> No. Telepon</label>
                        <input type="text" name="no_telepon" placeholder="Nomor telepon">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" placeholder="Email">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Pendidikan Terakhir</label>
                        <input type="text" name="pendidikan_terakhir" placeholder="S1 Pendidikan Matematika">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-briefcase"></i> Jabatan</label>
                        <input type="text" name="jabatan" placeholder="Guru / Kepala Sekolah">
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-book"></i> Mata Pelajaran</label>
                        <input type="text" name="mata_pelajaran" placeholder="Mata pelajaran yang diajar">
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

    <!-- MODAL EDIT GURU -->
    <?php if($edit): ?>
    <div id="editModal" class="modal" style="display: flex;">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Data Guru</h3>
                <span class="close" onclick="closeEdit()">&times;</span>
            </div>
            
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= $edit['id'] ?>">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> NIk *</label>
                        <input type="text" name="nik" value="<?= htmlspecialchars($edit['nik'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nama Lengkap *</label>
                        <input type="text" name="nama" value="<?= htmlspecialchars($edit['nama'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-venus-mars"></i> Jenis Kelamin</label>
                        <select name="jenis_kelamin">
                            <option value="">- Pilih -</option>
                            <option value="Laki-laki" <?= ($edit['jenis_kelamin'] ?? '') == 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="Perempuan" <?= ($edit['jenis_kelamin'] ?? '') == 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-pray"></i> Agama</label>
                        <input type="text" name="agama" value="<?= htmlspecialchars($edit['agama'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-map-pin"></i> Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" value="<?= htmlspecialchars($edit['tempat_lahir'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" value="<?= $edit['tanggal_lahir'] ?? '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> No. Telepon</label>
                        <input type="text" name="no_telepon" value="<?= htmlspecialchars($edit['no_telepon'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($edit['email'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Pendidikan Terakhir</label>
                        <input type="text" name="pendidikan_terakhir" value="<?= htmlspecialchars($edit['pendidikan_terakhir'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-briefcase"></i> Jabatan</label>
                        <input type="text" name="jabatan" value="<?= htmlspecialchars($edit['jabatan'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-book"></i> Mata Pelajaran</label>
                        <input type="text" name="mata_pelajaran" value="<?= htmlspecialchars($edit['mata_pelajaran'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-map-marker-alt"></i> Alamat</label>
                        <textarea name="alamat"><?= htmlspecialchars($edit['alamat'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-camera"></i> Foto</label>
                        <input type="file" name="foto" accept="image/*">
                        <small style="color: #64748b;">Kosongkan jika tidak ingin mengubah foto</small>
                        <?php if(!empty($edit['foto'])): ?>
                            <div style="margin-top: 10px;">
                                <img src="uploads/guru/<?= htmlspecialchars($edit['foto']) ?>" width="100" style="border-radius: 8px;">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <button type="submit" name="update" class="btn-submit btn-update">
                    <i class="fas fa-save"></i> Update Data
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- MODAL TUGASKAN WALI KELAS -->
    <div id="modalWali" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-tie"></i> Tugaskan sebagai Wali Kelas</h3>
                <span class="close" onclick="closeModalWali()">&times;</span>
            </div>
            
            <form method="post" id="formWali">
                <input type="hidden" name="guru_id" id="waliGuruId">
                
                <div class="profile-card" id="waliProfile">
                    <!-- Akan diisi JavaScript -->
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-school"></i> Pilih Kelas</label>
                    <select name="kelas_id" required>
                        <option value="">- Pilih Kelas -</option>
                        <?php 
                        if ($kelas_list) {
                            mysqli_data_seek($kelas_list, 0);
                            while($k = mysqli_fetch_assoc($kelas_list)): 
                        ?>
                        <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kelas']) ?> (Kelas <?= htmlspecialchars($k['tingkat']) ?>)</option>
                        <?php 
                            endwhile;
                        } 
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Tahun Ajaran</label>
                    <select name="tahun_ajaran_id" required>
                        <?php 
                        if ($tahun_ajaran_aktif && mysqli_num_rows($tahun_ajaran_aktif) > 0) {
                            mysqli_data_seek($tahun_ajaran_aktif, 0);
                            while($ta = mysqli_fetch_assoc($tahun_ajaran_aktif)): 
                        ?>
                        <option value="<?= $ta['id'] ?>"><?= htmlspecialchars($ta['tahun']) ?> - <?= htmlspecialchars($ta['semester']) ?></option>
                        <?php 
                            endwhile;
                        } else {
                        ?>
                        <option value="">Tidak ada tahun ajaran aktif</option>
                        <?php } ?>
                    </select>
                </div>
                
                <button type="submit" name="tugaskan_wali" class="btn-submit btn-save">
                    <i class="fas fa-check"></i> Tugaskan
                </button>
            </form>
        </div>
    </div>

    <!-- MODAL DETAIL GURU -->
    <div id="detailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-id-card"></i> Detail Guru</h3>
                <span class="close" onclick="closeDetail()">&times;</span>
            </div>
            
            <div style="display: flex; gap: 20px; margin-bottom: 20px;">
                <img id="dFoto" src="" style="width: 120px; height: 150px; object-fit: cover; border-radius: 12px; border: 3px solid #3b82f6;">
                <div style="flex: 1;">
                    <h2 id="dNama" style="color: #1e293b; margin-bottom: 5px;"></h2>
                    <p id="dNik" style="color: #64748b; margin-bottom: 10px;"></p>
                    <span id="dJabatan" class="badge badge-info" style="padding: 5px 10px;"></span>
                </div>
            </div>
            
            <table style="width: 100%;">
                <tr><td style="width: 150px; padding: 8px;">Jenis Kelamin</td><td>: <span id="dJk"></span></td></tr>
                <tr><td>Agama</td><td>: <span id="dAgama"></span></td></tr>
                <tr><td>Tempat, Tanggal Lahir</td><td>: <span id="dTtl"></span></td></tr>
                <tr><td>Mata Pelajaran</td><td>: <span id="dMapel"></span></td></tr>
                <tr><td>Pendidikan Terakhir</td><td>: <span id="dPendidikan"></span></td></tr>
                <tr><td>No. Telepon</td><td>: <span id="dTelepon"></span></td></tr>
                <tr><td>Email</td><td>: <span id="dEmail"></span></td></tr>
                <tr><td>Alamat</td><td>: <span id="dAlamat"></span></td></tr>
            </table>
        </div>
    </div>

    <script>
        // ================= TAB FUNCTIONS =================
        function showTab(tab) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            
            if (tab === 'guru') {
                document.querySelector('.tab').classList.add('active');
                document.getElementById('tabGuru').classList.add('active');
            } else {
                document.querySelectorAll('.tab')[1].classList.add('active');
                document.getElementById('tabWali').classList.add('active');
            }
        }

        // ================= MODAL FUNCTIONS =================
        function openModal() {
            document.getElementById('modalForm').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('modalForm').style.display = 'none';
        }
        
        function closeEdit() {
            window.location.href = 'data_guru.php';
        }
        
        function closeDetail() {
            document.getElementById('detailModal').style.display = 'none';
        }
        
        function closeModalWali() {
            document.getElementById('modalWali').style.display = 'none';
        }

        // ================= DETAIL FUNCTION =================
        function detail(d) {
            document.getElementById('dFoto').src = d.foto ? 'uploads/guru/' + d.foto : 'https://via.placeholder.com/120x150';
            document.getElementById('dNama').innerText = d.nama || '-';
            document.getElementById('dNik').innerText = 'NIk: ' + (d.nik || '-');
            document.getElementById('dJabatan').innerText = d.jabatan || '-';
            document.getElementById('dJk').innerText = d.jenis_kelamin || '-';
            document.getElementById('dAgama').innerText = d.agama || '-';
            
            let ttl = '-';
            if (d.tempat_lahir && d.tanggal_lahir) {
                ttl = d.tempat_lahir + ', ' + d.tanggal_lahir;
            } else if (d.tempat_lahir) {
                ttl = d.tempat_lahir;
            } else if (d.tanggal_lahir) {
                ttl = d.tanggal_lahir;
            }
            document.getElementById('dTtl').innerText = ttl;
            
            document.getElementById('dMapel').innerText = d.mata_pelajaran || '-';
            document.getElementById('dPendidikan').innerText = d.pendidikan_terakhir || '-';
            document.getElementById('dTelepon').innerText = d.no_telepon || '-';
            document.getElementById('dEmail').innerText = d.email || '-';
            document.getElementById('dAlamat').innerText = d.alamat || '-';
            
            document.getElementById('detailModal').style.display = 'flex';
        }

        // ================= TUGASKAN WALI FUNCTION =================
        function tugaskanWali(g) {
            document.getElementById('waliGuruId').value = g.id;
            
            let fotoUrl = g.foto ? 'uploads/guru/' + g.foto : 'https://via.placeholder.com/60x70';
            let profileHtml = `
                <img src="${fotoUrl}" class="profile-photo" onerror="this.src='https://via.placeholder.com/60x70'">
                <div class="profile-info">
                    <h4>${g.nama || '-'}</h4>
                    <p>NIk: ${g.nik || '-'} | ${g.mata_pelajaran || '-'}</p>
                </div>
            `;
            document.getElementById('waliProfile').innerHTML = profileHtml;
            
            document.getElementById('modalWali').style.display = 'flex';
        }

        // ================= FILTER GURU =================
        function filterGuru() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const jkFilter = document.getElementById('jkFilter').value;
            const rows = document.querySelectorAll('#tableGuru tr');
            
            rows.forEach(row => {
                if (row.cells && row.cells.length > 1) {
                    const nik = row.cells[1]?.innerText.toLowerCase() || '';
                    const nama = row.cells[2]?.innerText.toLowerCase() || '';
                    const mapel = row.cells[5]?.innerText.toLowerCase() || '';
                    const jk = row.cells[3]?.innerText || '';
                    
                    const matchSearch = nik.includes(searchText) || nama.includes(searchText) || mapel.includes(searchText);
                    const matchJk = jkFilter === '' || jk === jkFilter;
                    
                    row.style.display = matchSearch && matchJk ? '' : 'none';
                }
            });
        }

        // ================= SEARCH WITH ENTER =================
        document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                filterGuru();
            }
        });

        // ================= FILTER ON CHANGE =================
        document.getElementById('jkFilter')?.addEventListener('change', filterGuru);
        
        // ================= CLOSE MODAL WHEN CLICKING OUTSIDE =================
        window.onclick = function(e) {
            const modals = ['modalForm', 'detailModal', 'modalWali'];
            modals.forEach(id => {
                const modal = document.getElementById(id);
                if (e.target == modal) {
                    modal.style.display = 'none';
                }
            });
            
            const editModal = document.getElementById('editModal');
            if (e.target == editModal) {
                closeEdit();
            }
        }

        // ================= KEYBOARD SHORTCUT =================
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.getElementById('searchInput')?.focus();
            }
        });

        // ================= TOGGLE USER MENU =================
        function toggleUserMenu() {
            document.getElementById("userMenu")?.classList.toggle("show");
        }

        // ================= JAM REALTIME =================
        setInterval(function() {
            const now = new Date();
            const jamElement = document.getElementById("jam");
            if (jamElement) {
                jamElement.innerHTML = now.toLocaleTimeString('id-ID');
            }
        }, 1000);

        // ================= CLICK OUTSIDE TO CLOSE USER MENU =================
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