<?php

require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

// Mengambil dan memvalidasi ID ruangan dari URL
$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

// Memeriksa ID ruangan
if ($id === false) {
    header("Location: rooms.php");
    exit;
}

// Mengambil data ruangan berdasarkan ID
$stmt = mysqli_prepare($conn, "
    SELECT *
    FROM rooms
    WHERE id = ?
");

if (!$stmt) {
    error_log('Gagal menyiapkan data ruangan: ' . mysqli_error($conn));
    exit('Terjadi kesalahan saat mengambil data ruangan.');
}

mysqli_stmt_bind_param($stmt, "i", $id);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    exit('Terjadi kesalahan saat mengambil data ruangan.');
}

$result = mysqli_stmt_get_result($stmt);
$room = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

// Jika data ruangan tidak ditemukan
if (!$room) {
    header("Location: rooms.php");
    exit;
}

$page_title = 'Edit Ruangan';
$page_description = 'Perbarui data ruangan inventaris sekolah';

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Ruangan | InvenTrack</title>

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
        <h2 class="fw-bold mb-1">Edit Ruangan</h2>
        <p class="text-muted mb-0">
            Perbarui informasi ruangan inventaris sekolah.
        </p>
    </div>

    <a href="rooms.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i>
        Kembali
    </a>

</div>
<div class="card shadow-sm form-page-card">
    <div class="card-body p-4">

                    <div class="form-section-heading">
        <span class="form-section-icon"><i class="bi bi-pencil-square"></i></span>
        <div><h5 class="mb-1">Perbarui Informasi Ruangan</h5><p class="mb-0">Pastikan kode dan nama ruangan sudah benar.</p></div>
    </div>

        <?php if (isset($_GET['error'])) {
            $messages = [
                'duplicate' => 'Kode ruangan sudah digunakan ruangan lain.',
                'save_failed' => 'Perubahan ruangan gagal disimpan.'
            ];
            if (isset($messages[$_GET['error']])) { ?>
                <div class="alert alert-warning" role="alert"><?= htmlspecialchars($messages[$_GET['error']]); ?></div>
            <?php }
        } ?>

        <form action="update_room.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?php echo (int) $room['id']; ?>">

    <div class="mb-3">
        <label for="room_code" class="form-label fw-semibold">
            Kode Ruangan
        </label>

        <input type="text"
               name="room_code"
               id="room_code"
               class="form-control"
               value="<?php echo htmlspecialchars($room['room_code']); ?>"
               required>
    </div>
    <div class="mb-3">
    <label for="room_name" class="form-label fw-semibold">
        Nama Ruangan
    </label>

    <input type="text"
           name="room_name"
           id="room_name"
           class="form-control"
           value="<?php echo htmlspecialchars($room['room_name']); ?>"
           required>
</div>
<div class="mb-3">
    <label for="description" class="form-label fw-semibold">
        Deskripsi Ruangan
    </label>

    <textarea name="description"
              id="description"
              class="form-control"
              rows="4"
              placeholder="Masukkan deskripsi ruangan (opsional)"><?php echo htmlspecialchars($room['description'] ?? ''); ?></textarea>
</div>
<div class="d-flex justify-content-end gap-2 mt-4">

    <a href="rooms.php" class="btn btn-secondary">
        <i class="bi bi-x-circle"></i>
        Batal
    </a>

    <button type="submit" class="btn btn-primary">
        <i class="bi bi-save"></i>
        Simpan Perubahan
    </button>

</div>

</form>

    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
