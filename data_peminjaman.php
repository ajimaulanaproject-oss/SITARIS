<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
include 'config/db.php';

// Ambil profil sekolah untuk sidebar dan footer
$stmt_sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1");
$sekolah = $stmt_sekolah->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari';

// --- PROSES PEMBERSIHAN RIWAYAT PEMINJAMAN ---
// KEAMANAN: Pastikan hanya ADMIN yang bisa memproses hapus data
if (isset($_POST['hapus_riwayat_peminjaman']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $jumlah = $_POST['jumlah_hapus'];
    try {
        if ($jumlah == 'semua') {
            // HANYA menghapus riwayat yang statusnya sudah 'Selesai'
            $pdo->query("DELETE FROM peminjaman WHERE status_peminjaman = 'Selesai'");
        } else {
            $jumlah_int = (int)$jumlah;
            // Menghapus N data terlama yang sudah 'Selesai' (berdasarkan tanggal kembali aktual)
            $pdo->query("DELETE FROM peminjaman WHERE status_peminjaman = 'Selesai' ORDER BY tgl_kembali_aktual ASC LIMIT $jumlah_int");
        }
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({ 
                        icon: 'success', 
                        title: 'Berhasil!', 
                        text: 'Riwayat peminjaman yang sudah selesai berhasil dibersihkan.', 
                        showConfirmButton: false, 
                        timer: 2000 
                    }).then(() => { 
                        window.location='data_peminjaman.php'; 
                    });
                });
              </script>";
    } catch (Exception $e) {
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({ icon: 'error', title: 'Oops...', text: 'Gagal menghapus riwayat peminjaman!' });
                });
              </script>";
    }
}
// ---------------------------------------------

// Mengambil data arsip peminjaman beserta relasinya
$query = "SELECT p.*, d.kode_barang, d.nama_barang, u.username 
          FROM peminjaman p 
          JOIN inventaris_detail d ON p.id_inventaris_detail = d.id 
          JOIN users u ON p.id_user = u.id 
          ORDER BY p.status_peminjaman ASC, p.tgl_pinjam DESC"; 
          // Diurutkan agar yang berstatus "Dipinjam" (huruf D) muncul di atas "Selesai" (huruf S)
