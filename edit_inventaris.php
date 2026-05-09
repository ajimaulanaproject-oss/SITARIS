<?php
session_start();
if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: data_inventaris.php");
    exit();
}
include 'config/db.php';

$id = $_GET['id'];
$ruangan_list = $pdo->query("SELECT * FROM ruangan ORDER BY nama_ruangan ASC")->fetchAll();

// Ambil profil sekolah untuk footer
$stmt_sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1");
$sekolah = $stmt_sekolah->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari';

// --- PERUBAHAN 1: Ambil data lama menggunakan JOIN dari 2 tabel ---
$stmt = $pdo->prepare("
    SELECT d.*, i.no_transaksi, i.no_sp2d, i.sumber_perolehan, i.kodering_belanja, 
           i.no_kuitansi_faktur, i.no_ba, i.tgl_ba, i.bulan_ba, i.tahun_ba 
    FROM inventaris_detail d 
    JOIN inventaris i ON d.id_inventaris = i.id 
    WHERE d.id = ?
");
$stmt->execute([$id]);
$data = $stmt->fetch();

if (!$data) {
    die("Data tidak ditemukan!");
}

// Proses Update Data
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_inventaris'])) {
    
    // --- LOGIKA PEMBERSIHAN ANGKA RUPIAH ---
    // 1. Bersihkan Harga Satuan
    $harga_input = $_POST['harga_satuan'];
    $harga_input = str_replace('.', '', $harga_input); // Buang titik ribuan
    $harga_input = str_replace(',', '.', $harga_input); // Ganti koma jadi titik desimal
    $harga_satuan = (float) $harga_input;

    $volume = (int) $_POST['volume'];
    $nilai_perolehan = $harga_satuan * $volume;
    $umur_ekonomis = (int) $_POST['umur_ekonomis'];
    
    // 2. Bersihkan Beban Penyusutan (Manual vs Otomatis)
    if (!empty($_POST['beban_penyusutan'])) {
        $beban_input = $_POST['beban_penyusutan'];
        $beban_input = str_replace('.', '', $beban_input);
        $beban_input = str_replace(',', '.', $beban_input);
        $beban_penyusutan = (float) $beban_input;
    } else {
        $beban_penyusutan = ($umur_ekonomis > 0) ? ($nilai_perolehan / $umur_ekonomis) : 0;
    }
    // ---------------------------------------

    // Logika Update Foto
    $foto_baru = $data['foto_barang']; 
    if (isset($_FILES['foto_barang']) && $_FILES['foto_barang']['error'] == 0) {
        $ext = pathinfo($_FILES['foto_barang']['name'], PATHINFO_EXTENSION);
        $foto_baru = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['foto_barang']['tmp_name'], 'assets/img/' . $foto_baru);
        
        // Hapus foto lama agar server tidak penuh
        if ($data['foto_barang'] && file_exists('assets/img/' . $data['foto_barang'])) {
            unlink('assets/img/' . $data['foto_barang']);
        }
    }

    try {
        // Mulai Transaksi agar kedua tabel ter-update bersamaan
        $pdo->beginTransaction();

        // --- PERUBAHAN 2: UPDATE TABEL DETAIL (Fisik Barang) ---
        $sql_detail = "UPDATE inventaris_detail SET 
            kode_barang=?, nama_barang=?, merk_type=?, no_sertifikat_mesin=?, ukuran_bangunan=?,
            satuan=?, volume=?, kondisi_barang=?, id_ruangan=?,
            harga_satuan=?, nilai_perolehan=?, kode_aset=?, nama_rekening_aset=?, umur_ekonomis=?,
            beban_penyusutan=?, status_ekstrakomptabel=?, foto_barang=?
            WHERE id=?";

        $stmt_detail = $pdo->prepare($sql_detail);
        $stmt_detail->execute([
            $_POST['kode_barang'], $_POST['nama_barang'], $_POST['merk_type'], $_POST['no_sertifikat_mesin'], $_POST['ukuran_bangunan'],
            $_POST['satuan'], $volume, $_POST['kondisi_barang'], $_POST['id_ruangan'],
            $harga_satuan, $nilai_perolehan, $_POST['kode_aset'], $_POST['nama_rekening_aset'], $umur_ekonomis,
            $beban_penyusutan, $_POST['status_ekstrakomptabel'], $foto_baru, $id
        ]);

        // --- PERUBAHAN 3: UPDATE TABEL MASTER (Data Dokumen BA) ---
        $sql_master = "UPDATE inventaris SET 
            no_transaksi=?, no_sp2d=?, sumber_perolehan=?, kodering_belanja=?, no_kuitansi_faktur=?,
            no_ba=?, tgl_ba=?, bulan_ba=?, tahun_ba=?
            WHERE id=?";
            
        $stmt_master = $pdo->prepare($sql_master);
        $stmt_master->execute([
            $_POST['no_transaksi'], $_POST['no_sp2d'], $_POST['sumber_perolehan'], $_POST['kodering_belanja'], $_POST['no_kuitansi_faktur'],
            $_POST['no_ba'], $_POST['tgl_ba'], $_POST['bulan_ba'], $_POST['tahun_ba'],
            $data['id_inventaris'] // Menggunakan ID Master
        ]);

        // --- KAMERA CCTV: REKAM RIWAYAT EDIT ---
        $keterangan_riwayat = "Mengubah data barang: " . $_POST['nama_barang'] . " (" . $_POST['kode_barang'] . ")";
        $riwayat = $pdo->prepare("INSERT INTO riwayat_pembaruan (id_user, aksi, keterangan, waktu) VALUES (?, 'UBAH DATA', ?, NOW())");
        $riwayat->execute([$_SESSION['user_id'], $keterangan_riwayat]);
        // ---------------------------------------

        $pdo->commit();

        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({ 
                        icon: 'success', 
                        title: 'Berhasil!', 
                        text: 'Data inventaris berhasil diupdate!', 
                        showConfirmButton: false, 
                        timer: 1500 
                    }).then(() => { 
                        window.location='detail_inventaris.php?id=$id'; 
                    });
                });
              </script>";
              
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({ 
                        icon: 'error', 
                        title: 'Oops...', 
                        text: 'Terjadi kesalahan: " . addslashes($e->getMessage()) . "' 
                    });
                });
              </script>";
    }
}

