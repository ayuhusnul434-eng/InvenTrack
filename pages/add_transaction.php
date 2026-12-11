
<?php

require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Tambah Transaksi';
$page_description = 'Catat transaksi barang masuk dan barang keluar inventaris sekolah';

// Mengambil seluruh barang beserta status dan stok transaksinya
$query_items = mysqli_query($conn, "
    SELECT
        i.id,
        i.inventory_code,
        i.item_name,
        i.asset_status,
        COALESCE(
            SUM(
                CASE
                    WHEN st.transaction_type = 'masuk' THEN st.quantity
                    WHEN st.transaction_type = 'keluar' THEN -st.quantity
                    ELSE 0
                END
            ), 0
        ) AS current_stock
    FROM items i
    LEFT JOIN stock_transactions st ON st.item_id = i.id
    GROUP BY
        i.id,
        i.inventory_code,
        i.item_name,
        i.asset_status
    ORDER BY i.item_name ASC
");

if (!$query_items) {
    error_log('Gagal mengambil pilihan barang transaksi: ' . mysqli_error($conn));
    exit('Terjadi kesalahan saat mengambil data barang.');
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Transaksi | InvenTrack</title>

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

            <div class="d-flex justify-content-between align-items-center mb-4">

                <div>
                    <h2 class="fw-bold mb-1">Tambah Transaksi</h2>
                    <p class="text-muted mb-0">
                        Catat transaksi barang masuk dan barang keluar inventaris sekolah.
                    </p>
                </div>

                <a href="transactions.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali
                </a>

            </div>

            <?php if (isset($_GET['error']) && $_GET['error'] === 'insufficient_stock') : ?>
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    Transaksi gagal! Salah satu barang tidak tersedia untuk dikeluarkan.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid_selection') : ?>
                <div class="alert alert-warning" role="alert">Pilih barang dan jenis transaksi yang valid.</div>
            <?php endif; ?>

            <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid_date') : ?>
                <div class="alert alert-warning" role="alert">Tanggal transaksi tidak valid atau melebihi tanggal hari ini.</div>
            <?php endif; ?>

            <?php if (isset($_GET['error']) && $_GET['error'] === 'already_received') : ?>
                <div class="alert alert-warning" role="alert">Barang aktif tersebut sudah memiliki transaksi masuk.</div>
            <?php endif; ?>

            <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid_item') : ?>
                <div class="alert alert-warning" role="alert">Salah satu barang tidak ditemukan atau statusnya tidak valid.</div>
            <?php endif; ?>

            <?php if (isset($_GET['error']) && $_GET['error'] === 'save_failed') : ?>
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    Transaksi gagal disimpan. Silakan coba kembali.
                </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">Formulir Transaksi</h5>

                    <form action="save_transaction.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                        <div class="mb-3">

                            <label for="transaction_type" class="form-label fw-semibold">
                                Jenis Transaksi
                            </label>

                            <select
                                name="transaction_type"
                                id="transaction_type"
                                class="form-select"
                                required
                            >
                                <option value="">-- Pilih Jenis Transaksi --</option>
                                <option value="masuk">Barang Masuk</option>
                                <option value="keluar">Barang Keluar</option>
                            </select>

                        </div>

                        <div class="mb-3">

                            <label for="item_ids" class="form-label fw-semibold">
                                Pilih Barang
                            </label>

                            <select
                                name="item_ids[]"
                                id="item_ids"
                                class="form-select"
                                multiple
                                size="7"
                                required
                                disabled
                            >

                                <?php while ($item = mysqli_fetch_assoc($query_items)) : ?>

                                    <option
                                        value="<?php echo (int) $item['id']; ?>"
                                        data-status="<?php echo htmlspecialchars($item['asset_status']); ?>"
                                        data-stock="<?php echo (int) $item['current_stock']; ?>"
                                    >
                                        <?php
                                            echo htmlspecialchars(
                                                $item['inventory_code'] . ' - ' . $item['item_name']
                                            );
                                        ?>
                                    </option>

                                <?php endwhile; ?>

                            </select>

                            <small class="text-muted">
                                Pilih jenis transaksi terlebih dahulu. Gunakan Ctrl
                                untuk memilih beberapa barang sekaligus.
                            </small>

                        </div>

                        <div id="item_info" class="mb-3">
                            <small class="text-muted">
                                Informasi barang akan ditampilkan setelah jenis transaksi dipilih.
                            </small>
                        </div>

                        <div class="mb-3">

                            <label for="transaction_date" class="form-label fw-semibold">
                                Tanggal Transaksi
                            </label>

                            <input
                                type="date"
                                name="transaction_date"
                                id="transaction_date"
                                class="form-control"
                                value="<?php echo date('Y-m-d'); ?>"
                                max="<?php echo date('Y-m-d'); ?>"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label for="notes" class="form-label fw-semibold">
                                Keterangan
                            </label>

                            <textarea
                                name="notes"
                                id="notes"
                                class="form-control"
                                rows="3"
                                placeholder="Masukkan keterangan transaksi (opsional)"
                            ></textarea>

                        </div>

                        <div class="d-flex gap-2 mt-4">

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i>
                                Simpan Transaksi
                            </button>

                            <a href="transactions.php" class="btn btn-outline-secondary">
                                Batal
                            </a>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

    // Mengambil elemen formulir
    const transactionType = document.getElementById('transaction_type');
    const itemSelect = document.getElementById('item_ids');
    const itemInfo = document.getElementById('item_info');

    // Mengatur pilihan barang berdasarkan jenis transaksi
    function updateItemOptions() {

        const type = transactionType.value;
        let availableCount = 0;

        itemSelect.disabled = !type;

        // Memeriksa setiap pilihan barang
        Array.from(itemSelect.options).forEach(option => {

            const status = option.dataset.status;
            const stock = parseInt(option.dataset.stock) || 0;

            let available = false;

            if (type === 'masuk') {

                // Barang aktif tanpa transaksi masuk sebelumnya
                // atau barang yang sebelumnya sudah keluar
                available = status === 'keluar' || stock === 0;

            } else if (type === 'keluar') {

                // Barang harus aktif dan memiliki stok tersedia
                available = status === 'aktif' && stock > 0;

            }

            option.hidden = !available;
            option.disabled = !available;

            if (!available) {
                option.selected = false;
            } else {
                availableCount++;
            }

        });

        // Menampilkan informasi pilihan barang
        if (!type) {

            itemInfo.innerHTML = `
                <small class="text-muted">
                    Pilih jenis transaksi terlebih dahulu.
                </small>
            `;

        } else if (availableCount === 0) {

            itemInfo.innerHTML = `
                <div class="alert alert-warning py-2 mb-0">
                    Tidak ada barang yang tersedia untuk jenis transaksi ini.
                </div>
            `;

        } else {

            itemInfo.innerHTML = `
                <div class="alert alert-info py-2 mb-0">
                    <i class="bi bi-info-circle me-2"></i>
                    Tersedia ${availableCount} pilihan barang.
                    Setiap unit akan dicatat dengan jumlah 1.
                </div>
            `;

        }

    }

    // Memperbarui informasi ketika barang dipilih
    itemSelect.addEventListener('change', function () {

        const selectedCount = itemSelect.selectedOptions.length;

        itemInfo.innerHTML = `
            <div class="alert alert-info py-2 mb-0">
                <i class="bi bi-box-seam me-2"></i>
                <strong>${selectedCount} unit barang dipilih.</strong>
                Setiap unit akan dicatat dengan jumlah 1.
            </div>
        `;

    });

    // Memperbarui pilihan ketika jenis transaksi berubah
    transactionType.addEventListener('change', function () {

        updateItemOptions();

    });

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
