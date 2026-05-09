<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
include 'config/db.php';

// Ambil profil sekolah untuk footer
$stmt_sekolah = $pdo->query("SELECT * FROM sekolah LIMIT 1");
$sekolah = $stmt_sekolah->fetch();
$nama_sekolah = $sekolah ? $sekolah['nama_sekolah'] : 'SLB Negeri Sindangsari';

// 1. Proses Hapus Data
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    try {
        $hapus = $pdo->prepare("DELETE FROM ruangan WHERE id = ?");
        if ($hapus->execute([$id_hapus])) {
            echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Ruangan berhasil dihapus!', showConfirmButton: false, timer: 1500 }).then(() => { window.location='input_ruangan.php'; });
                    });
                  </script>";
        }
    } catch (PDOException $e) {
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Ruangan tidak bisa dihapus karena sedang digunakan pada data inventaris.' }).then(() => { window.location='input_ruangan.php'; });
                });
              </script>";
    }
}

// 2. Cek apakah sedang dalam mode Edit
$is_edit = false;
$edit_id = '';
$edit_nama = '';

if (isset($_GET['edit'])) {
    $is_edit = true;
    $edit_id = $_GET['edit'];
    $stmt_edit = $pdo->prepare("SELECT * FROM ruangan WHERE id = ?");
    $stmt_edit->execute([$edit_id]);
    $data_edit = $stmt_edit->fetch();
    
    if ($data_edit) {
        $edit_nama = $data_edit['nama_ruangan'];
    }
}

// 3. Proses Simpan (Insert Baru) & Update (Edit)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_ruangan = trim($_POST['nama_ruangan']);

    if (isset($_POST['tambah_ruangan'])) {
        $stmt = $pdo->prepare("INSERT INTO ruangan (nama_ruangan) VALUES (?)");
        if ($stmt->execute([$nama_ruangan])) {
            echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Ruangan berhasil ditambahkan!', showConfirmButton: false, timer: 1500 }).then(() => { window.location='input_ruangan.php'; });
                    });
                  </script>";
        }
    } elseif (isset($_POST['update_ruangan'])) {
        $id_update = $_POST['id_ruangan'];
        $stmt = $pdo->prepare("UPDATE ruangan SET nama_ruangan = ? WHERE id = ?");
        if ($stmt->execute([$nama_ruangan, $id_update])) {
            echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Ruangan berhasil diupdate!', showConfirmButton: false, timer: 1500 }).then(() => { window.location='input_ruangan.php'; });
                    });
                  </script>";
        }
    }
}

