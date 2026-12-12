<?php
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: rooms.php');
    exit;
}

$room_code = is_string($_POST['room_code'] ?? null) ? trim($_POST['room_code']) : '';
$room_name = is_string($_POST['room_name'] ?? null) ? trim($_POST['room_name']) : '';
$description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';

if ($room_code === '' || $room_name === '') {
    header('Location: add_room.php?error=empty');
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT id FROM rooms WHERE LOWER(room_code) = LOWER(?)');
if (!$stmt) {
    header('Location: add_room.php?error=save_failed');
    exit;
}
mysqli_stmt_bind_param($stmt, 's', $room_code);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: add_room.php?error=save_failed');
    exit;
}
$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    mysqli_stmt_close($stmt);
    header('Location: add_room.php?error=save_failed');
    exit;
}
if (mysqli_num_rows($result) > 0) {
    mysqli_stmt_close($stmt);
    header('Location: add_room.php?error=duplicate');
    exit;
}
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, 'INSERT INTO rooms (room_code, room_name, description) VALUES (?, ?, ?)');
if (!$stmt) {
    header('Location: add_room.php?error=save_failed');
    exit;
}
mysqli_stmt_bind_param($stmt, 'sss', $room_code, $room_name, $description);
if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: rooms.php?success=added');
    exit;
}
error_log('Penyimpanan ruangan gagal: ' . mysqli_stmt_error($stmt));
mysqli_stmt_close($stmt);
header('Location: add_room.php?error=save_failed');
exit;

?>