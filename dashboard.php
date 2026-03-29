<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
include 'config/db.php';

// Ambil profil sekolah untuk footer
$stmt_sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1");
$sekolah = $stmt_sekolah->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari';

// 1. Mengambil Total Barang
$stmt_total = $pdo->query("SELECT COUNT(*) FROM inventaris");
$total_barang = $stmt_total->fetchColumn();

// 2. Mengambil Total Ruangan
$stmt_ruangan = $pdo->query("SELECT COUNT(*) FROM ruangan");
$total_ruangan = $stmt_ruangan->fetchColumn();

// 3. Mengambil Total Nilai Aset Rupiah
$stmt_aset = $pdo->query("SELECT SUM(nilai_perolehan) FROM inventaris");
$total_aset = $stmt_aset->fetchColumn() ?: 0; 

// 4. Mengambil Statistik Kondisi Barang
$stmt_bagus = $pdo->query("SELECT COUNT(*) FROM inventaris WHERE kondisi_barang = 'Bagus'");
$kondisi_bagus = $stmt_bagus->fetchColumn();

$stmt_rusak_ringan = $pdo->query("SELECT COUNT(*) FROM inventaris WHERE kondisi_barang = 'Rusak Ringan'");
$kondisi_rusak_ringan = $stmt_rusak_ringan->fetchColumn();

$stmt_rusak_berat = $pdo->query("SELECT COUNT(*) FROM inventaris WHERE kondisi_barang = 'Rusak Berat'");
$kondisi_rusak_berat = $stmt_rusak_berat->fetchColumn();

