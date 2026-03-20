<?php
session_start();
include "koneksi.php";
include "functions.php";

if (!isset($_SESSION['username'])) {
    header("Location: admin_login.php");
    exit;
}

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$kelas = $_GET['kelas'] ?? '';

// Set header untuk file Excel
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Absensi_Harian_".$tanggal.($kelas ? "_".$kelas : "").".xls");
header("Pragma: no-cache");
header("Expires: 0");

// Query data
$where = "WHERE a.tanggal = '$tanggal'";
if ($kelas) {
    $where .= " AND s.kelas = '$kelas'";
}

$query = mysqli_query($koneksi, "
    SELECT a.nisn, a.nama, s.kelas, a.status, a.tanggal, a.jam_masuk, a.jam_pulang
    FROM absensi1 a
    JOIN siswa1 s ON s.nisn = a.nisn
    $where
    ORDER BY s.kelas, a.nama
");

// Hitung total per status
$total_hadir = 0;
$total_izin = 0;
$total_sakit = 0;
$total_alpa = 0;

$data_absensi = [];
while($row = mysqli_fetch_assoc($query)) {
    $data_absensi[] = $row;
    if($row['status'] == 'Hadir') $total_hadir++;
    elseif($row['status'] == 'Izin') $total_izin++;
    elseif($row['status'] == 'Sakit') $total_sakit++;
    elseif($row['status'] == 'Alpa') $total_alpa++;
}

// Ambil data sekolah
$sekolah = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan WHERE id=1"));
$nama_sekolah = $sekolah['nama_sekolah'] ?? 'SMP PERGURUAN IRA';
$alamat = $sekolah['alamat'] ?? '';
$kepsek = $sekolah['kepsek'] ?? '';
$kota = $sekolah['kota'] ?? 'Jakarta';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Export Absensi Harian</title>
    <style>
        body {
            font-family: 'Arial', 'Helvetica', sans-serif;
            margin: 20px;
            font-size: 12px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            border-bottom: 2px solid #000;
        }
        .header h1 {
            margin: 5px 0;
            font-size: 24px;
            font-weight: bold;
        }
        .header h3 {
            margin: 5px 0;
            font-size: 18px;
        }
        .header p {
            margin: 5px 0;
            font-size: 14px;
        }
        .info-section {
            margin: 15px 0;
            padding: 10px;
            background-color: #f5f5f5;
            border: 1px solid #ddd;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 5px;
            border: none;
            font-size: 12px;
        }
        .info-table td:first-child {
            width: 120px;
            font-weight: bold;
        }
        .summary-section {
            margin: 20px 0;
        }
        .summary-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 10px;
            background-color: #e6e6e6;
            padding: 8px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        .summary-item {
            border: 1px solid #000;
            padding: 10px;
            text-align: center;
            background-color: #f9f9f9;
        }
        .summary-item .label {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .summary-item .value {
            font-size: 18px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 11px;
        }
        th {
            background-color: #4a6fa5;
            color: white;
            padding: 8px;
            text-align: center;
            font-weight: bold;
            border: 1px solid #000;
        }
        td {
            padding: 6px;
            border: 1px solid #000;
            vertical-align: middle;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .text-center {
            text-align: center;
        }
        .text-left {
            text-align: left;
        }
        .text-right {
            text-align: right;
        }
        .status-hadir {
            background-color: #d4edda;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 3px;
            display: inline-block;
        }
        .status-izin {
            background-color: #fff3cd;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 3px;
            display: inline-block;
        }
        .status-sakit {
            background-color: #d1ecf1;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 3px;
            display: inline-block;
        }
        .status-alpa {
            background-color: #f8d7da;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 3px;
            display: inline-block;
        }
        .footer {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }
        .signature {
            text-align: center;
            width: 45%;
        }
        .signature p {
            margin: 5px 0;
            font-size: 11px;
        }
        .signature-line {
            margin-top: 50px;
            margin-bottom: 5px;
            border-top: 1px solid #000;
            width: 200px;
            margin-left: auto;
            margin-right: auto;
        }
        .keterangan {
            margin-top: 20px;
            padding: 10px;
            background-color: #f5f5f5;
            border: 1px solid #ddd;
            font-size: 11px;
        }
        .keterangan p {
            margin: 3px 0;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><?= htmlspecialchars($nama_sekolah) ?></h1>
        <h3>LAPORAN ABSENSI HARIAN SISWA</h3>
        <p><?= htmlspecialchars($alamat) ?></p>
    </div>

    <div class="info-section">
        <table class="info-table">
            <tr>
                <td>Tanggal</td>
                <td>: <?= date('d F Y', strtotime($tanggal)) ?></td>
            </tr>
            <?php if($kelas): ?>
            <tr>
                <td>Kelas</td>
                <td>: <?= htmlspecialchars($kelas) ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td>Waktu Export</td>
                <td>: <?= date('d F Y H:i:s') ?></td>
            </tr>
            <tr>
                <td>Diekspor oleh</td>
                <td>: <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></td>
            </tr>
        </table>
    </div>

    <div class="summary-section">
        <div class="summary-title">RINGKASAN DATA ABSENSI</div>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">TOTAL SISWA</div>
                <div class="value"><?= count($data_absensi) ?></div>
            </div>
            <div class="summary-item">
                <div class="label">HADIR</div>
                <div class="value"><?= $total_hadir ?></div>
            </div>
            <div class="summary-item">
                <div class="label">IZIN</div>
                <div class="value"><?= $total_izin ?></div>
            </div>
            <div class="summary-item">
                <div class="label">SAKIT</div>
                <div class="value"><?= $total_sakit ?></div>
            </div>
            <div class="summary-item">
                <div class="label">ALPA</div>
                <div class="value"><?= $total_alpa ?></div>
            </div>
            <div class="summary-item">
                <div class="label">% HADIR</div>
                <div class="value"><?= count($data_absensi) > 0 ? round(($total_hadir / count($data_absensi)) * 100, 1) : 0 ?>%</div>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="12%">NISN</th>
                <th width="20%">Nama</th>
                <th width="8%">Kelas</th>
                <th width="10%">Status</th>
                <th width="10%">Jam Masuk</th>
                <th width="10%">Jam Pulang</th>
            </tr>
        </thead>
        <tbody>
            <?php if(!empty($data_absensi)): 
                $no = 1;
                foreach($data_absensi as $row): 
                    $status_class = 'status-' . strtolower($row['status']);
            ?>
            <tr>
                <td class="text-center"><?= $no++ ?></td>
                <td class="text-center"><?= htmlspecialchars($row['nisn']) ?></td>
                <td><?= htmlspecialchars($row['nama']) ?></td>
                <td class="text-center"><?= htmlspecialchars($row['kelas'] ?? '-') ?></td>
                <td class="text-center">
                    <span class="<?= $status_class ?>"><?= $row['status'] ?></span>
                </td>
                <td class="text-center"><?= $row['jam_masuk'] ? date('H:i', strtotime($row['jam_masuk'])) : '-' ?></td>
                <td class="text-center"><?= $row['jam_pulang'] ? date('H:i', strtotime($row['jam_pulang'])) : '-' ?></td>
            </tr>
            <?php endforeach; 
            else: ?>
            <tr>
                <td colspan="7" class="text-center" style="padding: 40px;">
                    <em>Tidak ada data absensi untuk tanggal ini</em>
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if(!empty($data_absensi)): ?>
    <div class="keterangan">
        <p><strong>KETERANGAN:</strong></p>
        <p>• Total Siswa: <?= count($data_absensi) ?> siswa</p>
        <p>• Hadir: <?= $total_hadir ?> siswa (<?= count($data_absensi) > 0 ? round(($total_hadir / count($data_absensi)) * 100, 1) : 0 ?>%)</p>
        <p>• Izin: <?= $total_izin ?> siswa (<?= count($data_absensi) > 0 ? round(($total_izin / count($data_absensi)) * 100, 1) : 0 ?>%)</p>
        <p>• Sakit: <?= $total_sakit ?> siswa (<?= count($data_absensi) > 0 ? round(($total_sakit / count($data_absensi)) * 100, 1) : 0 ?>%)</p>
        <p>• Alpa: <?= $total_alpa ?> siswa (<?= count($data_absensi) > 0 ? round(($total_alpa / count($data_absensi)) * 100, 1) : 0 ?>%)</p>
    </div>
    <?php endif; ?>

    <div class="footer">
        <div class="signature">
            <p>Mengetahui,</p>
            <p><strong>Kepala Sekolah</strong></p>
            <div class="signature-line"></div>
            <p><?= htmlspecialchars($kepsek ?: '____________________') ?></p>
        </div>
        <div class="signature">
            <p><?= htmlspecialchars($kota) ?>, <?= date('d F Y') ?></p>
            <p><strong>Petugas,</strong></p>
            <div class="signature-line"></div>
            <p><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></p>
        </div>
    </div>
</body>
</html>