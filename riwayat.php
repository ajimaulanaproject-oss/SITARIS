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

// --- PROSES PEMBERSIHAN RIWAYAT ---
// KEAMANAN BERLAPIS: Pastikan hanya ADMIN yang bisa memproses hapus data
if (isset($_POST['hapus_riwayat']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $jumlah = $_POST['jumlah_hapus'];
    try {
        if ($jumlah == 'semua') {
            $pdo->query("DELETE FROM riwayat_pembaruan");
        } else {
            $jumlah_int = (int)$jumlah;
            // Menghapus N data terlama (berdasarkan waktu terlama / ASC)
            $pdo->query("DELETE FROM riwayat_pembaruan ORDER BY waktu ASC LIMIT $jumlah_int");
        }
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({ 
                        icon: 'success', 
                        title: 'Berhasil!', 
                        text: 'Riwayat pembaruan berhasil dibersihkan.', 
                        showConfirmButton: false, 
                        timer: 1500 
                    }).then(() => { 
                        window.location='riwayat.php'; 
                    });
                });
              </script>";
    } catch (Exception $e) {
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({ icon: 'error', title: 'Oops...', text: 'Gagal menghapus riwayat!' });
                });
              </script>";
    }
}
// ----------------------------------

// Mengambil data riwayat digabung dengan nama user
$query = "SELECT r.*, u.username 
          FROM riwayat_pembaruan r 
          JOIN users u ON r.id_user = u.id 
          ORDER BY r.waktu DESC";
