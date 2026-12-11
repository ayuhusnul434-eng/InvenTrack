<div class="sidebar">

    <div class="sidebar-brand">
        <i class="bi bi-box-seam"></i>
        <span>InvenTrack</span>
    </div>

    <div class="sidebar-menu">

        <p class="menu-label">MENU UTAMA</p>

        <a href="dashboard.php" aria-label="Dashboard" title="Dashboard" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
            <i class="bi bi-grid"></i>
            <span>Dashboard</span>
        </a>

        <a href="items.php" aria-label="Data Barang" title="Data Barang" class="menu-item <?php echo in_array(basename($_SERVER['PHP_SELF']), ['items.php', 'add_item.php', 'edit_item.php']) ? 'active' : ''; ?>">
            <i class="bi bi-box-seam"></i>
            <span>Data Barang</span>
        </a>

        <a href="categories.php" aria-label="Kategori" title="Kategori" class="menu-item <?php echo in_array(basename($_SERVER['PHP_SELF']), ['categories.php', 'add_category.php', 'edit_category.php']) ? 'active' : ''; ?>">
            <i class="bi bi-tags"></i>
            <span>Kategori</span>
        </a>

        <a href="rooms.php" aria-label="Ruangan" title="Ruangan" class="menu-item <?php echo in_array(basename($_SERVER['PHP_SELF']), ['rooms.php', 'add_room.php', 'edit_room.php']) ? 'active' : ''; ?>">
            <i class="bi bi-building"></i>
            <span>Ruangan</span>
        </a>

        <p class="menu-label mt-4">MANAJEMEN</p>

        <a href="transactions.php" aria-label="Transaksi" title="Transaksi" class="menu-item <?php echo in_array(basename($_SERVER['PHP_SELF']), ['transactions.php', 'add_transaction.php']) ? 'active' : ''; ?>">
            <i class="bi bi-arrow-left-right"></i>
            <span>Transaksi</span>
        </a>

        <a href="movements.php" aria-label="Perpindahan" title="Perpindahan" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) === 'movements.php' ? 'active' : ''; ?>">
            <i class="bi bi-truck"></i>
            <span>Perpindahan</span>
        </a>

        <a href="conditions.php" aria-label="Kondisi Barang" title="Kondisi Barang" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) === 'conditions.php' ? 'active' : ''; ?>">
            <i class="bi bi-clipboard-check"></i>
            <span>Kondisi Barang</span>
        </a>

        <a href="reports.php" aria-label="Laporan" title="Laporan" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span>Laporan</span>
        </a>

    </div>

    <div class="sidebar-footer">

        <a href="../auth/logout.php" aria-label="Logout" title="Logout" class="menu-item logout-menu">
            <i class="bi bi-box-arrow-left"></i>
            <span>Logout</span>
        </a>

    </div>

</div>