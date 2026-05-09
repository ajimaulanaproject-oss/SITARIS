<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
include 'config/db.php';

// Ambil profil sekolah untuk sidebar dan footer
$stmt_sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1");
$sekolah = $stmt_sekolah->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari';

// Ambil daftar barang untuk dipilih di form
$stmt_barang = $pdo->query("SELECT id, kode_barang, nama_barang FROM inventaris_detail ORDER BY nama_barang ASC");
$barang_list = $stmt_barang->fetchAll();

// Ambil daftar ruangan untuk dipilih di form
$stmt_ruangan = $pdo->query("SELECT id, nama_ruangan FROM ruangan ORDER BY nama_ruangan ASC");
$ruangan_list = $stmt_ruangan->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Stock Opname - SITARIS</title>
    <link rel="icon" href="assets/img/logositaris.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* Base Styles dari Dashboard */
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --sidebar-bg: #0f172a;
            --sidebar-hover: #1e293b;
            --bg-light: #f8fafc;
            --text-dark: #1e293b;
            --text-muted: #64748b;
        }

        body { 
            display: flex; 
            margin: 0; 
            font-family: 'Inter', sans-serif; 
            background: var(--bg-light); 
            color: var(--text-dark);
        }
        
        /* ---------------- Sidebar Styles ---------------- */
        .sidebar { 
            width: 260px; 
            height: 100vh; 
            background: var(--sidebar-bg); 
            color: #f1f5f9; 
            display: flex;
            flex-direction: column;
            position: fixed;
            transition: all 0.3s;
            z-index: 100;
        }
        
        .sidebar-header {
            padding: 30px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            background: rgba(0,0,0,0.2);
        }
        
        .sidebar-header h2 { 
            margin: 0; 
            font-size: 26px; 
            font-weight: 800;
            color: #38bdf8;
            letter-spacing: 1px;
        }
        
        .sidebar-header p {
            margin: 5px 0 0 0;
            font-size: 11px;
            color: #94a3b8;
            letter-spacing: 1.5px;
        }

        .sidebar ul { 
            list-style: none; 
            padding: 15px 0; 
            margin: 0; 
            flex: 1; 
            overflow-y: auto;
        }
        
        .sidebar li {
            margin-bottom: 2px;
        }

        .sidebar li a { 
            display: flex; 
            align-items: center;
            padding: 14px 25px; 
            color: #cbd5e1; 
            text-decoration: none; 
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .sidebar li a i {
            width: 20px;
            margin-right: 15px;
            font-size: 16px;
            text-align: center;
            color: #64748b;
            transition: all 0.2s ease;
        }
        
        .sidebar li a:hover, .sidebar li a.active { 
            background: var(--sidebar-hover); 
            color: #fff; 
            border-right: 4px solid var(--primary);
        }

        .sidebar li a:hover i, .sidebar li a.active i {
            color: #38bdf8;
        }

        /* Submenu Styles */
        .has-submenu .arrow {
            margin-left: auto;
            margin-right: 0;
            font-size: 12px;
            transition: transform 0.3s;
        }
        
        .submenu {
            display: none; 
            background: #0b1121;
            padding: 5px 0;
        }

        .submenu.open {
            display: block; 
        }

        .submenu li a {
            padding: 10px 25px 10px 60px; 
            font-size: 13px;
            color: #94a3b8;
        }

        .submenu li a:hover, .submenu li a.active {
            background: transparent;
            color: #38bdf8;
            border-right: none;
        }

        .submenu li a i {
            font-size: 12px;
            width: 15px;
            margin-right: 10px;
        }

        .logout-container {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.05);
        }

        .btn-logout { 
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444; 
            padding: 12px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: 0.3s;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        .btn-logout:hover { 
            background: #ef4444; 
            color: white;
        }

        .btn-logout i { margin-right: 8px; }

        /* ---------------- Wrapper & Header ---------------- */
        .main-wrapper { 
            margin-left: 260px; 
            flex: 1; 
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .top-header { 
            background: white; 
            padding: 20px 35px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        
        .top-header h1 { 
            margin: 0; 
            color: var(--text-dark); 
            font-size: 20px;
            font-weight: 600;
        }
        
        .user-profile { 
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 6px 15px;
            background: #f1f5f9;
            border-radius: 30px;
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
            font-size: 14px;
        }

        .user-name {
            font-weight: 500;
            font-size: 14px;
            color: var(--text-dark);
        }

        /* ---------------- Content Area ---------------- */
        .content { padding: 35px; flex: 1; }

        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            font-size: 18px;
            font-weight: 600;
            color: var(--text-dark);
        }
        .section-header i { margin-right: 10px; color: var(--primary); }

        .section-box { 
            background: white; 
            padding: 30px; 
            border-radius: 12px; 
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); 
            border: 1px solid #f1f5f9;
            max-width: 700px; /* Lebar form dibatasi agar rapi */
            margin: 0 auto;
        }

        /* ---------------- Form Styles ---------------- */
        .form-group { margin-bottom: 20px; }
        
        label { 
            display: block; 
            font-weight: 600; 
            font-size: 14px;
            margin-bottom: 8px; 
            color: var(--text-dark);
        }
        
        select, input, textarea { 
            width: 100%; 
            padding: 12px 15px; 
            border: 1px solid #cbd5e1; 
            border-radius: 8px; 
            box-sizing: border-box; 
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            color: #475569;
            outline: none;
            transition: all 0.3s ease;
            background-color: #f8fafc;
        }

        select:focus, input:focus, textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            background-color: #fff;
        }

        .btn-submit { 
            background-color: var(--primary); 
            color: white; 
            padding: 12px 20px; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            width: 100%; 
            font-weight: 600; 
            font-size: 15px;
            margin-top: 10px;
            transition: background-color 0.3s;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
        }
        
        .btn-submit:hover { 
            background-color: var(--primary-hover); 
        }

        .keterangan-bantuan {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #cbd5e1;
        }

        /* Footer */
        .footer {
            background: white;
            padding: 20px 35px;
            text-align: center;
            border-top: 1px solid #e2e8f0;
            color: var(--text-muted);
            font-size: 13px;
        }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
