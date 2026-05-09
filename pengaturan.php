<?php
session_start();

include 'config/db.php';

$user_id = $_SESSION['user_id'];

// --- 1. PROSES PENGATURAN SEKOLAH ---
$sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1")->fetch();

// Definisikan $nama_sekolah di sini agar bisa langsung dibaca oleh Sidebar dan Footer
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_pengaturan'])) {
    $input_nama_sekolah = trim($_POST['nama_sekolah']);
    $kab_kota = trim($_POST['kab_kota']);

    if ($sekolah) {
        $stmt = $pdo->prepare("UPDATE sekolah SET nama_sekolah = ?, kab_kota = ? WHERE id = ?");
        $stmt->execute([$input_nama_sekolah, $kab_kota, $sekolah['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO sekolah (nama_sekolah, kab_kota) VALUES (?, ?)");
        $stmt->execute([$input_nama_sekolah, $kab_kota]);
    }
    
    // PERUBAHAN: SweetAlert untuk Simpan Profil Sekolah
    echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Profil Sekolah telah diperbarui.', showConfirmButton: false, timer: 1500 }).then(() => { window.location='pengaturan.php'; });
            });
          </script>";
}

// --- 2. PROSES PENGATURAN AKUN (USERNAME & PASSWORD) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_akun'])) {
    $username_baru = trim($_POST['username']);
    $password_baru = $_POST['password_baru'];
    $konfirmasi_password = $_POST['konfirmasi_password'];
    
    // Cek apakah username sudah dipakai orang lain
    $cek_username = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $cek_username->execute([$username_baru, $user_id]);
    
    if ($cek_username->rowCount() > 0) {
        // PERUBAHAN: SweetAlert untuk Error Username Ganda
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Username tersebut sudah digunakan pengguna lain. Silakan pilih username lain.' });
                });
              </script>";
    } else {
        // Cek apakah user ingin mengganti password juga
        if (!empty($password_baru)) {
            if ($password_baru === $konfirmasi_password) {
                $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
                $update_user = $pdo->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?");
                
                if ($update_user->execute([$username_baru, $password_hash, $user_id])) {
                    $_SESSION['username'] = $username_baru;
                    // PERUBAHAN: SweetAlert untuk Sukses Ganti Password & Username
                    echo "<script>
                            document.addEventListener('DOMContentLoaded', function() {
                                Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Username dan Password Anda telah diperbarui.', showConfirmButton: false, timer: 1500 }).then(() => { window.location='pengaturan.php'; });
                            });
                          </script>";
                }
            } else {
                // PERUBAHAN: SweetAlert untuk Error Password Tidak Cocok
                echo "<script>
                        document.addEventListener('DOMContentLoaded', function() {
                            Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Konfirmasi password tidak cocok. Silakan ketik ulang dengan benar.' });
                        });
                      </script>";
            }
        } else {
            // Update username saja
            $update_user = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
            if ($update_user->execute([$username_baru, $user_id])) {
                $_SESSION['username'] = $username_baru;
                // PERUBAHAN: SweetAlert untuk Sukses Ganti Username Saja
                echo "<script>
                        document.addEventListener('DOMContentLoaded', function() {
                            Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Nama akun telah diperbarui.', showConfirmButton: false, timer: 1500 }).then(() => { window.location='pengaturan.php'; });
                        });
                      </script>";
            }
        }
    }
}

