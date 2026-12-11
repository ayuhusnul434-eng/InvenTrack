<div class="sidebar">

    <div class="sidebar-brand">
        <i class="bi bi-box-seam"></i>
        <span>InvenTrack</span>
    </div>

    <div class="sidebar-menu">

        <p class="menu-label">MENU UTAMA</p>

        <a href="dashboard_user.php" aria-label="Dashboard" title="Dashboard" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard_user.php' ? 'active' : ''; ?>">
            <i class="bi bi-grid"></i>
            <span>Dashboard</span>
        </a>

        <a href="items_user.php" aria-label="Data Barang" title="Data Barang" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) === 'items_user.php' ? 'active' : ''; ?>">
            <i class="bi bi-box-seam"></i>
            <span>Data Barang</span>
        </a>

        <a href="reports_user.php" aria-label="Laporan" title="Laporan" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) === 'reports_user.php' ? 'active' : ''; ?>">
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