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

// Proses Hapus Data (Diarahkan ke inventaris_detail)
// Proses Hapus Data (Diarahkan ke inventaris_detail)
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    
    // AMBIL DATA BARANG DULU SEBELUM DIHAPUS UNTUK DICATAT DI RIWAYAT
    $cek_barang = $pdo->prepare("SELECT kode_barang, nama_barang, foto_barang FROM inventaris_detail WHERE id = ?");
    $cek_barang->execute([$id_hapus]);
    $data_barang = $cek_barang->fetch();
    
    if ($data_barang) {
        // Hapus foto jika ada
        if ($data_barang['foto_barang'] && file_exists('assets/img/' . $data_barang['foto_barang'])) {
            unlink('assets/img/' . $data_barang['foto_barang']);
        }

        $hapus = $pdo->prepare("DELETE FROM inventaris_detail WHERE id = ?");
        if ($hapus->execute([$id_hapus])) {
            
            // --- KAMERA CCTV: REKAM RIWAYAT PENGHAPUSAN ---
            $keterangan = "Menghapus permanen barang: " . $data_barang['nama_barang'] . " (" . $data_barang['kode_barang'] . ")";
            $riwayat = $pdo->prepare("INSERT INTO riwayat_pembaruan (id_user, aksi, keterangan, waktu) VALUES (?, 'HAPUS DATA', ?, NOW())");
            $riwayat->execute([$_SESSION['user_id'], $keterangan]);
            // ----------------------------------------------

            echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({ 
                            icon: 'success', 
                            title: 'Berhasil!', 
                            text: 'Data inventaris berhasil dihapus!', 
                            showConfirmButton: false, 
                            timer: 1500 
                        }).then(() => { 
                            window.location='data_inventaris.php'; 
                        });
                    });
                  </script>";
        }
    }
}

// Fitur Pencarian Data
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($search != '') {
    // JOIN 3 Tabel untuk fitur pencarian (DITAMBAH FILTER PEMUTIHAN)
    $query = "SELECT d.*, i.tgl_ba, i.no_ba, r.nama_ruangan 
              FROM inventaris_detail d 
              JOIN inventaris i ON d.id_inventaris = i.id 
              LEFT JOIN ruangan r ON d.id_ruangan = r.id 
              WHERE (d.kode_barang LIKE :search 
                 OR d.nama_barang LIKE :search 
                 OR d.merk_type LIKE :search 
                 OR r.nama_ruangan LIKE :search 
                 OR d.kondisi_barang LIKE :search)
              AND d.status_ketersediaan != 'Pemutihan'
              ORDER BY d.id DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute(['search' => "%$search%"]); 
    $inventaris_list = $stmt->fetchAll();
} else {
    // JOIN 3 Tabel untuk tampilan default (DITAMBAH FILTER PEMUTIHAN)
    $query = "SELECT d.*, i.tgl_ba, i.no_ba, r.nama_ruangan 
              FROM inventaris_detail d 
              JOIN inventaris i ON d.id_inventaris = i.id 
              LEFT JOIN ruangan r ON d.id_ruangan = r.id 
              WHERE d.status_ketersediaan != 'Pemutihan'
              ORDER BY d.id DESC";
    $inventaris_list = $pdo->query($query)->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Inventaris - SITARIS</title>
    <link rel="icon" href="assets/img/logositaris.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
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
        
        /* --- KODE CSS SIDEBAR YANG SEMPAT TERHAPUS --- */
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
        /* ------------------------------------------- */

        /* Layout */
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
        .btn-action { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; color: white; text-decoration: none; transition: 0.2s; font-size: 13px; cursor: pointer; border: none; }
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

    <!-- SIDEBAR -->
    <?php include 'sidebar.php'; ?>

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
                                        <a href="#" onclick="konfirmasiHapus(event, 'data_inventaris.php?hapus=<?= $row['id']; ?>')" class="btn-action btn-hapus" title="Hapus Data"><i class="fas fa-trash-alt"></i></a>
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
            &copy; <?= date('Y'); ?> <strong>SITARIS</strong> - <?= htmlspecialchars($nama_sekolah); ?> - 
            <strong>
                <a href="https://instagram.com/am__project_" target="_blank" style="color: #2563eb; text-decoration: none; transition: 0.3s;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">
                    AM Project
                </a>
            </strong>
        </footer>
    </div>

    <!-- MENGAMANKAN JAVASCRIPT JIKA MENU INVENTARIS TIDAK ADA -->
    <script>
        // JS Navigasi Sidebar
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

        // JS SweetAlert2 Konfirmasi Hapus
        function konfirmasiHapus(event, urlHapus) {
            event.preventDefault(); 
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Data inventaris ini akan dihapus secara permanen!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fas fa-trash"></i> Ya, hapus data!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = urlHapus; 
                }
            });
        }
    </script>

</body>
</html>