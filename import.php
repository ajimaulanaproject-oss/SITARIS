<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
include 'config/db.php';

$stmt_sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1");
$sekolah = $stmt_sekolah->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari';

$pesan = '';
$status = '';

// Proses Import CSV
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['import_data'])) {
    $file_mimes = array('text/x-comma-separated-values', 'text/comma-separated-values', 'application/octet-stream', 'application/vnd.ms-excel', 'application/x-csv', 'text/x-csv', 'text/csv', 'application/csv', 'application/excel', 'application/vnd.msexcel', 'text/plain');
    
    if (isset($_FILES['file_csv']['name']) && in_array($_FILES['file_csv']['type'], $file_mimes)) {
        $arr_file = explode('.', $_FILES['file_csv']['name']);
        $extension = end($arr_file);
        
        if ('csv' == $extension) {
            $file = $_FILES['file_csv']['tmp_name'];
            $handle = fopen($file, "r");
            
            $row_count = 0;
            $data_masuk = 0;

            // Mulai membaca baris per baris
            while (($data = fgetcsv($handle, 10000, ",")) !== FALSE) {
                $row_count++;
                
                // Format Excel BOS memiliki 9 baris header/kop, data asli mulai di baris ke-10
                if ($row_count < 10) { continue; }
                
                // Kolom K (Kode Barang) ada di index 10. Jika kosong, berarti baris kosong.
                if (empty($data[10])) { continue; }

                // --- MAPPING KOLOM ---
                $no_sp2d = trim($data[2] ?? '');
                $sumber_perolehan = trim($data[3] ?? '');
                $kodering_belanja = trim($data[4] ?? '');
                $no_kuitansi_faktur = trim($data[5] ?? '');
                $no_ba = trim($data[6] ?? '');
                
                // Format Tanggal: Kolom H(7)=Tgl, I(8)=Bln, J(9)=Thn
                $tgl_ba = (!empty($data[9]) && !empty($data[8]) && !empty($data[7])) ? $data[9].'-'.str_pad($data[8], 2, '0', STR_PAD_LEFT).'-'.str_pad($data[7], 2, '0', STR_PAD_LEFT) : NULL;
                $bulan_ba = trim($data[8] ?? '');
                $tahun_ba = trim($data[9] ?? '');

                // Identitas Barang
                $kode_barang = trim($data[10] ?? '');
                $nama_barang = trim($data[11] ?? '');
                $merk_type = trim($data[12] ?? '');
                $no_sertifikat_mesin = trim($data[13] ?? '');
                $ukuran_bangunan = trim($data[14] ?? '');
                $satuan = trim($data[15] ?? '');
                $volume = (int)str_replace('.', '', $data[16] ?? '0');
                
                // Pembersihan Format Angka Rupiah (1.500.000,00 -> 1500000.00)
                $harga_satuan = (float)str_replace(',', '.', str_replace('.', '', $data[17] ?? '0'));
                $nilai_perolehan = (float)str_replace(',', '.', str_replace('.', '', $data[18] ?? '0'));
                
                // Aset & Penyusutan
                $kode_aset = trim($data[19] ?? '');
                $nama_rekening_aset = trim($data[20] ?? '');
                $umur_ekonomis = (int)str_replace('.', '', $data[21] ?? '0');
                
                // Kolom X (Index 23) adalah Beban Penyusutan
                $beban_penyusutan = (float)str_replace(',', '.', str_replace('.', '', $data[23] ?? '0')); 
                
                // Kolom Y (Index 24) adalah Ekstrakomptabel (Jika kosong, beri tanda strip)
                $status_ekstrakomptabel = trim($data[24] ?? '');
                if (empty($status_ekstrakomptabel)) { $status_ekstrakomptabel = '-'; }

                // Masukkan ke Database
                $sql = "INSERT INTO inventaris (
                    no_sp2d, sumber_perolehan, kodering_belanja, no_kuitansi_faktur, no_ba, tgl_ba, bulan_ba, tahun_ba,
                    kode_barang, nama_barang, merk_type, no_sertifikat_mesin, ukuran_bangunan, satuan, volume, 
                    kondisi_barang, id_ruangan, harga_satuan, nilai_perolehan, kode_aset, nama_rekening_aset, umur_ekonomis,
                    beban_penyusutan, status_ekstrakomptabel
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Bagus', NULL, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $no_sp2d, $sumber_perolehan, $kodering_belanja, $no_kuitansi_faktur, $no_ba, $tgl_ba, $bulan_ba, $tahun_ba,
                    $kode_barang, $nama_barang, $merk_type, $no_sertifikat_mesin, $ukuran_bangunan, $satuan, $volume,
                    $harga_satuan, $nilai_perolehan, $kode_aset, $nama_rekening_aset, $umur_ekonomis, $beban_penyusutan, $status_ekstrakomptabel
                ]);
                
                $data_masuk++;
            }
            fclose($handle);
            $status = 'success';
            $pesan = "Import Berhasil! Sebanyak <b>$data_masuk</b> data barang telah ditambahkan ke sistem.";
        } else {
            $status = 'error';
            $pesan = "Gagal! Pastikan file yang diunggah berformat .CSV";
        }
    } else {
        $status = 'error';
        $pesan = "Gagal! File tidak valid atau kosong.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Data - SITARIS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        .footer { background: white; padding: 20px 35px; text-align: center; border-top: 1px solid #e2e8f0; color: var(--text-muted); font-size: 13px; }

        /* Styling Khusus Halaman Import */
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .section-header h2 { margin: 0; font-size: 22px; font-weight: 600; color: var(--text-dark); display: flex; align-items: center; gap: 10px; }
        .btn-back { padding: 10px 18px; border-radius: 8px; font-size: 14px; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; background: #f1f5f9; color: #475569; }
        .btn-back:hover { background: #e2e8f0; }

        .import-box { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; max-width: 600px; margin: 0 auto; text-align: center; }
        .import-icon { font-size: 60px; color: #10b981; margin-bottom: 20px; }
        .import-box h3 { margin-top: 0; color: var(--text-dark); margin-bottom: 10px; }
        .import-box p { color: var(--text-muted); font-size: 14px; margin-bottom: 30px; line-height: 1.6; }
        
        .file-input-wrapper { position: relative; overflow: hidden; display: inline-block; width: 100%; margin-bottom: 20px; }
        .file-input-wrapper input[type=file] { font-size: 100px; position: absolute; left: 0; top: 0; opacity: 0; cursor: pointer; }
        .btn-file { border: 2px dashed #cbd5e1; background: #f8fafc; color: #475569; padding: 20px; border-radius: 8px; width: 100%; font-size: 15px; font-weight: 600; display: flex; flex-direction: column; align-items: center; gap: 10px; transition: 0.3s; }
        .file-input-wrapper:hover .btn-file { border-color: var(--primary); color: var(--primary); background: #eff6ff; }
        
        .btn-submit { background: var(--primary); color: white; padding: 14px 25px; border: none; border-radius: 8px; cursor: pointer; font-size: 15px; font-weight: 600; transition: 0.3s; width: 100%; display: flex; justify-content: center; align-items: center; gap: 10px;}
        .btn-submit:hover { background: var(--primary-hover); transform: translateY(-2px); box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);}

        .alert { padding: 15px; border-radius: 8px; margin-bottom: 25px; font-size: 14px; font-weight: 500; text-align: left; display: flex; align-items: flex-start; gap: 10px; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
    </style>
</head>
<body>

    <nav class="sidebar">
        <div class="sidebar-header"><h2>SITARIS</h2><p>SLB Negeri Sindangsari</p></div>
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li class="has-submenu">
                <a href="#" id="menuInventaris"><i class="fas fa-box-open"></i> Data Inventaris <i class="fas fa-chevron-down arrow" id="arrowInventaris"></i></a>
                <ul class="submenu">
                    <li><a href="data_inventaris.php"><i class="fas fa-list"></i> Daftar Inventaris</a></li>
                    <li><a href="input_inventaris.php"><i class="fas fa-plus-circle"></i> Tambah Inventaris</a></li>
                </ul>
            </li>
            <li><a href="input_ruangan.php"><i class="fas fa-door-open"></i> Data Ruangan</a></li>
            <li><a href="laporan.php" class="active"><i class="fas fa-print"></i> Cetak Laporan</a></li>
            <li><a href="pengaturan.php"><i class="fas fa-cog"></i> Pengaturan</a></li>
        </ul>
        <div class="logout-container"><a href="auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout Sistem</a></div>
    </nav>

    <div class="main-wrapper">
        <header class="top-header">
            <h1>Import Data Inventaris</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            <div class="section-header">
                <h2><i class="fas fa-cloud-upload-alt" style="color: var(--primary);"></i> Upload File CSV</h2>
                <a href="laporan.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>

            <div class="import-box">
                <i class="fas fa-file-csv import-icon" style="color: #3b82f6;"></i>
                <h3>Import Laporan BOS (.csv)</h3>
                <p>Silakan buka file Excel Anda, pergi ke Sheet "Pengadaan", lalu <b>Save As</b> menjadi format <b>.CSV (Comma delimited)</b>. Unggah file CSV tersebut ke sini.</p>

                <?php if($status == 'success'): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle" style="margin-top:2px;"></i> <div><?= $pesan; ?></div></div>
                <?php elseif($status == 'error'): ?>
                    <div class="alert alert-error"><i class="fas fa-exclamation-circle" style="margin-top:2px;"></i> <div><?= $pesan; ?></div></div>
                <?php endif; ?>

                <form action="import.php" method="post" enctype="multipart/form-data">
                    <div class="file-input-wrapper">
                        <div class="btn-file" id="fileNameDisplay">
                            <i class="fas fa-upload" style="font-size: 24px;"></i>
                            Klik di sini untuk memilih file CSV
                        </div>
                        <input type="file" name="file_csv" id="fileCsv" accept=".csv" required onchange="updateFileName()">
                    </div>
                    
                    <button type="submit" name="import_data" class="btn-submit">
                        <i class="fas fa-cogs"></i> Proses Import Data CSV
                    </button>
                </form>
            </div>
        </main>

        <footer class="footer">&copy; <?= date('Y'); ?> <strong>SITARIS</strong> - <?= htmlspecialchars($nama_sekolah); ?>. All Rights Reserved.</footer>
    </div>

    <script>
        document.getElementById('menuInventaris').addEventListener('click', function(e) {
            e.preventDefault(); 
            var submenu = document.getElementById('submenuInventaris');
            var arrow = document.getElementById('arrowInventaris');
            submenu.classList.toggle('open');
            arrow.style.transform = submenu.classList.contains('open') ? 'rotate(180deg)' : 'rotate(0deg)';
        });

        function updateFileName() {
            var input = document.getElementById('fileCsv');
            var display = document.getElementById('fileNameDisplay');
            if (input.files && input.files[0]) {
                display.innerHTML = '<i class="fas fa-file-csv" style="font-size: 24px; color: #3b82f6;"></i> Terpilih: ' + input.files[0].name;
                display.style.borderColor = '#3b82f6';
                display.style.backgroundColor = '#eff6ff';
                display.style.color = '#3b82f6';
            }
        }
    </script>
</body>
</html>