<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
include 'config/db.php';

// Pastikan data dikirim melalui metode POST (dari form)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Tangkap data dari form pemutihan
    $id_inventaris_detail = $_POST['id_inventaris_detail'] ?? '';
    $tgl_pemutihan = $_POST['tgl_pemutihan'] ?? date('Y-m-d');
    $alasan = $_POST['alasan'] ?? '';
    $keterangan = $_POST['keterangan'] ?? '';
    $id_user = $_SESSION['user_id'];

    // Validasi sederhana
    if (!empty($id_inventaris_detail) && !empty($alasan)) {
        try {
            // Gunakan Transaction agar jika salah satu gagal, semuanya dibatalkan (aman untuk database)
            $pdo->beginTransaction();

            // --- AMBIL NAMA BARANG DULU UNTUK BUKTI RIWAYAT ---
            $stmt_brg = $pdo->prepare("SELECT kode_barang, nama_barang FROM inventaris_detail WHERE id = ?");
            $stmt_brg->execute([$id_inventaris_detail]);
            $brg = $stmt_brg->fetch();
            $nama_barang_riwayat = $brg ? $brg['nama_barang'] . " (" . $brg['kode_barang'] . ")" : "ID-" . $id_inventaris_detail;
            // --------------------------------------------------

            // 1. Masukkan data ke tabel pemutihan
            $stmt = $pdo->prepare("INSERT INTO pemutihan (id_inventaris_detail, id_user, tgl_pemutihan, alasan, keterangan) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id_inventaris_detail, $id_user, $tgl_pemutihan, $alasan, $keterangan]);

            // 2. Update status barang di tabel inventaris_detail menjadi 'Pemutihan'
            $stmt_update = $pdo->prepare("UPDATE inventaris_detail SET status_ketersediaan = 'Pemutihan' WHERE id = ?");
            $stmt_update->execute([$id_inventaris_detail]);

            // --- KAMERA CCTV: REKAM RIWAYAT PEMUTIHAN ---
            $keterangan_riwayat = "Memutihkan aset: " . $nama_barang_riwayat . " dengan alasan: " . $alasan;
            $riwayat = $pdo->prepare("INSERT INTO riwayat_pembaruan (id_user, aksi, keterangan, waktu) VALUES (?, 'HAPUS DATA', ?, NOW())");
            $riwayat->execute([$id_user, $keterangan_riwayat]);
            // --------------------------------------------

            // Jika semua proses di atas berhasil, simpan permanen
            $pdo->commit();

            // Tampilkan pesan sukses dengan SweetAlert dan kembali ke halaman data pemutihan
            echo "<!DOCTYPE html>
                  <html>
                  <head>
                      <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
                  </head>
                  <body>
                      <script>
                          document.addEventListener('DOMContentLoaded', function() {
                              Swal.fire({ 
                                  icon: 'success', 
                                  title: 'Berhasil!', 
                                  text: 'Aset berhasil diputihkan dan dihapus dari stok.',
                                  showConfirmButton: false,
                                  timer: 1500
                              }).then(() => { 
                                  window.location.href = 'data_pemutihan.php'; 
                              });
                          });
                      </script>
                  </body>
                  </html>";

        } catch (Exception $e) {
            // Jika terjadi error database, batalkan semua proses
            $pdo->rollBack();
            echo "<script>
                    alert('Gagal memproses pemutihan: " . addslashes($e->getMessage()) . "');
                    window.history.back();
                  </script>";
        }
    } else {
        echo "<script>
                alert('Data tidak lengkap! Pastikan barang dan alasan sudah diisi.');
                window.history.back();
              </script>";
    }
} else {
    // Jika ada yang mencoba mengakses file ini langsung dari URL tanpa mengisi form
    header("Location: data_pemutihan.php");
    exit();
}
?>