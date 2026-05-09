<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
include 'config/db.php';

// --- LOGIKA FILTER TANGGAL ---
$tgl_awal = $_GET['tgl_awal'] ?? '';
$tgl_akhir = $_GET['tgl_akhir'] ?? '';

// --- Membangun Query Dasar dengan JOIN 3 Tabel ---
$query = "SELECT d.*, i.no_transaksi, i.no_sp2d, i.sumber_perolehan, i.kodering_belanja, 
                 i.no_kuitansi_faktur, i.no_ba, i.tgl_ba, i.bulan_ba, i.tahun_ba, 
                 r.nama_ruangan 
          FROM inventaris_detail d 
          JOIN inventaris i ON d.id_inventaris = i.id 
          LEFT JOIN ruangan r ON d.id_ruangan = r.id
          WHERE d.status_ketersediaan != 'Pemutihan'"; // Sembunyikan yang sudah diputihkan
$params = [];

// Jika kedua filter tanggal diisi
if (!empty($tgl_awal) && !empty($tgl_akhir)) {
    $query .= " AND i.tgl_ba BETWEEN ? AND ?";
    $params[] = $tgl_awal;
    $params[] = $tgl_akhir;
} elseif (!empty($tgl_awal)) { 
    $query .= " AND i.tgl_ba >= ?";
    $params[] = $tgl_awal;
} elseif (!empty($tgl_akhir)) { 
    $query .= " AND i.tgl_ba <= ?";
    $params[] = $tgl_akhir;
}

$query .= " ORDER BY i.tgl_ba ASC, d.id ASC";

// Eksekusi Query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$inventaris_list = $stmt->fetchAll();

// Ambil data sekolah
$sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1")->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari Cikoneng';
$kab_kota = $sekolah ? $sekolah['kab_kota'] : 'Ciamis';

// Fungsi Format Angka Cerdas
function formatAngka($angka) {
    $angka = (float)$angka;
    if (fmod($angka, 1) !== 0.0) {
        return number_format($angka, 2, ',', '.'); 
    }
    return number_format($angka, 0, ',', '.'); 
}

