<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
include 'config/db.php';

// Menyiapkan header agar browser mengunduhnya sebagai file Excel
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Inventaris_SITARIS.xls");

$query = "SELECT * FROM inventaris ORDER BY id ASC";
$inventaris_list = $pdo->query($query)->fetchAll();

$sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1")->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari Cikoneng';
$kab_kota = $sekolah ? $sekolah['kab_kota'] : 'Ciamis';
?>

<div style="text-align: center; font-weight: bold; margin-bottom: 20px;">
    DAFTAR PENGADAAN BARANG DARI BELANJA MODAL BOS<br>
    <span style="color: red;"><?= strtoupper($nama_sekolah); ?> KEC. <?= strtoupper($kab_kota); ?></span><br>
    TAHUN ANGGARAN <?= date('Y'); ?>
</div>

<table border="1">
    <thead>
        <tr>
            <th rowspan="3" style="background-color: #b2ebf2;">No</th>
            <th rowspan="3" style="background-color: #b2ebf2;">No.SP2D</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Sumber Perolehan</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Kodering Belanja</th>
            <th rowspan="3" style="background-color: #b2ebf2;">No.SPK / Faktur / Kuitansi</th>
            <th colspan="4" style="background-color: #b2ebf2;">BA Penerimaan</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Kode Barang</th>
            <th colspan="4" style="background-color: #b2ebf2;">Rincian Barang</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Satuan</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Volume</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Harga Satuan</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Nilai Perolehan</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Kodering Aset</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Nama Rekening Aset</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Umur Ekonomis</th>
            <th colspan="2" style="background-color: #b2ebf2;">Intrakomptabel</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Ekstrakomp-tabel</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Nama Sekolah</th>
            <th rowspan="3" style="background-color: #b2ebf2;">Kab/Kota</th>
        </tr>
        <tr>
            <th rowspan="2" style="background-color: #b2ebf2;">No</th>
            <th colspan="3" style="background-color: #b2ebf2;">Tanggal</th>
            <th rowspan="2" style="background-color: #b2ebf2;">Nama Barang</th>
            <th rowspan="2" style="background-color: #b2ebf2;">Merk/Tipe</th>
            <th rowspan="2" style="background-color: #b2ebf2;">No.Sertifikat/ No.Rangka/ No.Mesin</th>
            <th rowspan="2" style="background-color: #b2ebf2;">Ukuran (Gedung/ Bangunan)</th>
            <th rowspan="2" style="background-color: #b2ebf2;">Nilai Perolehan</th>
            <th rowspan="2" style="background-color: #b2ebf2;">Beban Penyusutan</th>
        </tr>
        <tr>
            <th style="background-color: #b2ebf2;">Tgl</th>
            <th style="background-color: #b2ebf2;">Bln</th>
            <th style="background-color: #b2ebf2;">Thn</th>
        </tr>
        <tr>
            <?php for($i=1; $i<=26; $i++) echo "<th style='background-color: #b2ebf2;'>$i</th>"; ?>
        </tr>
    </thead>
    <tbody>
        <?php 
        $no = 1; 
        foreach ($inventaris_list as $row): 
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
            <td><?= $row['harga_satuan']; ?></td>
            <td><?= $row['nilai_perolehan']; ?></td>
            <td><?= htmlspecialchars($row['kode_aset']); ?></td>
            <td><?= htmlspecialchars($row['nama_rekening_aset']); ?></td>
            <td><?= htmlspecialchars($row['umur_ekonomis']); ?></td>
            <td><?= $row['nilai_perolehan']; ?></td>
            <td><?= $row['beban_penyusutan']; ?></td>
            <td><?= htmlspecialchars($row['status_ekstrakomptabel']); ?></td>
            <td><?= htmlspecialchars($nama_sekolah); ?></td>
            <td><?= htmlspecialchars($kab_kota); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>