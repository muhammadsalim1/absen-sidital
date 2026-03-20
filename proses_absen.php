<?php
session_start();
ob_start();
include "koneksi.php";
include "config_wa.php";

// Tambahkan error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json');

// Fungsi untuk mengirim response error
function sendError($msg, $debug_info = null) {
    $response = ['status' => 'error', 'msg' => $msg];
    if ($debug_info && defined('DEBUG_MODE') && DEBUG_MODE) {
        $response['debug'] = $debug_info;
    }
    echo json_encode($response);
    ob_end_flush();
    exit;
}

// Cek koneksi database
if (!$koneksi) {
    sendError('Koneksi database gagal: ' . mysqli_connect_error());
}

// ================= CEK SESSION MODE =================
if (!isset($_SESSION['mode_absen'])) {
    sendError('Silahkan pilih mode absen (Masuk/Pulang) terlebih dahulu');
}

$nisn = isset($_POST['nisn']) ? trim($_POST['nisn']) : '';
$mode = $_SESSION['mode_absen'];

if (empty($nisn)) {
    sendError('NISN tidak boleh kosong');
}

if (!ctype_digit($nisn)) {
    sendError('NISN harus berupa angka');
}

try {
    // ================= AMBIL DATA SISWA =================
    $stmt_siswa = mysqli_prepare($koneksi, "SELECT * FROM siswa1 WHERE nisn = ?");
    if (!$stmt_siswa) {
        sendError('Prepare statement siswa gagal: ' . mysqli_error($koneksi));
    }
    
    mysqli_stmt_bind_param($stmt_siswa, "s", $nisn);
    if (!mysqli_stmt_execute($stmt_siswa)) {
        sendError('Execute statement siswa gagal: ' . mysqli_stmt_error($stmt_siswa));
    }
    
    $qSiswa = mysqli_stmt_get_result($stmt_siswa);
    
    if (!$qSiswa || mysqli_num_rows($qSiswa) == 0) {
        mysqli_stmt_close($stmt_siswa);
        sendError('Siswa dengan NISN ' . $nisn . ' tidak ditemukan');
    }
    
    $siswa = mysqli_fetch_assoc($qSiswa);
    mysqli_stmt_close($stmt_siswa);

    $tanggal = date('Y-m-d');
    $jam     = date('H:i:s');

    // ================= CEK ABSENSI =================
    $stmt_absen = mysqli_prepare($koneksi, "
        SELECT * FROM absensi1 
        WHERE nisn = ? AND tanggal = ?
    ");
    
    if (!$stmt_absen) {
        sendError('Prepare statement absen gagal: ' . mysqli_error($koneksi));
    }
    
    mysqli_stmt_bind_param($stmt_absen, "ss", $nisn, $tanggal);
    if (!mysqli_stmt_execute($stmt_absen)) {
        sendError('Execute statement absen gagal: ' . mysqli_stmt_error($stmt_absen));
    }
    
    $qAbsen = mysqli_stmt_get_result($stmt_absen);
    $row_absen = mysqli_fetch_assoc($qAbsen);

    // Reset pointer untuk penggunaan selanjutnya
    if ($qAbsen) {
        mysqli_data_seek($qAbsen, 0);
    }

    $foto_path = null;

    // ================= PROSES =================
    if ($mode == 'masuk') {

        if (mysqli_num_rows($qAbsen) > 0) {
            mysqli_stmt_close($stmt_absen);
            sendError('Sudah absen hari ini');
        }

        // Proses upload foto masuk (opsional)
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['foto']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_filename = $nisn . '_' . date('Ymd_His') . '.' . $ext;
                $upload_path = 'uploads/absen/masuk/' . $new_filename;
                
                // Buat direktori dengan pengecekan
                if (!is_dir('uploads/absen/masuk/')) {
                    if (!mkdir('uploads/absen/masuk/', 0777, true)) {
                        sendError('Gagal membuat direktori upload');
                    }
                }
                
                // Cek permission direktori
                if (!is_writable('uploads/absen/masuk/')) {
                    sendError('Direktori upload tidak writable');
                }
                
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                    $foto_path = $upload_path;
                    
                    // Cek apakah kolom foto_masuk ada di tabel
                    $check_column = mysqli_query($koneksi, "SHOW COLUMNS FROM absensi1 LIKE 'foto_masuk'");
                    if (mysqli_num_rows($check_column) == 0) {
                        // Tambahkan kolom jika belum ada
                        $alter = mysqli_query($koneksi, "ALTER TABLE absensi1 ADD COLUMN foto_masuk VARCHAR(255) NULL AFTER jam_masuk");
                        if (!$alter) {
                            sendError('Gagal menambahkan kolom foto_masuk: ' . mysqli_error($koneksi));
                        }
                    }
                }
            }
        }

        // Insert data absen masuk
        $stmt_insert = mysqli_prepare($koneksi, "
            INSERT INTO absensi1 (nisn, nama, status, tanggal, jam_masuk, foto_masuk)
            VALUES (?, ?, 'Hadir', ?, ?, ?)
        ");

        if (!$stmt_insert) {
            sendError('Prepare insert gagal: ' . mysqli_error($koneksi));
        }

        mysqli_stmt_bind_param($stmt_insert, "sssss",
            $nisn, $siswa['nama'], $tanggal, $jam, $foto_path
        );

        if (!mysqli_stmt_execute($stmt_insert)) {
            sendError('Execute insert gagal: ' . mysqli_stmt_error($stmt_insert));
        }
        
        mysqli_stmt_close($stmt_insert);

        $aksi = 'masuk';

    } elseif ($mode == 'keluar') {

        if (mysqli_num_rows($qAbsen) == 0) {
            mysqli_stmt_close($stmt_absen);
            sendError('Belum absen masuk');
        }

        // CEK APAKAH SUDAH ABSEN PULANG
        if (!empty($row_absen['jam_pulang'])) {
            mysqli_stmt_close($stmt_absen);
            sendError('Sudah absen pulang hari ini');
        }

        // Proses upload foto pulang (opsional)
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['foto']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_filename = $nisn . '_pulang_' . date('Ymd_His') . '.' . $ext;
                $upload_path = 'uploads/absen/pulang/' . $new_filename;
                
                if (!is_dir('uploads/absen/pulang/')) {
                    mkdir('uploads/absen/pulang/', 0777, true);
                }
                
                if (!is_writable('uploads/absen/pulang/')) {
                    sendError('Direktori upload pulang tidak writable');
                }
                
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                    $foto_path = $upload_path;
                    
                    // Cek apakah kolom foto_pulang ada
                    $check_column = mysqli_query($koneksi, "SHOW COLUMNS FROM absensi1 LIKE 'foto_pulang'");
                    if (mysqli_num_rows($check_column) == 0) {
                        $alter = mysqli_query($koneksi, "ALTER TABLE absensi1 ADD COLUMN foto_pulang VARCHAR(255) NULL AFTER jam_pulang");
                        if (!$alter) {
                            sendError('Gagal menambahkan kolom foto_pulang: ' . mysqli_error($koneksi));
                        }
                    }
                }
            }
        }

        $stmt_update = mysqli_prepare($koneksi, "
            UPDATE absensi1 
            SET jam_pulang = ?, foto_pulang = ?
            WHERE nisn = ? AND tanggal = ? AND jam_pulang IS NULL
        ");

        if (!$stmt_update) {
            sendError('Prepare update gagal: ' . mysqli_error($koneksi));
        }

        mysqli_stmt_bind_param($stmt_update, "ssss", $jam, $foto_path, $nisn, $tanggal);
        
        if (!mysqli_stmt_execute($stmt_update)) {
            sendError('Execute update gagal: ' . mysqli_stmt_error($stmt_update));
        }
        
        if (mysqli_stmt_affected_rows($stmt_update) == 0) {
            mysqli_stmt_close($stmt_update);
            sendError('Gagal update absen pulang. Data mungkin sudah diupdate');
        }
        
        mysqli_stmt_close($stmt_update);

        $aksi = 'pulang';
    }

    mysqli_stmt_close($stmt_absen);

    // ================= KIRIM WA (HANYA MASUK) =================
    if ($mode == 'masuk' && !empty($siswa['no_ortu']) && defined('WA_TOKEN') && !empty(WA_TOKEN)) {
        $terlambat = (defined('JAM_BATAS') && $jam > JAM_BATAS);
        $status_text = $terlambat ? "HADIR (TERLAMBAT)" : "HADIR";

        $pesan = "Assalamu'alaikum Warahmatullahi Wabarakatuh\n\n";

$pesan .= "🔔 *NOTIFIKASI RESMI ABSENSI SISWA*\n";
$pesan .= "*SMP PERGURUAN IRA*\n\n";

$pesan .= "Yth. Bapak/Ibu Orang Tua/Wali Siswa,\n";
$pesan .= "Kami informasikan bahwa putra/putri Bapak/Ibu telah melakukan absensi di sekolah dengan data sebagai berikut:\n\n";

$pesan .= "━━━━━━━━━━━━━━━━━━━━\n";
$pesan .= "👤 *Nama Siswa* : ".$siswa['nama']."\n";
$pesan .= "🏫 *Kelas* : ".($siswa['kelas'] ?? '-')."\n";
$pesan .= "📅 *Tanggal* : ".date('d-m-Y')."\n";
$pesan .= "⏰ *Jam Masuk* : ".$jam." WIB\n";
$pesan .= "📌 *Status* : ".$status_text."\n";
$pesan .= "━━━━━━━━━━━━━━━━━━━━\n\n";

$pesan .= "Informasi ini dikirim secara otomatis oleh *Sistem Absensi SMP Perguruan IRA* sebagai bentuk pemberitahuan kepada orang tua/wali siswa.\n\n";

$pesan .= "Kami mengucapkan terima kasih atas perhatian dan kerja sama Bapak/Ibu dalam mendukung kedisiplinan siswa.\n\n";

$pesan .= "Wassalamu'alaikum Warahmatullahi Wabarakatuh\n\n";

$pesan .= "_Sistem Informasi Absensi_\n";
$pesan .= "*SMP Perguruan IRA*";

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://api.fonnte.com/send",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => array(
                'target' => $siswa['no_ortu'],
                'message' => $pesan,
            ),
            CURLOPT_HTTPHEADER => array(
                "Authorization: ".WA_TOKEN
            ),
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false
        ));

        $response_wa = curl_exec($curl);
        $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($curl);
        curl_close($curl);

        $status_kirim = ($httpcode == 200) ? "BERHASIL" : "GAGAL";

        // Simpan log WA jika tabel ada
        $check_table = mysqli_query($koneksi, "SHOW TABLES LIKE 'log_wa'");
        if (mysqli_num_rows($check_table) > 0) {
            $stmt_log = mysqli_prepare($koneksi, "
                INSERT INTO log_wa (nisn, no_ortu, pesan, response, status)
                VALUES (?, ?, ?, ?, ?)
            ");

            if ($stmt_log) {
                $response_log = $response_wa ?: $curl_error;
                mysqli_stmt_bind_param($stmt_log, "sssss",
                    $siswa['nisn'],
                    $siswa['no_ortu'],
                    $pesan,
                    $response_log,
                    $status_kirim
                );
                mysqli_stmt_execute($stmt_log);
                mysqli_stmt_close($stmt_log);
            }
        }
    }

    // ================= RESPONSE =================
    $response = [
        "status" => "ok",
        "nama" => $siswa['nama'],
        "kelas" => $siswa['kelas'] ?? '-',
        "foto" => $siswa['foto'] ?? '',
        "aksi" => $aksi,
        "jam" => $jam
    ];

    // Jika ada foto absensi, tambahkan ke response
    if (!empty($foto_path)) {
        $response['foto_absen'] = $foto_path;
    }

    echo json_encode($response);

} catch (Exception $e) {
    sendError('Exception: ' . $e->getMessage());
}

ob_end_flush();
?>