<?php

require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Riwayat Kondisi Barang';
$page_description = 'Kelola dan catat perubahan kondisi barang inventaris sekolah';

// Mengambil data barang yang masih aktif
$query_items = mysqli_query($conn, "
    SELECT id, inventory_code, item_name, condition_status
    FROM items
    WHERE asset_status = 'aktif'
    ORDER BY item_name ASC
");

// Mengambil riwayat perubahan kondisi barang
$query_history = mysqli_query($conn, "
    SELECT
        ch.id,
        i.inventory_code,
        i.item_name,
        ch.old_condition,
        ch.new_condition,
        ch.change_date,
        ch.notes,
        u.name AS user_name
    FROM condition_histories ch
    JOIN items i ON ch.item_id = i.id
    JOIN users u ON ch.user_id = u.id
    ORDER BY ch.change_date DESC, ch.id DESC
");

if (!$query_items || !$query_history) {
    error_log('Gagal mengambil data riwayat kondisi: ' . mysqli_error($conn));
    exit('Terjadi kesalahan saat mengambil data kondisi barang.');
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kondisi Barang | InvenTrack</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/activity-pages.css">

</head>
<body class="module-page">

<div class="d-flex min-vh-100">

    <!-- Sidebar -->
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-grow-1">

        <!-- Navbar -->
        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <!-- Content -->
        <div class="container-fluid p-4">

            <!-- Notifikasi Berhasil -->
            <?php if (isset($_GET['success']) && $_GET['success'] === 'updated'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>
                    Kondisi barang berhasil diperbarui dan riwayat perubahan berhasil disimpan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Notifikasi Gagal -->
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i>

                    <?php
                    $error_messages = [
                        'empty' => 'Barang dan kondisi baru wajib dipilih.',
                        'invalid_item' => 'ID barang tidak valid.',
                        'invalid_condition' => 'Kondisi barang tidak valid.',
                        'item_not_found' => 'Barang tidak ditemukan atau sudah tidak aktif.',
                        'same_condition' => 'Kondisi barang sama dengan kondisi saat ini.',
                        'save_failed' => 'Gagal menyimpan perubahan kondisi barang.'
                    ];

                    echo htmlspecialchars(
                        $error_messages[$_GET['error']] ?? 'Terjadi kesalahan.'
                    );
                    ?>

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="mb-4">
                <h3 class="fw-bold">Riwayat Perubahan Kondisi Barang</h3>
                <p class="text-muted mb-0">
                    Kelola dan catat perubahan kondisi barang inventaris sekolah.
                </p>
            </div>

            <!-- Ringkasan Riwayat Kondisi -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="stat-card stat-blue">
                        <div><span>Total Riwayat</span><strong><?= number_format(mysqli_num_rows($query_history)); ?></strong><small>Perubahan kondisi tercatat</small></div>
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stat-card stat-green">
                        <div><span>Barang Aktif</span><strong><?= number_format(mysqli_num_rows($query_items)); ?></strong><small>Barang yang dapat diperbarui kondisinya</small></div>
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
            </div>

            <!-- Form Perubahan Kondisi -->
            <section class="activity-panel condition-panel mb-4">
                <div class="activity-panel-heading">
                    <div class="activity-heading-icon condition-icon"><i class="bi bi-clipboard2-pulse"></i></div>
                    <div>
                        <span class="activity-eyebrow">PEMANTAUAN ASET</span>
                        <h5 class="mb-1">Perbarui Kondisi Barang</h5>
                        <p class="mb-0">Catat kondisi terbaru agar informasi inventaris selalu akurat.</p>
                    </div>
                </div>

                <form action="save_condition.php" method="POST" class="activity-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="form-section-label"><span>01</span> Pilih barang</div>
                            <label for="item_id" class="form-label fw-semibold">Barang yang akan diperiksa</label>
                            <select name="item_id" id="item_id" class="form-select" required>
                                <option value="">Pilih barang inventaris</option>
                                <?php while ($item = mysqli_fetch_assoc($query_items)): ?>
                                    <option value="<?= $item['id'] ?>" data-condition="<?= htmlspecialchars($item['condition_status'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($item['inventory_code']) ?> — <?= htmlspecialchars($item['item_name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <div class="form-hint"><i class="bi bi-info-circle me-1"></i>Kondisi saat ini akan ditampilkan setelah barang dipilih.</div>

                            <div class="form-section-label mt-4"><span>02</span> Tentukan kondisi terbaru</div>
                            <label for="new_condition" class="form-label fw-semibold">Kondisi barang setelah pemeriksaan</label>
                            <div class="condition-choice-grid">
                                <label class="condition-choice condition-good" for="condition_good">
                                    <input type="radio" name="new_condition" id="condition_good" value="baik" required>
                                    <span class="condition-choice-icon"><i class="bi bi-check-circle-fill"></i></span>
                                    <span><strong>Baik</strong><small>Berfungsi normal</small></span>
                                </label>
                                <label class="condition-choice condition-light" for="condition_light">
                                    <input type="radio" name="new_condition" id="condition_light" value="rusak ringan">
                                    <span class="condition-choice-icon"><i class="bi bi-exclamation-circle-fill"></i></span>
                                    <span><strong>Rusak Ringan</strong><small>Perlu perbaikan kecil</small></span>
                                </label>
                                <label class="condition-choice condition-heavy" for="condition_heavy">
                                    <input type="radio" name="new_condition" id="condition_heavy" value="rusak berat">
                                    <span class="condition-choice-icon"><i class="bi bi-x-octagon-fill"></i></span>
                                    <span><strong>Rusak Berat</strong><small>Tidak berfungsi optimal</small></span>
                                </label>
                            </div>
                            <div class="mt-3">
                                <label for="notes" class="form-label fw-semibold">Catatan pemeriksaan <span class="text-muted fw-normal">(opsional)</span></label>
                                <textarea name="notes" id="notes" class="form-control" rows="3" maxlength="255" placeholder="Contoh: layar proyektor mengalami garis, perlu pemeriksaan teknisi"></textarea>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <aside class="condition-preview h-100" aria-live="polite">
                                <span class="activity-eyebrow">STATUS BARANG</span>
                                <h6 class="fw-bold mt-1 mb-3">Ringkasan pemeriksaan</h6>
                                <div class="condition-preview-item">
                                    <div class="condition-preview-icon"><i class="bi bi-box-seam"></i></div>
                                    <div><small>BARANG DIPILIH</small><strong id="conditionItemPreview">Belum ada barang</strong></div>
                                </div>
                                <div class="condition-change-flow">
                                    <div><small>KONDISI SAAT INI</small><strong id="oldConditionPreview" class="condition-status status-neutral">Belum diketahui</strong></div>
                                    <i class="bi bi-arrow-down"></i>
                                    <div><small>KONDISI TERBARU</small><strong id="newConditionPreview" class="condition-status status-neutral">Belum dipilih</strong></div>
                                </div>
                                <div class="condition-guidance" id="conditionGuidance"><i class="bi bi-lightbulb me-2"></i>Pilih barang dan hasil pemeriksaan untuk melihat ringkasan perubahan.</div>
                                <div class="movement-note"><i class="bi bi-journal-check me-2"></i>Setiap perubahan akan tersimpan pada riwayat kondisi barang.</div>
                            </aside>
                        </div>
                    </div>
                    <div class="activity-form-footer">
                        <span><i class="bi bi-asterisk me-1"></i>Pilih kondisi sesuai hasil pemeriksaan.</span>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2-circle me-2"></i>Simpan Kondisi</button>
                    </div>
                </form>
            </section>

            <!-- Tabel Riwayat Perubahan Kondisi -->
            <div class="card shadow-sm border-0 mt-4">

                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-clock-history me-2"></i>
                        Riwayat Perubahan Kondisi
                    </h5>
                </div>

                <div class="card-body">
                    <div class="data-toolbar mb-3">
                        <div class="data-toolbar-heading">
                            <div>
                                <span class="data-eyebrow">DATA KONDISI</span>
                                <h5 class="mb-0">Daftar Riwayat</h5>
                            </div>
                            <div class="data-count"><i class="bi bi-list-check me-2"></i><span id="visibleCount">0</span> ditampilkan</div>
                        </div>
                        <div class="data-search-wrap">
                            <i class="bi bi-search"></i>
                            <input type="search" class="form-control" id="tableSearch" placeholder="Cari riwayat kondisi..." aria-label="Cari riwayat kondisi">
                        </div>
                    </div>
                    <div class="table-responsive">

                        <table class="table table-bordered table-hover align-middle" id="inventoryTable">

                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th>Kondisi Lama</th>
                                    <th>Kondisi Baru</th>
                                    <th>Tanggal Perubahan</th>
                                    <th>Pengguna</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php $no = 1; ?>

                            <?php while ($history = mysqli_fetch_assoc($query_history)): ?>

                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= htmlspecialchars($history['inventory_code']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($history['item_name']) ?>
                                    </td>

                                    <td>
                                        <?php
                                        $old_condition_class = match ($history['old_condition']) {
                                            'baik' => 'bg-success',
                                            'rusak ringan' => 'bg-warning text-dark',
                                            'rusak berat' => 'bg-danger',
                                            default => 'bg-secondary'
                                        };
                                        ?>

                                        <span class="badge <?= $old_condition_class ?>">
                                            <?= htmlspecialchars(ucwords($history['old_condition'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php
                                        $new_condition_class = match ($history['new_condition']) {
                                            'baik' => 'bg-success',
                                            'rusak ringan' => 'bg-warning text-dark',
                                            'rusak berat' => 'bg-danger',
                                            default => 'bg-secondary'
                                        };
                                        ?>

                                        <span class="badge <?= $new_condition_class ?>">
                                            <?= htmlspecialchars(ucwords($history['new_condition'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= date('d-m-Y H:i', strtotime($history['change_date'])) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($history['user_name']) ?>
                                    </td>

                                    <td>
                                        <?= !empty($history['notes'])
                                            ? htmlspecialchars($history['notes'])
                                            : '-' ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                            <?php if (mysqli_num_rows($query_history) === 0): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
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

<script>
    // Menghapus parameter notifikasi dari URL
    const currentUrl = new URL(window.location.href);

    currentUrl.searchParams.delete('success');
    currentUrl.searchParams.delete('error');

    // Memperbarui URL tanpa reload halaman
    window.history.replaceState(
        {},
        document.title,
        currentUrl.pathname + currentUrl.search + currentUrl.hash
    );
</script>

<script>
    // Menampilkan perbandingan kondisi saat ini dan kondisi terbaru.
    const itemConditionSelect = document.getElementById('item_id');
    const itemPreview = document.getElementById('conditionItemPreview');
    const oldPreview = document.getElementById('oldConditionPreview');
    const newPreview = document.getElementById('newConditionPreview');
    const guidance = document.getElementById('conditionGuidance');
    const conditionRadios = document.querySelectorAll('input[name="new_condition"]');

    function conditionLabel(value) {
        return value ? value.replace(/\b\w/g, letter => letter.toUpperCase()) : 'Belum diketahui';
    }

    function conditionClass(value) {
        if (value === 'baik') return 'status-good';
        if (value === 'rusak ringan') return 'status-light';
        if (value === 'rusak berat') return 'status-heavy';
        return 'status-neutral';
    }

    function updateConditionPreview() {
        const selectedItem = itemConditionSelect.selectedOptions[0];
        const oldValue = selectedItem?.dataset.condition || '';
        const newValue = document.querySelector('input[name="new_condition"]:checked')?.value || '';
        itemPreview.textContent = selectedItem?.value ? selectedItem.textContent.trim() : 'Belum ada barang';
        oldPreview.textContent = conditionLabel(oldValue);
        oldPreview.className = `condition-status ${conditionClass(oldValue)}`;
        newPreview.textContent = newValue ? conditionLabel(newValue) : 'Belum dipilih';
        newPreview.className = `condition-status ${conditionClass(newValue)}`;

        if (!selectedItem?.value || !newValue) {
            guidance.innerHTML = '<i class="bi bi-lightbulb me-2"></i>Pilih barang dan hasil pemeriksaan untuk melihat ringkasan perubahan.';
        } else if (oldValue === newValue) {
            guidance.innerHTML = '<i class="bi bi-exclamation-circle me-2"></i>Kondisi yang dipilih sama dengan kondisi saat ini.';
        } else {
            guidance.innerHTML = '<i class="bi bi-check-circle me-2"></i>Perubahan kondisi siap disimpan dan akan dicatat pada riwayat.';
        }
    }

    itemConditionSelect.addEventListener('change', updateConditionPreview);
    conditionRadios.forEach(radio => radio.addEventListener('change', updateConditionPreview));
    updateConditionPreview();

    // Pencarian langsung pada tabel riwayat perubahan kondisi.
    const searchInput = document.getElementById('tableSearch');
    const tableRows = document.querySelectorAll('#inventoryTable tbody tr');
    const countLabel = document.getElementById('visibleCount');

    function filterConditionHistory() {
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

    searchInput.addEventListener('input', filterConditionHistory);
    filterConditionHistory();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>