$stmt = $pdo->query($query);
$peminjaman_list = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Peminjaman - SITARIS</title>
    <link rel="icon" href="assets/img/logositaris.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS UNTUK DATATABLES -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* Base Styles dari Dashboard */
        :root { --primary: #2563eb; --primary-hover: #1d4ed8; --sidebar-bg: #0f172a; --sidebar-hover: #1e293b; --bg-light: #f8fafc; --text-dark: #1e293b; --text-muted: #64748b; }
        body { display: flex; margin: 0; font-family: 'Inter', sans-serif; background: var(--bg-light); color: var(--text-dark); }
        
        /* Sidebar Styles */
        .sidebar { width: 260px; height: 100vh; background: var(--sidebar-bg); color: #f1f5f9; display: flex; flex-direction: column; position: fixed; transition: all 0.3s; z-index: 100; }
        .sidebar-header { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.05); background: rgba(0,0,0,0.2); }
        .sidebar-header h2 { margin: 0; font-size: 26px; font-weight: 800; color: #38bdf8; letter-spacing: 1px; }
        .sidebar-header p { margin: 5px 0 0 0; font-size: 11px; color: #94a3b8; letter-spacing: 1.5px; }
        .sidebar ul { list-style: none; padding: 15px 0; margin: 0; flex: 1; overflow-y: auto; }
        .sidebar li { margin-bottom: 2px; }
        .sidebar li a { display: flex; align-items: center; padding: 14px 25px; color: #cbd5e1; text-decoration: none; font-size: 14px; font-weight: 500; transition: all 0.2s ease; }
        .sidebar li a i { width: 20px; margin-right: 15px; font-size: 16px; text-align: center; color: #64748b; transition: all 0.2s ease; }
        .sidebar li a:hover, .sidebar li a.active { background: var(--sidebar-hover); color: #fff; border-right: 4px solid var(--primary); }
        .sidebar li a:hover i, .sidebar li a.active i { color: #38bdf8; }
        
        /* Submenu */
        .has-submenu .arrow { margin-left: auto; margin-right: 0; font-size: 12px; transition: transform 0.3s; }
        .submenu { display: none; background: #0b1121; padding: 5px 0; }
        .submenu.open { display: block; }
        .submenu li a { padding: 10px 25px 10px 60px; font-size: 13px; color: #94a3b8; }
        .submenu li a:hover, .submenu li a.active { background: transparent; color: #38bdf8; border-right: none; }
        .submenu li a i { font-size: 12px; width: 15px; margin-right: 10px; }
        
        .logout-container { padding: 20px; border-top: 1px solid rgba(255,255,255,0.05); }
        .btn-logout { display: flex; align-items: center; justify-content: center; background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 12px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; transition: 0.3s; border: 1px solid rgba(239, 68, 68, 0.2); }
        .btn-logout:hover { background: #ef4444; color: white; }
        .btn-logout i { margin-right: 8px; }

        /* Wrapper & Header */
        .main-wrapper { margin-left: 260px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
        .top-header { background: white; padding: 20px 35px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .top-header h1 { margin: 0; color: var(--text-dark); font-size: 20px; font-weight: 600; }
        .user-profile { display: flex; align-items: center; gap: 12px; padding: 6px 15px; background: #f1f5f9; border-radius: 30px; }
        .user-avatar { width: 32px; height: 32px; background: var(--primary); color: white; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-weight: bold; font-size: 14px; }
        .user-name { font-weight: 500; font-size: 14px; color: var(--text-dark); }

        /* Content Area */
        .content { padding: 35px; flex: 1; }
        .section-box { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; }
        .header-title { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        
        /* Tombol Aksi & Hapus */
        .btn-tambah { background-color: var(--primary); color: white; padding: 10px 15px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 13px; transition: 0.3s; display: inline-flex; align-items: center; gap: 6px;}
        .btn-tambah:hover { background-color: var(--primary-hover); transform: translateY(-1px);}
        .btn-hapus { background: #fef2f2; color: #ef4444; border: 1px solid #fecaca; padding: 9px 15px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; transition: 0.3s; display: flex; align-items: center; gap: 8px; }
        .btn-hapus:hover { background: #ef4444; color: white; }
        .select-hapus { padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; outline: none; font-family: 'Inter', sans-serif; cursor: pointer;}
        .form-aksi-hapus { display: flex; gap: 10px; align-items: center; margin: 0; }
        .action-group { display: flex; gap: 15px; align-items: center; flex-wrap: wrap; }

        /* Table Styles */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border-bottom: 1px solid #f1f5f9; padding: 15px; text-align: left; vertical-align: middle; }
        th { background: #f8fafc; color: var(--text-muted); font-size: 12px; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; }
        td { font-size: 14px; color: #475569; }
        tr:hover td { background-color: #f8fafc; }
        
        .badge { padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; display: inline-block; letter-spacing: 0.5px; }
        .bg-green { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .bg-orange { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        
        .btn-kembali { background-color: #10b981; color: white; padding: 6px 12px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 12px; transition: 0.3s; display: inline-block; }
        .btn-kembali:hover { background-color: #059669; }

        /* Footer */
        .footer { background: white; padding: 20px 35px; text-align: center; border-top: 1px solid #e2e8f0; color: var(--text-muted); font-size: 13px; }

        /* DataTables Custom */
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter { margin-bottom: 25px; }
        .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate { margin-top: 25px; padding-top: 0; }
        .dataTables_wrapper .dataTables_length select, .dataTables_wrapper .dataTables_filter input { border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px 10px; outline: none; font-family: 'Inter', sans-serif; margin-left: 8px; }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current { background: var(--primary) !important; color: white !important; border: none; border-radius: 6px; }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover { background: var(--primary-hover) !important; color: white !important; border: none; }
    </style>
</head>
<body>

    <!-- DETEKSI HALAMAN AKTIF OTOMATIS -->
    <?php 
        $current_page = basename($_SERVER['PHP_SELF']); 
        $is_inventaris_active = in_array($current_page, ['data_inventaris.php', 'input_inventaris.php', 'data_opname.php', 'form_opname.php', 'stok_barang.php']);
    ?>

    <!-- SIDEBAR -->
    <?php include 'sidebar.php'; ?>

    <!-- KONTEN UTAMA -->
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
                <div class="header-title">
                    <div>
                        <h2 style="margin:0; font-size: 18px; color: var(--text-dark);"><i class="fas fa-handshake" style="color: var(--primary); margin-right:8px;"></i> Data Peminjaman Barang</h2>
                        <p style="margin:5px 0 0 0; color: #64748b; font-size: 14px;">Catatan sirkulasi barang yang sedang dipinjam atau telah dikembalikan.</p>
                    </div>
                    
                    <div class="action-group">
                        <a href="form_peminjaman.php" class="btn-tambah"><i class="fas fa-plus"></i> Pinjam Barang Baru</a>
                        
                        <!-- TOMBOL HAPUS HANYA MUNCUL JIKA ROLE ADALAH ADMIN -->
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <form id="formHapusPeminjaman" method="POST" class="form-aksi-hapus">
                            <select name="jumlah_hapus" class="select-hapus">
                                <option value="10">Hapus 10 Selesai</option>
                                <option value="20">Hapus 20 Selesai</option>
                                <option value="50">Hapus 50 Selesai</option>
                                <option value="semua">Hapus Semua (Selesai)</option>
                            </select>
                            <button type="button" onclick="konfirmasiHapusPeminjaman()" class="btn-hapus"><i class="fas fa-trash-alt"></i> Bersihkan</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>

                <table id="tabelPeminjaman" class="display">
                    <thead>
                        <tr>
                            <th width="15%">Tgl Pinjam</th>
                            <th width="20%">Nama Peminjam</th>
                            <th width="20%">Barang</th>
                            <th width="15%">Rencana Kembali</th>
                            <th width="15%">Status</th>
                            <th width="15%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($peminjaman_list) > 0): 
                            foreach ($peminjaman_list as $row): 
                        ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($row['tgl_pinjam'])); ?></td>
                            <td>
                                <strong><?= htmlspecialchars($row['nama_peminjam']); ?></strong><br>
                                <span style="font-size: 12px; color: #64748b;"><i class="fas fa-info-circle"></i> <?= htmlspecialchars($row['keperluan']); ?></span>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($row['kode_barang']); ?></strong><br>
                                <?= htmlspecialchars($row['nama_barang']); ?>
                            </td>
                            <td>
                                <?= date('d M Y', strtotime($row['tgl_kembali_rencana'])); ?>
                            </td>
                            <td>
                                <?php if($row['status_peminjaman'] == 'Dipinjam'): ?>
                                    <span class="badge bg-orange"><i class="fas fa-clock"></i> Dipinjam</span>
                                <?php else: ?>
                                    <span class="badge bg-green"><i class="fas fa-check"></i> Selesai</span>
                                    <div style="font-size: 11px; margin-top:4px; color:#64748b;">
                                        Tgl: <?= date('d/m/Y', strtotime($row['tgl_kembali_aktual'])); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($row['status_peminjaman'] == 'Dipinjam'): ?>
                                    <a href="form_pengembalian.php?id=<?= $row['id'] ?>" class="btn-kembali">
                                        <i class="fas fa-undo"></i> Kembalikan
                                    </a>
                                <?php else: ?>
                                    <span style="color:#94a3b8; font-style:italic; font-size:13px;">Tuntas</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </main>

        <footer class="footer">
            &copy; <?= date('Y'); ?> <strong>SITARIS</strong> - <?= htmlspecialchars($nama_sekolah); ?> - <strong>AM Project</strong>
        </footer>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#tabelPeminjaman').DataTable({
                "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "Semua"]],
                "language": {
                    "lengthMenu": "Tampilkan _MENU_ data",
                    "zeroRecords": "Belum ada riwayat peminjaman.",
                    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    "infoEmpty": "Menampilkan 0 sampai 0 dari 0 data",
                    "infoFiltered": "(difilter dari _MAX_ total data)",
                    "search": "Cari data:",
                    "paginate": { "first": "Pertama", "last": "Terakhir", "next": "Selanjutnya", "previous": "Sebelumnya" }
                }
            });
        });

        // FUNGSI KONFIRMASI HAPUS PEMINJAMAN (HANYA YANG SELESAI)
        function konfirmasiHapusPeminjaman() {
            var select = document.querySelector('select[name="jumlah_hapus"]');
            var teks = select.options[select.selectedIndex].text;
            
            Swal.fire({
                title: 'Bersihkan Riwayat?',
                html: "Anda akan mengeksekusi: <strong>" + teks + "</strong>.<br>Hanya peminjaman berstatus <b>Selesai</b> yang akan dihapus.<br>Aksi ini tidak dapat dibatalkan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fas fa-trash"></i> Ya, bersihkan!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    var form = document.getElementById('formHapusPeminjaman');
                    var inputHapus = document.createElement('input');
                    inputHapus.type = 'hidden';
                    inputHapus.name = 'hapus_riwayat_peminjaman';
                    inputHapus.value = '1';
                    form.appendChild(inputHapus);
                    form.submit();
                }
            });
        }

        // SCRIPT DROPDOWN SIDEBAR
        document.getElementById('menuInventaris').addEventListener('click', function(e) {
            e.preventDefault(); 
            var submenu = document.getElementById('submenuInventaris');
            var arrow = document.getElementById('arrowInventaris');
            submenu.classList.toggle('open');
            arrow.style.transform = submenu.classList.contains('open') ? 'rotate(180deg)' : 'rotate(0deg)';
        });
    </script>

    <?php if (isset($_SESSION['success_message'])): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true,
                icon: 'success', title: '<?= $_SESSION['success_message']; ?>'
            });
        });
    </script>
    <?php unset($_SESSION['success_message']); endif; ?>

</body>
</html>