<!-- DETEKSI HALAMAN AKTIF OTOMATIS -->
<?php 
        $current_page = basename($_SERVER['PHP_SELF']); 
        // Cek apakah halaman saat ini ada di dalam kelompok menu Inventaris
        $is_inventaris_active = in_array($current_page, ['data_inventaris.php', 'input_inventaris.php', 'data_opname.php', 'form_opname.php', 'stok_barang.php']);
    ?>

    <!-- SIDEBAR -->
    <?php include 'sidebar.php'; ?>

    <!-- KONTEN UTAMA -->
    <div class="main-wrapper">
        
        <header class="top-header">
            <h1>Stock Opname</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            
            <div class="section-box">
                <div class="section-header">
                  Input Hasil Pengecekan Fisik
                </div>
                <div class="keterangan-bantuan">
                    Silakan masukkan kondisi dan lokasi aktual barang hasil temuan Anda di lapangan (sekolah). Data ini akan memperbarui master data barang dan masuk ke arsip sistem.
                </div>

                <form action="proses_opname.php" method="POST">
                    
                    <div class="form-group">
                        <label>Pilih Barang yang Dicek <span style="color:red">*</span></label>
                        <select name="id_inventaris_detail" required>
                            <option value="">-- Ketik / Pilih Barang --</option>
                            <?php foreach($barang_list as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['kode_barang']) ?> - <?= htmlspecialchars($b['nama_barang']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Kondisi Barang Saat Ini <span style="color:red">*</span></label>
                        <select name="kondisi" required>
                            <option value="Bagus">Bagus</option>
                            <option value="Rusak Ringan">Rusak Ringan</option>
                            <option value="Rusak Berat">Rusak Berat</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Lokasi / Ruangan Saat Ini <span style="color:red">*</span></label>
                        <select name="id_ruangan" required>
                            <option value="">-- Pilih Ruangan --</option>
                            <?php foreach($ruangan_list as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['nama_ruangan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Keterangan Tambahan (Opsional)</label>
                        <textarea name="keterangan" rows="4" placeholder="Misal: Kaki meja goyang, kabel terkelupas, atau barang sedang dipinjam sementara..."></textarea>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Simpan Hasil Opname
                    </button>
                    
                    <a href="data_opname.php" style="display:block; text-align:center; margin-top:15px; text-decoration:none; color:#64748b; font-size: 14px; font-weight: 500;">
                        Batal & Kembali
                    </a>
                </form>
            </div>

        </main>

        <footer class="footer">
            &copy; <?= date('Y'); ?> <strong>SITARIS</strong> - <?= htmlspecialchars($nama_sekolah); ?> - 
            <strong>
                <a href="https://instagram.com/am__project_" target="_blank" style="color: #2563eb; text-decoration: none;">
                    AM Project
                </a>
            </strong>
        </footer>

    </div>

    <!-- SCRIPT UNTUK MENU DROPDOWN SIDEBAR -->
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