<?php
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: categories.php');
    exit;
}

$category_name = is_string($_POST['category_name'] ?? null) ? trim($_POST['category_name']) : '';
$description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';

if ($category_name === '') {
    header('Location: add_category.php?error=empty');
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT id FROM categories WHERE LOWER(category_name) = LOWER(?)');
if (!$stmt) {
    error_log('Pemeriksaan kategori gagal: ' . mysqli_error($conn));
    header('Location: add_category.php?error=save_failed');
    exit;
}

mysqli_stmt_bind_param($stmt, 's', $category_name);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Pemeriksaan kategori gagal: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    header('Location: add_category.php?error=save_failed');
    exit;
}
$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    mysqli_stmt_close($stmt);
    header('Location: add_category.php?error=save_failed');
    exit;
}
if (mysqli_num_rows($result) > 0) {
    mysqli_stmt_close($stmt);
    header('Location: add_category.php?error=duplicate');
    exit;
}
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, 'INSERT INTO categories (category_name, description) VALUES (?, ?)');
if (!$stmt) {
    header('Location: add_category.php?error=save_failed');
    exit;
}

mysqli_stmt_bind_param($stmt, 'ss', $category_name, $description);
if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: categories.php?success=added');
    exit;
}

error_log('Penyimpanan kategori gagal: ' . mysqli_stmt_error($stmt));
mysqli_stmt_close($stmt);
header('Location: add_category.php?error=save_failed');
exit;

?>