// Ambil data ruangan untuk ditampilkan di tabel
$ruangan_list = $pdo->query("SELECT * FROM ruangan ORDER BY id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Ruangan - SITARIS</title>
    <link rel="icon" href="assets/img/logositaris.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* Base Styles dari Template */
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --sidebar-bg: #0f172a;
            --sidebar-hover: #1e293b;
            --bg-light: #f8fafc;
            --text-dark: #1e293b;
            --text-muted: #64748b;
        }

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
        .has-submenu .arrow { margin-left: auto; font-size: 12px; transition: transform 0.3s; }
        .submenu { display: none; background: #0b1121; padding: 5px 0; }
        .submenu.open { display: block; }
        .submenu li a { padding: 10px 25px 10px 60px; font-size: 13px; color: #94a3b8; border-right: none;}
        .submenu li a:hover, .submenu li a.active { background: transparent; color: #38bdf8; border-right: none; }
        .submenu li a i { font-size: 12px; width: 15px; margin-right: 10px; }

        .logout-container { padding: 20px; border-top: 1px solid rgba(255,255,255,0.05); }
        .btn-logout { display: flex; align-items: center; justify-content: center; background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 12px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; transition: 0.3s; border: 1px solid rgba(239, 68, 68, 0.2); }
        .btn-logout:hover { background: #ef4444; color: white; }
        .btn-logout i { margin-right: 8px; }

        /* Wrapper & Header */
        .main-wrapper { margin-left: 260px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; overflow-x: hidden; }
        .top-header { background: white; padding: 20px 35px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .top-header h1 { margin: 0; color: var(--text-dark); font-size: 20px; font-weight: 600; }
        .user-profile { display: flex; align-items: center; gap: 12px; padding: 6px 15px; background: #f1f5f9; border-radius: 30px; }
        .user-avatar { width: 32px; height: 32px; background: var(--primary); color: white; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-weight: bold; font-size: 14px; }
        .user-name { font-weight: 500; font-size: 14px; color: var(--text-dark); }

        /* Content Area */
        .content { padding: 35px; flex: 1; }
        .section-header { margin-bottom: 25px; font-size: 22px; font-weight: 600; color: var(--text-dark); display: flex; align-items: center; gap: 10px; }
        
        /* Layout Grid untuk Form & Tabel */
        .layout-grid { display: grid; grid-template-columns: 350px 1fr; gap: 25px; align-items: start; }

        /* Form Styles */
        .section-box { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; }
        .section-box h3 { margin-top: 0; margin-bottom: 20px; font-size: 16px; color: var(--text-dark); border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; }
        
        .form-group { display: flex; flex-direction: column; margin-bottom: 15px; }
        .form-group label { font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 8px; }
        .form-control { padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; outline: none; transition: 0.3s; font-family: 'Inter', sans-serif; background: #fff; box-sizing: border-box; width: 100%;}
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        
        .btn-submit { box-sizing: border-box; background: var(--primary); color: white; padding: 10px 15px; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500; transition: 0.3s; display: inline-flex; align-items: center; gap: 8px; width: 100%; justify-content: center;}
        .btn-submit:hover { background: var(--primary-hover); }
        .btn-edit-mode { background: #f59e0b; }
        .btn-edit-mode:hover { background: #d97706; }
        
        .btn-cancel { box-sizing: border-box; background: #e2e8f0; color: #475569; padding: 10px 15px; text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 500; transition: 0.3s; display: inline-flex; align-items: center; justify-content: center; width: 100%; margin-top: 10px;}
        .btn-cancel:hover { background: #cbd5e1; }

        .edit-badge { background: #fef3c7; color: #92400e; padding: 8px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; margin-bottom: 15px; display: inline-block; border: 1px solid #fde68a; width: 100%; box-sizing: border-box; text-align: center;}

        /* Table Styles */
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: var(--text-muted); font-size: 12px; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; }
        td { font-size: 14px; color: #475569; vertical-align: middle; }
        tr:hover td { background-color: #f8fafc; }
        
        /* Action Buttons in Table */
        .action-cell { display: flex; gap: 8px; justify-content: center;}
        .btn-action { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; color: white; text-decoration: none; transition: 0.2s; font-size: 13px; cursor: pointer;}
        .btn-action.edit { background: #f59e0b; }
        .btn-action.edit:hover { background: #d97706; }
        .btn-action.hapus { background: #ef4444; }
        .btn-action.hapus:hover { background: #dc2626; }

        /* Footer */
        .footer { background: white; padding: 20px 35px; text-align: center; border-top: 1px solid #e2e8f0; color: var(--text-muted); font-size: 13px; }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .layout-grid { grid-template-columns: 1fr; }
        }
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
            <h1>Manajemen Ruangan</h1>
            <div class="user-profile">
                <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </header>

        <main class="content">
            <div class="section-header">
                Data Ruangan / Lokasi
            </div>

            <div class="layout-grid">
                
                <div class="section-box">
                    <h3><?= $is_edit ? 'Edit Data Ruangan' : 'Tambah Ruangan Baru' ?></h3>
                    
                    <form method="POST" action="input_ruangan.php">
                        <?php if($is_edit): ?>
                            <div class="edit-badge"><i class="fas fa-pen"></i> Sedang dalam mode edit</div>
                            <input type="hidden" name="id_ruangan" value="<?= htmlspecialchars($edit_id); ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Nama Ruangan / Lokasi</label>
                            <input type="text" name="nama_ruangan" value="<?= htmlspecialchars($edit_nama); ?>" class="form-control" placeholder="Contoh: Lab Komputer, Kelas 1A..." required>
                        </div>
                        
                        <?php if($is_edit): ?>
                            <button type="submit" name="update_ruangan" class="btn-submit btn-edit-mode"><i class="fas fa-save"></i> Update Ruangan</button>
                            <a href="input_ruangan.php" class="btn-cancel">Batal Edit</a>
                        <?php else: ?>
                            <button type="submit" name="tambah_ruangan" class="btn-submit"><i class="fas fa-plus"></i> Simpan Ruangan</button>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="section-box table-container">
                    <h3>Daftar Ruangan</h3>
                    <table>
                        <thead>
                            <tr>
                                <th width="10%">No</th>
                                <th>Nama Ruangan</th>
                                <th width="20%" style="text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($ruangan_list) > 0): ?>
                                <?php $no = 1; foreach ($ruangan_list as $row): ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><strong><?= htmlspecialchars($row['nama_ruangan']); ?></strong></td>
                                    <td>
                                        <div class="action-cell">
                                            <a href="input_ruangan.php?edit=<?= $row['id']; ?>" class="btn-action edit" title="Edit"><i class="fas fa-edit"></i></a>
                                            <a href="#" onclick="konfirmasiHapus(event, 'input_ruangan.php?hapus=<?= $row['id']; ?>')" class="btn-action hapus" title="Hapus"><i class="fas fa-trash-alt"></i></a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 30px 0; color: #94a3b8;">Belum ada data ruangan.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>

        <footer class="footer">
    &copy; <?= date('Y'); ?> <strong>SITARIS</strong> - <?= htmlspecialchars($nama_sekolah); ?> - 
    <strong>
        <a href="https://instagram.com/am__project_" target="_blank" style="color: #2563eb; text-decoration: none; transition: 0.3s;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">
            AM Project
        </a>
    </strong>
</footer>
    </div>

    <script>
        // JS Navigasi Sidebar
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

        // JS SweetAlert2 Konfirmasi Hapus
        function konfirmasiHapus(event, urlHapus) {
            event.preventDefault(); 
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Data ruangan ini akan dihapus permanen!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fas fa-trash"></i> Ya, hapus ruangan!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = urlHapus; 
                }
            });
        }
    </script>

</body>
</html>