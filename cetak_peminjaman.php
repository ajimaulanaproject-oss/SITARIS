<?php
session_start();
if (!isset($_SESSION['user_id'])) { die("Harap login terlebih dahulu."); }
include 'config/db.php';

$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-t');

$sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1")->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari Cikoneng';
$kab_kota = $sekolah ? $sekolah['kab_kota'] : 'Ciamis';

$stmt = $pdo->prepare("SELECT p.*, d.kode_barang, d.nama_barang 
                       FROM peminjaman p JOIN inventaris_detail d ON p.id_inventaris_detail = d.id
                       WHERE p.tgl_pinjam BETWEEN ? AND ? ORDER BY p.tgl_pinjam DESC");
$stmt->execute([$tgl_awal, $tgl_akhir]);
$data = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Cetak Peminjaman - SITARIS</title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 12px; color: black; background: white; padding: 20px; margin: 0; }
        .kop-surat { display: flex; align-items: center; justify-content: center; border-bottom: 3px solid #000; padding-bottom: 15px; margin-bottom: 20px; position: relative;}
        .logo { position: absolute; left: 0; width: 80px; height: auto; }
        .teks-kop { text-align: center; }
        .teks-kop h1 { margin: 0; font-size: 22px; text-transform: uppercase; }
        .teks-kop h2 { margin: 5px 0; font-size: 16px; }
        .teks-kop p { margin: 0; font-size: 14px; }
        .judul { text-align: center; margin-bottom: 20px; font-size: 16px; font-weight: bold; text-decoration: underline;}
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th, td { border: 1px solid #000; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2 !important; text-align: center; font-weight: bold; -webkit-print-color-adjust: exact;}
        .ttd-box { float: right; text-align: center; width: 250px; margin-top: 30px; }
        .ttd-box p { margin: 0 0 60px 0; }
        @page { size: A4 portrait; margin: 20mm; }
    </style>
</head>
<body onload="setTimeout(function(){ window.print(); }, 500);">
    
    <div class="judul">LAPORAN SIRKULASI PEMINJAMAN BARANG</div>
    <p style="text-align:center;">Periode: <?= date('d/m/Y', strtotime($tgl_awal)) ?> s.d <?= date('d/m/Y', strtotime($tgl_akhir)) ?></p>

    <table>
        <thead>
            <tr>
                <th width="5%">No</th><th width="25%">Nama Peminjam</th><th width="25%">Barang</th><th width="15%">Tgl Pinjam</th><th width="15%">Tgl Kembali</th><th width="15%">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            if (count($data) > 0): 
                $no = 1; 
                foreach ($data as $row): 
                    // Cek cerdas: Apakah nama kolomnya tgl_kembali atau tgl_dikembalikan?
                    $kolom_kembali = $row['tgl_kembali'] ?? $row['tgl_dikembalikan'] ?? null;
                    
                    // Jika kosong atau 0000-00-00, tampilkan strip (-). Jika ada, format tanggalnya.
                    $tgl_kembali_fix = (!empty($kolom_kembali) && $kolom_kembali != '0000-00-00') ? date('d/m/Y', strtotime($kolom_kembali)) : '-';
            ?>
            <tr>
                <td align="center"><?= $no++; ?></td>
                <td><?= htmlspecialchars($row['nama_peminjam']); ?></td>
                <td><?= htmlspecialchars($row['kode_barang'] . ' - ' . $row['nama_barang']); ?></td>
                <td align="center"><?= date('d/m/Y', strtotime($row['tgl_pinjam'])); ?></td>
                <td align="center"><?= $tgl_kembali_fix; ?></td>
                <td align="center"><?= htmlspecialchars($row['status_peminjaman']); ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="6" align="center" style="padding: 20px;">Tidak ada data peminjaman.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="ttd-box">
        <p><?= htmlspecialchars($kab_kota); ?>, <?= date('d M Y'); ?><br>Mengetahui,<br>Kepala Sekolah</p>
        <span style="font-weight: bold; text-decoration: underline;">_________________________</span><br>
        <span>NIP. ........................................</span>
    </div>
</body>
</html>