
<?php

require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Manajemen Kategori';
$page_description = 'Kelola kategori barang inventaris sekolah';

// Mengambil seluruh data kategori
$query = mysqli_query($conn, "
    SELECT *
    FROM categories
    ORDER BY category_name ASC
");

if (!$query) {
    error_log('Gagal mengambil kategori: ' . mysqli_error($conn));
    exit('Terjadi kesalahan saat mengambil data kategori.');
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Kategori | InvenTrack</title>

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

                <div class="d-flex flex-wrap justify-content-between align-items-center">

                    <h4 class="fw-bold mb-0">Manajemen Kategori</h4>

                    <a href="add_category.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>
                        Tambah Kategori
                    </a>

                </div>

                <p class="text-muted">
                    Kelola kategori barang inventaris sekolah.
                </p>

                <?php
                $category_messages = [
                    'added' => ['success', 'Kategori berhasil ditambahkan.'],
                    'updated' => ['success', 'Kategori berhasil diperbarui.'],
                    'deleted' => ['success', 'Kategori berhasil dihapus.'],
                    'in_use' => ['warning', 'Kategori tidak dapat dihapus karena masih digunakan oleh barang.'],
                    'delete_failed' => ['danger', 'Kategori gagal dihapus.'],
                    'invalid_data' => ['warning', 'Data kategori tidak valid.']
                ];
                $category_notice = $_GET['success'] ?? $_GET['error'] ?? '';
                if (isset($category_messages[$category_notice])) {
                    [$notice_type, $notice_text] = $category_messages[$category_notice];
                ?>
                    <div class="alert alert-<?= $notice_type; ?> alert-dismissible fade show mt-3" role="alert">
                        <?= htmlspecialchars($notice_text); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php } ?>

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
                                    <input type="search" class="form-control" id="tableSearch" placeholder="Cari kategori..." aria-label="Cari kategori" autocomplete="off">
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
                                        <th>Nama Kategori</th>
                                        <th>Deskripsi</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                               <tbody>
                                    <tr data-search-empty hidden>
                                        <td colspan="4" class="text-center py-5">
                                            <div class="search-empty-state">
                                                <i class="bi bi-search"></i>
                                                <strong>Data tidak ditemukan</strong>
                                                <span>Coba gunakan kata kunci pencarian yang berbeda.</span>
                                            </div>
                                        </td>
                                    </tr>

                                   <?php if (mysqli_num_rows($query) > 0) { ?>

                                    <?php
                                     $no = 1;
                                       while ($category = mysqli_fetch_assoc($query)) {
                                  ?>

                                    <tr>

                                        <td><?php echo $no++; ?></td>

                                        <td>
                                            <?php echo htmlspecialchars($category['category_name']); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($category['description'] ?? ''); ?>
                                        </td>

                                        <td class="text-nowrap">
                                            <div class="table-actions">

                                            <a href="edit_category.php?id=<?php echo $category['id']; ?>"
                                                class="btn-action-icon action-edit" title="Edit data" aria-label="Edit data">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </a>

                                            <form action="delete_category.php" method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori ini?');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                                <input type="hidden" name="id" value="<?php echo $category['id']; ?>">

                                                <button type="submit" class="btn-action-icon action-delete" title="Hapus data" aria-label="Hapus data">
                                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                                </button>

                                            </form>
                                            </div>
                                        </td>

                                    </tr>

                                           <?php } ?>

                                            <?php } else { ?>

                                          <tr>
                                         <td colspan="4" class="text-center text-muted py-4">
                                             Belum ada data kategori.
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
