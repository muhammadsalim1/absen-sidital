<?php 
date_default_timezone_set('Asia/Jakarta');
session_start();
include "koneksi.php";

// Hapus session mode sebelumnya
unset($_SESSION['mode_absen']);

$error = '';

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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Siswa - <?= htmlspecialchars($pengaturan['nama_sekolah']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            text-align: center;
            position: relative;
            overflow-x: hidden;
        }

        /* Background pattern */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(255,255,255,0.1) 0%, transparent 20%),
                radial-gradient(circle at 80% 70%, rgba(255,255,255,0.1) 0%, transparent 20%),
                radial-gradient(circle at 40% 80%, rgba(255,255,255,0.1) 0%, transparent 25%),
                radial-gradient(circle at 90% 20%, rgba(255,255,255,0.1) 0%, transparent 30%);
            pointer-events: none;
            z-index: 0;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            color: #333;
            padding: 20px 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: relative;
            z-index: 10;
            animation: slideDown 0.8s ease;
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

        .header img {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            border: 3px solid #667eea;
            padding: 3px;
            background: white;
            margin-bottom: 10px;
            animation: pulse 2s infinite;
            object-fit: cover;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(102, 126, 234, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(102, 126, 234, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(102, 126, 234, 0);
            }
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
            color: #333;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .header h1 small {
            display: block;
            font-size: 14px;
            color: #666;
            margin-top: 5px;
            letter-spacing: 1px;
        }

        .menu-box {
            margin: 50px auto;
            display: flex;
            justify-content: center;
            gap: 50px;
            position: relative;
            z-index: 10;
            flex-wrap: wrap;
            padding: 20px;
        }

        .btn-container {
            position: relative;
            animation: fadeInUp 1s ease;
        }

        .btn-container:nth-child(1) {
            animation-delay: 0.2s;
        }

        .btn-container:nth-child(2) {
            animation-delay: 0.4s;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .btn {
            width: 240px;
            height: 240px;
            border-radius: 30px;
            font-size: 28px;
            font-weight: bold;
            color: white;
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .btn i {
            font-size: 70px;
            transition: all 0.4s ease;
        }

        .btn span {
            position: relative;
            z-index: 2;
        }

        /* Tombol Masuk */
        .masuk {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }

        .masuk::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.6s ease;
        }

        .masuk:hover::before {
            left: 100%;
        }

        /* Tombol Pulang */
        .pulang {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .pulang::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.6s ease;
        }

        .pulang:hover::before {
            left: 100%;
        }

        /* Efek hover */
        .btn:hover {
            transform: translateY(-10px) scale(1.05);
            box-shadow: 0 25px 45px rgba(0,0,0,0.3);
        }

        .btn:hover i {
            transform: scale(1.1) rotate(5deg);
        }

        /* Efek klik */
        .btn-click {
            animation: clickEffect 0.3s ease !important;
        }

        @keyframes clickEffect {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(0.9);
            }
            100% {
                transform: scale(1);
            }
        }

        /* Efek ripple */
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            transform: scale(0);
            animation: ripple-animation 0.6s ease-out;
            pointer-events: none;
        }

        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* Tooltip */
        .tooltip {
            position: absolute;
            top: -40px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            white-space: nowrap;
            opacity: 0;
            transition: all 0.3s ease;
            pointer-events: none;
        }

        .tooltip::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            transform: translateX(-50%);
            border-left: 5px solid transparent;
            border-right: 5px solid transparent;
            border-top: 5px solid rgba(0,0,0,0.8);
        }

        .btn-container:hover .tooltip {
            opacity: 1;
            top: -50px;
        }

        /* Statistik kecil */
        .stats {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 30px auto;
            position: relative;
            z-index: 10;
            animation: fadeIn 1s ease 0.6s both;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .stat-item {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            padding: 15px 30px;
            border-radius: 20px;
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        .stat-item .label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .stat-item .value {
            font-size: 32px;
            font-weight: bold;
        }

        .footer-time {
            margin-top: auto;
            padding: 30px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            color: #333;
            font-size: 24px;
            border-top: 1px solid rgba(255,255,255,0.3);
            box-shadow: 0 -4px 20px rgba(0,0,0,0.1);
            position: relative;
            z-index: 10;
            animation: slideUp 0.8s ease;
        }

        @keyframes slideUp {
            from {
                transform: translateY(100%);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        #clock {
            font-size: 48px;
            font-weight: bold;
            color: #667eea;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 5px;
            font-family: 'Courier New', monospace;
        }

        .footer-date {
            font-size: 18px;
            color: #666;
        }

        /* Loading overlay */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.9);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            animation: fadeIn 0.3s ease;
        }

        .loading-overlay.show {
            display: flex;
        }

        .loading-spinner {
            width: 80px;
            height: 80px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .btn {
                width: 200px;
                height: 200px;
                font-size: 24px;
            }
            
            .btn i {
                font-size: 50px;
            }
            
            #clock {
                font-size: 36px;
            }
            
            .stats {
                flex-direction: column;
                align-items: center;
                gap: 15px;
            }
            
            .stat-item {
                width: 80%;
            }
        }

        @media (max-width: 480px) {
            .menu-box {
                gap: 20px;
            }
            
            .btn {
                width: 160px;
                height: 160px;
                font-size: 20px;
            }
            
            .btn i {
                font-size: 40px;
            }
        }

        /* Partikel animasi */
        .particle {
            position: absolute;
            pointer-events: none;
            opacity: 0;
            animation: particle 1s ease-out forwards;
        }

        @keyframes particle {
            0% {
                opacity: 1;
                transform: translate(0, 0) scale(1);
            }
            100% {
                opacity: 0;
                transform: translate(var(--tx), var(--ty)) scale(0);
            }
        }
    </style>
