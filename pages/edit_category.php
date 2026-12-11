
<?php

require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

// Mengambil ID kategori
$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($id === false) {
    header("Location: categories.php");
    exit;
}

// Mengambil data kategori berdasarkan ID
$stmt = mysqli_prepare($conn, "
    SELECT *
    FROM categories
    WHERE id = ?
");

if (!$stmt) {
    error_log('Gagal menyiapkan data kategori: ' . mysqli_error($conn));
    exit('Terjadi kesalahan saat mengambil data kategori.');
}

mysqli_stmt_bind_param($stmt, "i", $id);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    exit('Terjadi kesalahan saat mengambil data kategori.');
}

$result = mysqli_stmt_get_result($stmt);
$category = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

// Jika kategori tidak ditemukan
if (!$category) {
    header("Location: categories.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Kategori | InvenTrack</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/dashboard.css">

</head>
<body>

<div class="d-flex">

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="flex-grow-1">

        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <div class="container-fluid p-4">

            <h2 class="mb-4">Edit Kategori</h2>

            <div class="card shadow-sm form-page-card">
                <div class="card-body">

                    <div class="form-section-heading">
                        <span class="form-section-icon"><i class="bi bi-pencil-square"></i></span>
                        <div><h5 class="mb-1">Perbarui Kategori</h5><p class="mb-0">Ubah nama atau deskripsi kategori inventaris.</p></div>
                    </div>

                    <?php if (isset($_GET['error'])) {
                        $messages = [
                            'duplicate' => 'Nama kategori sudah digunakan kategori lain.',
                            'save_failed' => 'Perubahan kategori gagal disimpan.'
                        ];
                        if (isset($messages[$_GET['error']])) { ?>
                            <div class="alert alert-warning" role="alert"><?= htmlspecialchars($messages[$_GET['error']]); ?></div>
                        <?php }
                    } ?>

                    <form action="update_category.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                        <input type="hidden" name="id" value="<?php echo $category['id']; ?>">

                        <div class="mb-3">
                            <label class="form-label">Nama Kategori</label>

                            <input
                                type="text"
                                name="category_name"
                                class="form-control"
                                value="<?php echo htmlspecialchars($category['category_name']); ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>

                            <textarea
                                name="description"
                                class="form-control"
                                rows="4"
                            ><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            Simpan Perubahan
                        </button>

                        <a href="categories.php" class="btn btn-secondary">
                            Batal
                        </a>

                    </form>

                </div>
            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
