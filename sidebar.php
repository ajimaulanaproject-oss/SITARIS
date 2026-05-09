<!-- DETEKSI HALAMAN AKTIF OTOMATIS -->
<?php 
    $current_page = basename($_SERVER['PHP_SELF']); 
    $is_inventaris_active = in_array($current_page, ['data_inventaris.php', 'input_inventaris.php', 'data_opname.php', 'form_opname.php', 'stok_barang.php', 'data_pemutihan.php', 'form_pemutihan.php']);
?>

<!-- SIDEBAR DENGAN HAK AKSES -->
<!-- Tag <nav class="sidebar"> ini sangat penting agar CSS bisa bekerja! -->
<nav class="sidebar">
    <div class="sidebar-header">
        <h2>SITARIS</h2>
        <p><?= isset($nama_sekolah) ? htmlspecialchars($nama_sekolah) : 'SLB Negeri Sindangsari'; ?></p>
    </div>
    
    <ul>
        <li>
            <a href="dashboard.php" class="<?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
        </li>
        
        <!-- HANYA MUNCUL JIKA ROLE ADALAH 'admin' -->
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
            <li class="has-submenu">
                <a href="#" id="menuInventaris" class="<?= $is_inventaris_active ? 'active' : ''; ?>">
                    <i class="fas fa-box-open"></i> Data Inventaris 
                    <i class="fas fa-chevron-down arrow" id="arrowInventaris" style="<?= $is_inventaris_active ? 'transform: rotate(180deg);' : ''; ?>"></i>
                </a>
                <ul class="submenu <?= $is_inventaris_active ? 'open' : ''; ?>" id="submenuInventaris">
                    <li><a href="data_inventaris.php" class="<?= ($current_page == 'data_inventaris.php') ? 'active' : ''; ?>"><i class="fas fa-list"></i> Daftar Inventaris</a></li>
                    <li><a href="input_inventaris.php" class="<?= ($current_page == 'input_inventaris.php') ? 'active' : ''; ?>"><i class="fas fa-plus-circle"></i> Tambah Inventaris</a></li>
                    <li><a href="data_opname.php" class="<?= in_array($current_page, ['data_opname.php', 'form_opname.php']) ? 'active' : ''; ?>"><i class="fas fa-clipboard-check"></i> Stock Opname</a></li>
                    <li><a href="stok_barang.php" class="<?= ($current_page == 'stok_barang.php') ? 'active' : ''; ?>"><i class="fas fa-cubes"></i> Cek Stok Barang</a></li>
                    <li><a href="data_pemutihan.php" class="<?= in_array($current_page, ['data_pemutihan.php', 'form_pemutihan.php']) ? 'active' : ''; ?>"><i class="fas fa-trash-alt"></i> Pemutihan Aset</a></li>
                </ul>
            </li>
            
            <li><a href="input_ruangan.php" class="<?= ($current_page == 'input_ruangan.php') ? 'active' : ''; ?>"><i class="fas fa-door-open"></i> Data Ruangan</a></li>
            <li><a href="data_peminjaman.php" class="<?= in_array($current_page, ['data_peminjaman.php', 'form_peminjaman.php', 'form_pengembalian.php']) ? 'active' : ''; ?>"><i class="fas fa-handshake"></i> Peminjaman Barang</a></li>
        <?php endif; ?>

        <!-- MENU DI BAWAH INI BISA DILIHAT OLEH SEMUA ROLE (Admin & Kepala Sekolah) -->
        <li>
            <a href="riwayat.php" class="<?= ($current_page == 'riwayat.php') ? 'active' : ''; ?>">
                <i class="fas fa-history"></i> Riwayat Pembaruan
            </a>
        </li>

        <li>
            <a href="laporan.php" class="<?= ($current_page == 'laporan.php') ? 'active' : ''; ?>">
                <i class="fas fa-print"></i> Cetak Laporan
            </a>
        </li>
        
        <li>
            <a href="pengaturan.php" class="<?= ($current_page == 'pengaturan.php') ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> Pengaturan
            </a>
        </li>
    </ul>

    <div class="logout-container">
        <a href="auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout Sistem</a>
    </div>
</nav>