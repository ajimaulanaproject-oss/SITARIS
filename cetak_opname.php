<?php
session_start();
if (!isset($_SESSION['user_id'])) { die("Harap login terlebih dahulu."); }
include 'config/db.php';

$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-t');

$sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1")->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari';
$kab_kota = $sekolah ? $sekolah['kab_kota'] : 'Tasikmalaya';

// PERBAIKAN: Menggunakan 'tanggal_cek' dan 'kondisi_ditemukan' sesuai database. 
// Serta mengambil 'kondisi_barang' dari tabel inventaris_detail sebagai kondisi awal sistem.
$stmt = $pdo->prepare("SELECT o.*, d.kode_barang, d.nama_barang, d.kondisi_barang 
                       FROM stock_opname o JOIN inventaris_detail d ON o.id_inventaris_detail = d.id
                       WHERE o.tanggal_cek BETWEEN ? AND ? ORDER BY o.tanggal_cek DESC");
$stmt->execute([$tgl_awal, $tgl_akhir]);
$data = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Stock Opname - SITARIS</title>
    <style>
        /* CSS KHUSUS PRINT & KERTAS */
        body { font-family: 'Times New Roman', Times, serif; font-size: 12px; color: black; background: white; margin: 0; padding: 20px; }
        
        /* KOP SURAT MENGGUNAKAN TABEL (DIJAMIN RAPI & LOGO TIDAK GEPENG) */
        .kop-surat-container { border-bottom: 3px solid #000; padding-bottom: 5px; margin-bottom: 2px; }
        .kop-surat-container-inner { border-bottom: 1px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        table.tabel-kop { width: 100%; border: none !important; border-collapse: collapse; }
        table.tabel-kop td { border: none !important; padding: 0; vertical-align: middle; }
        .logo { width: 85px; height: auto; object-fit: contain; }
        .teks-kop { text-align: center; }
        .teks-kop h2 { margin: 0; font-size: 16px; font-weight: bold; }
        .teks-kop h1 { margin: 5px 0; font-size: 22px; text-transform: uppercase; font-weight: bold; }
        .teks-kop p { margin: 0; font-size: 13px; }

        /* KONTEN LAPORAN */
        .judul { text-align: center; font-size: 16px; font-weight: bold; text-decoration: underline; margin-bottom: 5px; }
        .periode { text-align: center; margin-top: 0; margin-bottom: 20px; font-size: 12px; }
        
        table.data-tabel { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 12px; }
        table.data-tabel th, table.data-tabel td { border: 1px solid #000; padding: 8px; text-align: left; vertical-align: top;}
        table.data-tabel th { background-color: #f2f2f2 !important; text-align: center; font-weight: bold; -webkit-print-color-adjust: exact;}
        
        /* TANDA TANGAN */
        .ttd-box { float: right; text-align: center; width: 250px; margin-top: 20px; font-size: 13px;}
        .ttd-box p { margin: 0 0 70px 0; }
        .ttd-nama { font-weight: bold; text-decoration: underline; }
        .clear { clear: both; }

        @page { size: A4 portrait; margin: 15mm; }
    </style>
</head>
<body onload="setTimeout(function(){ window.print(); }, 800);">

    <div class="judul">LAPORAN HASIL STOCK OPNAME ASET</div>
    <p class="periode">Periode: <?= date('d/m/Y', strtotime($tgl_awal)) ?> s.d <?= date('d/m/Y', strtotime($tgl_akhir)) ?></p>

    <!-- TABEL DATA -->
    <table class="data-tabel">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">Tanggal</th>
                <th width="25%">Barang</th>
                <th width="15%">Kondisi Sistem (Awal)</th>
                <th width="15%">Kondisi Fisik (Ditemukan)</th>
                <th width="25%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            if (count($data) > 0): 
                $no = 1; 
                foreach ($data as $row): 
                    // Menyesuaikan dengan nama kolom yang ada di database Mas Aji
                    $kondisi_awal = $row['kondisi_barang'] ?? '-';
                    $kondisi_akhir = $row['kondisi_ditemukan'] ?? '-';
                    $tgl_opname = $row['tanggal_cek'] ?? null;
            ?>
            <tr>
                <td align="center"><?= $no++; ?></td>
                <td align="center"><?= (!empty($tgl_opname) && $tgl_opname != '0000-00-00') ? date('d/m/Y', strtotime($tgl_opname)) : '-'; ?></td>
                <td>
                    <strong><?= htmlspecialchars($row['kode_barang'] ?? '-'); ?></strong><br>
                    <?= htmlspecialchars($row['nama_barang'] ?? '-'); ?>
                </td>
                <td align="center"><?= htmlspecialchars($kondisi_awal); ?></td>
                <td align="center"><?= htmlspecialchars($kondisi_akhir); ?></td>
                <td><?= htmlspecialchars($row['keterangan'] ?? '-'); ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="6" align="center" style="padding: 20px;">Tidak ada data hasil Stock Opname pada periode ini.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- TANDA TANGAN -->
    <div class="ttd-box">
        <p><?= htmlspecialchars($kab_kota); ?>, <?= date('d M Y'); ?><br>Mengetahui,<br>Kepala Sekolah</p>
        <span class="ttd-nama">_________________________</span><br>
        <span>NIP. ........................................</span>
    </div>
    
    <div class="clear"></div>

</body>
</html>