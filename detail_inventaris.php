<?php
session_start();
if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: data_inventaris.php");
    exit();
}
include 'config/db.php';

$id = $_GET['id'];

// Ambil profil sekolah untuk footer
$stmt_sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1");
$sekolah = $stmt_sekolah->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari';

// Ambil data spesifik beserta nama ruangannya
$query = "SELECT inventaris.*, ruangan.nama_ruangan 
          FROM inventaris 
          LEFT JOIN ruangan ON inventaris.id_ruangan = ruangan.id 
          WHERE inventaris.id = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$id]);
$data = $stmt->fetch();

if (!$data) {
    die("Data tidak ditemukan!");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Inventaris - SITARIS</title>
    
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
        
        /* Action Bar */
        .action-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid #e2e8f0; }
        .btn-action-group { display: flex; gap: 10px; }
        
        .btn { padding: 10px 18px; border-radius: 8px; font-size: 14px; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; }
        .btn-back { background: #f1f5f9; color: #475569; }
        .btn-back:hover { background: #e2e8f0; }
        .btn-edit { background: #f59e0b; color: white; box-shadow: 0 2px 4px rgba(245, 158, 11, 0.2); }
        .btn-edit:hover { background: #d97706; transform: translateY(-1px); }

        /* Profil Barang Header (Opsional, dipertahankan tapi dirapikan) */
        .item-profile { display: flex; gap: 20px; background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; margin-bottom: 25px; align-items: center; }
        .item-image { width: 100px; height: 100px; border-radius: 12px; object-fit: cover; border: 1px solid #e2e8f0; display: flex; justify-content: center; align-items: center; background: #f8fafc; color: #cbd5e1; font-size: 30px; }
        .item-info { flex: 1; }
        .item-info h2 { margin: 0 0 5px 0; font-size: 20px; color: var(--text-dark); font-weight: 700; }
        .item-code { color: var(--primary); font-size: 13px; font-weight: 600; margin-bottom: 10px; display: block; }
        
        /* Grid Layout meniru form input */
        .section-box { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 8px; }
        
        .form-title { 
            grid-column: span 2; 
            font-size: 15px; 
            font-weight: 600; 
            color: var(--primary); 
            margin-top: 20px; 
            margin-bottom: 5px; 
            border-bottom: 1px solid #e2e8f0; 
            padding-bottom: 10px; 
            display:flex; 
            align-items:center; 
            gap:10px;
        }

        /* Tampilan Nilai (Meniru kotak form input) */
        .detail-control {
            padding: 10px 15px; 
            border: 1px solid #e2e8f0; 
            border-radius: 8px; 
            font-size: 14px; 
            font-family: 'Inter', sans-serif; 
            background: #f8fafc; /* Latar abu-abu sangat muda khas form read-only */
            color: #1e293b;
            font-weight: 500;
            min-height: 42px; /* Setara dengan input box */
            display: flex;
            align-items: center;
            word-break: break-word;
        }
        
        /* Status Text Colors dalam kotak */
        .text-green { color: #166534; font-weight: 700;}
        .text-orange { color: #92400e; font-weight: 700;}
        .text-red { color: #991b1b; font-weight: 700;}

        /* Footer */
        .footer { background: white; padding: 20px 35px; text-align: center; border-top: 1px solid #e2e8f0; color: var(--text-muted); font-size: 13px; }

        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
            .form-title { grid-column: span 1; }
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
            <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            
            <li class="has-submenu">
                <a href="#" id="menuInventaris" class="active"><i class="fas fa-box-open"></i> Data Inventaris <i class="fas fa-chevron-down arrow" id="arrowInventaris" style="transform: rotate(180deg);"></i></a>
                <ul class="submenu open" id="submenuInventaris">
                    <li><a href="data_inventaris.php" class="active"><i class="fas fa-list"></i> Daftar Inventaris</a></li>
                    <li><a href="input_inventaris.php"><i class="fas fa-plus-circle"></i> Tambah Inventaris</a></li>
                </ul>
            </li>
            
            <li><a href="input_ruangan.php"><i class="fas fa-door-open"></i> Data Ruangan</a></li>
            <li><a href="laporan.php"><i class="fas fa-print"></i> Cetak Laporan</a></li>
            <li><a href="pengaturan.php"><i class="fas fa-cog"></i> Pengaturan</a></li>
        </ul>

        <div class="logout-container">
            <a href="auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout Sistem</a>
        </div>
    </nav>

    <div class="main-wrapper">
        
        <header class="top-header">
            <h1>Detail Informasi Aset</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            
            <div class="action-bar">
                <a href="data_inventaris.php" class="btn btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Tabel Data</a>
                <div class="btn-action-group">
                    <a href="edit_inventaris.php?id=<?= $data['id']; ?>" class="btn btn-edit"><i class="fas fa-edit"></i> Edit Data Barang Ini</a>
                </div>
            </div>

            <div class="item-profile">
                <?php if($data['foto_barang']): ?>
                    <img src="assets/img/<?= htmlspecialchars($data['foto_barang']); ?>" alt="Foto Barang" class="item-image">
                <?php else: ?>
                    <div class="item-image"><i class="fas fa-image"></i></div>
                <?php endif; ?>
                
                <div class="item-info">
                    <span class="item-code"><i class="fas fa-barcode"></i> <?= htmlspecialchars($data['kode_barang']); ?></span>
                    <h2><?= htmlspecialchars($data['nama_barang']); ?></h2>
                </div>
            </div>

            <div class="section-box">
                <div class="form-grid">
                    
                    <div class="form-title"><i class="fas fa-shopping-cart"></i> 1. Data Transaksi & Pembelian</div>
                    <div class="form-group">
                        <label>No Urut / Transaksi</label>
                        <div class="detail-control"><?= htmlspecialchars($data['no_transaksi']); ?></div>
                    </div>
                    <div class="form-group">
                        <label>No SP2D</label>
                        <div class="detail-control"><?= htmlspecialchars($data['no_sp2d'] ?: '-'); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Sumber Perolehan</label>
                        <div class="detail-control"><?= htmlspecialchars($data['sumber_perolehan'] ?: '-'); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Kodering Belanja</label>
                        <div class="detail-control"><?= htmlspecialchars($data['kodering_belanja'] ?: '-'); ?></div>
                    </div>
                    <div class="form-group">
                        <label>No SPK / Faktur</label>
                        <div class="detail-control"><?= htmlspecialchars($data['no_kuitansi_faktur'] ?: '-'); ?></div>
                    </div>

                    <div class="form-title"><i class="fas fa-file-signature"></i> 2. Berita Acara (BA) Penerimaan</div>
                    <div class="form-group">
                        <label>No BA</label>
                        <div class="detail-control"><?= htmlspecialchars($data['no_ba'] ?: '-'); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Tanggal BA Lengkap</label>
                        <div class="detail-control"><?= htmlspecialchars($data['tgl_ba'] ?: '-'); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Bulan BA</label>
                        <div class="detail-control"><?= htmlspecialchars($data['bulan_ba']); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Tahun BA</label>
                        <div class="detail-control"><?= htmlspecialchars($data['tahun_ba']); ?></div>
                    </div>

                    <div class="form-title"><i class="fas fa-box"></i> 3. Identitas & Spesifikasi Barang</div>
                    <div class="form-group">
                        <label>Kode Barang</label>
                        <div class="detail-control"><?= htmlspecialchars($data['kode_barang']); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Nama Barang</label>
                        <div class="detail-control"><?= htmlspecialchars($data['nama_barang']); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Merk / Type</label>
                        <div class="detail-control"><?= htmlspecialchars($data['merk_type'] ?: '-'); ?></div>
                    </div>
                    <div class="form-group">
                        <label>No Sertifikat / Mesin</label>
                        <div class="detail-control"><?= htmlspecialchars($data['no_sertifikat_mesin'] ?: '-'); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Ukuran Bangunan</label>
                        <div class="detail-control"><?= htmlspecialchars($data['ukuran_bangunan'] ?: '-'); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Satuan & Volume</label>
                        <div class="detail-control"><?= htmlspecialchars($data['volume']); ?> <?= htmlspecialchars($data['satuan']); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Kondisi Barang</label>
                        <div class="detail-control">
                            <?php 
                                $kondisi_class = "text-dark";
                                if($data['kondisi_barang'] == 'Bagus') $kondisi_class = "text-green";
                                elseif($data['kondisi_barang'] == 'Rusak Ringan') $kondisi_class = "text-orange";
                                elseif($data['kondisi_barang'] == 'Rusak Berat') $kondisi_class = "text-red";
                            ?>
                            <span class="<?= $kondisi_class ?>"><?= htmlspecialchars($data['kondisi_barang']); ?></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Lokasi (Ruangan)</label>
                        <div class="detail-control"><?= htmlspecialchars($data['nama_ruangan'] ?: 'Belum diset'); ?></div>
                    </div>

                    <div class="form-title"><i class="fas fa-money-bill-wave"></i> 4. Nilai Aset & Penyusutan</div>
                    <div class="form-group">
                        <label>Harga Satuan</label>
                        <div class="detail-control">Rp <?= number_format($data['harga_satuan'], 0, ',', '.'); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Total Nilai Perolehan</label>
                        <div class="detail-control"><strong>Rp <?= number_format($data['nilai_perolehan'], 0, ',', '.'); ?></strong></div>
                    </div>
                    <div class="form-group">
                        <label>Kode Aset</label>
                        <div class="detail-control"><?= htmlspecialchars($data['kode_aset'] ?: '-'); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Nama Rekening Aset</label>
                        <div class="detail-control"><?= htmlspecialchars($data['nama_rekening_aset'] ?: '-'); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Umur Ekonomis</label>
                        <div class="detail-control"><?= htmlspecialchars($data['umur_ekonomis']); ?> Tahun</div>
                    </div>
                    <div class="form-group">
                        <label>Beban Penyusutan / Tahun</label>
                        <div class="detail-control">Rp <?= number_format($data['beban_penyusutan'], 0, ',', '.'); ?></div>
                    </div>
                    <div class="form-group">
                        <label>Status Ekstrakomptabel</label>
                        <div class="detail-control"><?= htmlspecialchars($data['status_ekstrakomptabel']); ?></div>
                    </div>

                </div>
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