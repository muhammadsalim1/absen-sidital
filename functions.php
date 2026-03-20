<?php
// functions.php - File untuk fungsi-fungsi tambahan
// Lengkap dan siap pakai - Dioptimalkan untuk tabel siswa1 dan absensi1

// ==================== FUNGSI DASAR STATISTIK ====================

/**
 * Mendapatkan total siswa
 */
function getTotalSiswa($koneksi) {
    // PRIORITAS: Menggunakan siswa1
    $cek_siswa1 = mysqli_query($koneksi, "SHOW TABLES LIKE 'siswa1'");
    if (mysqli_num_rows($cek_siswa1) > 0) {
        $query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa1");
        if ($query) {
            $result = mysqli_fetch_assoc($query);
            return $result['total'] ?? 0;
        }
    }
    
    // Fallback ke siswa
    $cek_siswa = mysqli_query($koneksi, "SHOW TABLES LIKE 'siswa'");
    if (mysqli_num_rows($cek_siswa) > 0) {
        $query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa WHERE status='Aktif' OR status IS NULL");
        if ($query) {
            $result = mysqli_fetch_assoc($query);
            return $result['total'] ?? 0;
        }
    }
    
    return 0;
}

/**
 * Mendapatkan jumlah status absensi hari ini
 */
function getJumlahStatusHariIni($koneksi, $status) {
    $tanggal = date('Y-m-d');
    
    // PRIORITAS: Menggunakan absensi1
    $cek_absensi1 = mysqli_query($koneksi, "SHOW TABLES LIKE 'absensi1'");
    if (mysqli_num_rows($cek_absensi1) > 0) {
        $query = mysqli_query($koneksi, 
            "SELECT COUNT(*) as total FROM absensi1 
             WHERE tanggal='$tanggal' AND status='$status'");
        if ($query) {
            $result = mysqli_fetch_assoc($query);
            return $result['total'] ?? 0;
        }
    }
    
    // Fallback ke absensi
    $cek_absensi = mysqli_query($koneksi, "SHOW TABLES LIKE 'absensi'");
    if (mysqli_num_rows($cek_absensi) > 0) {
        $query = mysqli_query($koneksi, 
            "SELECT COUNT(*) as total FROM absensi 
             WHERE tanggal='$tanggal' AND status='$status'");
        if ($query) {
            $result = mysqli_fetch_assoc($query);
            return $result['total'] ?? 0;
        }
    }
    
    return 0;
}

/**
 * Mendapatkan rata-rata kehadiran bulanan
 */
function getRataRataKehadiranBulanan($koneksi) {
    $bulan = date('m');
    $tahun = date('Y');
    $total_siswa = getTotalSiswa($koneksi);
    
    if ($total_siswa == 0) return 0;
    
    // PRIORITAS: Menggunakan absensi1
    $cek_absensi1 = mysqli_query($koneksi, "SHOW TABLES LIKE 'absensi1'");
    if (mysqli_num_rows($cek_absensi1) > 0) {
        // Hitung jumlah hari efektif (hari dengan data absensi)
        $query_hari = mysqli_query($koneksi, 
            "SELECT COUNT(DISTINCT tanggal) as hari 
             FROM absensi1 
             WHERE MONTH(tanggal)='$bulan' AND YEAR(tanggal)='$tahun'");
        
        if ($query_hari) {
            $hari_data = mysqli_fetch_assoc($query_hari);
            $jumlah_hari = $hari_data['hari'] ?? 0;
            
            if ($jumlah_hari == 0) return 0;
            
            // Hitung total kehadiran
            $query_hadir = mysqli_query($koneksi, 
                "SELECT COUNT(*) as total_hadir 
                 FROM absensi1 
                 WHERE MONTH(tanggal)='$bulan' AND YEAR(tanggal)='$tahun' AND status='Hadir'");
            
            if ($query_hadir) {
                $hadir_data = mysqli_fetch_assoc($query_hadir);
                $total_hadir = $hadir_data['total_hadir'] ?? 0;
                
                $rata_rata = ($total_hadir / ($jumlah_hari * $total_siswa)) * 100;
                return round($rata_rata, 1);
            }
        }
    }
    
    return 0;
}

// ==================== FUNGSI UNTUK GRAFIK ====================

/**
 * Mendapatkan data grafik absensi bulanan
 * DIPERBAIKI: Menambahkan Alpha
 */
function getGrafikBulanan($koneksi, $bulan, $tahun) {
    $result = [
        'labels' => [],
        'hadir' => [],
        'izin' => [],
        'sakit' => [],
        'alpha' => []
    ];
    
    // Tentukan tabel yang digunakan
    $cek_absensi1 = mysqli_query($koneksi, "SHOW TABLES LIKE 'absensi1'");
    $tabel_absensi = (mysqli_num_rows($cek_absensi1) > 0) ? 'absensi1' : 'absensi';
    
    // Query dengan menambahkan Alpha
    $query = "SELECT 
                DATE(tanggal) as tgl,
                SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN status = 'Izin' THEN 1 ELSE 0 END) as izin,
                SUM(CASE WHEN status = 'Sakit' THEN 1 ELSE 0 END) as sakit,
                SUM(CASE WHEN status = 'Alpa' THEN 1 ELSE 0 END) as alpha
              FROM $tabel_absensi 
              WHERE MONTH(tanggal) = '$bulan' AND YEAR(tanggal) = '$tahun'
              GROUP BY DATE(tanggal)
              ORDER BY tgl";
    
    $result_query = mysqli_query($koneksi, $query);
    
    // Jika query gagal atau tidak ada data
    if (!$result_query || mysqli_num_rows($result_query) == 0) {
        // Buat data dummy untuk semua tanggal dalam bulan
        $jumlah_hari = cal_days_in_month(CAL_GREGORIAN, (int)$bulan, (int)$tahun);
        for ($i = 1; $i <= $jumlah_hari; $i++) {
            $result['labels'][] = $i . ' ' . getBulanSingkat($bulan);
            $result['hadir'][] = 0;
            $result['izin'][] = 0;
            $result['sakit'][] = 0;
            $result['alpha'][] = 0;
        }
    } else {
        // Olah data dari database
        $data_per_tanggal = [];
        while($row = mysqli_fetch_assoc($result_query)) {
            $tgl = (int)date('d', strtotime($row['tgl']));
            $data_per_tanggal[$tgl] = [
                'hadir' => (int)$row['hadir'],
                'izin' => (int)$row['izin'],
                'sakit' => (int)$row['sakit'],
                'alpha' => (int)$row['alpha']
            ];
        }
        
        // Isi data untuk semua tanggal
        $jumlah_hari = cal_days_in_month(CAL_GREGORIAN, (int)$bulan, (int)$tahun);
        for ($i = 1; $i <= $jumlah_hari; $i++) {
            $result['labels'][] = $i . ' ' . getBulanSingkat($bulan);
            $result['hadir'][] = $data_per_tanggal[$i]['hadir'] ?? 0;
            $result['izin'][] = $data_per_tanggal[$i]['izin'] ?? 0;
            $result['sakit'][] = $data_per_tanggal[$i]['sakit'] ?? 0;
            $result['alpha'][] = $data_per_tanggal[$i]['alpha'] ?? 0;
        }
    }
    
    return $result;
}

/**
 * Helper: Mendapatkan nama bulan singkat
 */
function getBulanSingkat($bulan) {
    $bulan_arr = [
        '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
        '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Ags',
        '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
    ];
    return $bulan_arr[$bulan] ?? $bulan;
}

/**
 * Mendapatkan statistik absensi per kelas
 * DIPERBAIKI: Menggunakan siswa1 dan absensi1
 */
function getStatistikKelas($koneksi, $tanggal) {
    $result = [
        'labels' => [],
        'hadir' => [],
        'izin' => [],
        'sakit' => [],
        'alpha' => []
    ];
    
    // PRIORITAS: Menggunakan siswa1
    $cek_siswa1 = mysqli_query($koneksi, "SHOW TABLES LIKE 'siswa1'");
    $cek_absensi1 = mysqli_query($koneksi, "SHOW TABLES LIKE 'absensi1'");
    
    if (mysqli_num_rows($cek_siswa1) > 0) {
        // Ambil semua kelas yang ada di siswa1
        $query_kelas = mysqli_query($koneksi, 
            "SELECT DISTINCT kelas FROM siswa1 WHERE kelas IS NOT NULL AND kelas != '' ORDER BY kelas");
        
        if ($query_kelas && mysqli_num_rows($query_kelas) > 0) {
            while ($kelas_row = mysqli_fetch_assoc($query_kelas)) {
                $nama_kelas = $kelas_row['kelas'];
                $result['labels'][] = $nama_kelas;
                
                // Hitung total siswa di kelas ini
                $query_siswa = mysqli_query($koneksi, 
                    "SELECT COUNT(*) as total FROM siswa1 WHERE kelas='$nama_kelas'");
                $siswa_data = mysqli_fetch_assoc($query_siswa);
                $total_siswa = $siswa_data['total'] ?? 0;
                
                $hadir = 0;
                $izin = 0;
                $sakit = 0;
                
                // Hitung absensi jika tabel absensi1 ada
                if (mysqli_num_rows($cek_absensi1) > 0) {
                    $query_absensi = mysqli_query($koneksi,
                        "SELECT 
                            SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) as hadir,
                            SUM(CASE WHEN a.status='Izin' THEN 1 ELSE 0 END) as izin,
                            SUM(CASE WHEN a.status='Sakit' THEN 1 ELSE 0 END) as sakit
                         FROM absensi1 a
                         JOIN siswa1 s ON s.nisn = a.nisn
                         WHERE a.tanggal='$tanggal' AND s.kelas='$nama_kelas'");
                    
                    if ($query_absensi) {
                        $absensi = mysqli_fetch_assoc($query_absensi);
                        $hadir = (int)($absensi['hadir'] ?? 0);
                        $izin = (int)($absensi['izin'] ?? 0);
                        $sakit = (int)($absensi['sakit'] ?? 0);
                    }
                }
                
                // Alpha = Total siswa - (hadir + izin + sakit)
                $alpha = max(0, $total_siswa - ($hadir + $izin + $sakit));
                
                $result['hadir'][] = $hadir;
                $result['izin'][] = $izin;
                $result['sakit'][] = $sakit;
                $result['alpha'][] = $alpha;
            }
        } else {
            // Fallback jika tidak ada data kelas
            $result['labels'][] = 'Semua Kelas';
            $result['hadir'][] = getJumlahStatusHariIni($koneksi, 'Hadir');
            $result['izin'][] = getJumlahStatusHariIni($koneksi, 'Izin');
            $result['sakit'][] = getJumlahStatusHariIni($koneksi, 'Sakit');
            $result['alpha'][] = getJumlahStatusHariIni($koneksi, 'Alpa');
        }
        
        return $result;
    }
    
    // Fallback ke sistem lama
    $cek_kelas = mysqli_query($koneksi, "SHOW TABLES LIKE 'kelas'");
    if (mysqli_num_rows($cek_kelas) > 0) {
        $query = mysqli_query($koneksi, 
            "SELECT k.nama_kelas,
                    COUNT(DISTINCT s.id) as total_siswa,
                    SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) as hadir,
                    SUM(CASE WHEN a.status='Izin' THEN 1 ELSE 0 END) as izin,
                    SUM(CASE WHEN a.status='Sakit' THEN 1 ELSE 0 END) as sakit
             FROM kelas k
             LEFT JOIN siswa s ON s.id_kelas = k.id
             LEFT JOIN absensi a ON a.id_siswa = s.id AND a.tanggal='$tanggal'
             GROUP BY k.id, k.nama_kelas");
        
        if ($query) {
            while($row = mysqli_fetch_assoc($query)) {
                $result['labels'][] = $row['nama_kelas'];
                $hadir = (int)$row['hadir'];
                $izin = (int)$row['izin'];
                $sakit = (int)$row['sakit'];
                $total = (int)$row['total_siswa'];
                
                $result['hadir'][] = $hadir;
                $result['izin'][] = $izin;
                $result['sakit'][] = $sakit;
                $result['alpha'][] = max(0, $total - ($hadir + $izin + $sakit));
            }
        }
    }
    
    return $result;
}

/**
 * Mendapatkan data absen terbaru
 * DIPERBAIKI: Menambahkan parameter hari
 */
function getAbsenTerbaru($koneksi, $limit = 15, $hari = 3) {
    $tanggal_awal = date('Y-m-d', strtotime("-$hari days"));
    
    // PRIORITAS: Menggunakan siswa1 dan absensi1
    $cek_siswa1 = mysqli_query($koneksi, "SHOW TABLES LIKE 'siswa1'");
    $cek_absensi1 = mysqli_query($koneksi, "SHOW TABLES LIKE 'absensi1'");
    
    if (mysqli_num_rows($cek_siswa1) > 0 && mysqli_num_rows($cek_absensi1) > 0) {
        // Struktur dengan siswa1 dan absensi1
        $query = "SELECT a.*, s.nama, s.nisn, s.foto, s.kelas as kelas
                  FROM absensi1 a
                  JOIN siswa1 s ON s.nisn = a.nisn
                  WHERE a.tanggal >= '$tanggal_awal'
                  ORDER BY a.tanggal DESC, a.jam_masuk DESC 
                  LIMIT $limit";
        $result = mysqli_query($koneksi, $query);
        if ($result) {
            return $result;
        }
    }
    
    // Fallback ke struktur lain
    $cek_absensi = mysqli_query($koneksi, "SHOW TABLES LIKE 'absensi'");
    if (mysqli_num_rows($cek_absensi) > 0) {
        $query = "SELECT a.*, s.nama, s.nis, s.foto, k.nama_kelas as kelas
                  FROM absensi a
                  JOIN siswa s ON s.id = a.id_siswa
                  LEFT JOIN kelas k ON k.id = s.id_kelas
                  WHERE a.tanggal >= '$tanggal_awal'
                  ORDER BY a.tanggal DESC, a.jam_masuk DESC 
                  LIMIT $limit";
        return mysqli_query($koneksi, $query);
    }
    
    return false;
}

/**
 * Mendapatkan data untuk update chart via AJAX
 * DIPERBAIKI: Menambahkan Alpha
 */
function getChartDataByPeriode($koneksi, $periode) {
    $bulan = date('m');
    $tahun = date('Y');
    
    // Tentukan tabel yang digunakan
    $cek_absensi1 = mysqli_query($koneksi, "SHOW TABLES LIKE 'absensi1'");
    $tabel_absensi = (mysqli_num_rows($cek_absensi1) > 0) ? 'absensi1' : 'absensi';
    
    switch($periode) {
        case 'minggu':
            // Data 7 hari terakhir
            $result = [
                'labels' => [],
                'hadir' => [],
                'izin' => [],
                'sakit' => [],
                'alpha' => []
            ];
            
            for ($i = 6; $i >= 0; $i--) {
                $tanggal = date('Y-m-d', strtotime("-$i days"));
                $result['labels'][] = date('d/m', strtotime($tanggal));
                
                $query = mysqli_query($koneksi, 
                    "SELECT 
                        SUM(CASE WHEN status='Hadir' THEN 1 ELSE 0 END) as h,
                        SUM(CASE WHEN status='Izin' THEN 1 ELSE 0 END) as i,
                        SUM(CASE WHEN status='Sakit' THEN 1 ELSE 0 END) as s,
                        SUM(CASE WHEN status='Alpa' THEN 1 ELSE 0 END) as a
                     FROM $tabel_absensi WHERE tanggal='$tanggal'");
                
                if ($query) {
                    $row = mysqli_fetch_assoc($query);
                    $result['hadir'][] = (int)($row['h'] ?? 0);
                    $result['izin'][] = (int)($row['i'] ?? 0);
                    $result['sakit'][] = (int)($row['s'] ?? 0);
                    $result['alpha'][] = (int)($row['a'] ?? 0);
                } else {
                    $result['hadir'][] = 0;
                    $result['izin'][] = 0;
                    $result['sakit'][] = 0;
                    $result['alpha'][] = 0;
                }
            }
            return $result;
            
        case 'tahun':
            // Data per bulan dalam setahun
            $result = [
                'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'],
                'hadir' => [],
                'izin' => [],
                'sakit' => [],
                'alpha' => []
            ];
            
            for ($i = 1; $i <= 12; $i++) {
                $bulan_str = sprintf("%02d", $i);
                
                $query = mysqli_query($koneksi, 
                    "SELECT 
                        SUM(CASE WHEN status='Hadir' THEN 1 ELSE 0 END) as h,
                        SUM(CASE WHEN status='Izin' THEN 1 ELSE 0 END) as i,
                        SUM(CASE WHEN status='Sakit' THEN 1 ELSE 0 END) as s,
                        SUM(CASE WHEN status='Alpa' THEN 1 ELSE 0 END) as a
                     FROM $tabel_absensi 
                     WHERE MONTH(tanggal)='$bulan_str' AND YEAR(tanggal)='$tahun'");
                
                if ($query) {
                    $row = mysqli_fetch_assoc($query);
                    $result['hadir'][] = (int)($row['h'] ?? 0);
                    $result['izin'][] = (int)($row['i'] ?? 0);
                    $result['sakit'][] = (int)($row['s'] ?? 0);
                    $result['alpha'][] = (int)($row['a'] ?? 0);
                } else {
                    $result['hadir'][] = 0;
                    $result['izin'][] = 0;
                    $result['sakit'][] = 0;
                    $result['alpha'][] = 0;
                }
            }
            return $result;
            
        default: // bulan
            return getGrafikBulanan($koneksi, $bulan, $tahun);
    }
}

// ==================== FUNGSI UNTUK NOTIFIKASI ====================

/**
 * Mendapatkan notifikasi
 * DIPERBAIKI: Menambahkan parameter hari
 */
function getNotifikasi($koneksi, $limit = 10, $hari = 7) {
    $tanggal_awal = date('Y-m-d H:i:s', strtotime("-$hari days"));
    
    // Cek apakah tabel notifikasi ada
    $cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'notifikasi'");
    if (mysqli_num_rows($cek_tabel) == 0) {
        // Buat tabel notifikasi jika belum ada
        mysqli_query($koneksi, 
            "CREATE TABLE IF NOT EXISTS notifikasi (
                id INT AUTO_INCREMENT PRIMARY KEY,
                judul VARCHAR(255) NOT NULL,
                pesan TEXT,
                tipe ENUM('info','success','warning','danger') DEFAULT 'info',
                is_read TINYINT DEFAULT 0,
                url VARCHAR(255),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
    }
    
    $query = mysqli_query($koneksi,
        "SELECT * FROM notifikasi 
         WHERE created_at >= '$tanggal_awal'
         ORDER BY created_at DESC LIMIT $limit");
    
    return $query ?: false;
}

/**
 * Mendapatkan jumlah notifikasi yang belum dibaca
 */
function getJumlahNotifikasiUnread($koneksi) {
    $cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'notifikasi'");
    if (mysqli_num_rows($cek_tabel) == 0) {
        return 0;
    }
    
    $query = mysqli_query($koneksi,
        "SELECT COUNT(*) as total FROM notifikasi WHERE is_read=0 OR is_read IS NULL");
    if ($query) {
        $result = mysqli_fetch_assoc($query);
        return $result['total'] ?? 0;
    }
    return 0;
}

/**
 * Mendapatkan jumlah izin pending
 */
function getJumlahIzinPending($koneksi) {
    // Cek tabel izin
    $cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'izin'");
    if (mysqli_num_rows($cek_tabel) == 0) {
        $cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'izin_sakit'");
        $tabel = (mysqli_num_rows($cek_tabel) > 0) ? 'izin_sakit' : null;
    } else {
        $tabel = 'izin';
    }
    
    if (!$tabel) return 0;
    
    $query = mysqli_query($koneksi,
        "SELECT COUNT(*) as total FROM $tabel WHERE status='Pending'");
    if ($query) {
        $result = mysqli_fetch_assoc($query);
        return $result['total'] ?? 0;
    }
    return 0;
}

/**
 * Menambah notifikasi baru
 */
function tambahNotifikasi($koneksi, $judul, $pesan, $tipe = 'info', $url = null) {
    // Cek apakah tabel notifikasi ada
    $cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'notifikasi'");
    if (mysqli_num_rows($cek_tabel) == 0) {
        // Buat tabel jika belum ada
        mysqli_query($koneksi, 
            "CREATE TABLE IF NOT EXISTS notifikasi (
                id INT AUTO_INCREMENT PRIMARY KEY,
                judul VARCHAR(255) NOT NULL,
                pesan TEXT,
                tipe ENUM('info','success','warning','danger') DEFAULT 'info',
                is_read TINYINT DEFAULT 0,
                url VARCHAR(255),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
    }
    
    $judul = mysqli_real_escape_string($koneksi, $judul);
    $pesan = mysqli_real_escape_string($koneksi, $pesan);
    $tipe = mysqli_real_escape_string($koneksi, $tipe);
    $url = $url ? "'" . mysqli_real_escape_string($koneksi, $url) . "'" : "NULL";
    
    return mysqli_query($koneksi,
        "INSERT INTO notifikasi (judul, pesan, tipe, url) 
         VALUES ('$judul', '$pesan', '$tipe', $url)");
}

/**
 * Menandai semua notifikasi sebagai sudah dibaca
 */
function markAllNotifikasiRead($koneksi) {
    $cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'notifikasi'");
    if (mysqli_num_rows($cek_tabel) > 0) {
        return mysqli_query($koneksi, "UPDATE notifikasi SET is_read=1 WHERE is_read=0 OR is_read IS NULL");
    }
    return false;
}

// ==================== FUNGSI UNTUK PENGATURAN ====================

/**
 * Mendapatkan nilai pengaturan berdasarkan key
 */
function getPengaturan($koneksi, $key) {
    $query = mysqli_query($koneksi, "SELECT * FROM pengaturan WHERE id=1");
    if ($query && mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        return $data[$key] ?? '';
    }
    return '';
}

/**
 * Mendapatkan tahun ajaran aktif
 */
function getTahunAjaranAktif($koneksi) {
    $cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'tahun_ajaran'");
    if (mysqli_num_rows($cek_tabel) == 0) {
        // Default tahun ajaran
        $tahun_sekarang = date('Y');
        $tahun_depan = $tahun_sekarang + 1;
        return $tahun_sekarang . '/' . $tahun_depan;
    }
    
    $query = mysqli_query($koneksi,
        "SELECT tahun, semester FROM tahun_ajaran WHERE status='Aktif' LIMIT 1");
    
    if ($query && mysqli_num_rows($query) > 0) {
        $result = mysqli_fetch_assoc($query);
        if ($result) {
            return $result['tahun'] . ' ' . $result['semester'];
        }
    }
    
    // Default jika tidak ada
    $tahun_sekarang = date('Y');
    $tahun_depan = $tahun_sekarang + 1;
    return $tahun_sekarang . '/' . $tahun_depan;
}

/**
 * Mendapatkan nama kota dari pengaturan
 */
function getNamaKota($koneksi) {
    $query = mysqli_query($koneksi, "SELECT kota FROM pengaturan WHERE id=1");
    if ($query && mysqli_num_rows($query) > 0) {
        $result = mysqli_fetch_assoc($query);
        return $result['kota'] ?? 'Jakarta';
    }
    return 'Jakarta';
}

// ==================== FUNGSI UTILITY ====================

/**
 * Mendapatkan warna untuk notifikasi berdasarkan tipe
 */
function getNotifColor($tipe) {
    $colors = [
        'info' => '#3b82f6',
        'success' => '#22c55e',
        'warning' => '#eab308',
        'danger' => '#ef4444',
        'error' => '#ef4444'
    ];
    return $colors[$tipe] ?? '#3b82f6';
}

/**
 * Mendapatkan icon untuk notifikasi berdasarkan tipe
 */
function getNotifIcon($tipe) {
    $icons = [
        'info' => 'fa-info-circle',
        'success' => 'fa-check-circle',
        'warning' => 'fa-exclamation-triangle',
        'danger' => 'fa-times-circle',
        'error' => 'fa-times-circle'
    ];
    return $icons[$tipe] ?? 'fa-info-circle';
}

/**
 * Format waktu relatif (x menit yang lalu, x jam yang lalu, dll)
 */
function waktuLalu($timestamp) {
    if (!$timestamp) return '';
    
    $waktu = strtotime($timestamp);
    $sekarang = time();
    $diff = $sekarang - $waktu;
    
    if($diff < 60) return $diff . ' detik lalu';
    if($diff < 3600) return floor($diff/60) . ' menit lalu';
    if($diff < 86400) return floor($diff/3600) . ' jam lalu';
    if($diff < 2592000) return floor($diff/86400) . ' hari lalu';
    
    return date('d M Y', $waktu);
}

/**
 * Format tanggal Indonesia
 */
function tanggalIndonesia($tanggal) {
    if (!$tanggal) return '-';
    
    $bulan = [
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
    ];
    
    $t = date('Y-m-d', strtotime($tanggal));
    $pecah = explode('-', $t);
    
    return $pecah[2] . ' ' . $bulan[$pecah[1]] . ' ' . $pecah[0];
}

/**
 * Mendapatkan daftar kelas dari database
 */
function getDaftarKelas($koneksi) {
    $kelas_list = [];
    $cek_siswa1 = mysqli_query($koneksi, "SHOW TABLES LIKE 'siswa1'");
    
    if (mysqli_num_rows($cek_siswa1) > 0) {
        $query = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM siswa1 WHERE kelas IS NOT NULL AND kelas != '' ORDER BY kelas");
        while ($k = mysqli_fetch_assoc($query)) {
            $kelas_list[] = $k['kelas'];
        }
    }
    
    // Jika tidak ada data, kembalikan kelas default
    if (empty($kelas_list)) {
        $kelas_list = [
            '7A', '7B', '7C', '7D',
            '8A', '8B', '8C', '8D',
            '9A', '9B', '9C', '9D'
        ];
    }
    
    return $kelas_list;
}

/**
 * Generate nomor urut dengan reset per kelas
 */
function generateNomorUrut($koneksi, $kelas = null) {
    if ($kelas) {
        $query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa1 WHERE kelas='$kelas'");
        $result = mysqli_fetch_assoc($query);
        return ($result['total'] ?? 0) + 1;
    } else {
        $query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa1");
        $result = mysqli_fetch_assoc($query);
        return ($result['total'] ?? 0) + 1;
    }
}

// ==================== FUNGSI UNTUK DEBUG ====================

/**
 * Fungsi untuk debugging - menampilkan error query jika ada
 */
function debugQuery($koneksi, $query) {
    $result = mysqli_query($koneksi, $query);
    if (!$result) {
        echo "<div style='background: #fee2e2; color: #991b1b; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "<strong>Error:</strong> " . mysqli_error($koneksi) . "<br>";
        echo "<strong>Query:</strong> " . $query . "<br>";
        echo "</div>";
    }
    return $result;
}

/**
 * Fungsi untuk menampilkan pesan sukses
 */
function showSuccess($message) {
    echo "<div class='alert alert-success'><i class='fas fa-check-circle'></i> $message</div>";
}

/**
 * Fungsi untuk menampilkan pesan error
 */
function showError($message) {
    echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> $message</div>";
}

?>