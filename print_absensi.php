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
    <title>Cetak Absensi Harian</title>
    <style>
        body {
            font-family: 'Arial', 'Helvetica', sans-serif;
            margin: 20px;
            background: white;
            font-size: 12px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            border-bottom: 2px solid #333;
        }
        .header h1 {
            margin: 5px 0;
            font-size: 24px;
            font-weight: bold;
        }
        .header h3 {
            margin: 5px 0;
            font-size: 18px;
            color: #444;
        }
        .header p {
            margin: 5px 0;
            font-size: 14px;
            color: #666;
        }
        .info-section {
            margin: 15px 0;
            padding: 10px;
            border: 1px solid #ddd;
            background: #f9f9f9;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 5px;
            border: none;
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
            background: #e6e6e6;
            padding: 8px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 8px;
            margin-bottom: 20px;
        }
        .summary-item {
            border: 1px solid #999;
            padding: 8px;
            text-align: center;
            background: #f5f5f5;
        }
        .summary-item .label {
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .summary-item .value {
            font-size: 16px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 11px;
        }
        th {
            background: #333;
            color: white;
            padding: 8px;
            text-align: center;
            font-weight: bold;
            border: 1px solid #000;
        }
        td {
            padding: 6px;
            border: 1px solid #999;
            vertical-align: middle;
        }
        tr:nth-child(even) {
            background: #f5f5f5;
        }
        .text-center {
            text-align: center;
        }
        .text-left {
            text-align: left;
        }
        .status-hadir {
            background: #d4edda;
            color: #155724;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 3px;
            display: inline-block;
        }
        .status-izin {
            background: #fff3cd;
            color: #856404;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 3px;
            display: inline-block;
        }
        .status-sakit {
            background: #d1ecf1;
            color: #0c5460;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 3px;
            display: inline-block;
        }
        .status-alpa {
            background: #f8d7da;
            color: #721c24;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 3px;
            display: inline-block;
        }
        .footer {
            margin-top: 50px;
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
            margin-top: 60px;
            margin-bottom: 5px;
            border-top: 1px solid #000;
            width: 200px;
            margin-left: auto;
            margin-right: auto;
        }
        .keterangan {
            margin-top: 20px;
            padding: 10px;
            background: #f5f5f5;
            border: 1px solid #ddd;
            font-size: 11px;
        }
        .print-button {
            text-align: center;
            margin: 30px 0 20px;
        }
        .print-button button {
            padding: 10px 25px;
            background: #4a6fa5;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            margin: 0 10px;
            font-weight: bold;
        }
        .print-button button:hover {
            background: #3a5a8c;
        }
        .print-button button.close {
            background: #dc3545;
        }
        .print-button button.close:hover {
            background: #c82333;
        }
        @media print {
            .print-button {
                display: none;
            }
            body {
                margin: 0;
                padding: 15px;
            }
            .info-section {
                border: 1px solid #000;
            }
            th {
                background: #000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .status-hadir, .status-izin, .status-sakit, .status-alpa {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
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
                <td>Waktu Cetak</td>
                <td>: <?= date('d F Y H:i:s') ?></td>
            </tr>
        </table>
    </div>

    <div class="summary-section">
        <div class="summary-title">RINGKASAN DATA ABSENSI</div>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">Total Siswa</div>
                <div class="value"><?= count($data_absensi) ?></div>
            </div>
            <div class="summary-item">
                <div class="label">Hadir</div>
                <div class="value"><?= $total_hadir ?></div>
            </div>
            <div class="summary-item">
                <div class="label">Izin</div>
                <div class="value"><?= $total_izin ?></div>
            </div>
            <div class="summary-item">
                <div class="label">Sakit</div>
                <div class="value"><?= $total_sakit ?></div>
            </div>
            <div class="summary-item">
                <div class="label">Alpa</div>
                <div class="value"><?= $total_alpa ?></div>
            </div>
            <div class="summary-item">
                <div class="label">% Hadir</div>
                <div class="value"><?= count($data_absensi) > 0 ? round(($total_hadir / count($data_absensi)) * 100, 1) : 0 ?>%</div>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="12%">NISN</th>
                <th width="25%">Nama</th>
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

    <div class="print-button">
        <button onclick="window.print()"><i class="fas fa-print"></i> Cetak</button>
        <button class="close" onclick="window.close()"><i class="fas fa-times"></i> Tutup</button>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>
</body>
</html>