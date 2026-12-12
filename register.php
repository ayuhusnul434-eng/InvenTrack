<?php

require_once __DIR__ . '/auth/session.php';

if (isset($_SESSION['user_id'])) {
    $destination = ($_SESSION['role'] ?? '') === 'admin'
        ? 'pages/dashboard.php'
        : 'pages/dashboard_user.php';
    header('Location: ' . $destination);
    exit;
}

$error = $_GET['error'] ?? '';
$messages = [
    'invalid' => 'Lengkapi semua data dengan benar. Username minimal 4 karakter dan password minimal 8 karakter.',
    'exists' => 'Username sudah digunakan. Silakan pilih username lain.',
    'mismatch' => 'Konfirmasi password tidak sama.',
    'failed' => 'Akun belum berhasil dibuat. Silakan coba kembali.'
];

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Akun | InvenTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body class="auth-page">
    <div class="container-fluid p-0">
      <div class="row g-0 auth-shell">
        <main class="col-lg-6 auth-form-side">
          <div class="auth-content">
            <div class="auth-brand"><span class="auth-brand-mark"><i class="bi bi-box-seam"></i></span><div><h1>InvenTrack</h1><p>Sistem Manajemen Inventaris Sekolah</p></div></div>
            <div class="card auth-card"><div class="card-body">
                <h2 class="h3 auth-heading mb-2">Buat Akun</h2>
                <p class="text-muted mb-4">Daftarkan akun untuk mengakses informasi inventaris sekolah.</p>

                <?php if (isset($messages[$error])): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($messages[$error]) ?></div>
                <?php endif; ?>

                <form action="auth/register_process.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Lengkap</label>
                        <input type="text" name="name" id="name" class="form-control" maxlength="100" placeholder="Masukkan nama lengkap" required>
                    </div>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" name="username" id="username" class="form-control" minlength="4" maxlength="50" placeholder="Minimal 4 karakter" autocomplete="username" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="password" id="password" class="form-control" minlength="8" placeholder="Minimal 8 karakter" autocomplete="new-password" required>
                    </div>
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Konfirmasi Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" minlength="8" placeholder="Ulangi password" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary auth-submit w-100">Buat Akun</button>
                </form>
                <p class="text-center mt-3 mb-0">Sudah punya akun? <a href="index.php" class="auth-link">Login</a></p>
                <p class="text-center text-muted small mt-3 mb-0">Akun yang dibuat melalui halaman ini memiliki akses sebagai pengguna.</p>
            </div></div>
            <p class="small text-muted text-center mt-4 mb-0">Akun baru memiliki hak akses sebagai pengguna.</p>
          </div>
        </main>
        <aside class="col-lg-6 auth-visual"><div class="auth-visual-content">
          <div class="auth-visual-icon"><i class="bi bi-person-plus"></i></div>
          <span class="text-uppercase small fw-semibold text-white-50">Mulai menggunakan InvenTrack</span>
          <h2 class="display-5 fw-bold mt-2 mb-3">Informasi inventaris lebih mudah diakses.</h2>
          <p class="text-white-50">Buat akun pengguna untuk melihat informasi barang dan ringkasan inventaris sekolah.</p>
          <div class="auth-feature"><i class="bi bi-check-circle-fill"></i><span>Lihat daftar barang inventaris</span></div>
          <div class="auth-feature"><i class="bi bi-check-circle-fill"></i><span>Pantau ringkasan status dan kondisi</span></div>
        </div></aside>
      </div>
    </div>
</body>
</html>
