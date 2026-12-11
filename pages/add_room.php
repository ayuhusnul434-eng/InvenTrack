<?php

require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Tambah Ruangan';
$page_description = 'Tambahkan ruangan baru ke inventaris sekolah';

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Ruangan | InvenTrack</title>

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
        <h2 class="fw-bold mb-1">Tambah Ruangan</h2>
        <p class="text-muted mb-0">
            Tambahkan data ruangan baru ke inventaris sekolah.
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
            <span class="form-section-icon"><i class="bi bi-building"></i></span>
            <div><h5 class="mb-1">Informasi Ruangan</h5><p class="mb-0">Masukkan kode dan nama ruangan secara jelas.</p></div>
        </div>

        <?php if (isset($_GET['error'])) {
            $messages = [
                'empty' => 'Kode dan nama ruangan wajib diisi.',
                'duplicate' => 'Kode ruangan sudah digunakan.',
                'save_failed' => 'Ruangan gagal disimpan. Silakan coba kembali.'
            ];
            if (isset($messages[$_GET['error']])) { ?>
                <div class="alert alert-warning" role="alert"><?= htmlspecialchars($messages[$_GET['error']]); ?></div>
            <?php }
        } ?>

        <form action="save_room.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="mb-3">
    <label for="room_code" class="form-label fw-semibold">
        Kode Ruangan
    </label>

    <input type="text"
           name="room_code"
           id="room_code"
           class="form-control"
           placeholder="Contoh: R-001"
            maxlength="20"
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
           placeholder="Contoh: Laboratorium Komputer"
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
              placeholder="Masukkan deskripsi ruangan (opsional)"></textarea>
</div>
<div class="d-flex justify-content-end gap-2 mt-4">

    <a href="rooms.php" class="btn btn-secondary">
        <i class="bi bi-x-circle"></i>
        Batal
    </a>

    <button type="submit" class="btn btn-primary">
        <i class="bi bi-save"></i>
        Simpan Ruangan
    </button>

</div>

        </form>

    </div>
</div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>