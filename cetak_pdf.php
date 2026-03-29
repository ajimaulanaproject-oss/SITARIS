<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
include 'config/db.php';

// Ambil data dari database
$query = "SELECT * FROM inventaris ORDER BY id ASC";
$inventaris_list = $pdo->query($query)->fetchAll();

// Ambil data sekolah
$sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1")->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari Cikoneng';
$kab_kota = $sekolah ? $sekolah['kab_kota'] : 'Ciamis';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Cetak Laporan - SITARIS</title>
    <style>
        /* Pengaturan Kertas Landscape */
        @page { size: landscape; margin: 10mm; }
        body { font-family: Arial, sans-serif; font-size: 10px; color: black; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid black; padding: 4px; text-align: center; }
        
        /* Memaksa warna biru Excel tercetak di PDF */
        th { background-color: #b2ebf2 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; } 
        
        .kop-laporan { text-align: center; font-weight: bold; font-size: 14px; margin-bottom: 20px; }
    </style>
</head>
<body onload="window.print()"> <div class="kop-laporan">
        DAFTAR PENGADAAN BARANG DARI BELANJA MODAL BOS<br>
        <span style="color: red !important; -webkit-print-color-adjust: exact; print-color-adjust: exact;">
            <?= strtoupper($nama_sekolah); ?> KEC. <?= strtoupper($kab_kota); ?>
        </span><br>
        TAHUN ANGGARAN <?= date('Y'); ?>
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
            <tr>
                <?php for($i=1; $i<=26; $i++) echo "<th>$i</th>"; ?>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1; 
            foreach ($inventaris_list as $row): 
                // Pisahkan tanggal untuk mendapatkan harinya saja
                $tgl_hari = (!empty($row['tgl_ba']) && $row['tgl_ba'] != '0000-00-00') ? date('d', strtotime($row['tgl_ba'])) : '-';
            ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= htmlspecialchars($row['no_sp2d']); ?></td>
                <td><?= htmlspecialchars($row['sumber_perolehan']); ?></td>
                <td><?= htmlspecialchars($row['kodering_belanja']); ?></td>
                <td><?= htmlspecialchars($row['no_kuitansi_faktur']); ?></td>
                <td><?= htmlspecialchars($row['no_ba']); ?></td>
                <td><?= $tgl_hari; ?></td>
                <td><?= htmlspecialchars($row['bulan_ba']); ?></td>
                <td><?= htmlspecialchars($row['tahun_ba']); ?></td>
                <td><?= htmlspecialchars($row['kode_barang']); ?></td>
                <td><?= htmlspecialchars($row['nama_barang']); ?></td>
                <td><?= htmlspecialchars($row['merk_type']); ?></td>
                <td><?= htmlspecialchars($row['no_sertifikat_mesin']); ?></td>
                <td><?= htmlspecialchars($row['ukuran_bangunan']); ?></td>
                <td><?= htmlspecialchars($row['satuan']); ?></td>
                <td><?= htmlspecialchars($row['volume']); ?></td>
                <td style="text-align: right;"><?= number_format($row['harga_satuan'], 2, ',', '.'); ?></td>
                <td style="text-align: right;"><?= number_format($row['nilai_perolehan'], 2, ',', '.'); ?></td>
                <td><?= htmlspecialchars($row['kode_aset']); ?></td>
                <td><?= htmlspecialchars($row['nama_rekening_aset']); ?></td>
                <td><?= htmlspecialchars($row['umur_ekonomis']); ?></td>
                <td style="text-align: right;"><?= number_format($row['nilai_perolehan'], 2, ',', '.'); ?></td>
                <td style="text-align: right;"><?= number_format($row['beban_penyusutan'], 2, ',', '.'); ?></td>
                <td><?= htmlspecialchars($row['status_ekstrakomptabel']); ?></td>
                <td><?= htmlspecialchars($nama_sekolah); ?></td>
                <td><?= htmlspecialchars($kab_kota); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</body>
</html>