<?php
session_start();
include 'config/db.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_inventaris_detail = $_POST['id_inventaris_detail'];
    $nama_peminjam = $_POST['nama_peminjam'];
    $keperluan = $_POST['keperluan'];
    $tgl_pinjam = $_POST['tgl_pinjam'];
    $tgl_kembali_rencana = $_POST['tgl_kembali_rencana'];
    $kondisi_saat_pinjam = $_POST['kondisi_saat_pinjam'];
    $id_user = $_SESSION['user_id'];

    try {
        // Mulai Transaksi Database
        $pdo->beginTransaction();

        // 1. Simpan ke tabel peminjaman
        $sql_pinjam = "INSERT INTO peminjaman (id_inventaris_detail, nama_peminjam, keperluan, tgl_pinjam, tgl_kembali_rencana, kondisi_saat_pinjam, status_peminjaman, id_user) 
                       VALUES (?, ?, ?, ?, ?, ?, 'Dipinjam', ?)";
        $stmt_pinjam = $pdo->prepare($sql_pinjam);
        $stmt_pinjam->execute([$id_inventaris_detail, $nama_peminjam, $keperluan, $tgl_pinjam, $tgl_kembali_rencana, $kondisi_saat_pinjam, $id_user]);

        // 2. Ubah status ketersediaan barang di tabel master
        $sql_update_barang = "UPDATE inventaris_detail SET status_ketersediaan = 'Dipinjam' WHERE id = ?";
        $stmt_update = $pdo->prepare($sql_update_barang);
        $stmt_update->execute([$id_inventaris_detail]);

        // 3. Rekam jejak ke Riwayat Pembaruan
        $teks_riwayat = "Meminjamkan barang ID-$id_inventaris_detail kepada $nama_peminjam. Keperluan: $keperluan.";
        catat_riwayat($pdo, $id_user, "PEMINJAMAN", $teks_riwayat);

        // Commit perubahan
        $pdo->commit();

        // Redirect dengan pesan sukses SweetAlert
        $_SESSION['success_message'] = 'Transaksi peminjaman berhasil dicatat!';
        header("Location: data_peminjaman.php");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "Gagal mencatat peminjaman: " . $e->getMessage();
    }
}
?>