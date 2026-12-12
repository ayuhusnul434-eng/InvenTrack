<?php
require_once __DIR__ . '/../auth/check_user.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Dashboard';
$page_description = 'Ringkasan dan visualisasi data inventaris';

// Dashboard pengguna menampilkan ringkasan inventaris yang sama dengan admin.
$query_summary = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_items,
        COALESCE(SUM(asset_status = 'aktif'), 0) AS active_items,
        COALESCE(SUM(asset_status = 'keluar'), 0) AS inactive_items,
        COALESCE(SUM(condition_status = 'baik'), 0) AS good_items,
        COALESCE(SUM(condition_status = 'rusak ringan'), 0) AS minor_items,
        COALESCE(SUM(condition_status = 'rusak berat'), 0) AS major_items,
        COALESCE(SUM(asset_status = 'aktif' AND condition_status IN ('rusak ringan', 'rusak berat')), 0) AS attention_items
    FROM items
");

if (!$query_summary) {
    error_log('Gagal mengambil data dashboard pengguna: ' . mysqli_error($conn));
    exit('Terjadi kesalahan saat mengambil data dashboard.');
}

$summary = mysqli_fetch_assoc($query_summary);
$condition_data = [(int) $summary['good_items'], (int) $summary['minor_items'], (int) $summary['major_items']];
$status_data = [(int) $summary['active_items'], (int) $summary['inactive_items']];

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | InvenTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<div class="d-flex min-vh-100">
    <?php include __DIR__ . '/../includes/sidebar_user.php'; ?>
    <main class="flex-grow-1 min-w-0 dashboard-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <div class="container-fluid p-4 dashboard-content">
            <div class="dashboard-heading mb-4"><div><h3 class="fw-bold mb-1"><i class="bi bi-house-door-fill me-2 text-primary"></i>Dashboard</h3><p class="text-muted mb-0">Ringkasan dan visualisasi data inventaris</p></div><span class="dashboard-date"><i class="bi bi-calendar3 me-2"></i><?= date('d/m/Y'); ?></span></div>
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3"><div class="stat-card stat-blue"><div><span>Total Barang</span><strong><?= (int) $summary['total_items']; ?></strong><small>Seluruh barang terdaftar</small></div><i class="bi bi-box-seam"></i></div></div>
                <div class="col-sm-6 col-xl-3"><div class="stat-card stat-green"><div><span>Barang Aktif</span><strong><?= (int) $summary['active_items']; ?></strong><small>Barang tersedia dalam inventaris</small></div><i class="bi bi-check-circle-fill"></i></div></div>
                <div class="col-sm-6 col-xl-3"><div class="stat-card stat-orange"><div><span>Barang Keluar</span><strong><?= (int) $summary['inactive_items']; ?></strong><small>Barang berstatus keluar</small></div><i class="bi bi-box-arrow-right"></i></div></div>
                <div class="col-sm-6 col-xl-3"><div class="stat-card stat-purple"><div><span>Perlu Perhatian</span><strong><?= (int) $summary['attention_items']; ?></strong><small>Barang aktif yang rusak</small></div><i class="bi bi-exclamation-triangle-fill"></i></div></div>
            </div>
            <section class="quick-actions mb-4">
                <div class="quick-actions-heading">
                    <div>
                        <span class="data-eyebrow">AKSES CEPAT</span>
                        <h5>Jelajahi Inventaris</h5>
                        <p class="mb-0">Buka informasi barang dan ringkasan inventaris sekolah.</p>
                    </div>
                </div>
                <div class="row g-3 mt-1">
                    <div class="col-md-6">
                        <a href="items_user.php" class="quick-action-card">
                            <span class="quick-action-icon quick-icon-blue"><i class="bi bi-box-seam"></i></span>
                            <span class="quick-action-copy"><strong>Lihat Data Barang</strong><small>Telusuri daftar aset inventaris sekolah</small></span>
                            <i class="bi bi-arrow-up-right quick-action-arrow"></i>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="reports_user.php" class="quick-action-card">
                            <span class="quick-action-icon quick-icon-purple"><i class="bi bi-file-earmark-bar-graph"></i></span>
                            <span class="quick-action-copy"><strong>Buka Laporan</strong><small>Lihat ringkasan kondisi dan status barang</small></span>
                            <i class="bi bi-arrow-up-right quick-action-arrow"></i>
                        </a>
                    </div>
                </div>
            </section>

            <div class="row g-3 mb-4">
                <div class="col-lg-6"><section class="panel-card h-100"><div class="panel-title"><h5><i class="bi bi-pie-chart-fill text-primary me-2"></i>Kondisi Barang</h5></div><div class="chart-wrap chart-doughnut"><?php if ((int) $summary['total_items'] > 0): ?><canvas id="conditionChart"></canvas><?php else: ?><div class="chart-empty"><i class="bi bi-inbox"></i><span>Belum ada data kondisi barang.</span></div><?php endif; ?></div></section></div>
                <div class="col-lg-6"><section class="panel-card h-100"><div class="panel-title"><h5><i class="bi bi-bar-chart-fill text-primary me-2"></i>Status Barang</h5></div><div class="chart-wrap"><?php if ((int) $summary['total_items'] > 0): ?><canvas id="statusChart"></canvas><?php else: ?><div class="chart-empty"><i class="bi bi-inbox"></i><span>Belum ada data status barang.</span></div><?php endif; ?></div></section></div>
            </div>
            <section class="info-panel"><div class="panel-title"><h5><i class="bi bi-info-circle-fill me-2"></i>Informasi Inventaris</h5></div><p class="mb-3">Halo, <strong><?= htmlspecialchars($_SESSION['name']); ?></strong>. Saat ini terdapat <strong><?= (int) $summary['total_items']; ?> barang</strong> dalam inventaris. Sebanyak <strong><?= (int) $summary['active_items']; ?></strong> barang berstatus aktif dan <strong><?= (int) $summary['attention_items']; ?></strong> barang aktif perlu mendapatkan perhatian karena kondisinya rusak.</p><a href="reports_user.php" class="btn btn-light btn-sm fw-semibold">Lihat Laporan <i class="bi bi-arrow-right ms-1"></i></a></section>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const conditionData = <?= json_encode($condition_data); ?>;
const statusData = <?= json_encode($status_data); ?>;
if (document.getElementById('conditionChart')) new Chart(document.getElementById('conditionChart'), {type:'doughnut', data:{labels:['Baik','Rusak Ringan','Rusak Berat'],datasets:[{data:conditionData,backgroundColor:['#43b581','#f5a623','#e55353'],borderWidth:0}]},options:{responsive:true,maintainAspectRatio:false,cutout:'62%',plugins:{legend:{position:'right'}}}});
if (document.getElementById('statusChart')) new Chart(document.getElementById('statusChart'), {type:'bar', data:{labels:['Aktif','Keluar'],datasets:[{label:'Jumlah Barang',data:statusData,backgroundColor:['#4e9af1','#aab4c3'],borderRadius:6,maxBarThickness:70}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
