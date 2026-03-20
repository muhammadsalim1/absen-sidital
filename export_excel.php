<?php
session_start();
include "koneksi.php";
include "functions.php";

if (!isset($_SESSION['username'])) {
    header("Location: admin_login.php");
    exit;
}

// Deteksi jenis export (harian atau bulanan)
$type = $_GET['type'] ?? 'harian'; // 'harian' atau 'bulanan'

if ($type == 'bulanan') {
    // EXPORT BULANAN
    $bulan = $_GET['bulan'] ?? date('m');
    $tahun = $_GET['tahun'] ?? date('Y');
    $kelas = $_GET['kelas'] ?? '';

    // Nama bulan dalam bahasa Indonesia
    $nama_bulan = [
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
    ];

    // Set header untuk file Excel bulanan
    header("Content-type: application/vnd-ms-excel");
    header("Content-Disposition: attachment; filename=Rekap_Absensi_{$nama_bulan[$bulan]}_{$tahun}" . ($kelas ? "_{$kelas}" : "") . ".xls");

    // Ambil data siswa
    $query_siswa = "SELECT * FROM siswa1";
    if($kelas) {
        $query_siswa .= " WHERE kelas = '$kelas'";
    }
    $query_siswa .= " ORDER BY kelas, nama";
    $siswa = mysqli_query($koneksi, $query_siswa);

    // Hitung jumlah hari dalam bulan
    $jumlah_hari = cal_days_in_month(CAL_GREGORIAN, (int)$bulan, (int)$tahun);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Export Rekap Bulanan</title>
    <style>
        body { font-family: Arial, sans-serif; }
        table { border-collapse: collapse; width: 100%; font-size: 12px; }
        th, td { border: 1px solid #000000; padding: 4px; text-align: center; vertical-align: middle; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .text-left { text-align: left; }
        .hadir { background-color: #90EE90; }
        .izin { background-color: #FFD700; }
        .sakit { background-color: #87CEEB; }
        .alpha { background-color: #FFB6C6; }
        .libur { background-color: #D3D3D3; }
        .total-row { background-color: #e6e6e6; font-weight: bold; }
        .info-row { background-color: #f9f9f9; }
    </style>
</head>
<body>
    <table border="1">
        <!-- Header Sekolah -->
        <tr>
            <td colspan="<?= 8 + $jumlah_hari ?>" style="text-align: center; font-size: 16px; font-weight: bold; background-color: #e6e6e6; padding: 10px;">
                <?= htmlspecialchars(getPengaturan($koneksi, 'nama_sekolah') ?: 'SMP PERGURUAN IRA') ?><br>
                <span style="font-size: 14px;">REKAP ABSENSI BULANAN</span><br>
                <span style="font-size: 13px;">Bulan: <?= $nama_bulan[$bulan] ?> <?= $tahun ?></span><br>
                <span style="font-size: 13px;">Kelas: <?= $kelas ?: 'Semua Kelas' ?></span>
            </td>
        </tr>
        
        <!-- Header Tabel -->
        <tr>
            <th rowspan="2">No</th>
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
        
        <!-- Data Siswa -->
        <?php 
        $no = 1;
        $total_hadir_keseluruhan = 0;
        $total_izin_keseluruhan = 0;
        $total_sakit_keseluruhan = 0;
        $total_alpha_keseluruhan = 0;
        $total_siswa = mysqli_num_rows($siswa);
        
        if($total_siswa > 0):
            while($s = mysqli_fetch_assoc($siswa)): 
                $total_hadir = 0;
                $total_izin = 0;
                $total_sakit = 0;
                $total_alpha = 0;
        ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($s['nisn']) ?></td>
            <td style="text-align: left;"><?= htmlspecialchars($s['nama']) ?></td>
            <td><?= htmlspecialchars($s['kelas'] ?? '-') ?></td>
            
            <?php 
            // Loop untuk setiap tanggal dalam bulan
            for($i = 1; $i <= $jumlah_hari; $i++): 
                $tanggal = sprintf("%04d-%02d-%02d", $tahun, $bulan, $i);
                
                // Cek apakah hari libur (Sabtu = 6, Minggu = 7)
                $dayOfWeek = date('N', strtotime($tanggal));
                
                // Query absensi
                $absen_query = mysqli_query($koneksi, 
                    "SELECT status FROM absensi1 
                     WHERE nisn='{$s['nisn']}' AND tanggal='$tanggal'");
                $absen = mysqli_fetch_assoc($absen_query);
                
                $status = $absen['status'] ?? '';
                
                // Tentukan class dan label
                if($status == 'Hadir') {
                    $class = 'hadir';
                    $label = 'H';
                    $total_hadir++;
                    $total_hadir_keseluruhan++;
                } elseif($status == 'Izin') {
                    $class = 'izin';
                    $label = 'I';
                    $total_izin++;
                    $total_izin_keseluruhan++;
                } elseif($status == 'Sakit') {
                    $class = 'sakit';
                    $label = 'S';
                    $total_sakit++;
                    $total_sakit_keseluruhan++;
                } elseif($dayOfWeek == 6 || $dayOfWeek == 7) {
                    $class = 'libur';
                    $label = 'L';
                } else {
                    $class = 'alpha';
                    $label = 'A';
                    $total_alpha++;
                    $total_alpha_keseluruhan++;
                }
            ?>
            <td class="<?= $class ?>"><?= $label ?></td>
            <?php endfor; ?>
            
            <td><strong><?= $total_hadir ?></strong></td>
            <td><strong><?= $total_izin ?></strong></td>
            <td><strong><?= $total_sakit ?></strong></td>
            <td><strong><?= $total_alpha ?></strong></td>
        </tr>
        <?php 
            endwhile;
            
            // Baris Total Keseluruhan
        ?>
        <tr class="total-row">
            <td colspan="4" style="text-align: right;">TOTAL KESELURUHAN</td>
            <?php for($i = 1; $i <= $jumlah_hari; $i++): ?>
            <td>-</td>
            <?php endfor; ?>
            <td><?= $total_hadir_keseluruhan ?></td>
            <td><?= $total_izin_keseluruhan ?></td>
            <td><?= $total_sakit_keseluruhan ?></td>
            <td><?= $total_alpha_keseluruhan ?></td>
        </tr>
        
        <!-- Baris Rata-rata -->
        <tr class="total-row">
            <td colspan="4" style="text-align: right;">RATA-RATA PER SISWA</td>
            <?php for($i = 1; $i <= $jumlah_hari; $i++): ?>
            <td>-</td>
            <?php endfor; ?>
            <td><?= $total_siswa > 0 ? round($total_hadir_keseluruhan / $total_siswa, 2) : 0 ?></td>
            <td><?= $total_siswa > 0 ? round($total_izin_keseluruhan / $total_siswa, 2) : 0 ?></td>
            <td><?= $total_siswa > 0 ? round($total_sakit_keseluruhan / $total_siswa, 2) : 0 ?></td>
            <td><?= $total_siswa > 0 ? round($total_alpha_keseluruhan / $total_siswa, 2) : 0 ?></td>
        </tr>
        
        <?php else: ?>
        <tr>
            <td colspan="<?= 8 + $jumlah_hari ?>" style="text-align: center; padding: 40px;">
                Tidak ada data siswa untuk ditampilkan
            </td>
        </tr>
        <?php endif; ?>
        
        <!-- Informasi Tambahan -->
        <tr class="info-row">
            <td colspan="<?= 8 + $jumlah_hari ?>" style="padding: 10px; text-align: left;">
                <strong>KETERANGAN:</strong><br>
                H = Hadir (Hijau) | I = Izin (Kuning) | S = Sakit (Biru) | A = Alpha (Merah Muda) | L = Libur (Abu-abu)<br>
                <br>
                <strong>STATISTIK:</strong><br>
                - Total Siswa: <?= $total_siswa ?> siswa<br>
                - Total Hari Efektif: <?php 
                    $hari_efektif = 0;
                    for($i = 1; $i <= $jumlah_hari; $i++) {
                        $tanggal = sprintf("%04d-%02d-%02d", $tahun, $bulan, $i);
                        $dayOfWeek = date('N', strtotime($tanggal));
                        if($dayOfWeek < 6) $hari_efektif++;
                    }
                    echo $hari_efektif . " hari (Senin-Jumat)";
                ?><br>
                - Tanggal Export: <?= date('d/m/Y H:i:s') ?><br>
                - Diekspor oleh: <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?>
            </td>
        </tr>
        
        <!-- Tanda Tangan -->
        <tr>
            <td colspan="<?= floor((8 + $jumlah_hari)/2) ?>" style="text-align: center; border: none; padding-top: 30px;">
                <br><br><br>
                Mengetahui,<br>
                <strong>Kepala Sekolah</strong><br>
                <br><br><br>
                <span style="text-decoration: underline;"><?= htmlspecialchars(getPengaturan($koneksi, 'kepsek') ?: '____________________') ?></span>
            </td>
            <td colspan="<?= ceil((8 + $jumlah_hari)/2) ?>" style="text-align: center; border: none; padding-top: 30px;">
                <br><br><br>
                <?= htmlspecialchars(getPengaturan($koneksi, 'kota') ?: 'Jakarta') ?>, <?= date('d F Y') ?><br>
                <strong>Petugas,</strong><br>
                <br><br><br>
                <span style="text-decoration: underline;"><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span>
            </td>
        </tr>
    </table>
</body>
</html>

<?php 
} else {
    // EXPORT HARIAN
    $tanggal = $_GET['tanggal'] ?? date('Y-m-d');
    $kelas = $_GET['kelas'] ?? '';

    // Set header untuk file Excel harian
    header("Content-type: application/vnd-ms-excel");
    header("Content-Disposition: attachment; filename=Absensi_Harian_{$tanggal}" . ($kelas ? "_{$kelas}" : "") . ".xls");

    // Query data absensi harian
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
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Export Absensi Harian</title>
    <style>
        body { font-family: Arial, sans-serif; }
        table { border-collapse: collapse; width: 100%; }
        th { background-color: #f2f2f2; font-weight: bold; }
        th, td { border: 1px solid #000; padding: 8px; text-align: left; }
        .text-center { text-align: center; }
        .header { background-color: #e6e6e6; font-size: 16px; font-weight: bold; }
        .summary { background-color: #f9f9f9; }
        .hadir { background-color: #90EE90; }
        .izin { background-color: #FFD700; }
        .sakit { background-color: #87CEEB; }
        .alpa { background-color: #FFB6C6; }
    </style>
</head>
<body>
    <table border="1">
        <!-- Header -->
        <tr>
            <td colspan="7" class="header text-center" style="padding: 15px;">
                <?= htmlspecialchars(getPengaturan($koneksi, 'nama_sekolah') ?: 'SMP PERGURUAN IRA') ?><br>
                <span style="font-size: 14px;">LAPORAN ABSENSI HARIAN SISWA</span><br>
                <span style="font-size: 13px;">Tanggal: <?= date('d F Y', strtotime($tanggal)) ?></span><br>
                <?php if($kelas): ?>
                <span style="font-size: 13px;">Kelas: <?= $kelas ?></span>
                <?php endif; ?>
            </td>
        </tr>

        <!-- Summary -->
        <tr class="summary">
            <td colspan="7" style="padding: 10px;">
                <strong>RINGKASAN:</strong><br>
                Total Hadir: <?= $total_hadir ?> siswa<br>
                Total Izin: <?= $total_izin ?> siswa<br>
                Total Sakit: <?= $total_sakit ?> siswa<br>
                Total Alpa: <?= $total_alpa ?> siswa<br>
                Total Siswa: <?= count($data_absensi) ?> siswa
            </td>
        </tr>

        <!-- Table Header -->
        <tr>
            <th>No</th>
            <th>NISN</th>
            <th>Nama</th>
            <th>Kelas</th>
            <th>Status</th>
            <th>Jam Masuk</th>
            <th>Jam Pulang</th>
        </tr>

        <!-- Data -->
        <?php 
        if(!empty($data_absensi)):
            $no = 1;
            foreach($data_absensi as $row): 
                $status_class = strtolower($row['status']);
        ?>
        <tr>
            <td class="text-center"><?= $no++ ?></td>
            <td><?= htmlspecialchars($row['nisn']) ?></td>
            <td><?= htmlspecialchars($row['nama']) ?></td>
            <td><?= htmlspecialchars($row['kelas'] ?? '-') ?></td>
            <td class="<?= $status_class ?>"><?= $row['status'] ?></td>
            <td class="text-center"><?= $row['jam_masuk'] ? date('H:i', strtotime($row['jam_masuk'])) : '-' ?></td>
            <td class="text-center"><?= $row['jam_pulang'] ? date('H:i', strtotime($row['jam_pulang'])) : '-' ?></td>
        </tr>
        <?php 
            endforeach; 
        else:
        ?>
        <tr>
            <td colspan="7" class="text-center" style="padding: 40px;">
                Tidak ada data absensi untuk tanggal ini
            </td>
        </tr>
        <?php endif; ?>

        <!-- Footer -->
        <tr class="summary">
            <td colspan="7" style="padding: 10px;">
                <strong>KETERANGAN:</strong><br>
                - Hadir (Hijau) | Izin (Kuning) | Sakit (Biru) | Alpa (Merah Muda)<br>
                - Jam masuk/pulang menggunakan format 24 jam<br>
                <br>
                <strong>STATISTIK:</strong><br>
                - Persentase Kehadiran: <?= count($data_absensi) > 0 ? round(($total_hadir / count($data_absensi)) * 100, 2) : 0 ?>%<br>
                - Tanggal Export: <?= date('d/m/Y H:i:s') ?><br>
                - Diekspor oleh: <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?>
            </td>
        </tr>

        <!-- Tanda Tangan -->
        <tr>
            <td colspan="3" style="text-align: center; border: none; padding-top: 30px;">
                <br><br><br>
                Mengetahui,<br>
                <strong>Kepala Sekolah</strong><br>
                <br><br><br>
                <span style="text-decoration: underline;"><?= htmlspecialchars(getPengaturan($koneksi, 'kepsek') ?: '____________________') ?></span>
            </td>
            <td colspan="1" style="border: none;"></td>
            <td colspan="3" style="text-align: center; border: none; padding-top: 30px;">
                <br><br><br>
                <?= htmlspecialchars(getPengaturan($koneksi, 'kota') ?: 'Jakarta') ?>, <?= date('d F Y') ?><br>
                <strong>Petugas,</strong><br>
                <br><br><br>
                <span style="text-decoration: underline;"><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span>
            </td>
        </tr>
    </table>
</body>
</html>
<?php } ?>