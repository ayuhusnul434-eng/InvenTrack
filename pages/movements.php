
<?php

require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Perpindahan Barang';
$page_description = 'Kelola perpindahan barang antar ruangan inventaris sekolah';

// Mengambil data barang aktif beserta lokasi ruangannya
$query_items = mysqli_query($conn, "
    SELECT id, inventory_code, item_name, room_id
    FROM items
    WHERE asset_status = 'aktif'
    ORDER BY item_name ASC
");

// Mengambil data ruangan
$query_rooms = mysqli_query($conn, "
    SELECT id, room_code, room_name
    FROM rooms
    ORDER BY room_name ASC
");

// Mengambil data riwayat perpindahan barang
$query_movements = mysqli_query($conn, "
    SELECT
        item_movements.id,
        items.inventory_code,
        items.item_name,

        from_room.room_code AS from_room_code,
        from_room.room_name AS from_room_name,

        to_room.room_code AS to_room_code,
        to_room.room_name AS to_room_name,

        users.name AS user_name,
        item_movements.movement_date,
        item_movements.notes

    FROM item_movements

    INNER JOIN items
        ON item_movements.item_id = items.id

    INNER JOIN rooms AS from_room
        ON item_movements.from_room_id = from_room.id

    INNER JOIN rooms AS to_room
        ON item_movements.to_room_id = to_room.id

    INNER JOIN users
        ON item_movements.user_id = users.id

    ORDER BY item_movements.movement_date DESC, item_movements.id DESC
");

if (!$query_items || !$query_rooms || !$query_movements) {
    error_log('Gagal mengambil data perpindahan barang: ' . mysqli_error($conn));
    exit('Terjadi kesalahan saat mengambil data perpindahan.');
}

// Menyimpan data ruangan ke dalam array.
$rooms = [];
while ($room = mysqli_fetch_assoc($query_rooms)) {
    $rooms[] = $room;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Perpindahan Barang | InvenTrack</title>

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
    <div class="flex-grow-1 overflow-hidden">

        <!-- Navbar -->
        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <!-- Content -->
        <div class="container-fluid p-4">

            <!-- Page Header -->
            <div class="mb-4">
                <h3 class="fw-bold">Perpindahan Barang</h3>
                <p class="text-muted mb-0">
                    Kelola perpindahan barang dari satu ruangan ke ruangan lainnya.
                </p>
            </div>

            <!-- Notifikasi Perpindahan -->
            <?php if (isset($_GET['success']) && $_GET['success'] === 'movement_saved'): ?>

                <?php
                // Mengambil jumlah barang yang berhasil dipindahkan
                $movement_count = isset($_GET['count']) && ctype_digit($_GET['count'])
                    ? (int) $_GET['count']
                    : 0;
                ?>

                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>

                    Berhasil memindahkan
                    <strong><?= $movement_count; ?> barang</strong>.
                    Riwayat perpindahan telah disimpan dan lokasi barang telah diperbarui.

                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>

            <?php elseif (isset($_GET['error'])): ?>

                <?php
                $error_messages = [
                    'empty' => 'Semua data wajib diisi.',
                    'invalid_data' => 'Data yang dimasukkan tidak valid.',
                    'same_room' => 'Ruangan asal dan tujuan tidak boleh sama.',
                    'invalid_date' => 'Tanggal perpindahan tidak valid.',
                    'invalid_item' => 'Barang tidak valid, tidak aktif, atau tidak berada di ruangan asal.',
                    'save_failed' => 'Riwayat perpindahan gagal disimpan.',
                    'update_failed' => 'Lokasi barang gagal diperbarui.',
                    'commit_failed' => 'Transaksi database gagal diselesaikan.'
                ];

                $error_code = $_GET['error'];
                $error_message = $error_messages[$error_code] ?? 'Terjadi kesalahan pada proses perpindahan barang.';
                ?>

                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?= htmlspecialchars($error_message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>

            <?php endif; ?>

            <!-- Ringkasan Perpindahan -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-card stat-blue">
                        <div><span>Total Riwayat</span><strong><?= number_format(mysqli_num_rows($query_movements)); ?></strong><small>Perpindahan tercatat</small></div>
                        <i class="bi bi-arrow-left-right"></i>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card stat-green">
                        <div><span>Barang Aktif</span><strong><?= number_format(mysqli_num_rows($query_items)); ?></strong><small>Barang yang dapat dipindahkan</small></div>
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card stat-purple">
                        <div><span>Ruangan</span><strong><?= number_format(count($rooms)); ?></strong><small>Lokasi inventaris tersedia</small></div>
                        <i class="bi bi-building"></i>
                    </div>
                </div>
            </div>

            <!-- Informasi Perpindahan -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body d-flex align-items-center">

                    <div>
                        <h5 class="fw-bold mb-1">Perpindahan Lokasi Barang</h5>
                        <p class="text-muted mb-0">
                            Gunakan fitur ini untuk memindahkan barang inventaris
                            dari ruangan asal ke ruangan tujuan dan mencatat riwayat perpindahannya.
                        </p>
                    </div>

                </div>
            </div>

            <!-- Form Perpindahan Barang -->
            <section class="activity-panel movement-panel mb-4">
                <div class="activity-panel-heading">
                    <div class="activity-heading-icon"><i class="bi bi-arrow-left-right"></i></div>
                    <div>
                        <span class="activity-eyebrow">PROSES INVENTARIS</span>
                        <h5 class="mb-1">Pindahkan Barang</h5>
                        <p class="mb-0">Pilih barang, tentukan lokasi asal dan tujuan, lalu simpan riwayatnya.</p>
                    </div>
                </div>

                <form action="save_movement.php" method="POST" class="activity-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="form-section-label"><span>01</span> Pilih barang yang dipindahkan</div>
                            <label for="item_ids" class="form-label fw-semibold">Daftar barang aktif</label>
                            <select name="item_ids[]" id="item_ids" class="form-select movement-item-select" multiple size="6" required>
                                <?php while ($item = mysqli_fetch_assoc($query_items)) : ?>
                                    <option value="<?= $item['id']; ?>" data-room-id="<?= $item['room_id']; ?>">
                                        <?= htmlspecialchars($item['inventory_code']); ?> — <?= htmlspecialchars($item['item_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <div class="form-hint"><i class="bi bi-info-circle me-1"></i>Pilih satu atau beberapa barang. Daftar akan menyesuaikan ruangan asal.</div>
                            <div class="selection-summary mt-3" aria-live="polite">
                                <i class="bi bi-box-seam"></i>
                                <span><strong id="selectedItemCount">0 barang dipilih</strong><small id="selectedItemNames">Belum ada barang yang dipilih</small></span>
                            </div>

                            <div class="form-section-label mt-4"><span>02</span> Tentukan lokasi perpindahan</div>
                            <div class="row g-3 align-items-center">
                                <div class="col-md-5">
                                    <label for="from_room_id" class="form-label fw-semibold">Ruangan asal</label>
                                    <select name="from_room_id" id="from_room_id" class="form-select" required>
                                        <option value="">Pilih ruangan asal</option>
                                        <?php foreach ($rooms as $room) : ?>
                                            <option value="<?= $room['id']; ?>"><?= htmlspecialchars($room['room_code']); ?> — <?= htmlspecialchars($room['room_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2 text-center movement-direction"><i class="bi bi-arrow-right-circle-fill"></i></div>
                                <div class="col-md-5">
                                    <label for="to_room_id" class="form-label fw-semibold">Ruangan tujuan</label>
                                    <select name="to_room_id" id="to_room_id" class="form-select" required>
                                        <option value="">Pilih ruangan tujuan</option>
                                        <?php foreach ($rooms as $room) : ?>
                                            <option value="<?= $room['id']; ?>"><?= htmlspecialchars($room['room_code']); ?> — <?= htmlspecialchars($room['room_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-5">
                                    <label for="movement_date" class="form-label fw-semibold">Tanggal perpindahan</label>
                                    <input type="date" name="movement_date" id="movement_date" class="form-control" value="<?= date('Y-m-d'); ?>" max="<?= date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-7">
                                    <label for="notes" class="form-label fw-semibold">Keterangan <span class="text-muted fw-normal">(opsional)</span></label>
                                    <input type="text" name="notes" id="notes" class="form-control" maxlength="255" placeholder="Contoh: penataan ulang ruang laboratorium">
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <aside class="movement-preview h-100">
                                <span class="activity-eyebrow">RINGKASAN PERPINDAHAN</span>
                                <h6 class="fw-bold mt-1 mb-3">Alur lokasi barang</h6>
                                <div class="movement-route">
                                    <div class="route-point"><span class="route-dot route-start"></span><div><small>LOKASI ASAL</small><strong id="fromRoomPreview">Belum dipilih</strong></div></div>
                                    <div class="route-line"><i class="bi bi-truck"></i></div>
                                    <div class="route-point"><span class="route-dot route-end"></span><div><small>LOKASI TUJUAN</small><strong id="toRoomPreview">Belum dipilih</strong></div></div>
                                </div>
                                <div class="preview-divider"></div>
                                <div class="preview-detail"><i class="bi bi-calendar3"></i><span><small>Tanggal</small><strong id="movementDatePreview"><?= date('d-m-Y'); ?></strong></span></div>
                                <div class="preview-detail"><i class="bi bi-box-seam"></i><span><small>Jumlah barang</small><strong id="movementCountPreview">0 barang</strong></span></div>
                                <div class="movement-note"><i class="bi bi-shield-check me-2"></i>Lokasi barang dan riwayat perpindahan akan diperbarui bersama setelah data berhasil disimpan.</div>
                            </aside>
                        </div>
                    </div>
                    <div class="activity-form-footer">
                        <span><i class="bi bi-asterisk me-1"></i>Pastikan lokasi tujuan sudah benar.</span>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-arrow-left-right me-2"></i>Simpan Perpindahan</button>
                    </div>
                </form>
            </section>

            <!-- Card Riwayat Perpindahan -->
            <div class="card border-0 shadow-sm mt-4">

                <!-- Card Header -->
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-clock-history me-2"></i>
                        Riwayat Perpindahan Barang
                    </h5>
                </div>

                <!-- Card Body -->
                <div class="card-body">

                    <div class="data-toolbar mb-3">
                        <div class="data-toolbar-heading">
                            <div>
                                <span class="data-eyebrow">DATA PERPINDAHAN</span>
                                <h5 class="mb-0">Daftar Riwayat</h5>
                            </div>
                            <div class="data-count"><i class="bi bi-list-check me-2"></i><span id="visibleCount">0</span> ditampilkan</div>
                        </div>
                        <div class="data-search-wrap">
                            <i class="bi bi-search"></i>
                            <input type="search" class="form-control" id="tableSearch" placeholder="Cari riwayat perpindahan..." aria-label="Cari riwayat perpindahan">
                        </div>
                    </div>

                    <div class="table-responsive">

                        <table class="table table-bordered table-hover align-middle" id="inventoryTable">

                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal</th>
                                    <th>Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th>Ruangan Asal</th>
                                    <th>Ruangan Tujuan</th>
                                    <th>Pengguna</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if (mysqli_num_rows($query_movements) > 0): ?>

                                <?php $no = 1; ?>

                                <?php while ($movement = mysqli_fetch_assoc($query_movements)): ?>

                                    <tr>
                                        <td><?= $no++ ?></td>

                                        <td>
                                            <?= date('d-m-Y', strtotime($movement['movement_date'])) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($movement['inventory_code']) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($movement['item_name']) ?>
                                        </td>

                                        <td>
                                            <div>
                                                <?= htmlspecialchars($movement['from_room_name']) ?>
                                            </div>

                                            <small class="text-muted">
                                                <?= htmlspecialchars($movement['from_room_code']) ?>
                                            </small>
                                        </td>

                                        <td>
                                            <div>
                                                <?= htmlspecialchars($movement['to_room_name']) ?>
                                            </div>

                                            <small class="text-muted">
                                                <?= htmlspecialchars($movement['to_room_code']) ?>
                                            </small>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($movement['user_name']) ?>
                                        </td>

                                        <td>
                                            <?= !empty($movement['notes'])
                                                ? htmlspecialchars($movement['notes'])
                                                : '-' ?>
                                        </td>
                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                        Belum ada riwayat perpindahan barang.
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
    // Mengambil elemen form
    const fromRoom = document.getElementById('from_room_id');
    const toRoom = document.getElementById('to_room_id');
    const itemSelect = document.getElementById('item_ids');

    // Memfilter barang berdasarkan ruangan asal
    function filterItemsByRoom() {

        const selectedRoom = fromRoom.value;

        Array.from(itemSelect.options).forEach(option => {

            const itemRoom = option.dataset.roomId;

            option.disabled = (
                selectedRoom !== '' &&
                itemRoom !== selectedRoom
            );

            if (option.disabled) {
                option.selected = false;
            }

        });

    }

    // Memeriksa ruangan asal dan tujuan
    function validateRooms() {

        if (
            fromRoom.value !== '' &&
            toRoom.value !== '' &&
            fromRoom.value === toRoom.value
        ) {

            alert('Ruangan asal dan ruangan tujuan tidak boleh sama!');

            toRoom.value = '';

        }

    }

    // Memeriksa ketika pilihan ruangan berubah
    fromRoom.addEventListener('change', function() {
        validateRooms();
        filterItemsByRoom();
        updateMovementPreview();
    });

    toRoom.addEventListener('change', function() { validateRooms(); updateMovementPreview(); });

    // Ringkasan pilihan barang dan alur lokasi secara langsung.
    const selectedCount = document.getElementById('selectedItemCount');
    const selectedNames = document.getElementById('selectedItemNames');
    const countPreview = document.getElementById('movementCountPreview');
    const fromPreview = document.getElementById('fromRoomPreview');
    const toPreview = document.getElementById('toRoomPreview');
    const dateInput = document.getElementById('movement_date');
    const datePreview = document.getElementById('movementDatePreview');

    function updateMovementPreview() {
        const chosen = Array.from(itemSelect.selectedOptions);
        const names = chosen.map(option => option.textContent.trim());
        const countText = `${chosen.length} barang`;
        selectedCount.textContent = `${countText} dipilih`;
        selectedNames.textContent = names.length ? names.slice(0, 3).join(', ') + (names.length > 3 ? ` dan ${names.length - 3} lainnya` : '') : 'Belum ada barang yang dipilih';
        countPreview.textContent = countText;
        fromPreview.textContent = fromRoom.selectedOptions[0]?.textContent.trim() || 'Belum dipilih';
        toPreview.textContent = toRoom.selectedOptions[0]?.textContent.trim() || 'Belum dipilih';
        datePreview.textContent = dateInput.value ? new Date(`${dateInput.value}T00:00:00`).toLocaleDateString('id-ID') : '-';
    }

    // Filter awal dan pembaruan ringkasan saat pilihan berubah.
    filterItemsByRoom();
    updateMovementPreview();
    itemSelect.addEventListener('change', updateMovementPreview);
    dateInput.addEventListener('change', updateMovementPreview);

    // Pencarian langsung pada tabel riwayat perpindahan.
    const searchInput = document.getElementById('tableSearch');
    const tableRows = document.querySelectorAll('#inventoryTable tbody tr');
    const countLabel = document.getElementById('visibleCount');

    function filterMovementHistory() {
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

    searchInput.addEventListener('input', filterMovementHistory);
    filterMovementHistory();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
