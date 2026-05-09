<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
include 'config/db.php';

// Cek apakah ada ID peminjaman yang dikirim
if (!isset($_GET['id'])) {
    header("Location: data_peminjaman.php");
    exit();
}
$id_peminjaman = $_GET['id'];

// Ambil profil sekolah untuk sidebar
$stmt_sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1");
$sekolah = $stmt_sekolah->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari';

// Ambil data detail peminjaman yang akan dikembalikan
$query = "SELECT p.*, d.kode_barang, d.nama_barang 
          FROM peminjaman p 
          JOIN inventaris_detail d ON p.id_inventaris_detail = d.id 
          WHERE p.id = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$id_peminjaman]);
$data_pinjam = $stmt->fetch();

// Jika data tidak ditemukan atau sudah dikembalikan
if (!$data_pinjam || $data_pinjam['status_peminjaman'] == 'Selesai') {
    echo "<script>alert('Data tidak valid atau barang sudah dikembalikan!'); window.location.href='data_peminjaman.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian Barang - SITARIS</title>
    <link rel="icon" href="assets/img/logositaris.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Base Styles (Sama dengan form sebelumnya) */
        :root { --primary: #2563eb; --primary-hover: #1d4ed8; --sidebar-bg: #0f172a; --sidebar-hover: #1e293b; --bg-light: #f8fafc; --text-dark: #1e293b; --text-muted: #64748b; }
        body { display: flex; margin: 0; font-family: 'Inter', sans-serif; background: var(--bg-light); color: var(--text-dark); }
        .sidebar { width: 260px; height: 100vh; background: var(--sidebar-bg); color: #f1f5f9; display: flex; flex-direction: column; position: fixed; z-index: 100; }
        .sidebar-header { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.05); background: rgba(0,0,0,0.2); }
        .sidebar-header h2 { margin: 0; font-size: 26px; font-weight: 800; color: #38bdf8; letter-spacing: 1px; }
        .sidebar-header p { margin: 5px 0 0 0; font-size: 11px; color: #94a3b8; letter-spacing: 1.5px; }
        .sidebar ul { list-style: none; padding: 15px 0; margin: 0; flex: 1; overflow-y: auto; }
        .sidebar li a { display: flex; align-items: center; padding: 14px 25px; color: #cbd5e1; text-decoration: none; font-size: 14px; font-weight: 500; }
        .sidebar li a i { width: 20px; margin-right: 15px; font-size: 16px; text-align: center; color: #64748b; }
        .sidebar li a:hover, .sidebar li a.active { background: var(--sidebar-hover); color: #fff; border-right: 4px solid var(--primary); }
        .sidebar li a:hover i, .sidebar li a.active i { color: #38bdf8; }
        .logout-container { padding: 20px; border-top: 1px solid rgba(255,255,255,0.05); }
        .btn-logout { display: flex; align-items: center; justify-content: center; background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 12px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; border: 1px solid rgba(239, 68, 68, 0.2); }
        .main-wrapper { margin-left: 260px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
        .top-header { background: white; padding: 20px 35px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .user-profile { display: flex; align-items: center; gap: 12px; padding: 6px 15px; background: #f1f5f9; border-radius: 30px; }
        .user-avatar { width: 32px; height: 32px; background: var(--primary); color: white; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-weight: bold; font-size: 14px; }
        .content { padding: 35px; flex: 1; }
        .section-box { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; max-width: 600px; margin: 0 auto; }
        .section-header { display: flex; align-items: center; margin-bottom: 20px; font-size: 18px; font-weight: 600; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: 600; font-size: 14px; margin-bottom: 8px; color: var(--text-dark); }
        select, input, textarea { width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px; box-sizing: border-box; font-family: 'Inter', sans-serif; font-size: 14px; background-color: #f8fafc; }
        select:focus, input:focus, textarea:focus { border-color: var(--primary); outline: none; background-color: #fff; }
        
        .btn-submit { background-color: #10b981; color: white; padding: 12px 20px; border: none; border-radius: 8px; cursor: pointer; width: 100%; font-weight: 600; font-size: 15px; display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 10px; transition: 0.3s;}
        .btn-submit:hover { background-color: #059669; }
        
        .info-box { background-color: #f1f5f9; border-left: 4px solid var(--primary); padding: 15px; margin-bottom: 25px; border-radius: 4px; font-size: 14px; line-height: 1.5; }
        .info-box strong { color: var(--text-dark); }
    </style>
</head>
<body>
    <!-- DETEKSI HALAMAN AKTIF OTOMATIS -->
    <?php 
        $current_page = basename($_SERVER['PHP_SELF']); 
        // Cek apakah halaman saat ini ada di dalam kelompok menu Inventaris
        $is_inventaris_active = in_array($current_page, ['data_inventaris.php', 'input_inventaris.php', 'data_opname.php', 'form_opname.php', 'stok_barang.php']);
    ?>

    <!-- SIDEBAR -->
    <?php include 'sidebar.php'; ?>

    <div class="main-wrapper">
        <header class="top-header">
            <h1>Sirkulasi Barang</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            <div class="section-box">
                <div class="section-header">
                    <i class="fas fa-undo" style="color:#10b981; margin-right:10px;"></i> Form Pengembalian Barang
                </div>
                
                <div class="info-box">
                    <strong>Peminjam:</strong> <?= htmlspecialchars($data_pinjam['nama_peminjam']); ?><br>
                    <strong>Barang:</strong> <?= htmlspecialchars($data_pinjam['kode_barang']) ?> - <?= htmlspecialchars($data_pinjam['nama_barang']) ?><br>
                    <strong>Tgl Pinjam:</strong> <?= date('d M Y', strtotime($data_pinjam['tgl_pinjam'])); ?>
                </div>

                <form action="proses_pengembalian.php" method="POST">
                    <!-- Kirim ID tersembunyi -->
                    <input type="hidden" name="id_peminjaman" value="<?= $data_pinjam['id']; ?>">
                    <input type="hidden" name="id_inventaris_detail" value="<?= $data_pinjam['id_inventaris_detail']; ?>">
                    <input type="hidden" name="nama_peminjam" value="<?= $data_pinjam['nama_peminjam']; ?>">

                    <div class="form-group">
                        <label>Tanggal Dikembalikan Aktual <span style="color:red">*</span></label>
                        <!-- Default diisi tanggal hari ini -->
                        <input type="date" name="tgl_kembali_aktual" value="<?= date('Y-m-d'); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Kondisi Barang Saat Dikembalikan <span style="color:red">*</span></label>
                        <select name="kondisi_saat_kembali" required>
                            <option value="Bagus">Bagus</option>
                            <option value="Rusak Ringan">Rusak Ringan</option>
                            <option value="Rusak Berat">Rusak Berat</option>
                        </select>
                        <p style="font-size: 12px; color: #64748b; margin-top: 5px;">*Kondisi ini akan memperbarui status kondisi di master data barang.</p>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="fas fa-check-circle"></i> Selesaikan Pengembalian
                    </button>
                    
                    <a href="data_peminjaman.php" style="display:block; text-align:center; margin-top:15px; text-decoration:none; color:#64748b; font-size: 14px; font-weight: 500;">
                        Batal
                    </a>
                </form>
            </div>
        </main>
    </div>
</body>
</html>