$stmt = $pdo->query($query);
$riwayat_list = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pembaruan - SITARIS</title>
    <link rel="icon" href="assets/img/logositaris.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS UNTUK DATATABLES & SWEETALERT -->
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
        .header-title { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;}
        
        /* Tombol Aksi */
        .btn-cetak { background: var(--primary); color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 500; display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; }
        .btn-cetak:hover { background: var(--primary-hover); transform: translateY(-1px); }
        .btn-hapus { background: #fef2f2; color: #ef4444; border: 1px solid #fecaca; padding: 9px 15px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; transition: 0.3s; display: flex; align-items: center; gap: 8px; }
        .btn-hapus:hover { background: #ef4444; color: white; }
        .select-hapus { padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; outline: none; font-family: 'Inter', sans-serif; cursor: pointer;}
        .form-aksi-hapus { display: flex; gap: 10px; align-items: center; }

        /* Table Styles */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border-bottom: 1px solid #f1f5f9; padding: 15px; text-align: left; }
        th { background: #f8fafc; color: var(--text-muted); font-size: 12px; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; }
        td { font-size: 14px; color: #475569; }
        tr:hover td { background-color: #f8fafc; }
        
        .badge { padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; display: inline-block; letter-spacing: 0.5px; }
        .bg-green { background: #dcfce7; color: #166534; }
        .bg-orange { background: #fef3c7; color: #92400e; }
        .bg-red { background: #fee2e2; color: #991b1b; }
        .bg-blue { background: #e0f2fe; color: #0284c7; }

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
            <h1>Riwayat Pembaruan</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            
            <div class="section-box">
                <div class="header-title">
                    <div>
                        <h2 style="margin:0; font-size: 18px; color: var(--text-dark);"> Audit Trail (Catatan Aktivitas)</h2>
                        <p style="margin:5px 0 0 0; color: #64748b; font-size: 14px;">Merekam setiap aktivitas pengguna saat menambah, mengubah, atau menghapus data sistem.</p>
                    </div>
                    
                    <!-- TOMBOL CETAK & BERSILHKAN RIWAYAT -->
                    <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                        <a href="cetak_riwayat.php" target="_blank" class="btn-cetak"><i class="fas fa-print"></i> Cetak PDF</a>
                        
                        <!-- UI KEAMANAN: TOMBOL HAPUS HANYA MUNCUL JIKA ROLE ADALAH ADMIN -->
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <form id="formHapusRiwayat" method="POST" class="form-aksi-hapus">
                            <select name="jumlah_hapus" class="select-hapus">
                                <option value="10">Hapus 10 Terlama</option>
                                <option value="20">Hapus 20 Terlama</option>
                                <option value="50">Hapus 50 Terlama</option>
                                <option value="semua">Hapus Semua Data</option>
                            </select>
                            <button type="button" onclick="konfirmasiHapusRiwayat()" class="btn-hapus"><i class="fas fa-trash-alt"></i> Bersihkan</button>
                        </form>
                        <?php endif; ?>
                        
                    </div>
                </div>

                <table id="tabelRiwayat" class="display">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="15%">Waktu Aktivitas</th>
                            <th width="15%">Pengguna</th>
                            <th width="15%">Aksi</th>
                            <th width="50%">Keterangan Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        if (count($riwayat_list) > 0): 
                            foreach ($riwayat_list as $row): 
                                
                                // Trik agar warna badge berubah sesuai aksi
                                $aksi_teks = strtoupper($row['aksi']);
                                $badge_class = 'bg-blue'; // Default biru
                                if (strpos($aksi_teks, 'TAMBAH') !== false) {
                                    $badge_class = 'bg-green';
                                } elseif (strpos($aksi_teks, 'HAPUS') !== false || strpos($aksi_teks, 'DELETE') !== false) {
                                    $badge_class = 'bg-red';
                                } elseif (strpos($aksi_teks, 'UBAH') !== false || strpos($aksi_teks, 'EDIT') !== false) {
                                    $badge_class = 'bg-orange';
                                }
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= date('d M Y, H:i', strtotime($row['waktu'])); ?></td>
                            <td><i class="fas fa-user-circle" style="color:#94a3b8; margin-right:5px;"></i> <strong><?= htmlspecialchars($row['username']); ?></strong></td>
                            <td><span class="badge <?= $badge_class; ?>"><?= htmlspecialchars($row['aksi']); ?></span></td>
                            <td><?= htmlspecialchars($row['keterangan']); ?></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

        </main>

        <footer class="footer">
            &copy; <?= date('Y'); ?> <strong>SITARIS</strong> - <?= htmlspecialchars($nama_sekolah); ?> - 
            <strong><a href="https://instagram.com/am__project_" target="_blank" style="color: #2563eb; text-decoration: none;">AM Project</a></strong>
        </footer>
    </div>

    <!-- SCRIPT JQUERY & DATATABLES -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <!-- INISIALISASI DATATABLES & SWEETALERT BERSILHKAN -->
    <script>
        $(document).ready(function() {
            $('#tabelRiwayat').DataTable({
                "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "Semua"]], 
                "order": [[ 0, "asc" ]], 
                "language": {
                    "lengthMenu": "Tampilkan _MENU_ data",
                    "zeroRecords": "Belum ada riwayat aktivitas yang tercatat.",
                    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ riwayat",
                    "infoEmpty": "Menampilkan 0 sampai 0 dari 0 riwayat",
                    "infoFiltered": "(difilter dari _MAX_ total data)",
                    "search": "Cari jejak:",
                    "paginate": { "first": "Pertama", "last": "Terakhir", "next": "Selanjutnya", "previous": "Sebelumnya" }
                }
            });
        });

        // FUNGSI KONFIRMASI HAPUS RIWAYAT
        function konfirmasiHapusRiwayat() {
            var select = document.querySelector('select[name="jumlah_hapus"]');
            var teks = select.options[select.selectedIndex].text;
            
            Swal.fire({
                title: 'Bersihkan Riwayat?',
                html: "Anda akan mengeksekusi: <strong>" + teks + "</strong>.<br>Aksi ini tidak dapat dibatalkan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fas fa-trash"></i> Ya, bersihkan!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    var form = document.getElementById('formHapusRiwayat');
                    // Buat input tersembunyi agar PHP mendeteksi proses hapus
                    var inputHapus = document.createElement('input');
                    inputHapus.type = 'hidden';
                    inputHapus.name = 'hapus_riwayat';
                    inputHapus.value = '1';
                    form.appendChild(inputHapus);
                    form.submit();
                }
            });
        }

        // SCRIPT DROPDOWN SIDEBAR
        var menuInventaris = document.getElementById('menuInventaris');
        if (menuInventaris) {
            menuInventaris.addEventListener('click', function(e) {
                e.preventDefault(); 
                var submenu = document.getElementById('submenuInventaris');
                var arrow = document.getElementById('arrowInventaris');
                submenu.classList.toggle('open');
                if(submenu.classList.contains('open')) {
                    arrow.style.transform = 'rotate(180deg)';
                } else {
                    arrow.style.transform = 'rotate(0deg)';
                }
            });
        }
    </script>
</body>
</html>