<?php
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: categories.php');
    exit;
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    header('Location: categories.php?error=invalid_data');
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT id FROM items WHERE category_id = ? LIMIT 1');
if (!$stmt) {
    header('Location: categories.php?error=delete_failed');
    exit;
}
mysqli_stmt_bind_param($stmt, 'i', $id);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: categories.php?error=delete_failed');
    exit;
}
$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    mysqli_stmt_close($stmt);
    header('Location: categories.php?error=delete_failed');
    exit;
}
$has_items = mysqli_num_rows($result) > 0;
mysqli_stmt_close($stmt);

if ($has_items) {
    header('Location: categories.php?error=in_use');
    exit;
}

$stmt = mysqli_prepare($conn, 'DELETE FROM categories WHERE id = ?');
if (!$stmt) {
    header('Location: categories.php?error=delete_failed');
    exit;
}
mysqli_stmt_bind_param($stmt, 'i', $id);
if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1) {
    mysqli_stmt_close($stmt);
    header('Location: categories.php?success=deleted');
    exit;
}
mysqli_stmt_close($stmt);
header('Location: categories.php?error=delete_failed');
exit;

?>
