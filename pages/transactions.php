<?php
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Manajemen Transaksi';
$page_description = 'Kelola transaksi barang masuk dan barang keluar inventaris sekolah';

$filter_type = $_GET['type'] ?? '';
if (!is_string($filter_type) || !in_array($filter_type, ['', 'masuk', 'keluar'], true)) {
    $filter_type = '';
}

$sql_transactions = "
    SELECT stock_transactions.*, items.inventory_code, items.item_name
    FROM stock_transactions
    INNER JOIN items ON stock_transactions.item_id = items.id
";
if ($filter_type !== '') {
    $sql_transactions .= " WHERE stock_transactions.transaction_type = '$filter_type'";
}
$sql_transactions .= " ORDER BY stock_transactions.transaction_date DESC, stock_transactions.id DESC";

$query_transactions = mysqli_query($conn, $sql_transactions);
$query_total = mysqli_query($conn, "SELECT COUNT(*) AS total FROM stock_transactions");
$query_masuk = mysqli_query($conn, "SELECT COUNT(*) AS total FROM stock_transactions WHERE transaction_type = 'masuk'");
$query_keluar = mysqli_query($conn, "SELECT COUNT(*) AS total FROM stock_transactions WHERE transaction_type = 'keluar'");

if (!$query_transactions || !$query_total || !$query_masuk || !$query_keluar) {
    error_log('Gagal mengambil data transaksi: ' . mysqli_error($conn));
    exit('Terjadi kesalahan saat mengambil data transaksi.');
}

$total_transactions = mysqli_fetch_assoc($query_total)['total'];
$total_masuk = mysqli_fetch_assoc($query_masuk)['total'];
$total_keluar = mysqli_fetch_assoc($query_keluar)['total'];

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Transaksi | InvenTrack</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body class="module-page">

<div class="d-flex">

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="flex-grow-1">

        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <div class="container-fluid p-4">

            <div class="d-flex justify-content-between align-items-center mb-4">

                <div>
                    <h2 class="fw-bold mb-0">Manajemen Transaksi</h2>
                    <p class="text-muted mb-0">
                        Kelola transaksi barang masuk dan barang keluar inventaris sekolah.
                    </p>
                </div>

                <a href="add_transaction.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>
                    Tambah Transaksi
                </a>

            </div>

        <?php if (isset($_GET['success']) && $_GET['success'] === 'added') : ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Transaksi barang berhasil disimpan.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-3 mb-4">

            <!-- Total Transaksi -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Total Transaksi</p>
                                <h3 class="fw-bold mb-0"><?php echo $total_transactions; ?></h3>
                                <small class="text-muted">Transaksi tercatat</small>
                            </div>
                            <div class="bg-primary bg-opacity-10 p-3 rounded">
                                <i class="bi bi-arrow-left-right text-primary fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Barang Masuk -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Barang Masuk</p>
                                <h3 class="fw-bold mb-0"><?php echo $total_masuk; ?></h3>
                                <small class="text-muted">Transaksi masuk</small>
                            </div>
                            <div class="bg-success bg-opacity-10 p-3 rounded">
                                <i class="bi bi-box-arrow-in-down text-success fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Barang Keluar -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Barang Keluar</p>
                                <h3 class="fw-bold mb-0"><?php echo $total_keluar; ?></h3>
                                <small class="text-muted">Transaksi keluar</small>
                            </div>
                            <div class="bg-danger bg-opacity-10 p-3 rounded">
                                <i class="bi bi-box-arrow-up text-danger fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <div class="card shadow-sm border-0">

            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>
                        <h5 class="fw-bold mb-1">Riwayat Transaksi</h5>
                        <p class="text-muted mb-0">
                            Daftar seluruh transaksi barang inventaris.
                        </p>
                        <div class="d-flex flex-wrap align-items-end gap-3 mt-3">
                            <form method="GET" action="transactions.php" class="d-flex gap-2">

                            <select name="type" class="form-select" onchange="this.form.submit()">

                                <option value="" <?php echo $filter_type === '' ? 'selected' : ''; ?>>
                                    Semua Transaksi
                                </option>

                                <option value="masuk" <?php echo $filter_type === 'masuk' ? 'selected' : ''; ?>>
                                    Barang Masuk
                                </option>

                                <option value="keluar" <?php echo $filter_type === 'keluar' ? 'selected' : ''; ?>>
                                    Barang Keluar
                                </option>

                            </select>

                            </form>
                            <div class="data-search-wrap">
                                <i class="bi bi-search"></i>
                                <input type="search" class="form-control" id="tableSearch" placeholder="Cari transaksi..." aria-label="Cari transaksi">
                            </div>
                            <div class="data-count"><i class="bi bi-list-check me-2"></i><span id="visibleCount">0</span> ditampilkan</div>
                        </div>
                    </div>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle" id="inventoryTable">

                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Jenis Transaksi</th>
                                <th>Jumlah</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (mysqli_num_rows($query_transactions) > 0) : ?>

                            <?php $no = 1; ?>

                            <?php while ($transaction = mysqli_fetch_assoc($query_transactions)) : ?>

                                <tr>
                                    <td><?php echo $no++; ?></td>

                                    <td>
                                        <?php echo date('d-m-Y', strtotime($transaction['transaction_date'])); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($transaction['inventory_code']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($transaction['item_name']); ?>
                                    </td>

                                    <td>
                                        <?php if ($transaction['transaction_type'] === 'masuk') : ?>
                                            <span class="badge bg-success">Barang Masuk</span>
                                        <?php else : ?>
                                            <span class="badge bg-danger">Barang Keluar</span>
                                        <?php endif; ?>
                                    </td>

                                    <td><?php echo (int) $transaction['quantity']; ?></td>

                                    <td>
                                        <?php echo htmlspecialchars($transaction['notes'] ?? '-'); ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                            <?php else : ?>

                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Belum ada data transaksi.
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
<script>
    // Pencarian langsung pada tabel transaksi tanpa memuat ulang halaman.
    const searchInput = document.getElementById('tableSearch');
    const tableRows = document.querySelectorAll('#inventoryTable tbody tr');
    const countLabel = document.getElementById('visibleCount');

    function filterTable() {
        const keyword = searchInput.value.toLowerCase().trim();
        let visible = 0;

        tableRows.forEach(row => {
            const isEmpty = row.querySelector('td[colspan]') !== null;
            const matches = isEmpty || row.textContent.toLowerCase().includes(keyword);
            row.hidden = !matches;
            if (matches && !isEmpty) visible++;
        });

        countLabel.textContent = visible;
    }

    searchInput.addEventListener('input', filterTable);
    filterTable();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

