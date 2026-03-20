<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

// Cek apakah user memilih mode terlebih dahulu
if (!isset($_GET['mode'])) {
    header("Location: home.php");
    exit;
}

$mode = $_GET['mode'];
if ($mode !== 'masuk' && $mode !== 'keluar') {
    header("Location: home.php");
    exit;
}

// Simpan mode ke session
$_SESSION['mode_absen'] = $mode;

$judul = ($mode == 'keluar') ? "ABSEN PULANG" : "ABSEN MASUK";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplikasi Web Absensi Siswa - <?= $judul ?></title>
    <!-- Audio untuk suara scanner -->
    <audio id="scannerSound" src="beb.mp3" preload="auto"></audio>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');

        * {
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        /* Background Shapes */
        .shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            pointer-events: none;
            z-index: 0;
        }

        .shape-1 {
            width: 400px;
            height: 400px;
            top: -100px;
            right: -100px;
            animation: float 20s infinite;
        }

        .shape-2 {
            width: 300px;
            height: 300px;
            bottom: -50px;
            left: -50px;
            animation: float 15s infinite reverse;
        }

        .shape-3 {
            width: 200px;
            height: 200px;
            top: 50%;
            left: 30%;
            animation: float 12s infinite;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(50px, 50px) rotate(90deg); }
            50% { transform: translate(0, 100px) rotate(180deg); }
            75% { transform: translate(-50px, 50px) rotate(270deg); }
        }
        
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            color: #333;
            padding: 20px;
            text-align: center;
            font-size: 22px;
            font-weight: 700;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            position: relative;
            z-index: 10;
            border-bottom: 1px solid rgba(255,255,255,0.3);
            animation: slideDown 0.8s ease;
            letter-spacing: 1px;
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            color: #0B2A4A;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        /* Mode Info Premium */
        .mode-info {
            background: <?= $mode == 'masuk' ? 'linear-gradient(145deg, #22c55e, #16a34a)' : 'linear-gradient(145deg, #ef4444, #dc2626)' ?>;
            color: white;
            padding: 15px 25px;
            border-radius: 50px;
            margin: 20px auto;
            max-width: 400px;
            text-align: center;
            font-weight: 600;
            font-size: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            position: relative;
            z-index: 10;
            animation: pulse 2s infinite;
            border: 1px solid rgba(255,255,255,0.3);
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }
        
        .mode-info i {
            font-size: 28px;
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.2));
        }
        
        .btn-kembali {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            color: white;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 14px;
            margin-left: 15px;
            border: 1px solid rgba(255,255,255,0.3);
            transition: all 0.3s ease;
        }
        
        .btn-kembali:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }
        
        /* Toast Notification Premium */
        .toast-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            padding: 20px 25px;
            display: none;
            align-items: center;
            gap: 15px;
            z-index: 9999;
            max-width: 400px;
            border: 1px solid rgba(255,255,255,0.3);
            animation: slideInRight 0.3s ease;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .toast-notification.show {
            display: flex;
        }
        
        .toast-success {
            border-left: 4px solid #22c55e;
        }
        
        .toast-error {
            border-left: 4px solid #ef4444;
        }
        
        .toast-info {
            border-left: 4px solid #3b82f6;
        }
        
        .toast-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .toast-success .toast-icon {
            background: linear-gradient(145deg, #dcfce7, #bbf7d0);
            color: #166534;
        }
        
        .toast-error .toast-icon {
            background: linear-gradient(145deg, #fee2e2, #fecaca);
            color: #991b1b;
        }
        
        .toast-info .toast-icon {
            background: linear-gradient(145deg, #dbeafe, #bfdbfe);
            color: #1e40af;
        }
        
        .toast-content {
            flex: 1;
        }
        
        .toast-title {
            font-weight: 700;
            margin-bottom: 5px;
            font-size: 16px;
        }
        
        .toast-message {
            font-size: 14px;
            color: #64748b;
        }
        
        .toast-close {
            cursor: pointer;
            color: #94a3b8;
            font-size: 24px;
            padding: 0 5px;
            transition: all 0.3s ease;
        }
        
        .toast-close:hover {
            color: #475569;
            transform: scale(1.1);
        }
        
        /* Container Premium */
        .container {
            display: grid;
            grid-template-columns: 1fr 1.3fr 1fr;
            gap: 25px;
            padding: 25px;
            max-width: 1600px;
            margin: 0 auto;
            position: relative;
            z-index: 10;
        }
        
        /* Common Box Styles */
        .clock-box, .absen-box, .log-box {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 25px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            transition: all 0.3s ease;
            animation: fadeInUp 0.8s ease;
        }

        .clock-box:hover, .absen-box:hover, .log-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 40px 80px rgba(0,0,0,0.3);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .clock-box {
            animation-delay: 0.1s;
        }
        
        .absen-box {
            animation-delay: 0.2s;
        }
        
        .log-box {
            animation-delay: 0.3s;
        }
        
        .clock-box h2 {
            text-align: center;
            background: linear-gradient(135deg, #0B2A4A, #1A3F5C);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 30px;
            font-size: 1.3rem;
            font-weight: 700;
            letter-spacing: 1px;
        }
        
        .clock-card {
            width: 100%;
            max-width: 320px;
            margin: 0 auto;
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            border-radius: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.5);
        }
        
        .clock-title {
            padding: 20px;
            font-size: 28px;
            background: linear-gradient(145deg, #0B2A4A, #1A3F5C);
            color: white;
            font-weight: 800;
            text-align: center;
            letter-spacing: 2px;
        }
        
        .analog-clock {
            width: 250px;
            height: 250px;
            border: 8px solid #0B2A4A;
            border-radius: 50%;
            margin: 25px auto;
            position: relative;
            background: white;
            box-shadow: 0 0 30px rgba(11,42,74,0.2);
        }

        .center-dot {
            width: 16px;
            height: 16px;
            background: linear-gradient(145deg, #f59e0b, #d97706);
            border-radius: 50%;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 10;
            box-shadow: 0 0 20px rgba(245,158,11,0.5);
        }

        .hand {
            position: absolute;
            bottom: 50%;
            left: 50%;
            transform-origin: bottom;
            transform: translateX(-50%) rotate(0deg);
            border-radius: 4px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .hour {
            width: 6px;
            height: 60px;
            background: #0B2A4A;
        }

        .minute {
            width: 4px;
            height: 85px;
            background: #1A3F5C;
        }

        .second {
            width: 2px;
            height: 100px;
            background: linear-gradient(145deg, #f59e0b, #d97706);
        }
        
        .number {
            position: absolute;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
            color: #0B2A4A;
            pointer-events: none;
        }
       
        .digital-box {
            background: linear-gradient(145deg, #0B2A4A, #1A3F5C);
            color: white;
            padding: 25px;
            text-align: center;
        }
        
        #tanggal {
            font-size: 16px;
            margin-bottom: 8px;
            opacity: 0.9;
        }
        
        #jamDigital {
            font-size: 32px;
            font-weight: 700;
            font-family: 'Courier New', monospace;
            letter-spacing: 3px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        /* Absen Box Premium */
        .absen-box {
            padding: 25px;
        }
        
        .box {
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            padding: 25px;
            border-radius: 20px;
            width: 100%;
            max-width: 350px;
            margin: 0 auto;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border: 1px solid rgba(255,255,255,0.5);
        }
        
        .box h2 {
            color: #0B2A4A;
            text-align: center;
            margin-bottom: 5px;
            font-size: 24px;
            font-weight: 700;
        }
        
        #modeText {
            background: <?= $mode == 'masuk' ? 'linear-gradient(145deg, #22c55e, #16a34a)' : 'linear-gradient(145deg, #ef4444, #dc2626)' ?>;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
            margin-bottom: 15px;
            text-align: center;
            display: block;
            font-size: 20px;
        }
        
        #reader {
            width: 100%;
            margin: 15px auto;
            min-height: 250px;
            border-radius: 20px;
            overflow: hidden;
            border: 2px solid <?= $mode == 'masuk' ? '#22c55e' : '#ef4444' ?>;
        }
        
        #reader__scan_region {
            min-height: 250px;
        }
        
        #hasil {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
            min-height: 50px;
            padding: 15px;
            border-radius: 12px;
            font-weight: 500;
        }
        
        #hasil.success {
            background: linear-gradient(145deg, #dcfce7, #bbf7d0);
            color: #166534;
            border: 1px solid #86efac;
        }
        
        #hasil.error {
            background: linear-gradient(145deg, #fee2e2, #fecaca);
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        #hasil.info {
            background: linear-gradient(145deg, #dbeafe, #bfdbfe);
            color: #1e40af;
            border: 1px solid #93c5fd;
        }
        
        #barcode {
            width: 100%;
            padding: 15px;
            font-size: 16px;
            border-radius: 15px;
            border: 2px solid #e2e8f0;
            margin: 15px 0;
            background: #f8fafc;
            transition: all 0.3s ease;
        }
        
        #barcode:focus {
            outline: none;
            border-color: <?= $mode == 'masuk' ? '#22c55e' : '#ef4444' ?>;
            box-shadow: 0 0 0 4px <?= $mode == 'masuk' ? 'rgba(34,197,94,0.1)' : 'rgba(239,68,68,0.1)' ?>;
            background: white;
        }
        
        .btn-box {
            display: flex;
            gap: 12px;
            margin: 15px 0;
        }
        
        .btn-small {
            flex: 1;
            padding: 12px;
            text-align: center;
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .btn-small:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
        
        .btn-small:first-child {
            background: linear-gradient(145deg, #16a34a, #15803d);
        }
        
        .btn-small:last-child {
            background: linear-gradient(145deg, #1e40af, #1e3a8a);
        }
        
        .info-box {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .info {
            flex: 1;
            padding: 20px;
            color: white;
            text-align: center;
            border-radius: 20px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }

        .info:hover {
            transform: translateY(-5px);
        }
        
        .info:first-child {
            background: linear-gradient(145deg, #22c55e, #16a34a);
        }
        
        .info:last-child {
            background: linear-gradient(145deg, #ef4444, #dc2626);
        }
        
        .info h4 {
            margin: 0 0 10px 0;
            font-size: 14px;
            font-weight: 500;
            opacity: 0.9;
        }
        
        .info b {
            font-size: 32px;
            font-weight: 800;
        }
        
        /* Log Box Premium */
        .log-box {
            display: flex;
            flex-direction: column;
            height: 650px;
            overflow: hidden;
        }
        
        .log-header {
            background: linear-gradient(145deg, #0B2A4A, #1A3F5C);
            color: white;
            padding: 15px;
            text-align: center;
            font-weight: 700;
            font-size: 16px;
            letter-spacing: 1px;
            border-radius: 15px;
            margin-bottom: 15px;
            box-shadow: 0 10px 20px rgba(11,42,74,0.2);
        }
        
        .log-content {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
        }
        
        .log-item {
            display: flex;
            gap: 15px;
            padding: 15px;
            border-radius: 15px;
            background: #f8fafc;
            margin-bottom: 10px;
            transition: all 0.3s ease;
            animation: slideIn 0.3s ease;
            border: 1px solid #e2e8f0;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .log-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            background: white;
        }
        
        .log-item img {
            width: 70px;
            height: 90px;
            object-fit: cover;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
        }
    
        .log-item img.masuk {
            border-color: #22c55e;
        }
        
        .log-item img.pulang {
            border-color: #ef4444;
        }
        
        .badge {
            font-size: 12px;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 20px;
            display: inline-block;
            margin-top: 5px;
        }
        
        .badge.masuk {
            background: linear-gradient(145deg, #dcfce7, #bbf7d0);
            color: #166534;
        }
        
        .badge.pulang {
            background: linear-gradient(145deg, #fee2e2, #fecaca);
            color: #991b1b;
        }
        
        .running-box {
            background: linear-gradient(145deg, #0B2A4A, #1A3F5C);
            color: white;
            padding: 12px;
            overflow: hidden;
            position: relative;
            margin-top: 15px;
            border-radius: 30px;
        }
        
        .running-text {
            white-space: nowrap;
            display: inline-block;
            padding-left: 100%;
            animation: runText 20s linear infinite;
            font-weight: 500;
            letter-spacing: 1px;
        }
        
        @keyframes runText {
            0% { transform: translateX(0); }
            100% { transform: translateX(-100%); }
        }

        /* Empty state */
        .empty-log {
            text-align: center;
            color: #94a3b8;
            padding: 40px 20px;
        }

        /* Loading indicator */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #2563eb;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Tombol Test Suara */
        .test-sound-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            padding: 15px 25px;
            background: linear-gradient(145deg, #3b82f6, #2563eb);
            color: white;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            box-shadow: 0 15px 30px rgba(59,130,246,0.3);
            z-index: 9999;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.3);
        }
        
        .test-sound-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(59,130,246,0.4);
        }
        
        .test-sound-btn i {
            font-size: 18px;
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .container {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .clock-box, .absen-box, .log-box {
                max-width: 600px;
                margin: 0 auto;
                width: 100%;
            }
            
            .log-box {
                height: 500px;
            }
        }

        @media (max-width: 640px) {
            .info-box {
                flex-direction: column;
            }
            
            .btn-box {
                flex-direction: column;
            }
            
            .mode-info {
                flex-direction: column;
                gap: 10px;
                padding: 15px;
            }
            
            .test-sound-btn {
                bottom: 20px;
                right: 20px;
                padding: 12px 20px;
            }
        }
    </style>
</head>
 
<body>
    <!-- Floating Shapes -->
    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>
    <div class="shape shape-3"></div>

    <div class="header">
        <i class="fas fa-qrcode"></i> APLIKASI ABSENSI SISWA BERBASIS QR CODE
    </div>

    <!-- Toast Notification Premium -->
    <div id="toast" class="toast-notification">
        <div class="toast-icon">✓</div>
        <div class="toast-content">
            <div class="toast-title" id="toastTitle">Berhasil!</div>
            <div class="toast-message" id="toastMessage">Absensi berhasil dicatat</div>
        </div>
        <div class="toast-close" onclick="hideToast()">×</div>
    </div>

    <div class="container">
        <!-- BOX JAM PREMIUM -->
        <div class="clock-box">
            <h2><i class="fas fa-clock"></i> SMP PERGURUAN IRA</h2>
            <div class="clock-card">
                <div class="clock-title">BEEWORK</div>
                <div class="analog-clock">
                    <div class="center-dot"></div>
                    <div class="hand hour" id="hour"></div>
                    <div class="hand minute" id="minute"></div>
                    <div class="hand second" id="second"></div>
                </div>
                <div class="digital-box">
                    <div id="tanggal"></div>
                    <div id="jamDigital"></div>
                </div>
            </div>
        </div>

        <!-- BOX ABSEN PREMIUM -->
        <div class="absen-box">
            <div class="box">
                <h2><i class="fas <?= $mode == 'masuk' ? 'fa-sign-in-alt' : 'fa-sign-out-alt' ?>"></i> <?= strtoupper($judul) ?></h2>
                <p style="text-align: center; color: #555;">
                    Mode: <span id="modeText"><?= $judul ?></span>
                </p>
                <div id="reader"></div>
                <div id="hasil"></div>
            </div>

            <input type="text" id="barcode" placeholder="Scan QR Code / Ketik NISN lalu ENTER" autofocus>

            <div class="btn-box">
                <a href="admin_login.php" class="btn-small">
                    <i class="fas fa-lock"></i> Login Admin
                </a>
                <a href="home.php" class="btn-small">
                    <i class="fas fa-home"></i> Home
                </a>
            </div>

            <div class="info-box">
                <div class="info">
                    <h4><i class="fas fa-sign-in-alt"></i> TOTAL MASUK</h4>
                    <b id="countMasuk">0</b>
                </div>
                <div class="info">
                    <h4><i class="fas fa-sign-out-alt"></i> TOTAL PULANG</h4>
                    <b id="countPulang">0</b>
                </div>
            </div>
        </div>

        <!-- BOX LOG PREMIUM -->
        <div class="log-box">
            <div class="log-header">
                <i class="fas fa-history"></i> RIWAYAT ABSENSI TERKINI
            </div>
            <div class="log-content" id="logItems">
                <div class="empty-log">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p style="margin-top: 10px;">Memuat data...</p>
                </div>
            </div>
            <div class="running-box">
                <div class="running-text">
                    📢 Selamat datang di sistem absensi digital SMP PERGURUAN IRA • 
                    Gunakan QR Code untuk absensi cepat • 
                </div>
            </div>
        </div>
    </div>
    <script src="https://unpkg.com/html5-qrcode"></script>
    
    <script>
        // ================= GLOBAL VARIABLES =================
        let countMasuk = 0;
        let countPulang = 0;
        let lastResult = "";
        let isProcessing = false;
        const mode = "<?= $mode ?>";
        const barcode = document.getElementById('barcode');
        const logItems = document.getElementById('logItems');
        const hasilElement = document.getElementById('hasil');
        
        // Toast elements
        const toast = document.getElementById('toast');
        const toastTitle = document.getElementById('toastTitle');
        const toastMessage = document.getElementById('toastMessage');
        let toastTimeout;

        // ================= QR CODE SCANNER =================
        function onScanSuccess(decodedText) {
            if (decodedText !== lastResult && !isProcessing) {
                lastResult = decodedText;
                processAbsensi(decodedText);
            }
        }

        function onScanError(error) {
            // Abaikan error scanner
            console.log('Scan error:', error);
        }

        // Inisialisasi QR Scanner
        let html5QrcodeScanner;
        
        function initScanner() {
            try {
                html5QrcodeScanner = new Html5QrcodeScanner(
                    "reader", 
                    { 
                        fps: 10,
                        qrbox: { width: 200, height: 200 },
                        rememberLastUsedCamera: true,
                        showTorchButtonIfSupported: true,
                        aspectRatio: 1.0
                    }
                );
                
                html5QrcodeScanner.render(onScanSuccess, onScanError);
            } catch (e) {
                console.log('Scanner init error:', e);
            }
        }

        // ================= FUNGSI TOAST =================
        function showToast(title, message, type = 'success') {
            if (toastTimeout) {
                clearTimeout(toastTimeout);
            }
            
            toastTitle.innerText = title;
            toastMessage.innerText = message;
            
            const icon = toast.querySelector('.toast-icon');
            if (type === 'success') {
                icon.innerHTML = '✓';
            } else if (type === 'error') {
                icon.innerHTML = '✗';
            } else {
                icon.innerHTML = 'ℹ';
            }
            
            toast.className = 'toast-notification toast-' + type + ' show';
            
            toastTimeout = setTimeout(() => {
                hideToast();
            }, 5000);
        }
        
        function hideToast() {
            toast.classList.remove('show');
        }

        // ================= FUNGSI ABSENSI =================
        function processAbsensi(nisn) {
            if (isProcessing) return;
            
            isProcessing = true;
            
            hasilElement.innerText = 'Memproses...';
            hasilElement.className = 'info';
            
            const formData = new FormData();
            formData.append('nisn', nisn);
            formData.append('mode', mode);
            
            fetch("proses_absen.php", {
                method: "POST",
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(res => {
                if (res.status !== "ok") {
                    hasilElement.innerText = res.msg;
                    hasilElement.className = 'error';
                    showToast('Gagal!', res.msg, 'error');
                    playSound(false);
                    return;
                }

                // Update counter
                if (res.aksi === "masuk") {
                    countMasuk++;
                    document.getElementById("countMasuk").innerText = countMasuk;
                } else if (res.aksi === "pulang") {
                    countPulang++;
                    document.getElementById("countPulang").innerText = countPulang;
                }

                const successMsg = `Absen ${res.aksi} berhasil untuk ${res.nama}`;
                hasilElement.innerText = successMsg;
                hasilElement.className = 'success';
                
                showToast(
                    'Absensi Berhasil!', 
                    `${res.nama} - ${res.aksi === 'masuk' ? 'MASUK' : 'PULANG'} (${res.jam})`,
                    'success'
                );

                addToLog(res);
                barcode.value = '';
                playSound(true);
            })
            .catch(error => {
                console.error('Error:', error);
                hasilElement.innerText = 'Terjadi kesalahan';
                hasilElement.className = 'error';
                showToast('Error!', 'Terjadi kesalahan sistem', 'error');
                playSound(false);
            })
            .finally(() => {
                isProcessing = false;
                lastResult = "";
            });
        }

        // ================= FUNGSI SUARA =================
        function playSound(success = true) {
            try {
                const scanner = document.getElementById("scannerSound");
                
                if (scanner) {
                    console.log("✅ Audio ditemukan, memutar suara...");
                    
                    scanner.currentTime = 0;
                    scanner.volume = 0.9;
                    
                    let playPromise = scanner.play();
                    
                    if (playPromise !== undefined) {
                        playPromise
                            .then(() => {
                                console.log("✅ Suara MP3 berbunyi: bep!");
                            })
                            .catch(error => {
                                console.log("❌ Gagal memutar MP3:", error);
                                beepFallback(success);
                            });
                    }
                } else {
                    console.log("❌ Elemen audio tidak ditemukan!");
                    beepFallback(success);
                }
            } catch (e) {
                console.log('Audio error:', e);
                beepFallback(success);
            }
        }

        // ================= FUNGSI FALLBACK =================
        function beepFallback(success) {
            try {
                console.log("Memainkan suara fallback oscillator...");
                
                const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                
                if (audioContext.state === 'suspended') {
                    audioContext.resume();
                }
                
                const oscillator = audioContext.createOscillator();
                const gainNode = audioContext.createGain();
                
                oscillator.type = 'sine';
                oscillator.connect(gainNode);
                gainNode.connect(audioContext.destination);
                
                if (success) {
                    oscillator.frequency.value = 800;
                    gainNode.gain.setValueAtTime(0.2, audioContext.currentTime);
                    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.15);
                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.15);
                } else {
                    oscillator.frequency.value = 400;
                    gainNode.gain.setValueAtTime(0.2, audioContext.currentTime);
                    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.3);
                }
                
                if (navigator.vibrate) {
                    navigator.vibrate(success ? 100 : 300);
                }
                
            } catch (e) {
                console.log('Fallback error:', e);
            }
        }

        // ================= FUNGSI TEST SUARA =================
        function testSound() {
            console.log("Mencoba test suara...");
            
            const scanner = document.getElementById("scannerSound");
            if (scanner) {
                scanner.currentTime = 0;
                scanner.volume = 0.9;
                scanner.play()
                    .then(() => {
                        alert("✅ Suara 'beb.mp3' berhasil diputar!");
                    })
                    .catch(err => {
                        console.log("MP3 gagal, coba fallback...");
                        beepFallback(true);
                        alert("✅ Fallback oscillator berbunyi!\n\nFile 'beb.mp3' tidak ditemukan atau corrupt.\nGunakan fallback oscillator.");
                    });
            } else {
                alert("❌ Elemen audio tidak ditemukan!");
            }
        }

        // ================= TAMBAH KE LOG =================
        function addToLog(data) {
            const logEntry = document.createElement('div');
            logEntry.className = 'log-item';
            
            const emptyState = logItems.querySelector('.empty-log');
            if (emptyState) {
                emptyState.remove();
            }
            
            const waktu = data.jam || new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            const aksi = data.aksi || 'masuk';
            const kelas = data.kelas || '-';
            
            let fotoSrc = 'https://via.placeholder.com/70x90?text=No+Photo';
            if (data.foto) {
                if (data.foto.startsWith('uploads/')) {
                    fotoSrc = data.foto;
                } else {
                    fotoSrc = 'uploads/siswa/' + data.foto;
                }
            }
            
            logEntry.innerHTML = `
                <img src="${fotoSrc}" alt="${data.nama || 'Siswa'}" class="${aksi}" 
                onerror="this.src='https://via.placeholder.com/70x90?text=No+Photo'">
                <div style="flex:1">
                    <strong>${data.nama || 'Unknown'}</strong><br>
                    <small>${kelas}</small><br>
                    <span class="badge ${aksi}">
                        ${aksi === 'pulang' ? 'PULANG' : 'MASUK'}
                    </span><br>
                    <small><i class="far fa-clock"></i> ${waktu}</small>
                </div>
            `;
            
            logItems.insertBefore(logEntry, logItems.firstChild);
            
            while (logItems.children.length > 50) {
                logItems.removeChild(logItems.lastChild);
            }
        }

        // ================= LOAD LOG AWAL =================
        function loadInitialLogs() {
            fetch('get_logs.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Failed to fetch logs');
                    }
                    return response.json();
                })
                .then(data => {
                    logItems.innerHTML = '';
                    
                    if (!data || data.length === 0) {
                        logItems.innerHTML = '<div class="empty-log"><i class="far fa-folder-open fa-2x"></i><p style="margin-top: 10px;">Belum ada data absensi</p></div>';
                        return;
                    }
                    
                    data.forEach(log => addToLog(log));
                    
                    countMasuk = data.filter(item => item.aksi === 'masuk').length;
                    countPulang = data.filter(item => item.aksi === 'pulang').length;
                    document.getElementById('countMasuk').innerText = countMasuk;
                    document.getElementById('countPulang').innerText = countPulang;
                })
                .catch(error => {
                    console.error('Error loading logs:', error);
                    logItems.innerHTML = '<div class="empty-log"><i class="fas fa-exclamation-triangle fa-2x"></i><p style="margin-top: 10px;">Gagal memuat data</p></div>';
                });
        }

        // ================= EVENT LISTENER INPUT MANUAL =================
        barcode.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const nisn = this.value.trim();
                if (nisn) {
                    processAbsensi(nisn);
                }
            }
        });

        barcode.focus();

        // ================= JAM ANALOG & DIGITAL =================
        function updateClock() {
            const now = new Date();
            
            const jam = now.getHours();
            const menit = now.getMinutes();
            const detik = now.getSeconds();

            const sudutDetik = detik * 6;
            const sudutMenit = menit * 6 + detik * 0.1;
            const sudutJam = (jam % 12) * 30 + menit * 0.5;

            const hourHand = document.getElementById("hour");
            const minuteHand = document.getElementById("minute");
            const secondHand = document.getElementById("second");
            
            if (hourHand) hourHand.style.transform = `translateX(-50%) rotate(${sudutJam}deg)`;
            if (minuteHand) minuteHand.style.transform = `translateX(-50%) rotate(${sudutMenit}deg)`;
            if (secondHand) secondHand.style.transform = `translateX(-50%) rotate(${sudutDetik}deg)`;

            const hari = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
            const bulan = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", 
                          "Juli", "Agustus", "September", "Oktober", "November", "Desember"];

            const tanggal = `${hari[now.getDay()]}, ${now.getDate()} ${bulan[now.getMonth()]} ${now.getFullYear()}`;
            document.getElementById("tanggal").innerText = tanggal;

            const jamDigital = `${String(jam).padStart(2, '0')} : ${String(menit).padStart(2, '0')} : ${String(detik).padStart(2, '0')}`;
            document.getElementById("jamDigital").innerText = jamDigital;
        }

        // ================= TAMBAH ANGKA JAM =================
        function createClockNumbers() {
            const clock = document.querySelector(".analog-clock");
            if (!clock) return;
            
            document.querySelectorAll(".number").forEach(n => n.remove());

            for (let i = 1; i <= 12; i++) {
                const number = document.createElement("div");
                number.className = "number";
                
                const angle = (i * 30 - 90) * (Math.PI / 180);
                const radius = 100;
                const left = 125 + radius * Math.cos(angle) - 15;
                const top = 125 + radius * Math.sin(angle) - 15;
                
                number.style.left = left + 'px';
                number.style.top = top + 'px';
                number.style.position = 'absolute';
                number.style.width = '30px';
                number.style.height = '30px';
                number.style.display = 'flex';
                number.style.alignItems = 'center';
                number.style.justifyContent = 'center';

                const span = document.createElement("span");
                span.innerText = i;
                span.style.fontSize = '16px';
                span.style.fontWeight = 'bold';

                number.appendChild(span);
                clock.appendChild(number);
            }
        }

        // ================= UPDATE STATISTIK =================
        function updateStats() {
            fetch('get_stats.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Failed to fetch stats');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.masuk !== undefined) {
                        document.getElementById('countMasuk').innerText = data.masuk;
                        countMasuk = data.masuk;
                    }
                    if (data.pulang !== undefined) {
                        document.getElementById('countPulang').innerText = data.pulang;
                        countPulang = data.pulang;
                    }
                })
                .catch(error => console.error('Error updating stats:', error));
        }

        // ================= INITIALIZATION =================
        document.addEventListener('DOMContentLoaded', function() {
            createClockNumbers();
            updateClock();
            loadInitialLogs();
            updateStats();
            initScanner();
            
            setInterval(updateClock, 1000);
            setInterval(updateStats, 30000);
        });

        // ================= CLEANUP =================
        window.addEventListener('beforeunload', function() {
            if (html5QrcodeScanner) {
                try {
                    html5QrcodeScanner.clear();
                } catch (e) {
                    console.log('Scanner clear error:', e);
                }
            }
        });

        document.addEventListener('click', function(e) {
            if (!toast.contains(e.target)) {
                hideToast();
            }
        });

        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                if (html5QrcodeScanner) {
                    try {
                        html5QrcodeScanner.pause();
                    } catch (e) {}
                }
            } else {
                if (html5QrcodeScanner) {
                    try {
                        html5QrcodeScanner.resume();
                    } catch (e) {}
                }
                barcode.focus();
            }
        });
    </script>
</body>
</html>