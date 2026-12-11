
<?php

require_once __DIR__ . '/../auth/check_user.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Data Barang';
$page_description = 'Melihat data inventaris barang sekolah.';

// Mengambil kata kunci pencarian
$keyword = is_string($_GET['keyword'] ?? null) ? trim($_GET['keyword']) : '';

// Query data barang aktif
$sql = "
    SELECT 
        items.*,
        categories.category_name,
        rooms.room_name
    FROM items
    LEFT JOIN categories ON items.category_id = categories.id
    LEFT JOIN rooms ON items.room_id = rooms.id
    WHERE items.asset_status = 'aktif'
";

// Jika pengguna melakukan pencarian
if ($keyword !== '') {
    $sql .= "
        AND (
            items.inventory_code LIKE ?
            OR items.item_name LIKE ?
            OR categories.category_name LIKE ?
            OR rooms.room_name LIKE ?
        )
    ";
}

$sql .= " ORDER BY items.id DESC";

$stmt = mysqli_prepare($conn, $sql);

// Memeriksa apakah query berhasil disiapkan
if (!$stmt) {
    error_log("Gagal menyiapkan query data barang pengguna: " . mysqli_error($conn));
    exit("Terjadi kesalahan saat mengambil data barang.");
}

// Menghubungkan kata kunci pencarian jika tersedia
if ($keyword !== '') {
    $search = "%$keyword%";

    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $search,
        $search,
        $search,
        $search
    );
}

// Menjalankan query
if (!mysqli_stmt_execute($stmt)) {
    error_log("Gagal mengambil data barang pengguna: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    exit("Terjadi kesalahan saat mengambil data barang.");
}

$query_items = mysqli_stmt_get_result($stmt);

// Memeriksa apakah hasil query berhasil diperoleh
if (!$query_items) {
    error_log("Gagal memperoleh hasil data barang pengguna: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    exit("Terjadi kesalahan saat menampilkan data barang.");
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Barang | InvenTrack</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Dashboard CSS -->
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

    <div class="d-flex min-vh-100">

        <!-- Sidebar User -->
        <?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

        <!-- Main Content -->
        <div class="flex-grow-1 overflow-hidden">

            <!-- Navbar -->
            <?php include __DIR__ . '/../includes/navbar.php'; ?>

            <!-- Content -->
            <div class="container-fluid p-4">

                <h4 class="fw-bold mb-0">Data Barang</h4>

                <p class="text-muted">
                    Informasi seluruh barang inventaris sekolah yang masih aktif.
                </p>

                <!-- Form Pencarian -->
                <div class="card border-0 shadow-sm mt-3 mb-4">

                    <div class="card-body">

                        <form method="GET" class="row g-2">

                            <div class="col-md-9">

                                <input
                                    type="text"
                                    name="keyword"
                                    class="form-control"
                                    placeholder="Cari kode barang, nama, kategori, atau ruangan..."
                                    value="<?php echo htmlspecialchars($keyword); ?>"
                                >

                            </div>

                            <div class="col-md-3 d-flex gap-2">

                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-search me-1"></i>
                                    Cari
                                </button>

                                <a href="items_user.php" class="btn btn-secondary w-100">
                                    Reset
                                </a>

                            </div>

                        </form>

                    </div>

                </div>


                <!-- Tabel Data Barang -->
                <div class="card border-0 shadow-sm mt-4">

                    <div class="card-body">

                        <div class="table-responsive">

                            <table class="table table-hover align-middle">

                                <thead class="table-light">
                                    <tr>
                                        <th>No.</th>
                                        <th>Kode Inventaris</th>
                                        <th>Nama Barang</th>
                                        <th>Kategori</th>
                                        <th>Ruangan</th>
                                        <th>Kondisi</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php
                                    $no = 1;

                                    while ($item = mysqli_fetch_assoc($query_items)) {
                                    ?>

                                        <tr>

                                            <td><?php echo $no++; ?></td>

                                            <td>
                                                <?php echo htmlspecialchars($item['inventory_code']); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($item['item_name']); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($item['category_name'] ?? '-'); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($item['room_name'] ?? '-'); ?>
                                            </td>

                                            <td>

                                                <?php if ($item['condition_status'] === 'baik') { ?>

                                                    <span class="badge bg-success">Baik</span>

                                                <?php } elseif ($item['condition_status'] === 'rusak ringan') { ?>

                                                    <span class="badge bg-warning text-dark">Rusak Ringan</span>

                                                <?php } elseif ($item['condition_status'] === 'rusak berat') { ?>

                                                    <span class="badge bg-danger">Rusak Berat</span>

                                                <?php } else { ?>

                                                    <span class="badge bg-secondary">Tidak Diketahui</span>

                                                <?php } ?>

                                            </td>

                                        </tr>

                                    <?php } ?>

                                    <?php if (mysqli_num_rows($query_items) == 0) { ?>

                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                Belum ada data barang aktif.
                                            </td>
                                        </tr>

                                    <?php } ?>

                                </tbody>

                            </table>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