// 5. Mengambil 5 Barang Terakhir
$stmt_terbaru = $pdo->query("SELECT kode_barang, nama_barang, kondisi_barang, created_at 
                             FROM inventaris ORDER BY id DESC LIMIT 5");
$barang_terbaru = $stmt_terbaru->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SITARIS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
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
            display: none; /* Disembunyikan secara default */
            background: #0b1121;
            padding: 5px 0;
        }

        .submenu.open {
            display: block; /* Ditampilkan via JS */
        }

        .submenu li a {
            padding: 10px 25px 10px 60px; /* Indentasi ke dalam */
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

        .card-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; margin-bottom: 35px; }
        
        .card { 
            background: white; 
            padding: 25px; 
            border-radius: 12px; 
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03); 
            display: flex; 
            flex-direction: column; 
            position: relative; 
            overflow: hidden; 
            border: 1px solid #f1f5f9;
        }
        
        .card-icon {
            position: absolute;
            top: 25px;
            right: 25px;
            font-size: 40px;
            opacity: 0.1;
        }

        .card-title { font-size: 13px; color: var(--text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 8px; letter-spacing: 0.5px;}
        .card-value { font-size: 32px; font-weight: 700; color: var(--text-dark); }
        
        .c-blue .card-icon { color: #3b82f6; opacity: 0.15;}
        .c-purple .card-icon { color: #8b5cf6; opacity: 0.15;}
        .c-green .card-icon { color: #10b981; opacity: 0.15;}
        .c-orange .card-icon { color: #f59e0b; opacity: 0.15;}
        .c-red .card-icon { color: #ef4444; opacity: 0.15;}

        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            font-size: 18px;
            font-weight: 600;
            color: var(--text-dark);
        }
        .section-header i { margin-right: 10px; color: var(--text-muted); }

        /* Table Styles */
        .section-box { 
            background: white; 
            padding: 30px; 
            border-radius: 12px; 
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); 
            border: 1px solid #f1f5f9;
        }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: var(--text-muted); font-size: 12px; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;}
        td { font-size: 14px; color: #475569; }
        tr:hover td { background-color: #f8fafc; }
        
        .badge { padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; display: inline-block; letter-spacing: 0.5px;}
        .bg-green { background: #dcfce7; color: #166534; }
        .bg-orange { background: #fef3c7; color: #92400e; }
        .bg-red { background: #fee2e2; color: #991b1b; }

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

    <nav class="sidebar">
        <div class="sidebar-header">
            <h2>SITARIS</h2>
            <p>SLB Negeri Sindangsari</p>
        </div>
        
        <ul>
            <li>
                <a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
            </li>
            
            <li class="has-submenu">
                <a href="#" id="menuInventaris"><i class="fas fa-box-open"></i> Data Inventaris <i class="fas fa-chevron-down arrow" id="arrowInventaris"></i></a>
                <ul class="submenu" id="submenuInventaris">
                    <li><a href="data_inventaris.php"><i class="fas fa-list"></i> Daftar Inventaris</a></li>
                    <li><a href="input_inventaris.php"><i class="fas fa-plus-circle"></i> Tambah Inventaris</a></li>
                </ul>
            </li>
            
            <li>
                <a href="input_ruangan.php"><i class="fas fa-door-open"></i> Data Ruangan</a>
            </li>
            
            <li>
                <a href="laporan.php"><i class="fas fa-print"></i> Cetak Laporan</a>
            </li>
            
            <li>
                <a href="pengaturan.php"><i class="fas fa-cog"></i> Pengaturan</a>
            </li>
        </ul>

        <div class="logout-container">
            <a href="auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout Sistem</a>
        </div>
    </nav>

    <div class="main-wrapper">
        
        <header class="top-header">
            <h1>Dashboard SITARIS</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            
            <div class="card-grid">
                <div class="card c-blue">
                    <i class="fas fa-cube card-icon"></i>
                    <div class="card-title">Total Barang</div>
                    <div class="card-value"><?= number_format($total_barang, 0, ',', '.'); ?> <span style="font-size:16px; color:#94a3b8; font-weight:500;">Item</span></div>
                </div>
                <div class="card c-blue">
                    <i class="fas fa-building card-icon"></i>
                    <div class="card-title">Total Ruangan</div>
                    <div class="card-value"><?= number_format($total_ruangan, 0, ',', '.'); ?> <span style="font-size:16px; color:#94a3b8; font-weight:500;">Ruang</span></div>
                </div>
                <div class="card c-purple">
                    <i class="fas fa-wallet card-icon"></i>
                    <div class="card-title">Total Nilai Aset</div>
                    <div class="card-value">Rp <?= number_format($total_aset, 0, ',', '.'); ?></div>
                </div>
            </div>

            <div class="section-header"><i class="fas fa-chart-pie"></i> Statistik Kesehatan Aset</div>
            <div class="card-grid">
                <div class="card c-green">
                    <i class="fas fa-check-circle card-icon"></i>
                    <div class="card-title">Kondisi Bagus</div>
                    <div class="card-value"><?= number_format($kondisi_bagus, 0, ',', '.'); ?></div>
                </div>
                <div class="card c-orange">
                    <i class="fas fa-exclamation-triangle card-icon"></i>
                    <div class="card-title">Rusak Ringan</div>
                    <div class="card-value"><?= number_format($kondisi_rusak_ringan, 0, ',', '.'); ?></div>
                </div>
                <div class="card c-red">
                    <i class="fas fa-times-circle card-icon"></i>
                    <div class="card-title">Rusak Berat</div>
                    <div class="card-value"><?= number_format($kondisi_rusak_berat, 0, ',', '.'); ?></div>
                </div>
            </div>

            <div class="section-box">
                <div class="section-header" style="margin-bottom: 25px;"><i class="fas fa-history"></i> 5 Barang Terakhir Ditambahkan</div>
                <table>
                    <thead>
                        <tr>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Kondisi</th>
                            <th>Tanggal Input</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($barang_terbaru) > 0): ?>
                            <?php foreach ($barang_terbaru as $brg): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($brg['kode_barang']); ?></strong></td>
                                    <td><?= htmlspecialchars($brg['nama_barang']); ?></td>
                                    <td>
                                        <?php 
                                            if($brg['kondisi_barang'] == 'Bagus') { echo '<span class="badge bg-green">Bagus</span>'; }
                                            elseif($brg['kondisi_barang'] == 'Rusak Ringan') { echo '<span class="badge bg-orange">Rusak Ringan</span>'; }
                                            else { echo '<span class="badge bg-red">Rusak Berat</span>'; }
                                        ?>
                                    </td>
                                    <td><?= date('d M Y, H:i', strtotime($brg['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #94a3b8; padding: 40px 0;">Belum ada data barang yang diinput.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </main>

        <footer class="footer">
            &copy; <?= date('Y'); ?> <strong>SITARIS</strong> - <?= htmlspecialchars($nama_sekolah); ?>. All Rights Reserved.
        </footer>

    </div>

    <script>
        document.getElementById('menuInventaris').addEventListener('click', function(e) {
            e.preventDefault(); // Mencegah link pindah halaman
            
            var submenu = document.getElementById('submenuInventaris');
            var arrow = document.getElementById('arrowInventaris');
            
            // Toggle class 'open'
            submenu.classList.toggle('open');
            
            // Putar panah saat dibuka
            if(submenu.classList.contains('open')) {
                arrow.style.transform = 'rotate(180deg)';
            } else {
                arrow.style.transform = 'rotate(0deg)';
            }
        });
    </script>

</body>
</html>