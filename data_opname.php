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

// Mengambil data arsip stock opname beserta relasinya
$query = "SELECT so.*, d.kode_barang, d.nama_barang, r.nama_ruangan, u.username 
          FROM stock_opname so 
          JOIN inventaris_detail d ON so.id_inventaris_detail = d.id 
          LEFT JOIN ruangan r ON so.id_ruangan_ditemukan = r.id 
          JOIN users u ON so.id_user = u.id 
          ORDER BY so.created_at DESC"; 
$stmt = $pdo->query($query);
$opname_list = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arsip Stock Opname - SITARIS</title>
    <link rel="icon" href="assets/img/logositaris.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS UNTUK DATATABLES -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    
    <!-- TAMBAHAN SCRIPT SWEETALERT -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* Base Styles dari Dashboard */
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --sidebar-bg: #0f172a;
            --sidebar-hover: #1e293b;
            --bg-light: #f8fafc;
            --text-dark: #1e293b;
            --text-muted: #64748b;
        }

        body { 
            display: flex; 
            margin: 0; 
            font-family: 'Inter', sans-serif; 
            background: var(--bg-light); 
            color: var(--text-dark);
        }
        
        /* ---------------- Sidebar Styles ---------------- */
        .sidebar { 
            width: 260px; 
            height: 100vh; 
            background: var(--sidebar-bg); 
            color: #f1f5f9; 
            display: flex;
            flex-direction: column;
            position: fixed;
            transition: all 0.3s;
            z-index: 100;
        }
        
        .sidebar-header {
            padding: 30px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            background: rgba(0,0,0,0.2);
        }
        
        .sidebar-header h2 { 
            margin: 0; 
            font-size: 26px; 
            font-weight: 800;
            color: #38bdf8;
            letter-spacing: 1px;
        }
        
        .sidebar-header p {
            margin: 5px 0 0 0;
            font-size: 11px;
            color: #94a3b8;
            letter-spacing: 1.5px;
        }

        .sidebar ul { 
            list-style: none; 
            padding: 15px 0; 
            margin: 0; 
            flex: 1; 
            overflow-y: auto;
        }
        
        .sidebar li { margin-bottom: 2px; }

        .sidebar li a { 
            display: flex; 
            align-items: center;
            padding: 14px 25px; 
            color: #cbd5e1; 
            text-decoration: none; 
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .sidebar li a i {
            width: 20px;
            margin-right: 15px;
            font-size: 16px;
            text-align: center;
            color: #64748b;
            transition: all 0.2s ease;
        }
        
        .sidebar li a:hover, .sidebar li a.active { 
            background: var(--sidebar-hover); 
            color: #fff; 
            border-right: 4px solid var(--primary);
        }

        .sidebar li a:hover i, .sidebar li a.active i { color: #38bdf8; }

        /* Submenu Styles */
        .has-submenu .arrow {
            margin-left: auto;
            margin-right: 0;
            font-size: 12px;
            transition: transform 0.3s;
        }
        
        .submenu { display: none; background: #0b1121; padding: 5px 0; }
        .submenu.open { display: block; }

        .submenu li a { padding: 10px 25px 10px 60px; font-size: 13px; color: #94a3b8; }
        .submenu li a:hover, .submenu li a.active { background: transparent; color: #38bdf8; border-right: none; }
        .submenu li a i { font-size: 12px; width: 15px; margin-right: 10px; }

        .logout-container { padding: 20px; border-top: 1px solid rgba(255,255,255,0.05); }

        .btn-logout { 
            display: flex; align-items: center; justify-content: center;
            background: rgba(239, 68, 68, 0.1); color: #ef4444; 
            padding: 12px; border-radius: 8px; text-decoration: none;
            font-weight: 600; font-size: 14px; transition: 0.3s;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        .btn-logout:hover { background: #ef4444; color: white; }
        .btn-logout i { margin-right: 8px; }

        /* ---------------- Wrapper & Header ---------------- */
        .main-wrapper { 
            margin-left: 260px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; 
        }

        .top-header { 
            background: white; padding: 20px 35px; display: flex; 
            justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        
        .top-header h1 { margin: 0; color: var(--text-dark); font-size: 20px; font-weight: 600; }
        
        .user-profile { 
            display: flex; align-items: center; gap: 12px; padding: 6px 15px;
            background: #f1f5f9; border-radius: 30px;
        }

        .user-avatar {
            width: 32px; height: 32px; background: var(--primary); color: white;
            border-radius: 50%; display: flex; justify-content: center; align-items: center;
            font-weight: bold; font-size: 14px;
        }

        .user-name { font-weight: 500; font-size: 14px; color: var(--text-dark); }

        /* ---------------- Content Area ---------------- */
        .content { padding: 35px; flex: 1; }

        .section-box { 
            background: white; padding: 30px; border-radius: 12px; 
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;
        }

        .header-title { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .btn-tambah { background-color: var(--primary); color: white; padding: 10px 15px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 13px; transition: 0.3s; }
        .btn-tambah:hover { background-color: var(--primary-hover); }
        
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

        /* Footer */
        .footer {
            background: white; padding: 20px 35px; text-align: center;
            border-top: 1px solid #e2e8f0; color: var(--text-muted); font-size: 13px;
        }

        /* Penyesuaian Style DataTables agar menyatu dengan tema dan lebih lega */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 25px; /* Memberi jarak ke bawah dengan tabel */
        }
        
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            margin-top: 25px; /* Memberi jarak ke atas dengan tabel */
            padding-top: 0;
        }

        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 6px 10px;
            outline: none;
            font-family: 'Inter', sans-serif;
            margin-left: 8px;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: var(--primary) !important;
            color: white !important;
            border: none;
            border-radius: 6px;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: var(--primary-hover) !important;
            color: white !important;
            border: none;
        }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <?php include 'sidebar.php'; ?>

    <!-- KONTEN UTAMA -->
    <div class="main-wrapper">
        
        <header class="top-header">
            <h1>Stock Opname</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            
            <div class="section-box">
                <div class="header-title">
                    <div>
                        <h2 style="margin:0; font-size: 18px; color: var(--text-dark);"> Arsip Hasil Stock Opname</h2>
                        <p style="margin:5px 0 0 0; color: #64748b; font-size: 14px;">Catatan riwayat pengecekan fisik barang secara berkala.</p>
                    </div>
                    <a href="form_opname.php" class="btn-tambah"><i class="fas fa-plus"></i> Input Opname Baru</a>
                </div>

                <table id="tabelOpname" class="display">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="12%">Tanggal Cek</th>
                            <th width="20%">Barang (Kode - Nama)</th>
                            <th width="15%">Kondisi Ditemukan</th>
                            <th width="15%">Lokasi Ditemukan</th>
                            <th width="18%">Keterangan</th>
                            <th width="15%">Petugas Cek</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        if (count($opname_list) > 0): 
                            foreach ($opname_list as $row): 
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= date('d M Y', strtotime($row['tanggal_cek'])); ?></td>
                            <td>
                                <strong><?= htmlspecialchars($row['kode_barang']); ?></strong><br>
                                <span style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($row['nama_barang']); ?></span>
                            </td>
                            <td>
                                <?php 
                                    if($row['kondisi_ditemukan'] == 'Bagus') { echo '<span class="badge bg-green">Bagus</span>'; }
                                    elseif($row['kondisi_ditemukan'] == 'Rusak Ringan') { echo '<span class="badge bg-orange">Rusak Ringan</span>'; }
                                    else { echo '<span class="badge bg-red">Rusak Berat</span>'; }
                                ?>
                            </td>
                            <td><?= htmlspecialchars($row['nama_ruangan'] ?: 'Belum diset'); ?></td>
                            <td><?= htmlspecialchars($row['keterangan'] ?: '-'); ?></td>
                            <td><i class="fas fa-user-circle" style="color:#94a3b8; margin-right:5px;"></i> <?= htmlspecialchars($row['username']); ?></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

        </main>

        <footer class="footer">
            &copy; <?= date('Y'); ?> <strong>SITARIS</strong> - <?= htmlspecialchars($nama_sekolah); ?> - 
            <strong>
                <a href="https://instagram.com/am__project_" target="_blank" style="color: #2563eb; text-decoration: none;">
                    AM Project
                </a>
            </strong>
        </footer>

    </div>

    <!-- SCRIPT JQUERY & DATATABLES -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <!-- INISIALISASI DATATABLES -->
    <script>
        $(document).ready(function() {
            $('#tabelOpname').DataTable({
                "lengthMenu": [[10, 20, 50, -1], [10, 20, 50, "Semua"]], // Pilihan filter data
                "language": {
                    "lengthMenu": "Tampilkan _MENU_ data",
                    "zeroRecords": "Belum ada arsip stock opname.",
                    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    "infoEmpty": "Menampilkan 0 sampai 0 dari 0 data",
                    "infoFiltered": "(difilter dari _MAX_ total data)",
                    "search": "Cari data:",
                    "paginate": {
                        "first": "Pertama",
                        "last": "Terakhir",
                        "next": "Selanjutnya",
                        "previous": "Sebelumnya"
                    }
                }
            });
        });
    </script>

    <!-- SCRIPT UNTUK MENU DROPDOWN SIDEBAR -->
    <script>
        document.getElementById('menuInventaris').addEventListener('click', function(e) {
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
    </script>

    <!-- SCRIPT NOTIFIKASI SWEETALERT -->
    <?php if (isset($_SESSION['success_message'])): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer)
                    toast.addEventListener('mouseleave', Swal.resumeTimer)
                }
            });

            Toast.fire({
                icon: 'success',
                title: '<?= $_SESSION['success_message']; ?>'
            });
        });
    </script>
    <?php 
        unset($_SESSION['success_message']); 
    endif; 
    ?>

</body>
</html>