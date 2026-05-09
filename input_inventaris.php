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
$id_sekolah = $sekolah ? $sekolah['id'] : NULL;

// Ambil data ruangan untuk dropdown
$ruangan_list = $pdo->query("SELECT * FROM ruangan ORDER BY nama_ruangan ASC")->fetchAll();

// --- LOGIKA NO TRANSAKSI OTOMATIS ---
$stmt_max = $pdo->query("SELECT MAX(id) AS max_id FROM inventaris");
$result_max = $stmt_max->fetch();
$last_id = $result_max['max_id'] ? (int)$result_max['max_id'] : 0;
$next_id = $last_id + 1;
$no_transaksi_otomatis = "SITARIS/2026/" . str_pad($next_id, 3, "0", STR_PAD_LEFT);
// ------------------------------------

// Proses Simpan Data
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_inventaris'])) {
    
    // Upload Foto (Opsional)
    $foto_barang = NULL;
    if (isset($_FILES['foto_barang']) && $_FILES['foto_barang']['error'] == 0) {
        $ext = pathinfo($_FILES['foto_barang']['name'], PATHINFO_EXTENSION);
        $foto_barang = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['foto_barang']['tmp_name'], 'assets/img/' . $foto_barang);
    }

    // --- PEMBERSIHAN ANGKA RUPIAH ---
    $harga_input = str_replace('.', '', $_POST['harga_satuan']); 
    $harga_input = str_replace(',', '.', $harga_input); 
    $harga_satuan = (float) $harga_input;
    $nilai_perolehan = $harga_satuan; 

    // --- PENGAMANAN TIPE DATA ANGKA (Mencegah Error MySQL Strict Mode) ---
    $volume_input = !empty($_POST['volume']) ? (int)$_POST['volume'] : 1;
    $umur_ekonomis = !empty($_POST['umur_ekonomis']) ? (int)$_POST['umur_ekonomis'] : 0;
    $id_ruangan = !empty($_POST['id_ruangan']) ? (int)$_POST['id_ruangan'] : NULL;
    
    // Perhitungan Beban Penyusutan
    if (!empty($_POST['beban_penyusutan'])) {
        $beban_input = str_replace('.', '', $_POST['beban_penyusutan']);
        $beban_input = str_replace(',', '.', $beban_input);
        $beban_penyusutan = (float) $beban_input;
    } else {
        $beban_penyusutan = ($umur_ekonomis > 0) ? ($nilai_perolehan / $umur_ekonomis) : 0; 
    }

    // --- PENGAMANAN DATA TEKS (Mengubah String Kosong Menjadi '-') ---
    $no_sp2d = !empty($_POST['no_sp2d']) ? trim($_POST['no_sp2d']) : '-';
    $sumber_perolehan = !empty($_POST['sumber_perolehan']) ? trim($_POST['sumber_perolehan']) : '-';
    $kodering_belanja = !empty($_POST['kodering_belanja']) ? trim($_POST['kodering_belanja']) : '-';
    $no_kuitansi_faktur = !empty($_POST['no_kuitansi_faktur']) ? trim($_POST['no_kuitansi_faktur']) : '-';
    $no_ba = !empty($_POST['no_ba']) ? trim($_POST['no_ba']) : '-';
    
    $merk_type = !empty($_POST['merk_type']) ? trim($_POST['merk_type']) : '-';
    $no_sertifikat_mesin = !empty($_POST['no_sertifikat_mesin']) ? trim($_POST['no_sertifikat_mesin']) : '-';
    $ukuran_bangunan = !empty($_POST['ukuran_bangunan']) ? trim($_POST['ukuran_bangunan']) : '-';
    $satuan = !empty($_POST['satuan']) ? trim($_POST['satuan']) : '-';
    $kode_aset = !empty($_POST['kode_aset']) ? trim($_POST['kode_aset']) : '-';
    $nama_rekening_aset = !empty($_POST['nama_rekening_aset']) ? trim($_POST['nama_rekening_aset']) : '-';
    $status_ekstrakomptabel = !empty($_POST['status_ekstrakomptabel']) ? trim($_POST['status_ekstrakomptabel']) : '-';

    // Ekstraksi Tanggal, Bulan, Tahun
    $tgl_ba = !empty($_POST['tgl_ba']) ? $_POST['tgl_ba'] : NULL;
    $bulan_ba = NULL;
    $tahun_ba = NULL;
    if ($tgl_ba) {
        $tahun_ba = date('Y', strtotime($tgl_ba));
        $bulan_angka = date('n', strtotime($tgl_ba)); 
        $nama_bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $bulan_ba = $nama_bulan[$bulan_angka];
    }

    try {
        $pdo->beginTransaction();

        // 1. SIMPAN MASTER
        $sql_master = "INSERT INTO inventaris (no_transaksi, no_sp2d, sumber_perolehan, kodering_belanja, no_kuitansi_faktur, no_ba, tgl_ba, bulan_ba, tahun_ba, id_sekolah) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_master = $pdo->prepare($sql_master);
        $stmt_master->execute([
            $_POST['no_transaksi'], $no_sp2d, $sumber_perolehan, $kodering_belanja, $no_kuitansi_faktur,
            $no_ba, $tgl_ba, $bulan_ba, $tahun_ba, $id_sekolah
        ]);

        $id_inventaris_baru = $pdo->lastInsertId();

        // 2. SIMPAN DETAIL (Dilakukan looping/itemisasi)
        $sql_detail = "INSERT INTO inventaris_detail (
            id_inventaris, kode_barang, nama_barang, merk_type, no_sertifikat_mesin, ukuran_bangunan,
            satuan, volume, kondisi_barang, id_ruangan,
            harga_satuan, nilai_perolehan, kode_aset, nama_rekening_aset, umur_ekonomis,
            beban_penyusutan, status_ekstrakomptabel, foto_barang
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt_detail = $pdo->prepare($sql_detail);
        $simpan_berhasil = true;
        
        for ($i = 0; $i < $volume_input; $i++) {
            $eksekusi = $stmt_detail->execute([
                $id_inventaris_baru, 
                $_POST['kode_barang'], $_POST['nama_barang'], $merk_type, $no_sertifikat_mesin, $ukuran_bangunan,
                $satuan, 1, $_POST['kondisi_barang'], $id_ruangan,
                $harga_satuan, $nilai_perolehan, $kode_aset, $nama_rekening_aset, $umur_ekonomis,
                $beban_penyusutan, $status_ekstrakomptabel, $foto_barang
            ]);
            if (!$eksekusi) {
                $simpan_berhasil = false;
                break;
            }
        }

        if ($simpan_berhasil) {
            
            // --- KAMERA CCTV: REKAM RIWAYAT PENAMBAHAN ---
            $keterangan_riwayat = "Menambahkan barang baru: " . $_POST['nama_barang'] . " (" . $_POST['kode_barang'] . ") sebanyak " . $volume_input . " unit.";
            $riwayat = $pdo->prepare("INSERT INTO riwayat_pembaruan (id_user, aksi, keterangan, waktu) VALUES (?, 'TAMBAH DATA', ?, NOW())");
            $riwayat->execute([$_SESSION['user_id'], $keterangan_riwayat]);
            // ---------------------------------------------

            $pdo->commit(); 
            // PERBAIKAN SWEETALERT: Menghentikan load HTML di bawahnya agar tidak berantakan
            echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body>";
            echo "<script>
                    Swal.fire({ 
                        icon: 'success', 
                        title: 'Berhasil!', 
                        text: '$volume_input data inventaris berhasil dipisahkan dan disimpan!', 
                        showConfirmButton: false, 
                        timer: 2000 
                    }).then(() => { 
                        window.location='data_inventaris.php'; 
                    });
                  </script></body></html>";
            exit(); 
        } else {
            $pdo->rollBack();
            throw new Exception("Gagal menyimpan rincian barang ke database.");
        }

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body>";
        echo "<script>
                Swal.fire({ 
                    icon: 'error', 
                    title: 'Oops...', 
                    text: 'Terjadi kesalahan sistem: " . addslashes($e->getMessage()) . "' 
                }).then(() => {
                    window.history.back();
                });
              </script></body></html>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Inventaris - SITARIS</title>
    <link rel="icon" href="assets/img/logositaris.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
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
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        .form-control::placeholder { color: #94a3b8; }
        .form-title { grid-column: span 2; font-size: 15px; font-weight: 600; color: var(--primary); margin-top: 20px; margin-bottom: 5px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; display:flex; align-items:center; gap:10px;}
        .full-width { grid-column: span 2; }
        .btn-submit { background: var(--primary); color: white; padding: 14px 25px; border: none; border-radius: 8px; cursor: pointer; font-size: 15px; font-weight: 600; transition: 0.3s; margin-top: 30px; width: 100%; display: flex; justify-content: center; align-items: center; gap: 10px;}
        .btn-submit:hover { background: var(--primary-hover); transform: translateY(-2px); box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);}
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
            <h1>Tambah Data Inventaris</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            
            <div class="section-header">
                <h2>Formulir Inventaris Baru</h2>
                <a href="data_inventaris.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Data</a>
            </div>

            <div class="section-box">
                <div style="background-color: #e0f2fe; color: #0284c7; padding: 15px; border-radius: 8px; margin-bottom: 25px; font-size: 13.5px; border: 1px solid #bae6fd;">
                    <i class="fas fa-info-circle" style="margin-right: 8px;"></i> 
                    <strong>Perhatian!</strong> Jika Anda mengisi kolom <strong>Volume / Jumlah</strong> lebih dari 1 (misalnya: 4), maka sistem akan secara otomatis memecah data tersebut menjadi 4 baris terpisah dengan volume 1 per barang di database.
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        
                        <div class="form-title"><i class="fas fa-shopping-cart"></i> 1. Data Transaksi & Pembelian</div>
                        
                        <div class="form-group">
                            <label>No Urut / Transaksi <span style="color: #2563eb; font-size: 11px;">(Terisi Otomatis)</span></label>
                            <input type="text" name="no_transaksi" class="form-control" value="<?= $no_transaksi_otomatis; ?>" readonly style="background-color: #f1f5f9; cursor: not-allowed; font-weight: bold; color: #475569;">
                        </div>
                        
                        <div class="form-group"><label>No SP2D</label><input type="text" name="no_sp2d" class="form-control" placeholder="Masukkan No SP2D"></div>
                        <div class="form-group"><label>Sumber Perolehan</label><input type="text" name="sumber_perolehan" class="form-control" placeholder="Contoh: BOS Reguler"></div>
                        <div class="form-group"><label>Kodering Belanja</label><input type="text" name="kodering_belanja" class="form-control" placeholder="Masukkan Kodering"></div>
                        <div class="form-group full-width"><label>No SPK / Faktur</label><input type="text" name="no_kuitansi_faktur" class="form-control" placeholder="No Faktur atau Kuitansi"></div>

                        <div class="form-title"><i class="fas fa-file-signature"></i> 2. Berita Acara (BA) Penerimaan</div>
                        <div class="form-group"><label>No Berita Acara</label><input type="text" name="no_ba" class="form-control" placeholder="Masukkan No BA"></div>
                        <div class="form-group"><label>Tanggal BA</label><input type="date" name="tgl_ba" class="form-control" required></div>

                        <div class="form-title"><i class="fas fa-box"></i> 3. Identitas & Spesifikasi Barang</div>
                        <div class="form-group"><label>Kode Barang</label><input type="text" name="kode_barang" class="form-control" required placeholder="Contoh: 1.3.2.04..."></div>
                        <div class="form-group"><label>Nama Barang</label><input type="text" name="nama_barang" class="form-control" required placeholder="Contoh: Laptop Acer"></div>
                        <div class="form-group"><label>Merk / Type</label><input type="text" name="merk_type" class="form-control" placeholder="Merek atau Tipe"></div>
                        <div class="form-group"><label>No Sertifikat / Mesin</label><input type="text" name="no_sertifikat_mesin" class="form-control" placeholder="Sertifikat / Rangka / Mesin"></div>
                        <div class="form-group"><label>Ukuran Bangunan</label><input type="text" name="ukuran_bangunan" class="form-control" placeholder="(Opsional)"></div>
                        <div class="form-group"><label>Satuan</label><input type="text" name="satuan" class="form-control" placeholder="Contoh: Unit, Set, Buah"></div>
                        <div class="form-group">
                            <label>Volume / Jumlah Keseluruhan</label>
                            <input type="number" name="volume" class="form-control" required placeholder="Contoh: 10" min="1">
                        </div>
                        
                        <div class="form-group">
                            <label>Kondisi Awal Barang</label>
                            <select name="kondisi_barang" class="form-control">
                                <option value="Bagus">Bagus</option>
                                <option value="Rusak Ringan">Rusak Ringan</option>
                                <option value="Rusak Berat">Rusak Berat</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Lokasi (Ruangan) Sementara</label>
                            <select name="id_ruangan" class="form-control" required>
                                <option value="">-- Pilih Ruangan --</option>
                                <?php foreach($ruangan_list as $r): ?>
                                    <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['nama_ruangan']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-title"><i class="fas fa-money-bill-wave"></i> 4. Nilai Aset & Penyusutan</div>
                        <div class="form-group">
                            <label>Harga Satuan per Unit (Rp)</label>
                            <input type="text" name="harga_satuan" class="form-control" required placeholder="Contoh: 1.500.000,50">
                        </div>
                        <div class="form-group"><label>Kode Aset</label><input type="text" name="kode_aset" class="form-control" placeholder="Kodering Aset"></div>
                        <div class="form-group"><label>Nama Rekening Aset</label><input type="text" name="nama_rekening_aset" class="form-control" placeholder="Contoh: ALAT KANTOR"></div>
                        <div class="form-group"><label>Umur Ekonomis (Tahun)</label><input type="number" name="umur_ekonomis" class="form-control" required placeholder="Contoh: 4"></div>
                        
                        <div class="form-group">
                            <label>Beban Penyusutan per Unit (Rp) <span style="font-weight:normal; color:#94a3b8; font-size:11px;">(Opsional)</span></label>
                            <input type="text" name="beban_penyusutan" class="form-control" placeholder="Contoh: 166.666,67">
                        </div>

                        <div class="form-group">
                            <label>Status Ekstrakomptabel</label>
                            <input type="text" name="status_ekstrakomptabel" class="form-control" placeholder="Ketik status ekstrakomptabel di sini...">
                        </div>

                        <div class="form-title"><i class="fas fa-camera"></i> 5. Dokumentasi</div>
                        <div class="form-group full-width">
                            <label>Foto Barang (Opsional)</label>
                            <input type="file" name="foto_barang" accept="image/*" class="form-control" style="padding: 7px 15px;">
                        </div>

                    </div>

                    <button type="submit" name="simpan_inventaris" class="btn-submit">
                        <i class="fas fa-save"></i> Simpan Data Inventaris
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