// Bantuan Format Sub-Judul Laporan untuk Tanggal
$periode_teks = "TAHUN ANGGARAN " . date('Y');
if (!empty($tgl_awal) && !empty($tgl_akhir)) {
    $periode_teks = "PERIODE: " . date('d/m/Y', strtotime($tgl_awal)) . " S.D " . date('d/m/Y', strtotime($tgl_akhir));
} elseif (!empty($tgl_awal)) {
    $periode_teks = "PERIODE: MULAI " . date('d/m/Y', strtotime($tgl_awal));
} elseif (!empty($tgl_akhir)) {
    $periode_teks = "PERIODE: S.D " . date('d/m/Y', strtotime($tgl_akhir));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan - SITARIS</title>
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
        
        /* --- KODE CSS SIDEBAR YANG SEMPAT HILANG --- */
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
        .content { padding: 35px; flex: 1; }
        
        /* Section Header & Filters */
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .section-header h2 { margin: 0; font-size: 22px; font-weight: 600; color: var(--text-dark); display: flex; align-items: center; gap: 10px; }
        
        .filter-container { display: flex; align-items: center; gap: 10px; background: white; padding: 8px 15px; border-radius: 8px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);}
        .filter-container input[type="date"] { border: 1px solid #e2e8f0; padding: 8px 12px; border-radius: 6px; outline: none; font-family: 'Inter', sans-serif; font-size: 13px; color: #475569; }
        .filter-container input[type="date"]:focus { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.1); }
        .filter-container span { font-size: 13px; color: #64748b; font-weight: 500;}
        .btn-filter { background: #475569; color: white; border: none; padding: 9px 15px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 500; transition: 0.3s; display: flex; align-items: center; gap: 5px; }
        .btn-filter:hover { background: #334155; }
        .btn-reset { color: #ef4444; font-size: 13px; text-decoration: none; margin-left: 5px; padding: 8px; font-weight: 500; transition: 0.2s;}
        .btn-reset:hover { color: #b91c1c; text-decoration: underline; }

        /* Action Buttons */
        .action-buttons { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .btn-export { padding: 10px 15px; text-decoration: none; color: white; border-radius: 8px; font-weight: 500; font-size: 13px; display: inline-flex; align-items: center; gap: 6px; transition: 0.3s; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .btn-import { background: #3b82f6; }
        .btn-import:hover { background: #2563eb; transform: translateY(-2px); }
        .btn-excel { background: #10b981; }
        .btn-excel:hover { background: #059669; transform: translateY(-2px); }
        .btn-pdf { background: #3b82f6; }
        .btn-pdf:hover { background: #2563eb; transform: translateY(-2px); }
        
        .btn-cetak-lain { background: #f59e0b; }
        .btn-cetak-lain:hover { background: #d97706; transform: translateY(-2px); }

        /* Table Container */
        .table-container { background: white; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; padding: 20px; overflow-x: auto; }
        .kop-laporan { text-align: center; font-weight: bold; margin-bottom: 30px; color: #1e293b; font-size: 16px; line-height: 1.5; }
        table { width: max-content; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: center; vertical-align: middle; }
        th { background-color: #e0f2fe; color: #0f172a; font-weight: 700; }
        tr:nth-child(even) td { background-color: #f8fafc; }
        tr:hover td { background-color: #f1f5f9; }
        .col-ekstra { max-width: 150px; word-wrap: break-word; }

        /* Footer */
        .footer { background: white; padding: 20px 35px; text-align: center; border-top: 1px solid #e2e8f0; color: var(--text-muted); font-size: 13px; }
        
        /* Modifikasi untuk cetak laporan lainnya */
        .divider-btn { border-left: 2px solid #e2e8f0; margin-left: 5px; padding-left: 15px; display: flex; gap: 10px; }
    </style>
</head>
<body>

  <!-- SIDEBAR PINTAR DARI FILE TERPISAH -->
  <?php include 'sidebar.php';
  ?>

    <div class="main-wrapper">
        <header class="top-header">
            <h1>Pusat Cetak Laporan</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            
            <div class="section-header">
                <h2> Pratinjau Laporan Aset (BOS) </h2>
                
                <div class="action-buttons">
                    <form method="GET" action="laporan.php" class="filter-container">
                        <i class="fas fa-filter" style="color: #64748b; margin-right:5px;"></i>
                        <input type="date" name="tgl_awal" value="<?= htmlspecialchars($tgl_awal); ?>" title="Tanggal Awal">
                        <span>s.d</span>
                        <input type="date" name="tgl_akhir" value="<?= htmlspecialchars($tgl_akhir); ?>" title="Tanggal Akhir">
                        <button type="submit" class="btn-filter">Filter</button>
                        
                        <?php if(!empty($tgl_awal) || !empty($tgl_akhir)): ?>
                            <a href="laporan.php" class="btn-reset">Hapus</a>
                        <?php endif; ?>
                    </form>
                    
                    <a href="export_excel.php?tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>" class="btn-export btn-excel"><i class="fas fa-file-excel"></i> Excel Aset</a>
                    <a href="cetak_pdf.php?jenis=inventaris&tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>" target="_blank" class="btn-export btn-pdf"><i class="fas fa-print"></i> Cetak PDF</a>
                    
                    <!-- TOMBOL MENU LAPORAN LAINNYA -->
                    <!-- TOMBOL MENU LAPORAN LAINNYA -->
                    <div class="divider-btn">
                        <a href="cetak_peminjaman.php?tgl_awal=<?= $tgl_awal ?: date('Y-m-01') ?>&tgl_akhir=<?= $tgl_akhir ?: date('Y-m-t') ?>" target="_blank" class="btn-export btn-cetak-lain"><i class="fas fa-handshake"></i> Sirkulasi Pinjam</a>
                        <a href="cetak_opname.php?tgl_awal=<?= $tgl_awal ?: date('Y-m-01') ?>&tgl_akhir=<?= $tgl_akhir ?: date('Y-m-t') ?>" target="_blank" class="btn-export btn-cetak-lain"><i class="fas fa-clipboard-check"></i> Opname</a>
                        <a href="cetak_pemutihan.php" target="_blank" class="btn-export btn-cetak-lain" style="background-color: #ef4444;"><i class="fas fa-trash"></i> Pemutihan</a>
                    </div>
                </div>
            </div>

            <div class="table-container">
                <div class="kop-laporan">
                    DAFTAR PENGADAAN BARANG DARI BELANJA MODAL BOS<br>
                    <span style="color: #ef4444;"><?= strtoupper($nama_sekolah); ?> Kab. <?= strtoupper($kab_kota); ?></span><br>
                    <?= $periode_teks; ?>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th rowspan="3">No</th>
                            <th rowspan="3">No.SP2D</th>
                            <th rowspan="3">Sumber Perolehan</th>
                            <th rowspan="3">Kodering Belanja</th>
                            <th rowspan="3">No.SPK / Faktur / Kuitansi</th>
                            <th colspan="4">BA Penerimaan</th>
                            <th rowspan="3">Kode Barang</th>
                            <th colspan="4">Rincian Barang</th>
                            <th rowspan="3">Satuan</th>
                            <th rowspan="3">Volume</th>
                            <th rowspan="3">Harga Satuan</th>
                            <th rowspan="3">Nilai Perolehan</th>
                            <th rowspan="3">Kodering Aset</th>
                            <th rowspan="3">Nama Rekening Aset</th>
                            <th rowspan="3">Umur Ekonomis</th>
                            <th colspan="2">Intrakomptabel</th>
                            <th rowspan="3">Ekstrakomp-tabel</th>
                            <th rowspan="3">Nama Sekolah</th>
                            <th rowspan="3">Kab/Kota</th>
                        </tr>
                        <tr>
                            <th rowspan="2">No</th>
                            <th colspan="3">Tanggal</th>
                            <th rowspan="2">Nama Barang</th>
                            <th rowspan="2">Merk/Tipe</th>
                            <th rowspan="2">No.Sertifikat/ No.Rangka/ No.Mesin</th>
                            <th rowspan="2">Ukuran (Gedung/ Bangunan)</th>
                            <th rowspan="2">Nilai Perolehan</th>
                            <th rowspan="2">Beban Penyusutan</th>
                        </tr>
                        <tr>
                            <th>Tgl</th>
                            <th>Bln</th>
                            <th>Thn</th>
                        </tr>
                        <tr style="background-color: #e0f2fe;">
                            <?php for($i=1; $i<=26; $i++) echo "<th>$i</th>"; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1; 
                        foreach ($inventaris_list as $row): 
                            $tgl_hari = (!empty($row['tgl_ba']) && $row['tgl_ba'] != '0000-00-00') ? date('d', strtotime($row['tgl_ba'])) : '-';
                            
                            $harga_satuan = $row['harga_satuan'] ?? 0;
                            $nilai_perolehan = $row['nilai_perolehan'] ?? 0;
                            $beban_penyusutan = $row['beban_penyusutan'] ?? 0;
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= htmlspecialchars($row['no_sp2d'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['sumber_perolehan'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['kodering_belanja'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['no_kuitansi_faktur'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['no_ba'] ?: '-'); ?></td>
                            <td><?= $tgl_hari; ?></td>
                            <td><?= htmlspecialchars($row['bulan_ba'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['tahun_ba'] ?: '-'); ?></td>
                            <td><strong><?= htmlspecialchars($row['kode_barang']); ?></strong></td>
                            <td style="text-align: left;"><?= htmlspecialchars($row['nama_barang']); ?></td>
                            <td><?= htmlspecialchars($row['merk_type'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['no_sertifikat_mesin'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['ukuran_bangunan'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['satuan']); ?></td>
                            <td><?= htmlspecialchars($row['volume']); ?></td>
                            <td style="text-align: right;"><?= formatAngka($harga_satuan); ?></td>
                            <td style="text-align: right;"><strong><?= formatAngka($nilai_perolehan); ?></strong></td>
                            <td><?= htmlspecialchars($row['kode_aset'] ?: '-'); ?></td>
                            <td style="text-align: left;"><?= htmlspecialchars($row['nama_rekening_aset'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['umur_ekonomis']); ?></td>
                            <td style="text-align: right;"><?= formatAngka($nilai_perolehan); ?></td>
                            <td style="text-align: right;"><?= formatAngka($beban_penyusutan); ?></td>
                            <td class="col-ekstra"><?= htmlspecialchars($row['status_ekstrakomptabel'] ?: '-'); ?></td>
                            <td style="text-align: left;"><?= htmlspecialchars($nama_sekolah); ?></td>
                            <td><?= htmlspecialchars($kab_kota); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (count($inventaris_list) == 0): ?>
                            <tr>
                                <td colspan="26" style="padding: 40px 0; color: #94a3b8; font-size: 14px;">
                                    <?php if(!empty($tgl_awal) || !empty($tgl_akhir)): ?>
                                        Tidak ada data pengadaan pada rentang tanggal tersebut.
                                    <?php else: ?>
                                        Belum ada data inventaris yang dapat dilaporankan.
                                    <?php endif; ?>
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
                <a href="https://instagram.com/am__project_" target="_blank" style="color: #2563eb; text-decoration: none;">AM Project</a>
            </strong>
        </footer>
    </div>

    <!-- MENGAMANKAN JAVASCRIPT JIKA MENU INVENTARIS TIDAK ADA (UNTUK KEPSEK) -->
    <script>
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