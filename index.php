<?php
require_once __DIR__ . '/auth/session.php';

if (isset($_SESSION['user_id'])) {
    $destination = ($_SESSION['role'] ?? '') === 'admin' ? 'pages/dashboard.php' : 'pages/dashboard_user.php';
    header('Location: ' . $destination);
    exit;
}

$error = isset($_GET['error']) && in_array($_GET['error'], ['invalid', 'failed'], true);
$registered = ($_GET['success'] ?? '') === 'registered';

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | InvenTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body class="auth-page">
<div class="container-fluid p-0">
    <div class="row g-0 auth-shell">
        <main class="col-lg-6 auth-form-side">
            <div class="auth-content">
                <div class="auth-brand">
                    <span class="auth-brand-mark"><i class="bi bi-box-seam"></i></span>
                    <div><h1>InvenTrack</h1><p>Sistem Manajemen Inventaris Sekolah</p></div>
                </div>
                <section class="card auth-card">
                    <div class="card-body">
                        <h2 class="h3 auth-heading mb-2">Selamat Datang</h2>
                        <p class="text-muted mb-4">Masuk untuk mengakses informasi dan pengelolaan inventaris sekolah.</p>

                        <?php if ($registered): ?>
                            <div class="alert alert-success" role="status"><i class="bi bi-check-circle-fill me-2"></i>Pendaftaran berhasil. Silakan masuk menggunakan akun baru.</div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= ($_GET['error'] ?? '') === 'failed' ? 'Login belum dapat diproses. Silakan coba kembali.' : 'Username atau password salah.' ?>
                            </div>
                        <?php endif; ?>

                        <form action="auth/login_process.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" name="username" id="username" class="form-control" placeholder="Masukkan username" autocomplete="username" required>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password" autocomplete="current-password" required>
                            </div>
                            <button type="submit" class="btn btn-primary auth-submit w-100">Masuk <i class="bi bi-arrow-right ms-1"></i></button>
                        </form>
                        <p class="text-center text-muted mt-4 mb-0">Belum punya akun? <a href="register.php" class="auth-link">Buat akun</a></p>
                    </div>
                </section>
                <p class="small text-muted text-center mt-4 mb-0">&copy; <?= date('Y'); ?> InvenTrack · Inventaris sekolah lebih teratur</p>
            </div>
        </main>
        <aside class="col-lg-6 auth-visual">
            <div class="auth-visual-content">
                <div class="auth-visual-icon"><i class="bi bi-boxes"></i></div>
                <span class="text-uppercase small fw-semibold text-white-50">Kelola aset sekolah</span>
                <h2 class="display-5 fw-bold mt-2 mb-3">Semua inventaris, dalam satu tempat.</h2>
                <p class="fs-6 text-white-50">Pantau data barang, lokasi, kondisi, dan riwayat inventaris dengan lebih terstruktur.</p>
                <div class="auth-feature"><i class="bi bi-check-circle-fill"></i><span>Data barang dan kategori tersusun rapi</span></div>
                <div class="auth-feature"><i class="bi bi-check-circle-fill"></i><span>Riwayat transaksi dan perpindahan tercatat</span></div>
                <div class="auth-feature"><i class="bi bi-check-circle-fill"></i><span>Ringkasan inventaris mudah dipantau</span></div>
            </div>
        </aside>
    </div>
</div>
</body>
</html>
