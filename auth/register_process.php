<?php

require_once __DIR__ . '/session.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_token_is_valid()) {
    http_response_code(403);
    exit('Permintaan tidak valid atau sesi formulir telah berakhir. Silakan muat ulang halaman.');
}
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php');
    exit;
}

$name = trim($_POST['name'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if ($name === '' || strlen($name) > 100 || strlen($username) < 4 || strlen($username) > 50 || strlen($password) < 8) {
    header('Location: ../register.php?error=invalid');
    exit;
}

if ($password !== $confirm_password) {
    header('Location: ../register.php?error=mismatch');
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE username = ?');
if (!$stmt) {
    error_log('Pemeriksaan username gagal: ' . mysqli_error($conn));
    header('Location: ../register.php?error=failed');
    exit;
}

mysqli_stmt_bind_param($stmt, 's', $username);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Pemeriksaan username gagal dijalankan: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    header('Location: ../register.php?error=failed');
    exit;
}

$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    mysqli_stmt_close($stmt);
    header('Location: ../register.php?error=failed');
    exit;
}

$existing_user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if ($existing_user) {
    header('Location: ../register.php?error=exists');
    exit;
}

$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, "INSERT INTO users (username, name, password, role, created_at) VALUES (?, ?, ?, 'user', NOW())");

if (!$stmt) {
    error_log('Pembuatan akun gagal disiapkan: ' . mysqli_error($conn));
    header('Location: ../register.php?error=failed');
    exit;
}

mysqli_stmt_bind_param($stmt, 'sss', $username, $name, $hashed_password);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Pembuatan akun gagal dijalankan: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    header('Location: ../register.php?error=failed');
    exit;
}

mysqli_stmt_close($stmt);
header('Location: ../index.php?success=registered');
exit;

?>
