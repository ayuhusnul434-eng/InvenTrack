<?php
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: rooms.php');
    exit;
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    header('Location: rooms.php?error=invalid_data');
    exit;
}

// Ruangan yang dipakai barang atau tercatat dalam riwayat perpindahan tidak boleh dihapus.
$stmt = mysqli_prepare($conn, "
    SELECT
        (SELECT COUNT(*) FROM items WHERE room_id = ?) +
        (SELECT COUNT(*) FROM item_movements WHERE from_room_id = ? OR to_room_id = ?) AS total_usage
");
if (!$stmt) {
    header('Location: rooms.php?error=delete_failed');
    exit;
}
mysqli_stmt_bind_param($stmt, 'iii', $id, $id, $id);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: rooms.php?error=delete_failed');
    exit;
}
$result = mysqli_stmt_get_result($stmt);
$usage = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$usage) {
    header('Location: rooms.php?error=delete_failed');
    exit;
}
if ((int) $usage['total_usage'] > 0) {
    header('Location: rooms.php?error=in_use');
    exit;
}

$stmt = mysqli_prepare($conn, 'DELETE FROM rooms WHERE id = ?');
if (!$stmt) {
    header('Location: rooms.php?error=delete_failed');
    exit;
}
mysqli_stmt_bind_param($stmt, 'i', $id);
if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1) {
    mysqli_stmt_close($stmt);
    header('Location: rooms.php?success=deleted');
    exit;
}
mysqli_stmt_close($stmt);
header('Location: rooms.php?error=delete_failed');
exit;

?>
