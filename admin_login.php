<?php
session_start();

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard_profesional.php");
    exit;
}

include "koneksi.php";

$error = '';

// Ambil data pengaturan
$query_pengaturan = mysqli_query($koneksi, "SELECT * FROM pengaturan WHERE id=1");
$pengaturan = mysqli_fetch_assoc($query_pengaturan);
if (!$pengaturan) {
    $pengaturan = [
        'nama_sekolah' => 'SMP PERGURUAN IRA',
        'logo' => '',
        'alamat' => '',
        'telepon' => '',
        'email' => ''
    ];
}

// PROSES LOGIN (plain text)
if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = $_POST['password'];

    $query = mysqli_query($koneksi, "SELECT * FROM admin WHERE username='$username' LIMIT 1");

    if (mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        if ($password == $data['password']) {
            $_SESSION['admin_id'] = $data['id'];
            $_SESSION['username'] = $data['username'];
            header("Location: dashboard_profesional.php");
            exit;
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Username tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Login - <?= htmlspecialchars($pengaturan['nama_sekolah']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', 'Segoe UI', sans-serif; }
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        body { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Background shapes */
        .shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            animation: float 20s infinite;
            z-index: 1;
        }
        .shape-1 { width: 300px; height: 300px; top: -100px; left: -100px; }
        .shape-2 { width: 400px; height: 400px; bottom: -150px; right: -150px; animation-delay: 5s; }
        .shape-3 { width: 200px; height: 200px; top: 50%; left: 50%; transform: translate(-50%, -50%); animation-delay: 10s; opacity: 0.05; }
        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(50px, 50px) rotate(90deg); }
            50% { transform: translate(0, 100px) rotate(180deg); }
            75% { transform: translate(-50px, 50px) rotate(270deg); }
        }

        /* Container utama */
        .container { 
            width: 100%; 
            max-width: 900px; 
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px; 
            box-shadow: 0 50px 100px rgba(0,0,0,0.3);
            overflow: hidden; 
            display: flex; 
            position: relative;
            z-index: 2;
            animation: containerAppear 1s ease;
        }
        @keyframes containerAppear {
            0% { opacity: 0; transform: scale(0.9) translateY(30px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }

        /* Panel kiri (desktop) */
        .left-panel { 
            width: 35%;
            background: linear-gradient(145deg, #4776E6 0%, #8E54E9 100%);
            color: white; 
            padding: 30px 20px;
            display: flex; 
            flex-direction: column; 
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        .left-panel::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0 0 L100 0 L100 100 L0 100 Z" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="2"/></svg>');
            background-size: 20px 20px;
            opacity: 0.1;
            animation: moveGrid 20s linear infinite;
        }
        @keyframes moveGrid {
            0% { transform: translate(0, 0); }
            100% { transform: translate(30px, 30px); }
        }

        .logo-section { text-align: center; margin-bottom: 20px; position: relative; z-index: 2; }
        .logo-wrapper {
            width: 100px; height: 100px; margin: 0 auto 15px; position: relative;
            animation: logoFloat 3s ease-in-out infinite;
        }
        @keyframes logoFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        .logo-wrapper::before {
            content: ''; position: absolute; top: -10px; left: -10px; right: -10px; bottom: -10px;
            border-radius: 50%; background: linear-gradient(45deg, #fff, transparent);
            opacity: 0.3; animation: rotate 4s linear infinite;
        }
        @keyframes rotate { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        .logo-wrapper img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; border: 4px solid rgba(255,255,255,0.3); position: relative; z-index: 2; }
        .school-name { font-size: 20px; font-weight: 700; margin-bottom: 5px; text-shadow: 0 2px 10px rgba(0,0,0,0.2); }
        .school-tagline { font-size: 12px; opacity: 0.9; }

        .features { margin-top: 20px; position: relative; z-index: 2; }
        .feature-item {
            display: flex; align-items: center; gap: 12px; margin-bottom: 15px; padding: 12px;
            border-radius: 12px; background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(5px);
            transition: all 0.3s ease; animation: featureSlide 0.5s ease forwards;
            opacity: 0; transform: translateX(-20px);
        }
        .feature-item:nth-child(1) { animation-delay: 0.2s; }
        .feature-item:nth-child(2) { animation-delay: 0.4s; }
        .feature-item:nth-child(3) { animation-delay: 0.6s; }
        @keyframes featureSlide { to { opacity: 1; transform: translateX(0); } }
        .feature-item:hover { background: rgba(255, 255, 255, 0.2); transform: translateX(10px) scale(1.02); }
        .feature-item i {
            font-size: 24px; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center;
            background: rgba(255,255,255,0.2); border-radius: 10px; transition: all 0.3s ease;
        }
        .feature-item:hover i { transform: rotate(360deg); background: rgba(255,255,255,0.3); }
        .feature-text h4 { font-size: 14px; margin-bottom: 3px; }
        .feature-text p { font-size: 11px; opacity: 0.8; }

        .contact-info { margin-top: auto; padding-top: 20px; font-size: 11px; position: relative; z-index: 2; }
        .contact-info div { margin-bottom: 8px; display: flex; align-items: center; gap: 8px; opacity: 0.8; transition: all 0.3s ease; }
        .contact-info div:hover { opacity: 1; transform: translateX(5px); }

        /* Panel kanan (form) */
        .right-panel { 
            width: 65%; 
            padding: 30px 35px; 
            background: white;
            position: relative;
        }
        .right-panel::after {
            content: ''; position: absolute; top: 0; right: 0; width: 150px; height: 150px;
            background: linear-gradient(135deg, #4776E6, #8E54E9); opacity: 0.1; border-radius: 0 0 0 150px;
        }

        /* Hamburger menu (hanya tampil di mobile) */
        .menu-toggle {
            display: none;
            position: absolute;
            top: 20px;
            left: 20px;
            z-index: 100;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(5px);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #4776E6;
            font-size: 20px;
            transition: all 0.3s ease;
        }
        .menu-toggle:hover {
            background: rgba(255,255,255,0.3);
            transform: scale(1.05);
        }

        /* Overlay untuk drawer */
        .drawer-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 98;
            display: none;
            backdrop-filter: blur(2px);
        }

        /* Header text dan form tetap */
        .header-text { margin-bottom: 20px; position: relative; }
        .header-text h2 {
            font-size: 28px; color: #333; font-weight: 700; margin-bottom: 5px;
            background: linear-gradient(135deg, #4776E6, #8E54E9); -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            animation: titleGlow 2s ease-in-out infinite;
        }
        @keyframes titleGlow {
            0%, 100% { text-shadow: 0 0 20px rgba(71,118,230,0.3); }
            50% { text-shadow: 0 0 30px rgba(142,84,233,0.5); }
        }
        .header-text p { color: #666; font-size: 13px; }

        .alert {
            padding: 12px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 13px;
            display: flex; align-items: center; gap: 10px; animation: slideDown 0.5s ease;
            position: relative; overflow: hidden;
        }
        .alert::before { content: ''; position: absolute; top: 0; left: 0; width: 4px; height: 100%; }
        .alert-error { background: #fee; color: #c33; border: 1px solid #fcc; }
        .alert-error::before { background: #c33; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }

        .form-group { margin-bottom: 20px; position: relative; }
        label { display: block; margin-bottom: 5px; color: #555; font-weight: 500; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; }
        label i { margin-right: 5px; color: #4776E6; font-size: 12px; }
        .input-group {
            position: relative; display: flex; align-items: center; border: 2px solid #e0e0e0;
            border-radius: 10px; overflow: hidden; transition: all 0.3s ease; background: #f8f9fa;
        }
        .input-group:hover { border-color: #4776E6; background: white; }
        .input-group:focus-within { border-color: #4776E6; box-shadow: 0 0 0 4px rgba(71,118,230,0.1); background: white; }
        .input-group i:first-child {
            width: 40px; text-align: center; color: #999; background: transparent; padding: 12px 0;
            font-size: 14px; transition: all 0.3s ease;
        }
        .input-group:focus-within i:first-child { color: #4776E6; }
        .input-group input { flex: 1; padding: 12px 12px 12px 0; border: none; outline: none; font-size: 13px; background: transparent; }
        .password-toggle {
            position: absolute; right: 12px; cursor: pointer; color: #999; z-index: 2;
            transition: all 0.3s ease;
        }
        .password-toggle:hover { color: #4776E6; transform: scale(1.1); }

        .checkbox { margin: 15px 0; display: flex; align-items: center; gap: 8px; }
        .checkbox input { width: 18px; height: 18px; cursor: pointer; accent-color: #4776E6; transition: all 0.3s ease; }
        .checkbox label { text-transform: none; letter-spacing: normal; color: #666; font-size: 13px; }
        .checkbox a { color: #4776E6; text-decoration: none; font-weight: 600; }

        .btn-group { display: flex; gap: 10px; margin-top: 20px; }
        .btn {
            flex: 1; padding: 14px; border: none; border-radius: 10px; font-size: 14px; font-weight: 600;
            cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: all 0.3s ease; position: relative; overflow: hidden; text-decoration: none;
        }
        .btn::before {
            content: ''; position: absolute; top: 50%; left: 50%; width: 0; height: 0;
            border-radius: 50%; background: rgba(255,255,255,0.3); transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        .btn:hover::before { width: 300px; height: 300px; }
        .btn-primary {
            background: linear-gradient(135deg, #4776E6, #8E54E9); color: white;
            box-shadow: 0 10px 20px rgba(71,118,230,0.3);
        }
        .btn-primary:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(71,118,230,0.4); }
        .btn-secondary {
            background: #f8f9fa; color: #666; border: 2px solid #e0e0e0;
        }
        .btn-secondary:hover { background: white; border-color: #4776E6; color: #4776E6; transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .btn i { font-size: 14px; transition: all 0.3s ease; }
        .btn:hover i { transform: translateX(-5px) scale(1.1); }

        .footer-links {
            text-align: center; margin-top: 20px; padding-top: 15px; border-top: 2px solid #f0f0f0;
        }
        .footer-links a {
            color: #666; text-decoration: none; margin: 0 12px; font-size: 12px;
            transition: all 0.3s ease; position: relative;
        }
        .footer-links a::after {
            content: ''; position: absolute; bottom: -2px; left: 0; width: 0; height: 2px;
            background: linear-gradient(135deg, #4776E6, #8E54E9); transition: width 0.3s ease;
        }
        .footer-links a:hover::after { width: 100%; }
        .footer-links a:hover { color: #4776E6; }

        /* ================== MOBILE DRAWER STYLES ================== */
        @media (max-width: 968px) {
            body {
                padding: 0;
                align-items: flex-start;
            }
            .container {
                max-width: 100%;
                border-radius: 0;
                min-height: 100vh;
                flex-direction: row; /* tetap row agar drawer bisa slide */
                overflow-x: hidden;
            }
            /* Panel kiri menjadi drawer */
            .left-panel {
                position: fixed;
                top: 0;
                left: 0;
                width: 280px;
                height: 100%;
                z-index: 99;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                border-radius: 0;
                padding: 30px 20px;
                overflow-y: auto;
            }
            .left-panel.open {
                transform: translateX(0);
            }
            /* Panel kanan full width */
            .right-panel {
                width: 100%;
                padding: 20px 25px;
                min-height: 100vh;
                margin-left: 0;
                transition: margin-left 0.3s ease;
            }
            /* Tombol hamburger muncul */
            .menu-toggle {
                display: flex;
                position: fixed;
                top: 20px;
                left: 20px;
                background: white;
                color: #4776E6;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                z-index: 100;
            }
            /* Overlay */
            .drawer-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                z-index: 98;
            }
            .drawer-overlay.active {
                display: block;
            }
            /* Tambahkan padding top pada right panel agar konten tidak tertutup hamburger */
            .right-panel {
                padding-top: 70px;
            }
            /* Sesuaikan header-text agar tidak terlalu besar */
            .header-text h2 {
                font-size: 24px;
            }
            .btn-group {
                flex-direction: column;
            }
            .btn {
                padding: 12px;
            }
        }

        .btn-loading { position: relative; pointer-events: none; opacity: 0.8; }
        .btn-loading i { animation: spin 1s linear infinite; }
        @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <!-- Hamburger menu (mobile) -->
    <div class="menu-toggle" id="menuToggle">
        <i class="fas fa-bars"></i>
    </div>
    <div class="drawer-overlay" id="drawerOverlay"></div>

    <div class="container">
        <!-- Panel kiri (drawer) -->
        <div class="left-panel" id="leftPanel">
            <div class="logo-section">
                <div class="logo-wrapper">
                    <?php 
                    $logo_path = 'logo.png';
                    if (!empty($pengaturan['logo']) && file_exists('uploads/logo/'.$pengaturan['logo'])) {
                        $logo_path = 'uploads/logo/'.$pengaturan['logo'];
                    }
                    ?>
                    <img src="<?= $logo_path ?>" alt="Logo">
                </div>
                <div class="school-name"><?= htmlspecialchars($pengaturan['nama_sekolah']) ?></div>
                <div class="school-tagline">Sistem Absensi Digital Terintegrasi</div>
            </div>
            
            <div class="features">
                <div class="feature-item">
                    <i class="fas fa-fingerprint"></i>
                    <div class="feature-text">
                        <h4>Absensi Biometrik</h4>
                        <p>Teknologi pengenalan sidik jari & wajah</p>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-chart-pie"></i>
                    <div class="feature-text">
                        <h4>Analisis Real-time</h4>
                        <p>Laporan kehadiran update setiap detik</p>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-mobile-alt"></i>
                    <div class="feature-text">
                        <h4>Akses Mobile</h4>
                        <p>Pantau dari smartphone kapan saja</p>
                    </div>
                </div>
            </div>
            
            <div class="contact-info">
                <div><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($pengaturan['alamat']) ?></div>
                <div><i class="fas fa-phone-alt"></i> <?= htmlspecialchars($pengaturan['telepon']) ?></div>
                <div><i class="fas fa-envelope"></i> <?= htmlspecialchars($pengaturan['email']) ?></div>
            </div>
        </div>
        
        <!-- Panel kanan (form) -->
        <div class="right-panel">
            <div class="header-text">
                <h2>Selamat Datang Kembali</h2>
                <p>Silakan login untuk mengakses sistem</p>
            </div>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Username</label>
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" placeholder="Masukkan username" required autocomplete="off" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" placeholder="Masukkan password" required id="loginPassword">
                        <i class="fas fa-eye password-toggle" id="toggleLoginPassword"></i>
                    </div>
                </div>
                
                <div class="checkbox">
                    <input type="checkbox" name="remember" id="remember">
                    <label for="remember">Ingat saya</label>
                </div>
                
                <div class="btn-group">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" name="login" class="btn btn-primary" id="loginBtn">
                        <i class="fas fa-sign-in-alt"></i> Masuk
                    </button>
                </div>
            </form>
            
            <div class="footer-links">
                <a href="#"><i class="fas fa-question-circle"></i> Lupa password?</a>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        const toggleLogin = document.getElementById('toggleLoginPassword');
        const loginPassword = document.getElementById('loginPassword');
        if(toggleLogin && loginPassword) {
            toggleLogin.addEventListener('click', function() {
                const type = loginPassword.type === 'password' ? 'text' : 'password';
                loginPassword.type = type;
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
                this.style.transform = 'scale(1.2)';
                setTimeout(() => { this.style.transform = 'scale(1)'; }, 200);
            });
        }

        // Loading animation on submit
        const loginForm = document.getElementById('loginForm');
        if(loginForm) {
            loginForm.addEventListener('submit', function() {
                const btn = document.getElementById('loginBtn');
                btn.classList.add('btn-loading');
                btn.innerHTML = '<i class="fas fa-spinner"></i> Memproses...';
            });
        }

        // Auto hide alert after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'all 0.5s';
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-20px)';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);

        // Animasi input focus
        document.querySelectorAll('.input-group input').forEach(input => {
            input.addEventListener('focus', function() {
                this.closest('.input-group').style.transform = 'scale(1.02)';
            });
            input.addEventListener('blur', function() {
                this.closest('.input-group').style.transform = 'scale(1)';
            });
        });

        // ========== DRAWER TOGGLE (MOBILE) ==========
        const menuToggle = document.getElementById('menuToggle');
        const leftPanel = document.getElementById('leftPanel');
        const overlay = document.getElementById('drawerOverlay');

        function openDrawer() {
            leftPanel.classList.add('open');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeDrawer() {
            leftPanel.classList.remove('open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }

        if (menuToggle && leftPanel && overlay) {
            menuToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                if (leftPanel.classList.contains('open')) {
                    closeDrawer();
                } else {
                    openDrawer();
                }
            });

            overlay.addEventListener('click', closeDrawer);
            
            // Tutup drawer saat layar di-resize ke desktop (opsional)
            window.addEventListener('resize', function() {
                if (window.innerWidth > 968 && leftPanel.classList.contains('open')) {
                    closeDrawer();
                }
            });
        }
    </script>
</body>
</html>