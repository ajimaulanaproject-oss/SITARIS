<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
include 'config/db.php';

// 1. TANGKAP PARAMETER DARI URL
$jenis = $_GET['jenis'] ?? 'inventaris'; // Default ke inventaris jika tidak ada parameter
$tgl_awal = $_GET['tgl_awal'] ?? '';
$tgl_akhir = $_GET['tgl_akhir'] ?? '';

// Ambil data sekolah
$sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1")->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari Cikoneng';
$kab_kota = $sekolah ? $sekolah['kab_kota'] : 'Ciamis';

// Fungsi Format Angka
function formatAngka($angka) {
    $angka = (float) ($angka ?? 0);
    if (fmod($angka, 1) !== 0.0) {
        return number_format($angka, 2, ',', '.');
    }
    return number_format($angka, 0, ',', '.');
}

// 2. LOGIKA PENGAMBILAN DATA BERDASARKAN JENIS LAPORAN
$data_lain = [];
$judul_laporan_lain = "";

if ($jenis == 'inventaris') {
    // --- QUERY KHUSUS INVENTARIS MAS AJI ---
    $query = "SELECT d.*, i.no_transaksi, i.no_sp2d, i.sumber_perolehan, i.kodering_belanja, 
                     i.no_kuitansi_faktur, i.no_ba, i.tgl_ba, i.bulan_ba, i.tahun_ba, 
                     r.nama_ruangan 
              FROM inventaris_detail d 
              JOIN inventaris i ON d.id_inventaris = i.id 
              LEFT JOIN ruangan r ON d.id_ruangan = r.id
              WHERE d.status_ketersediaan != 'Pemutihan'";
    $params = [];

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
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $inventaris_list = $stmt->fetchAll();

    $periode_teks = "TAHUN ANGGARAN " . date('Y');
    if (!empty($tgl_awal) && !empty($tgl_akhir)) {
        $periode_teks = "PERIODE: " . date('d/m/Y', strtotime($tgl_awal)) . " S.D " . date('d/m/Y', strtotime($tgl_akhir));
    }

} elseif ($jenis == 'peminjaman') {
    $judul_laporan_lain = "LAPORAN SIRKULASI PEMINJAMAN BARANG";
    $stmt = $pdo->prepare("SELECT p.*, d.kode_barang, d.nama_barang 
                           FROM peminjaman p JOIN inventaris_detail d ON p.id_inventaris_detail = d.id
                           WHERE p.tgl_pinjam BETWEEN ? AND ? ORDER BY p.tgl_pinjam DESC");
    $stmt->execute([$tgl_awal, $tgl_akhir]);
    $data_lain = $stmt->fetchAll();

} elseif ($jenis == 'opname') {
    $judul_laporan_lain = "LAPORAN HASIL STOCK OPNAME";
    $stmt = $pdo->prepare("SELECT o.*, d.kode_barang, d.nama_barang, u.username 
                           FROM stock_opname o JOIN inventaris_detail d ON o.id_inventaris_detail = d.id
                           JOIN users u ON o.id_user = u.id
                           WHERE o.tgl_opname BETWEEN ? AND ? ORDER BY o.tgl_opname DESC");
    $stmt->execute([$tgl_awal, $tgl_akhir]);
    $data_lain = $stmt->fetchAll();

} elseif ($jenis == 'pemutihan') {
    $judul_laporan_lain = "BERITA ACARA PEMUTIHAN ASET";
    $stmt = $pdo->query("SELECT p.*, d.kode_barang, d.nama_barang, u.username 
                         FROM pemutihan p JOIN inventaris_detail d ON p.id_inventaris_detail = d.id
                         JOIN users u ON p.id_user = u.id ORDER BY p.tgl_pemutihan DESC");
    $data_lain = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan - SITARIS</title>
    <link rel="icon" href="assets/img/logositaris.png" type="image/png">

    <style>
        /* CSS GABUNGAN */
        body { font-family: Arial, sans-serif; font-size: 10px; color: black; padding-top: 40px; }
        
        /* CSS KHUSUS INVENTARIS 26 KOLOM */
        table.tbl-inventaris { width: 100%; border-collapse: collapse; margin-top: 5px; }
        table.tbl-inventaris thead { display: table-header-group; }
        table.tbl-inventaris tr { page-break-inside: avoid; }
        table.tbl-inventaris th, table.tbl-inventaris td { border: 1px solid black; padding: 4px; text-align: center; vertical-align: middle; word-wrap: break-word; }
        table.tbl-inventaris th { background-color: #b2ebf2 !important; -webkit-print-color-adjust: exact; font-size: 10px; }
        
        .vertical-text { writing-mode: vertical-rl; transform: rotate(180deg); white-space: nowrap; height: 120px; padding: 5px 2px; margin: auto; }
        .kop-laporan { text-align: center; font-weight: bold; margin-bottom: 25px; }
        .editable-text { display: inline-block; border-bottom: 1px dashed #94a3b8; cursor: text; transition: 0.2s; padding: 2px 5px; margin-bottom: 4px; }
        .editable-text:hover { background-color: #f1f5f9; }
        .editable-text:focus { outline: none; background-color: #e0f2fe; border-bottom: 1px dashed #2563eb; }

        /* CSS KHUSUS LAPORAN LAIN (KOP SURAT) */
        .kop-surat { display: flex; align-items: center; justify-content: center; border-bottom: 3px solid #000; padding-bottom: 15px; margin-bottom: 20px; position: relative; }
        .logo { position: absolute; left: 0; width: 70px; height: auto; }
        .teks-kop { text-align: center; }
        .teks-kop h1 { margin: 0; font-size: 20px; text-transform: uppercase; }
        .teks-kop h2 { margin: 5px 0; font-size: 16px; }
        .teks-kop p { margin: 0; font-size: 12px; }
        
        table.tbl-lain { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 12px; }
        table.tbl-lain th, table.tbl-lain td { border: 1px solid #000; padding: 8px; text-align: left; }
        table.tbl-lain th { background-color: #f2f2f2 !important; text-align: center; font-weight: bold; -webkit-print-color-adjust: exact;}
        
        .tanda-tangan { width: 100%; margin-top: 50px; display: flex; justify-content: flex-end; font-size: 12px; }
        .ttd-box { text-align: center; width: 250px; }
        .ttd-box p { margin: 0 0 60px 0; }
        .ttd-nama { font-weight: bold; text-decoration: underline; }

        /* TOMBOL ACTION */
        .action-buttons { position: fixed; top: 10px; right: 20px; z-index: 1000; display: flex; gap: 10px; align-items: center; background: white; padding: 8px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); }
        .btn-action { padding: 8px 15px; font-weight: bold; border-radius: 6px; cursor: pointer; border: 1px solid #cbd5e1; font-size: 12px; }
        .btn-print { background-color: #2563eb; color: white; border: none; }
        .btn-print:hover { background-color: #1d4ed8; }
        .page-break { page-break-before: always; margin-top: 30px; }

        .tabel-lampiran th, .tabel-lampiran td { font-size: 14px; padding: 8px 6px; border: 1px solid black;}
        .tabel-lampiran th { font-size: 15px; font-weight: bold; text-align: center; background-color: #b2ebf2 !important; -webkit-print-color-adjust: exact;}

        @media print {
            .action-buttons { display: none !important; }
            body { padding-top: 0; }
            .editable-text { border-bottom: none !important; background-color: transparent !important; padding: 0; }
        }
    </style>

    <style id="dynamic-print-style">
        @page { size: legal landscape; margin: 10mm; }
        @media print { body { zoom: 80%; } }
    </style>
</head>
<body>

    <!-- TOMBOL AKSI UTAMA (MUNCUL DI SEMUA LAPORAN) -->
    <div class="action-buttons">
        <label for="pilih_kertas" style="font-size: 12px; font-weight: bold;">Kertas:</label>
        <select id="pilih_kertas" class="btn-action">
            <option value="F4">F4 / Legal</option>
            <option value="A4">A4 Standar</option>
        </select>
        <button class="btn-print btn-action" onclick="prosesCetak()">🖨️ Print Laporan</button>
    </div>

    <!-- ========================================================================= -->
    <!-- JIKA MEMILIH LAPORAN INVENTARIS (FORMAT ASLI MAS AJI)                     -->
    <!-- ========================================================================= -->
    <?php if ($jenis == 'inventaris'): ?>
        
        <div class="kop-laporan">
            <span contenteditable="true" class="editable-text" style="font-size: 18px;" title="Klik untuk mengubah judul">DAFTAR PENGADAAN BARANG DARI BELANJA MODAL BOS</span><br>
            <span style="color: red !important; -webkit-print-color-adjust: exact; font-size: 16px; display: inline-block; margin-bottom: 4px;">
                <?= strtoupper($nama_sekolah); ?> KEC. <?= strtoupper($kab_kota); ?>
            </span><br>
            <span contenteditable="true" class="editable-text" style="font-size: 14px;" title="Klik untuk mengubah periode"><?= $periode_teks; ?></span>
        </div>

        <table class="tbl-inventaris">
            <thead>
                <tr>
                    <th rowspan="3">No</th>
                    <th rowspan="3"><div class="vertical-text">No.SP2D</div></th>
                    <th rowspan="3"><div class="vertical-text">Sumber Perolehan</div></th>
                    <th rowspan="3"><div class="vertical-text">Kodering Belanja</div></th>
                    <th rowspan="3">No.SPK / Faktur / Kuitansi</th>
                    <th colspan="4">BA Penerimaan</th>
                    <th rowspan="3"><div class="vertical-text">Kode Barang</div></th>
                    <th colspan="4">Rincian Barang</th>
                    <th rowspan="3"><div class="vertical-text">Satuan</div></th>
                    <th rowspan="3"><div class="vertical-text">Volume</div></th>
                    <th rowspan="3"><div class="vertical-text">Harga Satuan</div></th>
                    <th rowspan="3"><div class="vertical-text">Nilai Perolehan</div></th>
                    <th rowspan="3"><div class="vertical-text">Kodering Aset</div></th>
                    <th rowspan="3"><div class="vertical-text">Nama Rekening Aset</div></th>
                    <th rowspan="3"><div class="vertical-text">Umur Ekonomis</div></th>
                    <th colspan="2">Intrakomptabel</th>
                    <th rowspan="3"><div class="vertical-text">Ekstrakomptabel</div></th>
                    <th rowspan="3"><div class="vertical-text">Nama Sekolah</div></th>
                    <th rowspan="3"><div class="vertical-text">Kab/Kota</div></th>
                </tr>
                <tr>
                    <th rowspan="2">No</th>
                    <th colspan="3">Tanggal</th>
                    <th rowspan="2">Nama Barang</th>
                    <th rowspan="2">Merk/Tipe</th>
                    <th rowspan="2">No.Sertifikat/ No.Mesin</th>
                    <th rowspan="2">Ukuran (Gedung)</th>
                    <th rowspan="2"><div class="vertical-text">Nilai Perolehan</div></th>
                    <th rowspan="2"><div class="vertical-text">Beban Penyusutan</div></th>
                </tr>
                <tr><th>Tgl</th><th>Bln</th><th>Thn</th></tr>
                <tr><?php for ($i = 1; $i <= 26; $i++) echo "<th>$i</th>"; ?></tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                if (count($inventaris_list) > 0):
                    foreach ($inventaris_list as $row):
                        $tgl_hari = (!empty($row['tgl_ba']) && $row['tgl_ba'] != '0000-00-00') ? date('d', strtotime($row['tgl_ba'])) : '-';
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
                            <td><?= htmlspecialchars($row['kode_barang'] ?: '-'); ?></td>
                            <td align="left" style="padding-left: 5px;"><?= htmlspecialchars($row['nama_barang'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['merk_type'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['no_sertifikat_mesin'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['ukuran_bangunan'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['satuan'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['volume'] ?: '-'); ?></td>
                            <td align="right"><?= formatAngka($row['harga_satuan']); ?></td>
                            <td align="right"><?= formatAngka($row['nilai_perolehan']); ?></td>
                            <td><?= htmlspecialchars($row['kode_aset'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['nama_rekening_aset'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($row['umur_ekonomis'] ?: '-'); ?></td>
                            <td align="right"><?= formatAngka($row['nilai_perolehan']); ?></td>
                            <td align="right"><?= formatAngka($row['beban_penyusutan']); ?></td>
                            <td><?= htmlspecialchars($row['status_ekstrakomptabel'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($nama_sekolah); ?></td>
                            <td><?= htmlspecialchars($kab_kota); ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="26">Tidak ada data.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="page-break"></div>

        <div class="kop-laporan" style="margin-top: 20px;">
            <span contenteditable="true" class="editable-text" style="font-size: 22px; font-weight: bold;">LAMPIRAN: PEMETAAN LOKASI INVENTARIS BARANG</span><br>
            <span contenteditable="true" class="editable-text" style="font-weight: normal; font-size: 16px;"><?= $periode_teks; ?></span>
        </div>

        <table class="tbl-inventaris tabel-lampiran" style="width: 100%;">
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="15%">Kode Barang</th>
                    <th width="25%">Nama Barang</th>
                    <th width="15%">Merk / Tipe</th>
                    <th width="15%">Kondisi</th>
                    <th width="25%">Lokasi Penempatan (Ruangan)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no_lampiran = 1;
                if (count($inventaris_list) > 0):
                    foreach ($inventaris_list as $row):
                        ?>
                        <tr>
                            <td align="center"><?= $no_lampiran++; ?></td>
                            <td align="center"><strong><?= htmlspecialchars($row['kode_barang'] ?: '-'); ?></strong></td>
                            <td align="left" style="padding-left: 10px;"><?= htmlspecialchars($row['nama_barang'] ?: '-'); ?></td>
                            <td align="center"><?= htmlspecialchars($row['merk_type'] ?: '-'); ?></td>
                            <td align="center" <?= $row['kondisi_barang'] == 'Rusak Berat' ? 'style="color: red; font-weight: bold;"' : '' ?>>
                                <?= htmlspecialchars($row['kondisi_barang']); ?>
                            </td>
                            <td align="center" style="font-weight: bold; background-color: #f8fafc !important; -webkit-print-color-adjust: exact;">
                                <?= htmlspecialchars($row['nama_ruangan'] ?: 'Belum Ditempatkan'); ?>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="6" align="center">Tidak ada data.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

    <!-- ========================================================================= -->
    <!-- JIKA MEMILIH LAPORAN LAINNYA (PEMINJAMAN, OPNAME, PEMUTIHAN)              -->
    <!-- ========================================================================= -->
    <?php else: ?>
        
        <div class="kop-surat">
            <img src="assets/img/logositaris.png" alt="Logo" class="logo">
            <div class="teks-kop">
                <h2>PEMERINTAH DAERAH PROVINSI JAWA BARAT</h2>
                <h1><?= htmlspecialchars(strtoupper($nama_sekolah)); ?></h1>
                <p>Sistem Informasi Data Inventaris (SITARIS) Terpadu</p>
                <p>Kabupaten/Kota <?= htmlspecialchars($kab_kota); ?></p>
            </div>
        </div>

        <div style="text-align: center; margin-bottom: 20px;">
            <h3 style="margin:0; text-decoration: underline; font-size: 16px;"><?= $judul_laporan_lain; ?></h3>
            <?php if(!empty($tgl_awal) && !empty($tgl_akhir)): ?>
                <p style="margin:5px 0 0 0; font-size:12px;">Periode: <?= date('d/m/Y', strtotime($tgl_awal)) ?> s.d <?= date('d/m/Y', strtotime($tgl_akhir)) ?></p>
            <?php endif; ?>
        </div>

        <table class="tbl-lain">
            <thead>
                <?php if ($jenis == 'peminjaman'): ?>
                    <tr>
                        <th width="5%">No</th><th width="25%">Nama Peminjam</th><th width="25%">Barang</th><th width="15%">Tgl Pinjam</th><th width="15%">Tgl Kembali</th><th width="15%">Status</th>
                    </tr>
                <?php elseif ($jenis == 'opname'): ?>
                    <tr>
                        <th width="5%">No</th><th width="15%">Tanggal</th><th width="25%">Barang</th><th width="15%">Kondisi Awal</th><th width="15%">Kondisi Fisik</th><th width="25%">Keterangan</th>
                    </tr>
                <?php elseif ($jenis == 'pemutihan'): ?>
                    <tr>
                        <th width="5%">No</th><th width="15%">Tanggal</th><th width="25%">Barang Dihapus</th><th width="20%">Alasan</th><th width="35%">Keterangan</th>
                    </tr>
                <?php endif; ?>
            </thead>
            <tbody>
                <?php if (count($data_lain) > 0): $no = 1; foreach ($data_lain as $row): ?>
                    <?php if ($jenis == 'peminjaman'): ?>
                        <tr>
                            <td align="center"><?= $no++; ?></td>
                            <td><?= htmlspecialchars($row['nama_peminjam']); ?></td>
                            <td><?= htmlspecialchars($row['kode_barang'] . ' - ' . $row['nama_barang']); ?></td>
                            <td align="center"><?= date('d/m/Y', strtotime($row['tgl_pinjam'])); ?></td>
                            <td align="center"><?= $row['tgl_dikembalikan'] ? date('d/m/Y', strtotime($row['tgl_dikembalikan'])) : '-'; ?></td>
                            <td align="center"><?= htmlspecialchars($row['status_peminjaman']); ?></td>
                        </tr>
                    <?php elseif ($jenis == 'opname'): ?>
                        <tr>
                            <td align="center"><?= $no++; ?></td>
                            <td align="center"><?= date('d/m/Y', strtotime($row['tgl_opname'])); ?></td>
                            <td><?= htmlspecialchars($row['kode_barang'] . ' - ' . $row['nama_barang']); ?></td>
                            <td align="center"><?= htmlspecialchars($row['kondisi_sistem']); ?></td>
                            <td align="center"><?= htmlspecialchars($row['kondisi_fisik']); ?></td>
                            <td><?= htmlspecialchars($row['keterangan']); ?></td>
                        </tr>
                    <?php elseif ($jenis == 'pemutihan'): ?>
                        <tr>
                            <td align="center"><?= $no++; ?></td>
                            <td align="center"><?= date('d/m/Y', strtotime($row['tgl_pemutihan'])); ?></td>
                            <td><?= htmlspecialchars($row['kode_barang'] . ' - ' . $row['nama_barang']); ?></td>
                            <td align="center"><?= htmlspecialchars($row['alasan']); ?></td>
                            <td><?= htmlspecialchars($row['keterangan']); ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; else: ?>
                    <tr><td colspan="6" align="center" style="padding: 20px;">Tidak ada data pada periode ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- TANDA TANGAN (HANYA UNTUK LAPORAN NON-INVENTARIS) -->
        <div class="tanda-tangan">
            <div class="ttd-box">
                <p><?= htmlspecialchars($kab_kota); ?>, <?= date('d M Y'); ?><br>Mengetahui,<br>Kepala Sekolah</p>
                <span class="ttd-nama">_________________________</span><br>
                <span>NIP. ........................................</span>
            </div>
        </div>

    <?php endif; ?>

    <!-- SCRIPT GANTI KERTAS -->
    <script>
        function prosesCetak() {
            var pilihanKertas = document.getElementById('pilih_kertas').value;
            var styleDinamis = document.getElementById('dynamic-print-style');

            if (pilihanKertas === 'F4') {
                styleDinamis.innerHTML = "@page { size: legal landscape; margin: 15mm; } @media print { body { zoom: 90%; } }";
            } else if (pilihanKertas === 'A4') {
                styleDinamis.innerHTML = "@page { size: A4 landscape; margin: 15mm; } @media print { body { zoom: 70%; } }";
            }
            window.print();
        }
    </script>
</body>
</html>