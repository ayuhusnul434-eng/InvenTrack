<?php

require_once __DIR__ . '/../auth/check_user.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Laporan Inventaris';
$page_description = 'Ringkasan dan laporan data inventaris barang sekolah';

// Mengambil daftar kategori untuk filter laporan.
$query_category_options = mysqli_query($conn, "
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
");

if (!$query_category_options) {
    error_log('Gagal mengambil kategori laporan: ' . mysqli_error($conn));
    exit('Terjadi kesalahan saat mengambil kategori laporan.');
}

$category_options = mysqli_fetch_all($query_category_options, MYSQLI_ASSOC);
$selected_category = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;

// Hanya menerima kategori yang benar-benar tersedia.
$valid_category_ids = array_column($category_options, 'id');
if ($selected_category > 0 && !in_array($selected_category, $valid_category_ids)) {
    $selected_category = 0;
}

$item_filter = $selected_category > 0
    ? " WHERE category_id = " . $selected_category
    : "";

$joined_item_filter = $selected_category > 0
    ? " AND items.category_id = " . $selected_category
    : "";

$category_filter = $selected_category > 0
    ? " WHERE categories.id = " . $selected_category
    : "";

// Mengambil ringkasan sesuai kategori yang dipilih.
$query_summary = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_items,
        COALESCE(SUM(CASE WHEN asset_status = 'aktif' THEN 1 ELSE 0 END), 0) AS active_items,
        COALESCE(SUM(CASE WHEN asset_status = 'keluar' THEN 1 ELSE 0 END), 0) AS inactive_items,
        COALESCE(SUM(CASE WHEN condition_status = 'baik' THEN 1 ELSE 0 END), 0) AS good_items,
        COALESCE(SUM(CASE WHEN condition_status = 'rusak ringan' THEN 1 ELSE 0 END), 0) AS minor_damage_items,
        COALESCE(SUM(CASE WHEN condition_status = 'rusak berat' THEN 1 ELSE 0 END), 0) AS major_damage_items
    FROM items
    $item_filter
");

// Mengambil jumlah barang berdasarkan kategori.
$query_categories = mysqli_query($conn, "
    SELECT
        categories.category_name,
        COUNT(items.id) AS total_items
    FROM categories
    LEFT JOIN items ON categories.id = items.category_id
    $category_filter
    GROUP BY categories.id, categories.category_name
    ORDER BY total_items DESC
");

// Mengambil jumlah barang berdasarkan ruangan.
$query_rooms = mysqli_query($conn, "
    SELECT
        rooms.room_name,
        rooms.room_code,
        COUNT(items.id) AS total_items
    FROM rooms
    LEFT JOIN items ON rooms.id = items.room_id $joined_item_filter
    GROUP BY rooms.id, rooms.room_name, rooms.room_code
    ORDER BY total_items DESC
");

// Mengambil ringkasan transaksi barang sesuai kategori.
$query_transactions = mysqli_query($conn, "
    SELECT
        stock_transactions.transaction_type,
        COUNT(*) AS total_transactions,
        COALESCE(SUM(stock_transactions.quantity), 0) AS total_quantity
    FROM stock_transactions
    JOIN items ON stock_transactions.item_id = items.id
    $joined_item_filter
    GROUP BY stock_transactions.transaction_type
");

// Mengambil riwayat perpindahan barang sesuai kategori.
$query_movements = mysqli_query($conn, "
    SELECT
        items.inventory_code,
        items.item_name,
        rooms_from.room_name AS from_room,
        rooms_to.room_name AS to_room,
        item_movements.movement_date,
        users.name AS user_name
    FROM item_movements
    JOIN items ON item_movements.item_id = items.id
    LEFT JOIN rooms AS rooms_from ON item_movements.from_room_id = rooms_from.id
    LEFT JOIN rooms AS rooms_to ON item_movements.to_room_id = rooms_to.id
    LEFT JOIN users ON item_movements.user_id = users.id
    WHERE 1=1 $joined_item_filter
    ORDER BY item_movements.movement_date DESC
");

// Mengambil riwayat perubahan kondisi sesuai kategori.
$query_conditions = mysqli_query($conn, "
    SELECT
        items.inventory_code,
        items.item_name,
        condition_histories.old_condition,
        condition_histories.new_condition,
        condition_histories.change_date,
        users.name AS user_name
    FROM condition_histories
    JOIN items ON condition_histories.item_id = items.id
    LEFT JOIN users ON condition_histories.user_id = users.id
    WHERE 1=1 $joined_item_filter
    ORDER BY condition_histories.change_date DESC
");

// Memastikan seluruh query laporan berhasil.
if (
    !$query_summary ||
    !$query_categories ||
    !$query_rooms ||
    !$query_transactions ||
    !$query_movements ||
    !$query_conditions
) {
    error_log('Gagal mengambil data laporan inventaris: ' . mysqli_error($conn));
    exit('Terjadi kesalahan saat mengambil data laporan inventaris.');
}

$summary = mysqli_fetch_assoc($query_summary);
$category_rows = mysqli_fetch_all($query_categories, MYSQLI_ASSOC);
$room_rows = mysqli_fetch_all($query_rooms, MYSQLI_ASSOC);

$selected_category_name = 'Semua Kategori';
foreach ($category_options as $category_option) {
    if ((int) $category_option['id'] === $selected_category) {
        $selected_category_name = $category_option['category_name'];
        break;
    }
}

$chart_conditions = [
    (int) $summary['good_items'],
    (int) $summary['minor_damage_items'],
    (int) $summary['major_damage_items']
];

$chart_status = [
    (int) $summary['active_items'],
    (int) $summary['inactive_items']
];

$chart_category_labels = array_column($category_rows, 'category_name');
$chart_category_values = array_map('intval', array_column($category_rows, 'total_items'));
$chart_room_labels = array_column($room_rows, 'room_name');
$chart_room_values = array_map('intval', array_column($room_rows, 'total_items'));

?>


<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($page_title); ?> - InvenTrack</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Dashboard CSS -->
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body class="report-page">

<div class="d-flex min-vh-100">

    <!-- Sidebar User -->
    <?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

    <!-- Main Content -->
    <div class="flex-grow-1 report-main">

        <!-- Navbar -->
        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <!-- Content -->
        <div class="container-fluid p-4">

            <!-- Page Header -->
            <div class="report-heading mb-4">
                <h3 class="fw-bold">Laporan Inventaris</h3>
                <p class="text-muted mb-0">
                    Ringkasan data inventaris barang sekolah
                </p>
            </div>


            <!-- Menu pintasan laporan -->
            <div class="report-shortcuts mb-4">
                <a class="report-shortcut shortcut-blue" href="#report-category">
                    <span class="shortcut-icon"><i class="bi bi-boxes"></i></span>
                    <span class="shortcut-number">1</span>
                    <span class="shortcut-copy"><strong>Laporan Berdasarkan Kategori</strong><small>Jumlah barang untuk setiap kategori.</small></span>
                    <i class="bi bi-chevron-right shortcut-arrow"></i>
                </a>
                <a class="report-shortcut shortcut-green" href="#report-room">
                    <span class="shortcut-icon"><i class="bi bi-buildings"></i></span>
                    <span class="shortcut-number">2</span>
                    <span class="shortcut-copy"><strong>Laporan Berdasarkan Ruangan</strong><small>Jumlah barang di setiap ruangan.</small></span>
                    <i class="bi bi-chevron-right shortcut-arrow"></i>
                </a>
                <a class="report-shortcut shortcut-orange" href="#report-transactions">
                    <span class="shortcut-icon"><i class="bi bi-arrow-left-right"></i></span>
                    <span class="shortcut-number">3</span>
                    <span class="shortcut-copy"><strong>Ringkasan Transaksi Barang</strong><small>Ringkasan barang masuk dan keluar.</small></span>
                    <i class="bi bi-chevron-right shortcut-arrow"></i>
                </a>
                <a class="report-shortcut shortcut-purple" href="#report-charts">
                    <span class="shortcut-icon"><i class="bi bi-bar-chart-line-fill"></i></span>
                    <span class="shortcut-number">4</span>
                    <span class="shortcut-copy"><strong>Visualisasi Inventaris</strong><small>Grafik kondisi dan status barang.</small></span>
                    <i class="bi bi-chevron-right shortcut-arrow"></i>
                </a>
                <a class="report-shortcut shortcut-teal" href="#report-movements">
                    <span class="shortcut-icon"><i class="bi bi-arrow-left-right"></i></span>
                    <span class="shortcut-number">5</span>
                    <span class="shortcut-copy"><strong>Riwayat Perpindahan Barang</strong><small>Perubahan lokasi penyimpanan barang.</small></span>
                    <i class="bi bi-chevron-right shortcut-arrow"></i>
                </a>
                <a class="report-shortcut shortcut-pink" href="#report-conditions">
                    <span class="shortcut-icon"><i class="bi bi-wrench-adjustable"></i></span>
                    <span class="shortcut-number">6</span>
                    <span class="shortcut-copy"><strong>Riwayat Kondisi Barang</strong><small>Catatan perubahan kondisi barang.</small></span>
                    <i class="bi bi-chevron-right shortcut-arrow"></i>
                </a>
            </div>

            <!-- Filter kategori laporan -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <form method="GET" class="row align-items-end g-3">
                        <div class="col-md-8">
                            <label for="category_id" class="form-label fw-semibold">Filter Kategori Barang</label>
                            <select name="category_id" id="category_id" class="form-select">
                                <option value="0">Semua Kategori</option>
                                <?php foreach ($category_options as $category_option) : ?>
                                    <option value="<?= (int) $category_option['id']; ?>"
                                        <?= $selected_category === (int) $category_option['id'] ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($category_option['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-funnel me-1"></i> Terapkan
                            </button>
                            <a href="<?= htmlspecialchars(basename($_SERVER['PHP_SELF'])); ?>" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </form>
                    <small class="text-muted d-block mt-2">
                        Menampilkan laporan: <strong><?= htmlspecialchars($selected_category_name); ?></strong>
                    </small>
                </div>
            </div>

            <!-- Ringkasan Inventaris -->
            <div class="row g-3">

                <!-- Total Barang -->
                <div class="col-md-6 col-xl-4">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <h6 class="text-muted">Total Barang</h6>
                            <h3 class="fw-bold">
                                <?php echo $summary['total_items']; ?>
                            </h3>
                            <small class="text-muted">
                                Seluruh barang terdaftar
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Barang Aktif -->
                <div class="col-md-6 col-xl-4">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <h6 class="text-muted">Barang Aktif</h6>
                            <h3 class="fw-bold text-success">
                                <?php echo $summary['active_items']; ?>
                            </h3>
                            <small class="text-muted">
                                Barang berstatus aktif
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Barang Keluar -->
                <div class="col-md-6 col-xl-4">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <h6 class="text-muted">Barang Keluar</h6>
                            <h3 class="fw-bold text-danger">
                                <?php echo $summary['inactive_items']; ?>
                            </h3>
                            <small class="text-muted">
                                Barang berstatus keluar
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Kondisi Baik -->
                <div class="col-md-6 col-xl-4">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <h6 class="text-muted">Kondisi Baik</h6>
                            <h3 class="fw-bold text-primary">
                                <?php echo $summary['good_items']; ?>
                            </h3>
                            <small class="text-muted">
                                Seluruh barang dalam kondisi baik
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Rusak Ringan -->
                <div class="col-md-6 col-xl-4">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <h6 class="text-muted">Rusak Ringan</h6>
                            <h3 class="fw-bold text-warning">
                                <?php echo $summary['minor_damage_items']; ?>
                            </h3>
                            <small class="text-muted">
                                Seluruh barang mengalami kerusakan ringan
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Rusak Berat -->
                <div class="col-md-6 col-xl-4">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <h6 class="text-muted">Rusak Berat</h6>
                            <h3 class="fw-bold text-danger">
                                <?php echo $summary['major_damage_items']; ?>
                            </h3>
                            <small class="text-muted">
                                Seluruh barang mengalami kerusakan berat
                            </small>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Diagram laporan inventaris -->
            <div id="report-selection-prompt" class="report-selection-prompt mb-4"  style="margin-top: 30px">
                <div class="report-prompt-icon"><i class="bi bi-cursor-fill"></i></div>
                <div><h5 class="fw-bold mb-1">Pilih kategori laporan</h5><p class="text-muted mb-0">Klik salah satu kartu laporan di atas untuk menampilkan tabel atau grafik yang ingin dilihat.</p></div>
            </div>
            <div id="report-charts" class="report-anchor"></div>
            <div class="row g-3 mt-1 report-panel" data-report-panel="report-charts">
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0">Perbandingan Kondisi Barang</h5></div>
                        <div class="card-body"><div style="height: 280px;"><canvas id="conditionChart"></canvas></div></div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0">Status Barang</h5></div>
                        <div class="card-body"><div style="height: 280px;"><canvas id="statusChart"></canvas></div></div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0">Jumlah Barang per Kategori</h5></div>
                        <div class="card-body">
                            <?php if (count($category_rows) > 0) : ?>
                                <div style="height: 300px;"><canvas id="categoryChart"></canvas></div>
                            <?php else : ?>
                                <p class="text-muted text-center py-5 mb-0">Belum ada data kategori.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0">Jumlah Barang per Ruangan</h5></div>
                        <div class="card-body">
                            <?php if (count($room_rows) > 0) : ?>
                                <div style="height: 300px;"><canvas id="roomChart"></canvas></div>
                            <?php else : ?>
                                <p class="text-muted text-center py-5 mb-0">Belum ada data ruangan.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Laporan Kategori Barang -->
            <div id="report-category" class="report-anchor"></div>
            <div class="card shadow-sm border-0 mt-4 report-panel" data-report-panel="report-category">

                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">Jumlah Barang Berdasarkan Kategori</h5>
                </div>

                <div class="card-body">

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">

                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Kategori</th>
                                    <th>Jumlah Barang</th>
                                    <th>Persentase</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php
                                $no = 1;

                                if (count($category_rows) > 0) :

                                    foreach ($category_rows as $category) :

                                        $percentage = $summary['total_items'] > 0
                                            ? ($category['total_items'] / $summary['total_items']) * 100
                                            : 0;
                                ?>

                                    <tr>
                                        <td><?php echo $no++; ?></td>

                                        <td class="fw-semibold">
                                            <?php echo htmlspecialchars($category['category_name']); ?>
                                        </td>

                                        <td>
                                            <?php echo $category['total_items']; ?> barang
                                        </td>

                                        <td style="min-width: 150px;">
                                            <div class="d-flex align-items-center gap-2">

                                                <div class="progress flex-grow-1" style="height: 8px;">
                                                    <div
                                                        class="progress-bar"
                                                        role="progressbar"
                                                        style="width: <?php echo $percentage; ?>%"
                                                    ></div>
                                                </div>

                                                <small class="text-muted">
                                                    <?php echo number_format($percentage, 1); ?>%
                                                </small>

                                            </div>
                                        </td>
                                    </tr>

                                <?php
                                    endforeach;

                                else :
                                ?>

                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            Belum ada data kategori barang.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>
                    </div>

                </div>
            </div>

            <!-- Laporan Ruangan -->
            <div id="report-room" class="report-anchor"></div>
            <div class="card shadow-sm border-0 mt-4 report-panel" data-report-panel="report-room">

                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">Jumlah Barang Berdasarkan Ruangan</h5>
                </div>

                <div class="card-body">

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">

                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Kode Ruangan</th>
                                    <th>Nama Ruangan</th>
                                    <th>Jumlah Barang</th>
                                    <th>Persentase</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php
                                $no = 1;

                                if (count($room_rows) > 0) :

                                    foreach ($room_rows as $room) :

                                        $percentage = $summary['total_items'] > 0
                                            ? ($room['total_items'] / $summary['total_items']) * 100
                                            : 0;
                                ?>

                                    <tr>
                                        <td><?php echo $no++; ?></td>

                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <?php echo htmlspecialchars($room['room_code']); ?>
                                            </span>
                                        </td>

                                        <td class="fw-semibold">
                                            <?php echo htmlspecialchars($room['room_name']); ?>
                                        </td>

                                        <td>
                                            <?php echo $room['total_items']; ?> barang
                                        </td>

                                        <td style="min-width: 150px;">
                                            <div class="d-flex align-items-center gap-2">

                                                <div class="progress flex-grow-1" style="height: 8px;">
                                                    <div
                                                        class="progress-bar bg-success"
                                                        role="progressbar"
                                                        style="width: <?php echo $percentage; ?>%"
                                                    ></div>
                                                </div>

                                                <small class="text-muted">
                                                    <?php echo number_format($percentage, 1); ?>%
                                                </small>

                                            </div>
                                        </td>
                                    </tr>

                                <?php
                                    endforeach;

                                else :
                                ?>

                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            Belum ada data ruangan.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>
                    </div>

                </div>
            </div>

            <!-- Laporan Transaksi -->
            <div id="report-transactions" class="report-anchor"></div>
            <div class="card shadow-sm border-0 mt-4 report-panel" data-report-panel="report-transactions">

                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">Ringkasan Transaksi Barang</h5>
                </div>

                <div class="card-body">

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">

                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Jenis Transaksi</th>
                                    <th>Jumlah Transaksi</th>
                                    <th>Total Kuantitas Barang</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php
                                $no = 1;

                                if (mysqli_num_rows($query_transactions) > 0) :

                                    while ($transaction = mysqli_fetch_assoc($query_transactions)) :
                                ?>

                                    <tr>
                                        <td><?php echo $no++; ?></td>

                                        <td>
                                            <?php if ($transaction['transaction_type'] === 'masuk') : ?>

                                                <span class="badge bg-success">
                                                    Barang Masuk
                                                </span>

                                            <?php else : ?>

                                                <span class="badge bg-danger">
                                                    Barang Keluar
                                                </span>

                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?php echo $transaction['total_transactions']; ?> transaksi
                                        </td>

                                        <td class="fw-semibold">
                                            <?php echo number_format($transaction['total_quantity']); ?> barang
                                        </td>
                                    </tr>

                                <?php
                                    endwhile;

                                else :
                                ?>

                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            Belum ada transaksi barang.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>
                    </div>

                </div>
            </div>

            <!-- Laporan Perpindahan Barang -->
            <div id="report-movements" class="report-anchor"></div>
            <div class="card shadow-sm border-0 mt-4 report-panel" data-report-panel="report-movements">

                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">Riwayat Perpindahan Barang</h5>
                </div>

                <div class="card-body">

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">

                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Kode Inventaris</th>
                                    <th>Nama Barang</th>
                                    <th>Ruangan Asal</th>
                                    <th>Ruangan Tujuan</th>
                                    <th>Tanggal Perpindahan</th>
                                    <th>Pengguna</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php
                                $no = 1;

                                if (mysqli_num_rows($query_movements) > 0) :

                                    while ($movement = mysqli_fetch_assoc($query_movements)) :
                                ?>

                                    <tr>
                                        <td><?php echo $no++; ?></td>

                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <?php echo htmlspecialchars($movement['inventory_code']); ?>
                                            </span>
                                        </td>

                                        <td class="fw-semibold">
                                            <?php echo htmlspecialchars($movement['item_name']); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($movement['from_room'] ?? '-'); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($movement['to_room'] ?? '-'); ?>
                                        </td>

                                        <td>
                                            <?php echo date('d/m/Y H:i', strtotime($movement['movement_date'])); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($movement['user_name'] ?? '-'); ?>
                                        </td>
                                    </tr>

                                <?php
                                    endwhile;

                                else :
                                ?>

                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            Belum ada riwayat perpindahan barang.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>
                    </div>

                </div>
            </div>

            <!-- Laporan Perubahan Kondisi Barang -->
            <div id="report-conditions" class="report-anchor"></div>
            <div class="card shadow-sm border-0 mt-4 report-panel" data-report-panel="report-conditions">

                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">Riwayat Perubahan Kondisi Barang</h5>
                </div>

                <div class="card-body">

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">

                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Kode Inventaris</th>
                                    <th>Nama Barang</th>
                                    <th>Kondisi Lama</th>
                                    <th>Kondisi Baru</th>
                                    <th>Tanggal Perubahan</th>
                                    <th>Pengguna</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php
                                $no = 1;

                                if (mysqli_num_rows($query_conditions) > 0) :

                                    while ($condition = mysqli_fetch_assoc($query_conditions)) :

                                        // Menentukan warna badge kondisi lama
                                        if ($condition['old_condition'] === 'baik') {
                                            $old_badge = 'bg-success';
                                        } elseif ($condition['old_condition'] === 'rusak ringan') {
                                            $old_badge = 'bg-warning text-dark';
                                        } else {
                                            $old_badge = 'bg-danger';
                                        }

                                        // Menentukan warna badge kondisi baru
                                        if ($condition['new_condition'] === 'baik') {
                                            $new_badge = 'bg-success';
                                        } elseif ($condition['new_condition'] === 'rusak ringan') {
                                            $new_badge = 'bg-warning text-dark';
                                        } else {
                                            $new_badge = 'bg-danger';
                                        }
                                ?>

                                    <tr>
                                        <td><?php echo $no++; ?></td>

                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <?php echo htmlspecialchars($condition['inventory_code']); ?>
                                            </span>
                                        </td>

                                        <td class="fw-semibold">
                                            <?php echo htmlspecialchars($condition['item_name']); ?>
                                        </td>

                                        <td>
                                            <span class="badge <?php echo $old_badge; ?>">
                                                <?php echo htmlspecialchars(ucwords($condition['old_condition'])); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="badge <?php echo $new_badge; ?>">
                                                <?php echo htmlspecialchars(ucwords($condition['new_condition'])); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?php echo date('d/m/Y H:i', strtotime($condition['change_date'])); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($condition['user_name'] ?? '-'); ?>
                                        </td>
                                    </tr>

                                <?php
                                    endwhile;

                                else :
                                ?>

                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            Belum ada riwayat perubahan kondisi barang.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>
                    </div>

                </div>
            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const shortcuts = document.querySelectorAll('.report-shortcut');
    const panels = document.querySelectorAll('[data-report-panel]');
    const prompt = document.getElementById('report-selection-prompt');

    panels.forEach(function (panel) { panel.hidden = true; });

    shortcuts.forEach(function (shortcut) {
        shortcut.addEventListener('click', function (event) {
            event.preventDefault();
            const targetId = this.getAttribute('href').replace('#', '');
            const selectedPanel = document.querySelector('[data-report-panel="' + targetId + '"]');
            if (!selectedPanel) return;

            panels.forEach(function (panel) { panel.hidden = panel !== selectedPanel; });
            if (prompt) prompt.hidden = true;
            shortcuts.forEach(function (item) { item.classList.toggle('active', item === shortcut); });

            selectedPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            selectedPanel.querySelectorAll('canvas').forEach(function (canvas) {
                const chart = Chart.getChart(canvas);
                if (chart) chart.resize();
            });
        });
    });
});
</script>

<script>
const conditionValues = <?= json_encode($chart_conditions); ?>;
const statusValues = <?= json_encode($chart_status); ?>;
const categoryLabels = <?= json_encode($chart_category_labels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const categoryValues = <?= json_encode($chart_category_values); ?>;
const roomLabels = <?= json_encode($chart_room_labels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const roomValues = <?= json_encode($chart_room_values); ?>;

new Chart(document.getElementById('conditionChart'), {
    type: 'doughnut',
    data: {
        labels: ['Baik', 'Rusak Ringan', 'Rusak Berat'],
        datasets: [{ data: conditionValues, backgroundColor: ['#198754', '#ffc107', '#dc3545'] }]
    },
    options: { responsive: true, maintainAspectRatio: false }
});

new Chart(document.getElementById('statusChart'), {
    type: 'pie',
    data: {
        labels: ['Aktif', 'Keluar'],
        datasets: [{ data: statusValues, backgroundColor: ['#0d6efd', '#6c757d'] }]
    },
    options: { responsive: true, maintainAspectRatio: false }
});

if (document.getElementById('categoryChart')) {
    new Chart(document.getElementById('categoryChart'), {
        type: 'bar',
        data: {
            labels: categoryLabels,
            datasets: [{ label: 'Jumlah Barang', data: categoryValues, backgroundColor: '#0d6efd' }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, indexAxis: 'y',
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
}

if (document.getElementById('roomChart')) {
    new Chart(document.getElementById('roomChart'), {
        type: 'bar',
        data: {
            labels: roomLabels,
            datasets: [{ label: 'Jumlah Barang', data: roomValues, backgroundColor: '#198754' }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
