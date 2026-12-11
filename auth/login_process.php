
<?php

require_once __DIR__ . '/session.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_token_is_valid()) {
    http_response_code(403);
    exit('Permintaan tidak valid atau sesi formulir telah berakhir. Silakan muat ulang halaman.');
}
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header("Location: ../index.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");

if (!$stmt) {
    error_log('Query login gagal disiapkan: ' . mysqli_error($conn));
    header("Location: ../index.php?error=failed");
    exit;
}

mysqli_stmt_bind_param($stmt, "s", $username);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Query login gagal dijalankan: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    header("Location: ../index.php?error=failed");
    exit;
}

$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    mysqli_stmt_close($stmt);
    header("Location: ../index.php?error=failed");
    exit;
}
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if ($user && password_verify($password, $user['password']) && in_array($user['role'], ['admin', 'user'], true)) {

    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['role'] = $user['role'];

    // Mengarahkan pengguna berdasarkan role
    if ($user['role'] === 'admin') {
        header("Location: ../pages/dashboard.php");
    } else {
        header("Location: ../pages/dashboard_user.php");
    }

    exit;

} else {

    header("Location: ../index.php?error=invalid");
    exit;
}

?>
