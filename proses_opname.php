<?php
session_start();
include 'config/db.php'; // Pastikan fungsi catat_riwayat() sudah ada di dalam file ini

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $id_inventaris_detail = $_POST['id_inventaris_detail'];
  $kondisi_sekarang = $_POST['kondisi']; // Bagus, Rusak Ringan, Rusak Berat
  $id_ruangan_sekarang = $_POST['id_ruangan'];
  $keterangan = $_POST['keterangan'];
  $tanggal_cek = date('Y-m-d');
  $id_user = $_SESSION['user_id'];

  try {
    // Mulai Transaksi Database agar aman
    $pdo->beginTransaction();

    // 1. Simpan laporan ke tabel stock_opname
    $sql_opname = "INSERT INTO stock_opname (id_inventaris_detail, id_user, tanggal_cek, kondisi_ditemukan, id_ruangan_ditemukan, keterangan) 
                       VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql_opname);
    $stmt->execute([$id_inventaris_detail, $id_user, $tanggal_cek, $kondisi_sekarang, $id_ruangan_sekarang, $keterangan]);

    // 2. UPDATE data master di tabel inventaris_detail (Ubah kondisi dan ruangan aktualnya)
    $sql_update = "UPDATE inventaris_detail SET kondisi_barang = ?, id_ruangan = ? WHERE id = ?";
    $stmt2 = $pdo->prepare($sql_update);
    $stmt2->execute([$kondisi_sekarang, $id_ruangan_sekarang, $id_inventaris_detail]);

    // 3. Rekam ke Riwayat Pembaruan (CCTV)
    $teks_riwayat = "Melakukan Stock Opname pada barang ID-$id_inventaris_detail. Kondisi saat ini: $kondisi_sekarang.";
    catat_riwayat($pdo, $id_user, "STOCK OPNAME", $teks_riwayat);

    // Commit (Setujui semua perubahan)
    $pdo->commit();

    // Set pesan sukses menggunakan session untuk SweetAlert
    $_SESSION['success_message'] = 'Hasil Stock Opname berhasil disimpan!';
    header("Location: data_opname.php");
    exit();

  } catch (Exception $e) {
    $pdo->rollBack(); // Batalkan jika ada yang error
    echo "Gagal melakukan Stock Opname: " . $e->getMessage();
  }
}
?>