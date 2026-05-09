<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_sitaris"; // Ganti dengan nama database yang Anda buat

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

// Fungsi untuk merekam riwayat / jejak aktivitas pengguna
function catat_riwayat($pdo, $id_user, $aksi, $keterangan) {
    $sql = "INSERT INTO riwayat_pembaruan (id_user, aksi, keterangan) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_user, $aksi, $keterangan]);
}
?>