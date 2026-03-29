<?php
session_start();
include '../config/db.php';

// Jika user sudah login, langsung arahkan ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard.php");
    exit();
}

// Ambil data profil sekolah untuk header
$stmt_sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1");
$sekolah = $stmt_sekolah->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari';
$kab_kota = $sekolah ? $sekolah['kab_kota'] : 'Ciamis'; // Ditambahkan untuk footer

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Cek apakah username sudah ada di database
    $cek_stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $cek_stmt->execute([$username]);
    
    if ($cek_stmt->rowCount() > 0) {
        $error_message = "Username tersebut sudah digunakan. Silakan pilih yang lain.";
    } else {
        // Jika belum ada, proses registrasi
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, password) VALUES (?, ?)";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([$username, $password_hash])) {
            echo "<script>alert('Registrasi Berhasil! Silakan login dengan akun baru Anda.'); window.location='login.php';</script>";
        } else {
            $error_message = "Terjadi kesalahan saat mendaftar. Coba lagi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - SITARIS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        
        body { 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            margin: 0;
            overflow: hidden; 
        }

        /* --- CSS SLIDESHOW BACKGROUND --- */
        .slideshow {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: -2;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .slideshow li {
            width: 100%;
            height: 100%;
            position: absolute;
            top: 0;
            left: 0;
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            opacity: 0;
            animation: imageAnimation 18s linear infinite 0s;
        }

        /* Gunakan foto yang sama dengan halaman login atau ganti dengan foto lain */
        .slideshow li:nth-child(1) { background-image: url('../assets/img/sekolah1.jpg'); }
        .slideshow li:nth-child(2) { background-image: url('../assets/img/sekolah2.jpg'); animation-delay: 6s; }
        .slideshow li:nth-child(3) { background-image: url('../assets/img/sekolah3.jpg'); animation-delay: 12s; }

        @keyframes imageAnimation { 
            0% { opacity: 0; animation-timing-function: ease-in; }
            10% { opacity: 1; animation-timing-function: ease-out; }
            33% { opacity: 1; }
            43% { opacity: 0; }
            100% { opacity: 0; }
        }

        /* --- OVERLAY GELAP DENGAN SENTUHAN HIJAU --- */
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            /* Gradasi hijau gelap ke biru gelap */
            background: linear-gradient(135deg, rgba(6, 78, 59, 0.85), rgba(30, 41, 59, 0.85));
        }

        /* --- KOTAK REGISTRASI --- */
        .auth-container { 
            background-color: #ffffff; 
            width: 100%; 
            max-width: 400px; 
            padding: 40px 30px; 
            border-radius: 12px; 
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3); 
            text-align: center; 
            position: relative;
            z-index: 10;
        }
        
        .school-profile { margin-bottom: 25px; border-bottom: 1px solid #e2e8f0; padding-bottom: 20px; }
        
        /* CSS KHUSUS UNTUK LOGO PENDIDIKAN */
        .logo-login {
            width: 80px; 
            height: auto;
            margin-bottom: 15px;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
        }

        .school-profile h1 { color: #1e293b; font-size: 24px; margin-bottom: 8px; font-weight: 800; letter-spacing: 1px; }
        .school-profile h3 { color: #10b981; font-size: 16px; margin-bottom: 5px; font-weight: 600; }
        .school-profile p { color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 500; letter-spacing: 0.5px; }
        
        .form-group { margin-bottom: 20px; text-align: left; position: relative; }
        .form-group label { display: block; margin-bottom: 8px; color: #475569; font-weight: 600; font-size: 13px; }
        .form-group input { width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; transition: 0.3s; background: #f8fafc; color: #1e293b; outline: none; font-family: 'Inter', sans-serif; }
        .form-group input:focus { border-color: #10b981; background: #ffffff; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1); }
        
        .btn-auth { width: 100%; padding: 12px; background-color: #10b981; color: white; border: none; border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        .btn-auth:hover { background-color: #059669; transform: translateY(-1px); box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2); }
        
        .error-msg { background-color: #fef2f2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; border: 1px solid #fecaca; font-weight: 500; }
        
        .toggle-password { position: absolute; right: 15px; top: 40px; cursor: pointer; color: #94a3b8; font-size: 11px; user-select: none; font-weight: 700; letter-spacing: 0.5px; }
        .toggle-password:hover { color: #10b981; }
        
        .auth-link { margin-top: 25px; font-size: 13px; color: #64748b; }
        .auth-link a { color: #10b981; text-decoration: none; font-weight: 600; transition: 0.2s; }
        .auth-link a:hover { color: #059669; text-decoration: underline; }

        /* CSS UNTUK FOOTER */
        .footer { margin-top: 25px; font-size: 11px; color: #94a3b8; border-top: 1px solid #f1f5f9; padding-top: 15px;}
    </style>
</head>
<body>

    <ul class="slideshow">
        <li></li>
        <li></li>
        <li></li>
    </ul>
    
    <div class="overlay"></div>

    <div class="auth-container">
        
        <div class="school-profile">
            <img src="../assets/img/logo.png" alt="Logo Pendidikan" class="logo-login">
            
            <h1>SITARIS</h1>
            <h3>REGISTRASI AKUN BARU</h3>
            <p>Sistem Informasi Inventaris</p>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="error-msg">
                <?= $error_message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="regForm">
            <div class="form-group">
                <label for="username">Pilih Username</label>
                <input type="text" id="username" name="username" placeholder="Buat username tanpa spasi" required autocomplete="off">
            </div>
            
            <div class="form-group">
                <label for="password">Buat Password</label>
                <input type="password" id="password" name="password" placeholder="Buat password yang kuat" required>
                <span class="toggle-password" id="togglePassword" onclick="togglePass()">LIHAT</span>
            </div>

            <button type="submit" class="btn-auth" id="submitBtn">Daftar Akun Baru</button>
        </form>

        <div class="auth-link">
            Sudah memiliki akun? <a href="login.php">Masuk di sini</a>
        </div>

        <div class="footer">
            &copy; <?= date('Y'); ?> <?= htmlspecialchars($nama_sekolah); ?>.<br>
            Kab/Kota <?= htmlspecialchars($kab_kota); ?>.
        </div>

    </div>

    <script>
        // Fitur Lihat Password
        function togglePass() {
            var passInput = document.getElementById("password");
            var toggleText = document.getElementById("togglePassword");
            
            if (passInput.type === "password") {
                passInput.type = "text";
                toggleText.innerText = "TUTUP";
            } else {
                passInput.type = "password";
                toggleText.innerText = "LIHAT";
            }
        }

        // Efek Loading
        document.getElementById("regForm").addEventListener("submit", function() {
            var btn = document.getElementById("submitBtn");
            btn.innerHTML = "Memproses...";
            btn.style.backgroundColor = "#94a3b8";
            btn.style.pointerEvents = "none";
        });
    </script>

</body>
</html>