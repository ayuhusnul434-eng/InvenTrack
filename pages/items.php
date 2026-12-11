
<?php

require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Data Barang';
$page_description = 'Kelola seluruh data inventaris barang sekolah.';

// Mengambil seluruh data barang
$query_items = mysqli_query($conn, "
    SELECT
        items.*,
        categories.category_name,
        rooms.room_name
    FROM items
    LEFT JOIN categories ON items.category_id = categories.id
    LEFT JOIN rooms ON items.room_id = rooms.id
    ORDER BY items.id DESC
");

// Memeriksa keberhasilan query
if (!$query_items) {
    error_log("Gagal mengambil data barang: " . mysqli_error($conn));
    exit("Terjadi kesalahan saat mengambil data barang.");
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
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                    <h4 class="fw-bold mb-0">Data Barang</h4>

                    <a href="add_item.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-2"></i>
                        Tambah Barang
                    </a>

                </div>

                <p class="text-muted mt-2">
                    Kelola seluruh data inventaris barang sekolah.
                </p>

                <!-- Notifikasi Berhasil -->
                <?php if (isset($_GET['success']) && $_GET['success'] === 'updated') { ?>

                    <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        Data barang berhasil diperbarui.

                        <button type="button" class="btn-close" data-bs-dismiss="alert"
                            aria-label="Close"></button>
                    </div>

                <?php } ?>

                <?php if (isset($_GET['success']) && $_GET['success'] === 'added') { ?>

                    <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        Data barang berhasil ditambahkan.

                        <button type="button" class="btn-close" data-bs-dismiss="alert"
                            aria-label="Close"></button>
                    </div>

                <?php } ?>

                <?php if (isset($_GET['success']) && $_GET['success'] === 'deleted') { ?>

                    <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        Data barang berhasil dihapus.

                        <button type="button" class="btn-close" data-bs-dismiss="alert"
                            aria-label="Close"></button>
                    </div>

                <?php } ?>

                <!-- Notifikasi Gagal -->
                <?php if (isset($_GET['error']) && $_GET['error'] === 'has_history') { ?>

                    <div class="alert alert-warning alert-dismissible fade show mt-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Barang tidak dapat dihapus karena memiliki riwayat transaksi,
                        perpindahan, atau perubahan kondisi.

                        <button type="button" class="btn-close" data-bs-dismiss="alert"
                            aria-label="Close"></button>
                    </div>

                <?php } ?>

                <?php if (isset($_GET['error']) && $_GET['error'] === 'not_found') { ?>

                    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                        <i class="bi bi-x-circle-fill me-2"></i>
                        Data barang tidak ditemukan.

                        <button type="button" class="btn-close" data-bs-dismiss="alert"
                            aria-label="Close"></button>
                    </div>

                <?php } ?>

                <?php if (isset($_GET['error']) && $_GET['error'] === 'delete_failed') { ?>

                    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                        <i class="bi bi-x-circle-fill me-2"></i>
                        Penghapusan barang gagal. Silakan coba kembali.

                        <button type="button" class="btn-close" data-bs-dismiss="alert"
                            aria-label="Close"></button>
                    </div>

                <?php } ?>

                <?php if (isset($_GET['error']) && in_array($_GET['error'], ['update_failed', 'invalid_data'], true)) { ?>
                    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                        Data barang gagal diperbarui atau data yang dikirim tidak valid. Silakan periksa kembali.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php } ?>

                <!-- Tabel Data Barang -->
                <div class="card border-0 shadow-sm mt-4">

                    <div class="card-body">

                        <div class="data-toolbar mb-3">
                                <div class="data-toolbar-heading">
                                    <div>
                                        <span class="data-eyebrow">DAFTAR DATA</span>
                                        <h5 class="mb-1">Data terdaftar</h5>
                                        <small class="text-muted">Gunakan pencarian untuk menemukan data dengan cepat.</small>
                                    </div>
                                    <div class="data-count"><i class="bi bi-list-check me-2"></i><span id="visibleCount">0</span> ditampilkan</div>
                                </div>
                                <div class="data-search-wrap">
                                    <i class="bi bi-search"></i>
                                    <input type="search" class="form-control" id="tableSearch" placeholder="Cari barang..." aria-label="Cari barang" autocomplete="off">
                                    <button type="button" class="data-search-clear" id="clearSearch" aria-label="Hapus pencarian" title="Hapus pencarian" hidden>
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="table-responsive">

                            <table id="inventoryTable" class="table table-hover align-middle">

                                <thead class="table-light">
                                    <tr>
                                        <th>No.</th>
                                        <th>Kode Inventaris</th>
                                        <th>Nama Barang</th>
                                        <th>Kategori</th>
                                        <th>Ruangan</th>
                                        <th>Kondisi</th>
                                        <th>Status Barang</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr data-search-empty hidden>
                                        <td colspan="8" class="text-center py-5">
                                            <div class="search-empty-state">
                                                <i class="bi bi-search"></i>
                                                <strong>Data tidak ditemukan</strong>
                                                <span>Coba gunakan kata kunci pencarian yang berbeda.</span>
                                            </div>
                                        </td>
                                    </tr>

                                    <?php if (mysqli_num_rows($query_items) > 0) { ?>

                                        <?php
                                        $no = 1;

                                        while ($item = mysqli_fetch_assoc($query_items)) {
                                        ?>

                                            <tr>

                                                <!-- Nomor -->
                                                <td>
                                                    <?php echo $no++; ?>
                                                </td>

                                                <!-- Kode Inventaris -->
                                                <td>
                                                    <?php echo htmlspecialchars($item['inventory_code']); ?>
                                                </td>

                                                <!-- Nama Barang -->
                                                <td>
                                                    <?php echo htmlspecialchars($item['item_name']); ?>
                                                </td>

                                                <!-- Kategori -->
                                                <td>
                                                    <?php echo htmlspecialchars($item['category_name'] ?? '-'); ?>
                                                </td>

                                                <!-- Ruangan -->
                                                <td>
                                                    <?php echo htmlspecialchars($item['room_name'] ?? '-'); ?>
                                                </td>

                                                <!-- Kondisi Barang -->
                                                <td>

                                                    <?php if ($item['condition_status'] === 'baik') { ?>

                                                        <span class="badge bg-success">
                                                            Baik
                                                        </span>

                                                    <?php } elseif ($item['condition_status'] === 'rusak ringan') { ?>

                                                        <span class="badge bg-warning text-dark">
                                                            Rusak Ringan
                                                        </span>

                                                    <?php } elseif ($item['condition_status'] === 'rusak berat') { ?>

                                                        <span class="badge bg-danger">
                                                            Rusak Berat
                                                        </span>

                                                    <?php } else { ?>

                                                        <span class="badge bg-secondary">
                                                            Tidak diketahui
                                                        </span>

                                                    <?php } ?>

                                                </td>

                                                <!-- Status Barang -->
                                                <td>

                                                    <?php if ($item['asset_status'] === 'aktif') { ?>

                                                        <span class="badge bg-success">
                                                            Aktif
                                                        </span>

                                                    <?php } elseif ($item['asset_status'] === 'keluar') { ?>

                                                        <span class="badge bg-danger">
                                                            Keluar
                                                        </span>

                                                    <?php } else { ?>

                                                        <span class="badge bg-secondary">
                                                            Tidak diketahui
                                                        </span>

                                                    <?php } ?>

                                                </td>

                                                <!-- Aksi -->
                                                <td class="text-nowrap">
                                                    <div class="table-actions">

                                                    <!-- Tombol Edit -->
                                                    <a href="edit_item.php?id=<?php echo (int) $item['id']; ?>"
                                                        class="btn-action-icon action-edit" title="Edit data" aria-label="Edit data">
                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    </a>

                                                    <!-- Tombol Hapus -->
                                                    <form action="delete_item.php"
                                                        method="POST"
                                                        class="d-inline"
                                                        onsubmit="return confirm('Yakin ingin menghapus barang ini?');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                                        <input type="hidden"
                                                            name="id"
                                                            value="<?php echo (int) $item['id']; ?>">

                                                        <button type="submit" class="btn-action-icon action-delete" title="Hapus data" aria-label="Hapus data">
                                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                                        </button>

                                                    </form>
                                                    </div>
                                                </td>

                                            </tr>

                                        <?php } ?>

                                    <?php } else { ?>

                                        <!-- Jika Data Barang Kosong -->
                                        <tr>

                                            <td colspan="8" class="text-center text-muted py-4">
                                                <i class="bi bi-box-seam fs-3 d-block mb-2"></i>
                                                Belum ada data barang.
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

    <!-- Bootstrap JavaScript -->
    <script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('tableSearch');
    const table = document.getElementById('inventoryTable');
    const countLabel = document.getElementById('visibleCount');
    const clearButton = document.getElementById('clearSearch');
    if (!searchInput || !table || !countLabel) return;

    const rows = Array.from(table.querySelectorAll('tbody tr:not([data-search-empty])'));
    const dataRows = rows.filter(row => !row.querySelector('td[colspan]'));
    const emptySearchRow = table.querySelector('[data-search-empty]');

    function filterRows() {
        const keyword = searchInput.value.trim().toLocaleLowerCase('id');
        let visible = 0;

        rows.forEach(function (row) {
            const isEmptyMessage = row.querySelector('td[colspan]') !== null;
            const matches = isEmptyMessage || row.textContent.toLocaleLowerCase('id').includes(keyword);
            row.hidden = !matches;
            if (matches && !isEmptyMessage) visible++;
        });

        countLabel.textContent = visible;
        if (emptySearchRow) {
            emptySearchRow.hidden = dataRows.length === 0 || visible > 0 || keyword === '';
        }
        if (clearButton) clearButton.hidden = keyword === '';
    }

    searchInput.addEventListener('input', filterRows);
    if (clearButton) {
        clearButton.addEventListener('click', function () {
            searchInput.value = '';
            searchInput.focus();
            filterRows();
        });
    }
    filterRows();
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