</head>
<body>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner"></div>
</div>

<div class="header">
    <img src="<?= !empty($pengaturan['logo']) ? 'uploads/logo/'.$pengaturan['logo'] : 'logo.png' ?>" alt="Logo" onerror="this.src='logo.png'">
    <h1>
        ABSENSI SISWA
        <small><?= htmlspecialchars($pengaturan['nama_sekolah'] ?? 'SMP PERGURUAN IRA') ?></small>
    </h1>
</div>

<div class="menu-box">
    <div class="btn-container">
        <button class="btn masuk" onclick="pilihMode('masuk', event)">
            <i class="fa fa-sign-in-alt"></i>
            <span>Masuk</span>
        </button>
        <div class="tooltip">Klik untuk memilih absen masuk</div>
    </div>

    <div class="btn-container">
        <button class="btn pulang" onclick="pilihMode('keluar', event)">
            <i class="fa fa-sign-out-alt"></i>
            <span>Pulang</span>
        </button>
        <div class="tooltip">Klik untuk memilih absen pulang</div>
    </div>
</div>

<div class="footer-time">
    <div id="clock">00:00:00</div>
    <div class="footer-date" id="date"></div>
</div>

<script>
    // Update jam realtime
    function updateClock() {
        const now = new Date();
        const jam = String(now.getHours()).padStart(2, '0');
        const menit = String(now.getMinutes()).padStart(2, '0');
        const detik = String(now.getSeconds()).padStart(2, '0');
        document.getElementById("clock").innerHTML = `${jam}:${menit}:${detik}`;
        
        // Update tanggal
        const hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                      'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const tanggal = `${hari[now.getDay()]}, ${now.getDate()} ${bulan[now.getMonth()]} ${now.getFullYear()}`;
        document.getElementById("date").innerHTML = tanggal;
    }
    setInterval(updateClock, 1000);
    updateClock();

    // Fungsi untuk memilih mode absen
    function pilihMode(mode, event) {
        const button = event.currentTarget;
        
        // Animasi klik
        button.classList.add('btn-click');
        
        setTimeout(() => {
            button.classList.remove('btn-click');
        }, 300);

        // Efek ripple
        createRipple(button);

        // Partikel efek
        createParticles(button, mode);

        // Tampilkan loading overlay
        document.getElementById('loadingOverlay').classList.add('show');

        // Redirect ke halaman absen dengan mode yang dipilih
        setTimeout(() => {
            window.location.href = 'index.php?mode=' + mode;
        }, 500);
    }

    // Fungsi untuk membuat efek ripple
    function createRipple(button) {
        const ripple = document.createElement('span');
        ripple.classList.add('ripple');
        
        const rect = button.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        
        ripple.style.width = ripple.style.height = size + 'px';
        ripple.style.left = '50%';
        ripple.style.top = '50%';
        ripple.style.transform = 'translate(-50%, -50%) scale(0)';
        
        button.style.position = 'relative';
        button.appendChild(ripple);
        
        setTimeout(() => {
            ripple.remove();
        }, 600);
    }

    // Fungsi untuk membuat partikel
    function createParticles(button, type) {
        const colors = type === 'masuk' ? ['#2ecc71', '#27ae60'] : ['#e74c3c', '#c0392b'];
        
        for (let i = 0; i < 10; i++) {
            const particle = document.createElement('div');
            particle.classList.add('particle');
            
            const size = Math.random() * 10 + 5;
            particle.style.width = size + 'px';
            particle.style.height = size + 'px';
            particle.style.background = colors[Math.floor(Math.random() * colors.length)];
            particle.style.borderRadius = '50%';
            
            const rect = button.getBoundingClientRect();
            const x = rect.left + rect.width / 2;
            const y = rect.top + rect.height / 2;
            
            particle.style.left = x + 'px';
            particle.style.top = y + 'px';
            
            const tx = (Math.random() - 0.5) * 200;
            const ty = (Math.random() - 0.5) * 200 - 50;
            
            particle.style.setProperty('--tx', tx + 'px');
            particle.style.setProperty('--ty', ty + 'px');
            
            document.body.appendChild(particle);
            
            setTimeout(() => {
                particle.remove();
            }, 1000);
        }
    }

    // Ambil data statistik
    function updateStats() {
        fetch('get_stats.php')
            .then(response => response.json())
            .then(data => {
                // Update statistik jika ada elemen dengan id tersebut
                if (document.getElementById('totalAbsen')) {
                    document.getElementById('totalAbsen').textContent = data.totalAbsen || '0';
                }
                if (document.getElementById('siswaAktif')) {
                    document.getElementById('siswaAktif').textContent = data.siswaAktif || '0';
                }
            })
            .catch(error => {
                console.log('Error fetching stats:', error);
            });
    }

    // Panggil update stats setiap 30 detik
    setInterval(updateStats, 30000);
    updateStats();
</script>

</body>
</html>