// FORMAT DATA LAMA UNTUK DITAMPILKAN KE KOTAK INPUT (Agar format angka Indonesianya sesuai)
$tampil_harga = (fmod($data['harga_satuan'], 1) !== 0.0) ? number_format($data['harga_satuan'], 2, ',', '.') : number_format($data['harga_satuan'], 0, ',', '.');
$tampil_beban = '';
if ($data['beban_penyusutan'] > 0) {
    $tampil_beban = (fmod($data['beban_penyusutan'], 1) !== 0.0) ? number_format($data['beban_penyusutan'], 2, ',', '.') : number_format($data['beban_penyusutan'], 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Inventaris - SITARIS</title>
    <link rel="icon" href="assets/img/logositaris.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* Base Styles dari Template */
        :root { --primary: #2563eb; --primary-hover: #1d4ed8; --sidebar-bg: #0f172a; --sidebar-hover: #1e293b; --bg-light: #f8fafc; --text-dark: #1e293b; --text-muted: #64748b; }
        body { display: flex; margin: 0; font-family: 'Inter', sans-serif; background: var(--bg-light); color: var(--text-dark); }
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
        .main-wrapper { margin-left: 260px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; overflow-x: hidden; }
        .top-header { background: white; padding: 20px 35px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .top-header h1 { margin: 0; color: var(--text-dark); font-size: 20px; font-weight: 600; }
        .user-profile { display: flex; align-items: center; gap: 12px; padding: 6px 15px; background: #f1f5f9; border-radius: 30px; }
        .user-avatar { width: 32px; height: 32px; background: var(--primary); color: white; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-weight: bold; font-size: 14px; }
        .user-name { font-weight: 500; font-size: 14px; color: var(--text-dark); }
        .content { padding: 35px; flex: 1; }
        .section-header { display:flex; align-items:center; justify-content: space-between; margin-bottom: 25px;}
        .section-header h2 { margin:0; font-size: 22px; font-weight: 600; color: var(--text-dark); }
        .btn-back { display:inline-flex; align-items:center; gap:8px; padding: 8px 15px; background: #e2e8f0; color: #475569; text-decoration: none; border-radius: 6px; font-size: 13px; font-weight: 500; transition: 0.3s;}
        .btn-back:hover { background: #cbd5e1; }
        .section-box { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 8px; }
        .form-control { padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; outline: none; transition: 0.3s; font-family: 'Inter', sans-serif; background: #fff;}
        .form-control:focus { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.1); } 
        .form-control::placeholder { color: #94a3b8; }
        .form-title { grid-column: span 2; font-size: 15px; font-weight: 600; color: #d97706; margin-top: 20px; margin-bottom: 5px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; display:flex; align-items:center; gap:10px;}
        .full-width { grid-column: span 2; }
        .btn-submit { background: #f59e0b; color: white; padding: 14px 25px; border: none; border-radius: 8px; cursor: pointer; font-size: 15px; font-weight: 600; transition: 0.3s; margin-top: 30px; width: 100%; display: flex; justify-content: center; align-items: center; gap: 10px;}
        .btn-submit:hover { background: #d97706; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(245, 158, 11, 0.2);}
        .edit-info { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 15px; border-radius: 8px; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 500;}
        .footer { background: white; padding: 20px 35px; text-align: center; border-top: 1px solid #e2e8f0; color: var(--text-muted); font-size: 13px; }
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
            <h1>Edit Data Inventaris</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            
            <div class="section-header">
                <h2>Formulir Edit Data</h2>
                <a href="data_inventaris.php" class="btn-back"><i class="fas fa-times"></i> Batal & Kembali</a>
            </div>

            <div class="section-box">
                
                <div class="edit-info">
                    <i class="fas fa-info-circle"></i> Anda sedang mengubah data aset: <strong><?= htmlspecialchars($data['nama_barang']); ?> (<?= htmlspecialchars($data['kode_barang']); ?>)</strong>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        
                        <div class="form-title"><i class="fas fa-shopping-cart"></i> 1. Data Transaksi & Pembelian</div>
                        <div class="form-group"><label>No Urut</label><input type="text" name="no_transaksi" class="form-control" value="<?= htmlspecialchars($data['no_transaksi']); ?>" required></div>
                        <div class="form-group"><label>No SP2D</label><input type="text" name="no_sp2d" class="form-control" value="<?= htmlspecialchars($data['no_sp2d']); ?>"></div>
                        <div class="form-group"><label>Sumber Perolehan</label><input type="text" name="sumber_perolehan" class="form-control" value="<?= htmlspecialchars($data['sumber_perolehan']); ?>"></div>
                        <div class="form-group"><label>Kodering Belanja</label><input type="text" name="kodering_belanja" class="form-control" value="<?= htmlspecialchars($data['kodering_belanja']); ?>"></div>
                        <div class="form-group"><label>No SPK / Faktur</label><input type="text" name="no_kuitansi_faktur" class="form-control" value="<?= htmlspecialchars($data['no_kuitansi_faktur']); ?>"></div>

                        <div class="form-title"><i class="fas fa-file-signature"></i> 2. Berita Acara (BA) Penerimaan</div>
                        <div class="form-group"><label>No BA</label><input type="text" name="no_ba" class="form-control" value="<?= htmlspecialchars($data['no_ba']); ?>"></div>
                        <div class="form-group"><label>Tanggal BA</label><input type="date" name="tgl_ba" class="form-control" value="<?= htmlspecialchars($data['tgl_ba']); ?>"></div>
                        <div class="form-group"><label>Bulan</label><input type="text" name="bulan_ba" class="form-control" value="<?= htmlspecialchars($data['bulan_ba']); ?>"></div>
                        <div class="form-group"><label>Tahun</label><input type="number" name="tahun_ba" class="form-control" value="<?= htmlspecialchars($data['tahun_ba']); ?>"></div>

                        <div class="form-title"><i class="fas fa-box"></i> 3. Identitas & Spesifikasi Barang</div>
                        <div class="form-group"><label>Kode Barang</label><input type="text" name="kode_barang" class="form-control" value="<?= htmlspecialchars($data['kode_barang']); ?>" required></div>
                        <div class="form-group"><label>Nama Barang</label><input type="text" name="nama_barang" class="form-control" value="<?= htmlspecialchars($data['nama_barang']); ?>" required></div>
                        <div class="form-group"><label>Merk / Type</label><input type="text" name="merk_type" class="form-control" value="<?= htmlspecialchars($data['merk_type']); ?>"></div>
                        <div class="form-group"><label>No Sertifikat / Mesin</label><input type="text" name="no_sertifikat_mesin" class="form-control" value="<?= htmlspecialchars($data['no_sertifikat_mesin']); ?>"></div>
                        <div class="form-group"><label>Ukuran Bangunan</label><input type="text" name="ukuran_bangunan" class="form-control" value="<?= htmlspecialchars($data['ukuran_bangunan']); ?>"></div>
                        <div class="form-group"><label>Satuan</label><input type="text" name="satuan" class="form-control" value="<?= htmlspecialchars($data['satuan']); ?>"></div>
                        <div class="form-group"><label>Volume / Jumlah</label><input type="number" name="volume" class="form-control" value="<?= htmlspecialchars($data['volume']); ?>" required></div>
                        
                        <div class="form-group">
                            <label>Kondisi Barang</label>
                            <select name="kondisi_barang" class="form-control">
                                <option value="Bagus" <?= ($data['kondisi_barang'] == 'Bagus') ? 'selected' : ''; ?>>Bagus</option>
                                <option value="Rusak Ringan" <?= ($data['kondisi_barang'] == 'Rusak Ringan') ? 'selected' : ''; ?>>Rusak Ringan</option>
                                <option value="Rusak Berat" <?= ($data['kondisi_barang'] == 'Rusak Berat') ? 'selected' : ''; ?>>Rusak Berat</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Lokasi (Ruangan)</label>
                            <select name="id_ruangan" class="form-control" required>
                                <option value="">-- Pilih Ruangan --</option>
                                <?php foreach($ruangan_list as $r): ?>
                                    <option value="<?= $r['id'] ?>" <?= ($data['id_ruangan'] == $r['id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($r['nama_ruangan']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-title"><i class="fas fa-money-bill-wave"></i> 4. Nilai Aset & Penyusutan</div>
                        
                        <div class="form-group">
                            <label>Harga Satuan (Rp)</label>
                            <input type="text" name="harga_satuan" class="form-control" value="<?= $tampil_harga ?>" required placeholder="Contoh: 1.500.000,50">
                        </div>
                        
                        <div class="form-group"><label>Kode Aset</label><input type="text" name="kode_aset" class="form-control" value="<?= htmlspecialchars($data['kode_aset']); ?>"></div>
                        <div class="form-group"><label>Nama Rekening Aset</label><input type="text" name="nama_rekening_aset" class="form-control" value="<?= htmlspecialchars($data['nama_rekening_aset']); ?>"></div>
                        <div class="form-group"><label>Umur Ekonomis (Tahun)</label><input type="number" name="umur_ekonomis" class="form-control" value="<?= htmlspecialchars($data['umur_ekonomis']); ?>" required></div>
                        
                        <div class="form-group">
                            <label>Beban Penyusutan (Rp) <span style="font-weight:normal; color:#94a3b8; font-size:11px;">(Opsional)</span></label>
                            <input type="text" name="beban_penyusutan" class="form-control" value="<?= $tampil_beban ?>" placeholder="Kosongkan jika ingin dihitung otomatis">
                        </div>

                        <div class="form-group">
                            <label>Status Ekstrakomptabel</label>
                            <input type="text" name="status_ekstrakomptabel" class="form-control" value="<?= htmlspecialchars($data['status_ekstrakomptabel']); ?>" placeholder="Ketik status ekstrakomptabel...">
                        </div>

                        <div class="form-title"><i class="fas fa-camera"></i> 5. Dokumentasi</div>
                        <div class="form-group full-width">
                            <label>Ganti Foto Barang (Biarkan kosong jika tidak ingin mengganti foto)</label>
                            <input type="file" name="foto_barang" accept="image/*" class="form-control" style="padding: 7px 15px;">
                            <?php if(!empty($data['foto_barang'])): ?>
                                <small style="color: #0284c7; margin-top: 5px;"><i class="fas fa-image"></i> Barang ini sudah memiliki foto. Upload foto baru hanya jika ingin menggantinya.</small>
                            <?php endif; ?>
                        </div>

                    </div>

                    <button type="submit" name="update_inventaris" class="btn-submit">
                        <i class="fas fa-sync-alt"></i> Update Data Inventaris
                    </button>
                </form>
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