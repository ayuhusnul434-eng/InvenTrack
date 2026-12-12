<?php
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: rooms.php');
    exit;
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$room_code = is_string($_POST['room_code'] ?? null) ? trim($_POST['room_code']) : '';
$room_name = is_string($_POST['room_name'] ?? null) ? trim($_POST['room_name']) : '';
$description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';

if ($id === false || $room_code === '' || $room_name === '') {
    header('Location: rooms.php?error=invalid_data');
    exit;
}

$check_room = mysqli_prepare($conn, 'SELECT id FROM rooms WHERE id = ?');
if (!$check_room) {
    header('Location: rooms.php?error=delete_failed');
    exit;
}
mysqli_stmt_bind_param($check_room, 'i', $id);
if (!mysqli_stmt_execute($check_room)) {
    mysqli_stmt_close($check_room);
    header('Location: rooms.php?error=delete_failed');
    exit;
}
$room_result = mysqli_stmt_get_result($check_room);
$room_exists = $room_result && mysqli_num_rows($room_result) === 1;
mysqli_stmt_close($check_room);

if (!$room_exists) {
    header('Location: rooms.php?error=invalid_data');
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT id FROM rooms WHERE LOWER(room_code) = LOWER(?) AND id <> ?');
if (!$stmt) {
    header('Location: edit_room.php?id=' . $id . '&error=save_failed');
    exit;
}
mysqli_stmt_bind_param($stmt, 'si', $room_code, $id);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: edit_room.php?id=' . $id . '&error=save_failed');
    exit;
}
$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    mysqli_stmt_close($stmt);
    header('Location: edit_room.php?id=' . $id . '&error=save_failed');
    exit;
}
if (mysqli_num_rows($result) > 0) {
    mysqli_stmt_close($stmt);
    header('Location: edit_room.php?id=' . $id . '&error=duplicate');
    exit;
}
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, 'UPDATE rooms SET room_code = ?, room_name = ?, description = ? WHERE id = ?');
if (!$stmt) {
    header('Location: edit_room.php?id=' . $id . '&error=save_failed');
    exit;
}
mysqli_stmt_bind_param($stmt, 'sssi', $room_code, $room_name, $description, $id);
if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: rooms.php?success=updated');
    exit;
}
error_log('Pembaruan ruangan gagal: ' . mysqli_stmt_error($stmt));
mysqli_stmt_close($stmt);
header('Location: edit_room.php?id=' . $id . '&error=save_failed');
exit;

?>
