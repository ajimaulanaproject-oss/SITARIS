<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

// --- PROTEKSI HALAMAN KHUSUS ADMIN ---
if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

include 'config/db.php';

// Ambil profil sekolah untuk sidebar
$stmt_sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1");
$sekolah = $stmt_sekolah->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari';

// MENGHITUNG OTOMATIS STOK BERDASARKAN NAMA BARANG
$query = "SELECT 
            nama_barang,
            COUNT(id) as total_stok,
            SUM(CASE WHEN status_ketersediaan = 'Tersedia' THEN 1 ELSE 0 END) as stok_tersedia,
            SUM(CASE WHEN status_ketersediaan = 'Dipinjam' THEN 1 ELSE 0 END) as stok_dipinjam
          FROM inventaris_detail 
          GROUP BY nama_barang 
          ORDER BY nama_barang ASC";
$stmt = $pdo->query($query);
$stok_list = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Stok Barang - SITARIS</title>
    <link rel="icon" href="assets/img/logositaris.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS DATATABLES -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    
    <style>
        /* Base Styles - DISERAGAMKAN DENGAN DASHBOARD & LAPORAN */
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
        
        /* CSS SIDEBAR STANDAR */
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

        /* Layout Main Content */
        .main-wrapper { margin-left: 260px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; overflow-x: hidden; }
        .top-header { background: white; padding: 20px 35px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .top-header h1 { margin: 0; color: var(--text-dark); font-size: 20px; font-weight: 600; }
        .user-profile { display: flex; align-items: center; gap: 12px; padding: 6px 15px; background: #f1f5f9; border-radius: 30px; }
        .user-avatar { width: 32px; height: 32px; background: var(--primary); color: white; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-weight: bold; font-size: 14px; }
        .user-name { font-weight: 500; font-size: 14px; color: var(--text-dark); }
        
        .content { padding: 35px; flex: 1; }
        .section-box { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; }
        .header-title { margin-bottom: 25px; }
        
        /* Table & Badges */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border-bottom: 1px solid #f1f5f9; padding: 15px; text-align: left; vertical-align: middle; }
        th { background: #f8fafc; color: var(--text-muted); font-size: 12px; text-transform: uppercase; font-weight: 600; }
        td { font-size: 14px; color: #475569; }
        
        .badge { padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: bold; display: inline-block; }
        .bg-green { background: #dcfce7; color: #166534; }
        .bg-red { background: #fee2e2; color: #991b1b; }
        .bg-gray { background: #f1f5f9; color: #475569; }
        
        /* Text Highlighting */
        .angka-besar { font-size: 18px; font-weight: bold; color: var(--text-dark); }
        .text-tersedia { color: #10b981; font-weight: bold; font-size: 16px; }
        .text-dipinjam { color: #f59e0b; font-weight: bold; font-size: 16px; }

        .footer { background: white; padding: 20px 35px; text-align: center; border-top: 1px solid #e2e8f0; color: var(--text-muted); font-size: 13px; }

        /* DataTables Custom */
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter { margin-bottom: 25px; }
        .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate { margin-top: 25px; padding-top: 0; }
        .dataTables_wrapper .dataTables_length select, .dataTables_wrapper .dataTables_filter input { border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px 10px; outline: none; font-family: 'Inter', sans-serif; }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current { background: var(--primary) !important; color: white !important; border: none; border-radius: 6px; }
    </style>
</head>
<body>

    <!-- SIDEBAR PINTAR DARI FILE TERPISAH -->
    <?php include 'sidebar.php'; ?>

    <!-- KONTEN -->
    <div class="main-wrapper">
        <header class="top-header">
            <h1>Cek Stok Barang</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            <div class="section-box">
                <div class="header-title">
                    <h2 style="margin:0; font-size: 18px; color: var(--text-dark);"><i class="fas fa-boxes" style="color: var(--primary); margin-right:8px;"></i> Rekapitulasi Ketersediaan Stok</h2>
                    <p style="margin:5px 0 0 0; color: #64748b; font-size: 14px;">Pantau jumlah total barang, barang yang sedang dipinjam, dan sisa stok yang tersedia di sekolah.</p>
                </div>

                <table id="tabelStok" class="display">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="35%">Nama Barang (Kategori)</th>
                            <th width="15%" style="text-align:center;">Total Dimiliki</th>
                            <th width="15%" style="text-align:center;">Stok Dipinjam</th>
                            <th width="15%" style="text-align:center;">Sisa Tersedia</th>
                            <th width="15%" style="text-align:center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        if (count($stok_list) > 0): 
                            foreach ($stok_list as $row): 
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><strong style="font-size: 15px;"><?= htmlspecialchars($row['nama_barang']); ?></strong></td>
                            
                            <td align="center"><span class="angka-besar"><?= $row['total_stok']; ?></span> <br><small style="color:#94a3b8;">unit</small></td>
                            
                            <td align="center">
                                <?php if($row['stok_dipinjam'] > 0): ?>
                                    <span class="text-dipinjam"><?= $row['stok_dipinjam']; ?></span>
                                <?php else: ?>
                                    <span style="color:#cbd5e1;">0</span>
                                <?php endif; ?>
                            </td>
                            
                            <td align="center">
                                <span class="text-tersedia"><?= $row['stok_tersedia']; ?></span>
                            </td>
                            
                            <td align="center">
                                <?php if($row['stok_tersedia'] > 0): ?>
                                    <span class="badge bg-green"><i class="fas fa-check-circle"></i> Aman</span>
                                <?php else: ?>
                                    <span class="badge bg-red"><i class="fas fa-times-circle"></i> Habis Dipinjam</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </main>

        <footer class="footer">
            &copy; <?= date('Y'); ?> <strong>SITARIS</strong> - <?= htmlspecialchars($nama_sekolah); ?> - <strong><a href="https://instagram.com/am__project_" target="_blank" style="color: #2563eb; text-decoration: none;">AM Project</a></strong>
        </footer>
    </div>

    <!-- SCRIPT JQUERY & DATATABLES -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#tabelStok').DataTable({
                "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "Semua"]],
                "language": {
                    "lengthMenu": "Tampilkan _MENU_ data",
                    "zeroRecords": "Data stok barang kosong.",
                    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    "search": "Cari Nama Barang:",
                    "paginate": { "first": "Pertama", "last": "Terakhir", "next": "Selanjutnya", "previous": "Sebelumnya" }
                }
            });
        });

        // Script Dropdown Sidebar yang sudah diamankan
        var menuInventaris = document.getElementById('menuInventaris');
        if (menuInventaris) {
            menuInventaris.addEventListener('click', function(e) {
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
        }
    </script>
</body>
</html>