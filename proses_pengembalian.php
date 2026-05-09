<?php
session_start();
include 'config/db.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_peminjaman = $_POST['id_peminjaman'];
    $id_inventaris_detail = $_POST['id_inventaris_detail'];
    $nama_peminjam = $_POST['nama_peminjam'];
    
    $tgl_kembali_aktual = $_POST['tgl_kembali_aktual'];
    $kondisi_saat_kembali = $_POST['kondisi_saat_kembali'];
    $id_user = $_SESSION['user_id'];

    try {
        // Mulai Transaksi Database
        $pdo->beginTransaction();

        // 1. UPDATE tabel peminjaman menjadi Selesai
        $sql_pengembalian = "UPDATE peminjaman 
                             SET tgl_kembali_aktual = ?, kondisi_saat_kembali = ?, status_peminjaman = 'Selesai' 
                             WHERE id = ?";
        $stmt = $pdo->prepare($sql_pengembalian);
        $stmt->execute([$tgl_kembali_aktual, $kondisi_saat_kembali, $id_peminjaman]);

        // 2. UPDATE tabel inventaris_detail: Status jadi 'Tersedia', Kondisi di-update
        $sql_barang = "UPDATE inventaris_detail 
                       SET status_ketersediaan = 'Tersedia', kondisi_barang = ? 
                       WHERE id = ?";
        $stmt_barang = $pdo->prepare($sql_barang);
        $stmt_barang->execute([$kondisi_saat_kembali, $id_inventaris_detail]);

        // 3. Rekam jejak ke Riwayat Pembaruan
        $teks_riwayat = "Menerima pengembalian barang ID-$id_inventaris_detail dari $nama_peminjam. Kondisi dikembalikan: $kondisi_saat_kembali.";
        catat_riwayat($pdo, $id_user, "PENGEMBALIAN", $teks_riwayat);

        // Commit perubahan
        $pdo->commit();

        // Redirect dengan pesan sukses
        $_SESSION['success_message'] = 'Barang berhasil dikembalikan dan tersedia kembali!';
        header("Location: data_peminjaman.php");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "Gagal memproses pengembalian: " . $e->getMessage();
    }
}
?>