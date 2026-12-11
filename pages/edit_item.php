
<?php

require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Edit Data Barang';
$page_description = 'Perbarui informasi barang yang tersimpan di InvenTrack.';

// Mengambil ID barang dari URL
$item_id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

// Memastikan ID barang valid
if ($item_id === false) {
    header("Location: items.php");
    exit;
}

// Mengambil data barang berdasarkan ID
$stmt = mysqli_prepare($conn, "
    SELECT
        id,
        inventory_code,
        item_name,
        category_id,
        acquisition_date,
        description
    FROM items
    WHERE id = ?
");

if (!$stmt) {
    error_log("Gagal menyiapkan pengambilan data barang: " . mysqli_error($conn));
    exit("Terjadi kesalahan saat mengambil data barang.");
}

mysqli_stmt_bind_param($stmt, "i", $item_id);

if (!mysqli_stmt_execute($stmt)) {
    error_log("Gagal mengambil data barang: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    exit("Terjadi kesalahan saat mengambil data barang.");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    error_log("Gagal membaca hasil data barang: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    exit("Terjadi kesalahan saat membaca data barang.");
}

$item = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Jika barang tidak ditemukan
if (!$item) {
    header("Location: items.php");
    exit;
}

// Mengambil data kategori
$categories = mysqli_query($conn, "
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
");

if (!$categories) {
    error_log("Gagal mengambil data kategori: " . mysqli_error($conn));
    exit("Terjadi kesalahan saat mengambil data kategori.");
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($page_title); ?> | InvenTrack</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Dashboard CSS -->
    <link rel="stylesheet" href="../assets/css/dashboard.css">

</head>

<body>

    <div class="d-flex min-vh-100">

        <!-- Sidebar -->
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="flex-grow-1 overflow-hidden">

            <!-- Navbar -->
            <?php include __DIR__ . '/../includes/navbar.php'; ?>

            <!-- Content -->
            <div class="container-fluid p-4">

                <!-- Header Halaman -->
                <div class="d-flex justify-content-between align-items-center mb-4">

                    <div>
                        <h4 class="fw-bold mb-1">Edit Data Barang</h4>

                        <p class="text-muted mb-0">
                            Perbarui informasi barang yang tersimpan di InvenTrack.
                        </p>
                    </div>

                    <a href="items.php" class="btn btn-outline-secondary">
                        Kembali
                    </a>

                </div>

                <?php if (isset($_GET['error'])) {
                    $edit_errors = [
                        'invalid_date' => 'Tanggal perolehan tidak valid.',
                        'invalid_category' => 'Kategori yang dipilih tidak tersedia.',
                        'duplicate' => 'Kode inventaris sudah digunakan barang lain.'
                    ];
                    if (isset($edit_errors[$_GET['error']])) { ?>
                        <div class="alert alert-warning alert-dismissible fade show mt-3" role="alert">
                            <?= htmlspecialchars($edit_errors[$_GET['error']]); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php }
                } ?>

                <!-- Form Edit Barang -->
                <div class="card shadow-sm border-0 form-page-card">

                    <div class="card-body p-4">

                    <div class="form-section-heading">
                            <span class="form-section-icon"><i class="bi bi-pencil-square"></i></span>
                            <div><h5 class="mb-1">Perbarui Informasi Barang</h5><p class="mb-0">Periksa kembali data sebelum menyimpan perubahan.</p></div>
                        </div>

                        <form action="update_item.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                            <!-- ID Barang -->
                            <input
                                type="hidden"
                                name="id"
                                value="<?php echo (int) $item['id']; ?>"
                            >

                            <!-- Kode Inventaris -->
                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Kode Inventaris
                                </label>

                                <input
                                    type="text"
                                    name="inventory_code"
                                    class="form-control"
                                    value="<?php echo htmlspecialchars($item['inventory_code']); ?>"
                                    required
                                >

                            </div>

                            <!-- Nama Barang -->
                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Nama Barang
                                </label>

                                <input
                                    type="text"
                                    name="item_name"
                                    class="form-control"
                                    value="<?php echo htmlspecialchars($item['item_name']); ?>"
                                    required
                                >

                            </div>

                            <!-- Kategori -->
                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Kategori
                                </label>

                                <select name="category_id" class="form-select" required>

                                    <?php while ($category = mysqli_fetch_assoc($categories)) { ?>

                                        <option
                                            value="<?php echo (int) $category['id']; ?>"
                                            <?php echo ($item['category_id'] == $category['id']) ? 'selected' : ''; ?>
                                        >
                                            <?php echo htmlspecialchars($category['category_name']); ?>
                                        </option>

                                    <?php } ?>

                                </select>

                            </div>

                            <!-- Tanggal Perolehan -->
                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Tanggal Perolehan
                                </label>

                                <input
                                    type="date"
                                    name="acquisition_date"
                                    class="form-control"
                                    value="<?php echo htmlspecialchars($item['acquisition_date'] ?? ''); ?>"
                                    max="<?php echo date('Y-m-d'); ?>"
                                >

                            </div>

                            <!-- Deskripsi Barang -->
                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Deskripsi Barang
                                </label>

                                <textarea
                                    name="description"
                                    class="form-control"
                                    rows="4"
                                ><?php echo htmlspecialchars($item['description'] ?? ''); ?></textarea>

                            </div>

                            <!-- Tombol Aksi -->
                            <div class="d-flex justify-content-end gap-2 mt-4">

                                <a href="items.php" class="btn btn-secondary">
                                    Batal
                                </a>

                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-2"></i>
                                    Simpan Perubahan
                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