// Ambil data user yang sedang login untuk form
$stmt_user = $pdo->prepare("SELECT username FROM users WHERE id = ?");
$stmt_user->execute([$user_id]);
$user_data = $stmt_user->fetch();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - SITARIS</title> 
    <link rel="icon" href="assets/img/logositaris.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* Base Styles */
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --sidebar-bg: #0f172a;
            --sidebar-hover: #1e293b;
            --bg-light: #f8fafc;
            --text-dark: #1e293b;
            --text-muted: #64748b;
        }

        body { display: flex; margin: 0; font-family: 'Inter', sans-serif; background: var(--bg-light); color: var(--text-dark); }
        
        /* Sidebar Styles */
        .sidebar { width: 260px; height: 100vh; background: var(--sidebar-bg); color: #f1f5f9; display: flex; flex-direction: column; position: fixed; transition: all 0.3s; z-index: 100; }
        .sidebar-header { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.05); background: rgba(0,0,0,0.2); }
        .sidebar-header h2 { margin: 0; font-size: 26px; font-weight: 800; color: #38bdf8; letter-spacing: 1px; }
        .sidebar-header p { margin: 5px 0 0 0; font-size: 11px; color: #94a3b8; letter-spacing: 1.5px; }
        .sidebar ul { list-style: none; padding: 15px 0; margin: 0; flex: 1; overflow-y: auto; }
        .sidebar li { margin-bottom: 2px; }
        .sidebar li a { display: flex; align-items: center; padding: 14px 25px; color: #cbd5e1; text-decoration: none; font-size: 14px; font-weight: 500; transition: all 0.2s ease; }
        .sidebar li a i { width: 20px; margin-right: 15px; font-size: 16px; text-align: center; color: #64748b; transition: all 0.2s ease; }
        .sidebar li a:hover, .sidebar li a.active { background: var(--sidebar-hover); color: #fff; border-right: 4px solid var(--primary); }
        .sidebar li a:hover i, .sidebar li a.active i { color: #38bdf8; }

        /* Submenu */
        .has-submenu .arrow { margin-left: auto; font-size: 12px; transition: transform 0.3s; }
        .submenu { display: none; background: #0b1121; padding: 5px 0; }
        .submenu.open { display: block; }
        .submenu li a { padding: 10px 25px 10px 60px; font-size: 13px; color: #94a3b8; border-right: none;}
        .submenu li a:hover, .submenu li a.active { background: transparent; color: #38bdf8; border-right: none; }
        .submenu li a i { font-size: 12px; width: 15px; margin-right: 10px; }

        .logout-container { padding: 20px; border-top: 1px solid rgba(255,255,255,0.05); }
        .btn-logout { display: flex; align-items: center; justify-content: center; background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 12px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; transition: 0.3s; border: 1px solid rgba(239, 68, 68, 0.2); }
        .btn-logout:hover { background: #ef4444; color: white; }
        .btn-logout i { margin-right: 8px; }

        /* Wrapper & Header */
        .main-wrapper { margin-left: 260px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; overflow-x: hidden; }
        .top-header { background: white; padding: 20px 35px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .top-header h1 { margin: 0; color: var(--text-dark); font-size: 20px; font-weight: 600; }
        .user-profile { display: flex; align-items: center; gap: 12px; padding: 6px 15px; background: #f1f5f9; border-radius: 30px; }
        .user-avatar { width: 32px; height: 32px; background: var(--primary); color: white; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-weight: bold; font-size: 14px; }
        .user-name { font-weight: 500; font-size: 14px; color: var(--text-dark); }

        /* Content Area */
        .content { padding: 35px; flex: 1; }
        .section-header { margin-bottom: 25px; font-size: 22px; font-weight: 600; color: var(--text-dark); display: flex; align-items: center; gap: 10px; }
        
        /* Settings Grid Layout */
        .settings-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 25px; align-items: start;}

        /* Form Styles */
        .section-box { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; }
        
        .box-title { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            font-size: 18px; 
            font-weight: 600; 
            color: var(--text-dark); 
            margin-bottom: 25px; 
            padding-bottom: 15px; 
            border-bottom: 1px solid #e2e8f0; 
        }
        
        .title-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 18px;
        }

        .icon-school { background: #e0f2fe; color: #0284c7; }
        .icon-user { background: #dcfce7; color: #166534; }

        .form-group { display: flex; flex-direction: column; margin-bottom: 20px; }
        .form-group label { font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 8px; }
        
        .form-control { padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; outline: none; transition: 0.3s; font-family: 'Inter', sans-serif; background: #fff;}
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        .form-control::placeholder { color: #94a3b8; }
        
        .form-hint { font-size: 12px; color: #94a3b8; margin-top: 5px; }

        .btn-submit { color: white; padding: 12px 20px; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; transition: 0.3s; display: inline-flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 10px;}
        .btn-submit.btn-blue { background: var(--primary); }
        .btn-submit.btn-blue:hover { background: var(--primary-hover); transform: translateY(-1px); }
        .btn-submit.btn-green { background: #10b981; }
        .btn-submit.btn-green:hover { background: #059669; transform: translateY(-1px); }

        /* Footer */
        .footer { background: white; padding: 20px 35px; text-align: center; border-top: 1px solid #e2e8f0; color: var(--text-muted); font-size: 13px; }

        @media (max-width: 768px) {
            .settings-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

 <!-- DETEKSI HALAMAN AKTIF OTOMATIS -->
 <?php 
        $current_page = basename($_SERVER['PHP_SELF']); 
        // Cek apakah halaman saat ini ada di dalam kelompok menu Inventaris
        $is_inventaris_active = in_array($current_page, ['data_inventaris.php', 'input_inventaris.php', 'data_opname.php', 'form_opname.php', 'stok_barang.php']);
    ?>

    <!-- SIDEBAR -->
    <?php include 'sidebar.php'; ?>

    <div class="main-wrapper">
        
        <header class="top-header">
            <h1>Pengaturan Sistem</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            <div class="section-header">
                 Konfigurasi Aplikasi
            </div>
            
            <div class="settings-grid">
                
                <div class="section-box">
                    <div class="box-title">
                        <div class="title-icon icon-school"><i class="fas fa-building"></i></div>
                        Profil Sekolah Dasar
                    </div>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label>Nama Sekolah / Instansi Utama</label>
                            <input type="text" name="nama_sekolah" class="form-control" required placeholder="Contoh: SLB Negeri Sindangsari"
                                   value="<?= $sekolah ? htmlspecialchars($sekolah['nama_sekolah']) : 'SLB Negeri Sindangsari'; ?>">
                            <div class="form-hint">Nama ini akan digunakan pada Kop Surat Laporan Cetak.</div>
                        </div>
                        
                        <div class="form-group">
                            <label>Kabupaten / Kota Lokasi</label>
                            <input type="text" name="kab_kota" class="form-control" required placeholder="Contoh: Ciamis"
                                   value="<?= $sekolah ? htmlspecialchars($sekolah['kab_kota']) : 'Tasikmalaya'; ?>">
                        </div>

                        <button type="submit" name="simpan_pengaturan" class="btn-submit btn-blue">
                            <i class="fas fa-save"></i> Simpan Profil Sekolah
                        </button>
                    </form>
                </div>

                <div class="section-box">
                    <div class="box-title">
                        <div class="title-icon icon-user"><i class="fas fa-user-shield"></i></div>
                        Keamanan & Akun Pengguna
                    </div>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label>Nama Akun (Username) Saat Ini</label>
                            <input type="text" name="username" class="form-control" required 
                                   value="<?= htmlspecialchars($user_data['username'] ?? ''); ?>">
                            <div class="form-hint">Username digunakan untuk proses login. Harus unik.</div>
                        </div>

                        <div class="form-group">
                            <label>Ganti Password Baru (Opsional)</label>
                            <input type="password" name="password_baru" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah sandi">
                        </div>

                        <div class="form-group">
                            <label>Ulangi Password Baru</label>
                            <input type="password" name="konfirmasi_password" class="form-control" placeholder="Ketik ulang sandi baru Anda">
                        </div>

                        <button type="submit" name="simpan_akun" class="btn-submit btn-green">
                            <i class="fas fa-user-check"></i> Perbarui Data Akun
                        </button>
                    </form>
                </div>

            </div>
        </main>

        <footer class="footer">
            &copy; <?= date('Y'); ?> <strong>SITARIS</strong> - <?= htmlspecialchars($nama_sekolah); ?> -
           <strong> <a href="https://instagram.com/am__project_" target="_blank" style="color: #2563eb; text-decoration: none; transition: 0.3s;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">
            AM Project
        </a></strong>
    </footer>
    </div>

    <script>
        document.getElementById('menuInventaris').addEventListener('click', function(e) {
            e.preventDefault(); 
            var submenu = document.getElementById('submenuInventaris');
            var arrow = document.getElementById('arrowInventaris');
            
            submenu.classList.toggle('open');
            if(submenu.classList.contains('open')) {
                arrow.style.transform = 'rotate(180deg)';
            } else {
                arrow.style.transform = 'rotate(0deg)';
            }
        });
    </script>

</body>
</html>