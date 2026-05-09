<?php
session_start();
if (!isset($_SESSION['user_id'])) { die("Harap login terlebih dahulu."); }
include 'config/db.php';

$sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1")->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari Cikoneng';
$kab_kota = $sekolah ? $sekolah['kab_kota'] : 'Ciamis';

// Mengambil 500 riwayat terbaru untuk dicetak (agar kertas tidak habis jika data ribuan)
$query = "SELECT r.*, u.username 
          FROM riwayat_pembaruan r 
          JOIN users u ON r.id_user = u.id 
          ORDER BY r.waktu DESC LIMIT 500";
$stmt = $pdo->query($query);
$data = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Riwayat Pembaruan - SITARIS</title>
    <style>
        /* CSS KHUSUS PRINT & KERTAS */
        body { font-family: 'Times New Roman', Times, serif; font-size: 12px; color: black; background: white; margin: 0; padding: 20px; }
        
        /* KOP SURAT TABEL (ANTI-GEPENG) */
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

    <!-- KOP SURAT -->
    <div class="judul">LAPORAN AUDIT TRAIL (RIWAYAT SISTEM)</div>
    <p class="periode">Dicetak pada: <?= date('d/m/Y H:i'); ?></p>

    <!-- TABEL DATA -->
    <table class="data-tabel">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">Waktu Aktivitas</th>
                <th width="15%">Pengguna</th>
                <th width="20%">Aksi</th>
                <th width="45%">Keterangan Detail</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($data) > 0): $no = 1; foreach ($data as $row): ?>
            <tr>
                <td align="center"><?= $no++; ?></td>
                <td align="center"><?= date('d/m/Y H:i', strtotime($row['waktu'])); ?></td>
                <td align="center"><?= htmlspecialchars($row['username']); ?></td>
                <td align="center"><?= htmlspecialchars($row['aksi']); ?></td>
                <td><?= htmlspecialchars($row['keterangan']); ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="5" align="center" style="padding: 20px;">Tidak ada data riwayat yang tercatat.</td></tr>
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
