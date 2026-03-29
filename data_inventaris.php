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

// Proses Hapus Data
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    
    // Opsional: Hapus file foto dari folder jika ada
    $cek_foto = $pdo->prepare("SELECT foto_barang FROM inventaris WHERE id = ?");
    $cek_foto->execute([$id_hapus]);
    $foto = $cek_foto->fetchColumn();
    if ($foto && file_exists('assets/img/' . $foto)) {
        unlink('assets/img/' . $foto);
    }

    $hapus = $pdo->prepare("DELETE FROM inventaris WHERE id = ?");
    if ($hapus->execute([$id_hapus])) {
        echo "<script>alert('Data berhasil dihapus!'); window.location='data_inventaris.php';</script>";
    }
}

// Fitur Pencarian Data
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($search != '') {
    $query = "SELECT inventaris.*, ruangan.nama_ruangan 
              FROM inventaris 
              LEFT JOIN ruangan ON inventaris.id_ruangan = ruangan.id 
              WHERE inventaris.kode_barang LIKE :search 
                 OR inventaris.nama_barang LIKE :search 
                 OR inventaris.merk_type LIKE :search 
                 OR ruangan.nama_ruangan LIKE :search 
                 OR inventaris.kondisi_barang LIKE :search
              ORDER BY inventaris.id DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute(['search' => "%$search%"]); 
    $inventaris_list = $stmt->fetchAll();
} else {
    $query = "SELECT inventaris.*, ruangan.nama_ruangan 
              FROM inventaris 
              LEFT JOIN ruangan ON inventaris.id_ruangan = ruangan.id 
              ORDER BY inventaris.id DESC";
    $inventaris_list = $pdo->query($query)->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Inventaris - SITARIS</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Base Styles dari Template */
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
        .section-header { margin-bottom: 25px; font-size: 22px; font-weight: 600; color: var(--text-dark); }
        
        /* Action Bar (Search & Button) */
        .action-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
        
        .btn-tambah { background: var(--primary); color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 500; display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2); }
        .btn-tambah:hover { background: var(--primary-hover); transform: translateY(-1px); }
        
        .search-form { display: flex; gap: 8px; }
        .search-input { padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; width: 300px; font-size: 14px; outline: none; transition: 0.3s; font-family: 'Inter', sans-serif;}
        .search-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        
        .btn-search { background: var(--text-dark); color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500; transition: 0.3s; }
        .btn-search:hover { background: #0f172a; }
        
        .btn-reset { background: #e2e8f0; color: #475569; padding: 10px 20px; text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 500; transition: 0.3s; }
        .btn-reset:hover { background: #cbd5e1; }

        /* Table Styles */
        .section-box { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; overflow-x: auto;}
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: var(--text-muted); font-size: 12px; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; }
        td { font-size: 14px; color: #475569; vertical-align: middle; }
        tr:hover td { background-color: #f8fafc; }
        
        /* Badges */
        .badge { padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; display: inline-block; letter-spacing: 0.5px; }
        .bg-green { background: #dcfce7; color: #166534; }
        .bg-orange { background: #fef3c7; color: #92400e; }
        .bg-red { background: #fee2e2; color: #991b1b; }

        /* Action Buttons in Table */
        .action-cell { display: flex; gap: 8px; }
        .btn-action { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; color: white; text-decoration: none; transition: 0.2s; font-size: 13px; }
        .btn-detail { background: #0ea5e9; } /* Light Blue */
        .btn-detail:hover { background: #0284c7; }
        .btn-edit { background: #f59e0b; } /* Orange */
        .btn-edit:hover { background: #d97706; }
        .btn-hapus { background: #ef4444; } /* Red */
        .btn-hapus:hover { background: #dc2626; }

        /* Footer */
        .footer { background: white; padding: 20px 35px; text-align: center; border-top: 1px solid #e2e8f0; color: var(--text-muted); font-size: 13px; }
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
                <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            </li>
            
            <li class="has-submenu">
                <a href="#" id="menuInventaris" class="active"><i class="fas fa-box-open"></i> Data Inventaris <i class="fas fa-chevron-down arrow" id="arrowInventaris" style="transform: rotate(180deg);"></i></a>
                <ul class="submenu open" id="submenuInventaris">
                    <li><a href="data_inventaris.php" class="active"><i class="fas fa-list"></i> Daftar Inventaris</a></li>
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
            <h1>Data Inventaris</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            <h2 class="section-header">Daftar Aset & Barang</h2>

            <div class="action-bar">
                <a href="input_inventaris.php" class="btn-tambah"><i class="fas fa-plus"></i> Tambah Data Baru</a>
                
                <form method="GET" action="data_inventaris.php" class="search-form">
                    <input type="text" name="search" class="search-input" placeholder="Cari barang, kode, ruangan..." value="<?= htmlspecialchars($search); ?>">
                    <button type="submit" class="btn-search"><i class="fas fa-search"></i> Cari</button>
                    <?php if($search != ''): ?>
                        <a href="data_inventaris.php" class="btn-reset"><i class="fas fa-times"></i> Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="section-box">
                <table>
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="15%">Kode Barang</th>
                            <th width="20%">Nama Barang</th>
                            <th width="15%">Merk / Type</th>
                            <th width="15%">Lokasi (Ruangan)</th>
                            <th width="15%">Kondisi</th>
                            <th width="15%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($inventaris_list) > 0): ?>
                            <?php $no = 1; foreach ($inventaris_list as $row): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><strong><?= htmlspecialchars($row['kode_barang']); ?></strong></td>
                                <td><?= htmlspecialchars($row['nama_barang']); ?></td>
                                <td><?= htmlspecialchars($row['merk_type'] ?: '-'); ?></td>
                                <td><?= htmlspecialchars($row['nama_ruangan'] ?? 'Belum diset'); ?></td>
                                <td>
                                    <?php 
                                        if ($row['kondisi_barang'] == 'Bagus') {
                                            echo '<span class="badge bg-green">Bagus</span>';
                                        } elseif ($row['kondisi_barang'] == 'Rusak Ringan') {
                                            echo '<span class="badge bg-orange">Rusak Ringan</span>';
                                        } elseif ($row['kondisi_barang'] == 'Rusak Berat') {
                                            echo '<span class="badge bg-red">Rusak Berat</span>';
                                        } else {
                                            echo htmlspecialchars($row['kondisi_barang']);
                                        }
                                    ?>
                                </td>
                                <td>
                                    <div class="action-cell">
                                        <a href="detail_inventaris.php?id=<?= $row['id']; ?>" class="btn-action btn-detail" title="Detail Data"><i class="fas fa-eye"></i></a>
                                        <a href="edit_inventaris.php?id=<?= $row['id']; ?>" class="btn-action btn-edit" title="Edit Data"><i class="fas fa-edit"></i></a>
                                        <a href="data_inventaris.php?hapus=<?= $row['id']; ?>" class="btn-action btn-hapus" title="Hapus Data" onclick="return confirm('Yakin ingin menghapus data ini?');"><i class="fas fa-trash-alt"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px 0; color: #94a3b8;">
                                    <i class="fas fa-folder-open" style="font-size: 30px; margin-bottom: 10px; display: block;"></i>
                                    <?= ($search != '') ? 'Data tidak ditemukan untuk pencarian "<strong>' . htmlspecialchars($search) . '</strong>"' : 'Belum ada data inventaris yang diinputkan.'; ?>
                                </td>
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