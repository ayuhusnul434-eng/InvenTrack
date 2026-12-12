<?php
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: categories.php');
    exit;
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$category_name = is_string($_POST['category_name'] ?? null) ? trim($_POST['category_name']) : '';
$description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';

if ($id === false || $category_name === '') {
    header('Location: categories.php?error=invalid_data');
    exit;
}

$check_category = mysqli_prepare($conn, 'SELECT id FROM categories WHERE id = ?');
if (!$check_category) {
    header('Location: categories.php?error=delete_failed');
    exit;
}
mysqli_stmt_bind_param($check_category, 'i', $id);
if (!mysqli_stmt_execute($check_category)) {
    mysqli_stmt_close($check_category);
    header('Location: categories.php?error=delete_failed');
    exit;
}
$category_result = mysqli_stmt_get_result($check_category);
$category_exists = $category_result && mysqli_num_rows($category_result) === 1;
mysqli_stmt_close($check_category);

if (!$category_exists) {
    header('Location: categories.php?error=invalid_data');
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT id FROM categories WHERE LOWER(category_name) = LOWER(?) AND id <> ?');
if (!$stmt) {
    header('Location: edit_category.php?id=' . $id . '&error=save_failed');
    exit;
}
mysqli_stmt_bind_param($stmt, 'si', $category_name, $id);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: edit_category.php?id=' . $id . '&error=save_failed');
    exit;
}
$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    mysqli_stmt_close($stmt);
    header('Location: edit_category.php?id=' . $id . '&error=save_failed');
    exit;
}
if (mysqli_num_rows($result) > 0) {
    mysqli_stmt_close($stmt);
    header('Location: edit_category.php?id=' . $id . '&error=duplicate');
    exit;
}
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, 'UPDATE categories SET category_name = ?, description = ? WHERE id = ?');
if (!$stmt) {
    header('Location: edit_category.php?id=' . $id . '&error=save_failed');
    exit;
}
mysqli_stmt_bind_param($stmt, 'ssi', $category_name, $description, $id);
if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) >= 0) {
    mysqli_stmt_close($stmt);
    header('Location: categories.php?success=updated');
    exit;
}

error_log('Pembaruan kategori gagal: ' . mysqli_stmt_error($stmt));
mysqli_stmt_close($stmt);
header('Location: edit_category.php?id=' . $id . '&error=save_failed');
exit;

?>
