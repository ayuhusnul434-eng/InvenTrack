<?php

require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Tambah Barang';
$page_description = 'Tambahkan data inventaris barang baru ke dalam sistem.';

// Mengambil data kategori
$query_categories = mysqli_query($conn, "
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
");

// Mengambil data ruangan
$query_rooms = mysqli_query($conn, "
    SELECT id, room_name
    FROM rooms
    ORDER BY room_name ASC
");

// Memeriksa keberhasilan query
if (!$query_categories || !$query_rooms) {
    error_log("Gagal mengambil data kategori atau ruangan: " . mysqli_error($conn));
    exit("Terjadi kesalahan saat mengambil data kategori atau ruangan.");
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

                <h4 class="fw-bold">Tambah Barang</h4>

                <p class="text-muted">
                    Tambahkan data inventaris barang baru ke dalam sistem.
                </p>

                <!-- Notifikasi Error -->
                <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid_date') { ?>

                    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Tanggal perolehan tidak valid. Silakan periksa kembali.

                        <button type="button" class="btn-close" data-bs-dismiss="alert"
                            aria-label="Close"></button>
                    </div>

                <?php } ?>

                <?php if (isset($_GET['error']) && $_GET['error'] === 'duplicate') { ?>

                    <div class="alert alert-warning alert-dismissible fade show mt-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Kode inventaris sudah digunakan. Gunakan kode yang berbeda.

                        <button type="button" class="btn-close" data-bs-dismiss="alert"
                            aria-label="Close"></button>
                    </div>

                <?php } ?>

                <?php if (isset($_GET['error']) && $_GET['error'] === 'failed') { ?>

                    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                        <i class="bi bi-x-circle-fill me-2"></i>
                        Data barang gagal disimpan. Silakan coba kembali.

                        <button type="button" class="btn-close" data-bs-dismiss="alert"
                            aria-label="Close"></button>
                    </div>

                <?php } ?>

                <?php if (isset($_GET['error']) && in_array($_GET['error'], ['invalid_data', 'invalid_category', 'invalid_room', 'invalid_condition'], true)) { ?>
                    <div class="alert alert-warning alert-dismissible fade show mt-3" role="alert">
                        Data barang belum lengkap atau pilihan kategori, ruangan, maupun kondisi tidak valid.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php } ?>

                <!-- Form Tambah Barang -->
                <div class="card border-0 shadow-sm mt-4 form-page-card">

                    <div class="card-body p-4">

<div class="form-section-heading">
                            <span class="form-section-icon"><i class="bi bi-box-seam"></i></span>
                            <div><h5 class="mb-1">Informasi Barang</h5><p class="mb-0">Lengkapi identitas, kategori, lokasi, dan kondisi barang.</p></div>
                        </div>

                        <form action="save_item.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                            <!-- Kode Inventaris -->
                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Kode Inventaris
                                </label>

                                <input
                                    type="text"
                                    name="inventory_code"
                                    class="form-control"
                                    placeholder="Contoh: INV-001"
                                    required
                                >

                                <small class="text-muted">
                                    Masukkan kode unik untuk setiap barang.
                                </small>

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
                                    placeholder="Contoh: Komputer Desktop"
                                    required
                                >

                            </div>

                            <!-- Kategori Barang -->
                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Kategori Barang
                                </label>

                                <select name="category_id" class="form-select" required>

                                    <option value="">Pilih Kategori</option>

                                    <?php while ($category = mysqli_fetch_assoc($query_categories)) { ?>

                                        <option value="<?php echo (int) $category['id']; ?>">
                                            <?php echo htmlspecialchars($category['category_name']); ?>
                                        </option>

                                    <?php } ?>

                                </select>

                            </div>

                            <!-- Ruangan -->
                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Ruangan
                                </label>

                                <select name="room_id" class="form-select" required>

                                    <option value="">Pilih Ruangan</option>

                                    <?php while ($room = mysqli_fetch_assoc($query_rooms)) { ?>

                                        <option value="<?php echo (int) $room['id']; ?>">
                                            <?php echo htmlspecialchars($room['room_name']); ?>
                                        </option>

                                    <?php } ?>

                                </select>

                            </div>

                            <!-- Kondisi Barang -->
                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Kondisi Barang
                                </label>

                                <select name="condition_status" class="form-select" required>

                                    <option value="">Pilih Kondisi</option>

                                    <option value="baik">Baik</option>

                                    <option value="rusak ringan">Rusak Ringan</option>

                                    <option value="rusak berat">Rusak Berat</option>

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
                                    rows="3"
                                    placeholder="Masukkan deskripsi atau keterangan barang"
                                ></textarea>

                            </div>

                            <!-- Tombol Aksi -->
                            <div class="d-flex justify-content-end gap-2 mt-4">

                                <a href="items.php" class="btn btn-secondary">
                                    Batal
                                </a>

                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-2"></i>
                                    Simpan Barang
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
