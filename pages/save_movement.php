<?php
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: movements.php');
    exit;
}

$item_ids = $_POST['item_ids'] ?? [];
$from_room_id = filter_var($_POST['from_room_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$to_room_id = filter_var($_POST['to_room_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$movement_date = is_string($_POST['movement_date'] ?? null) ? $_POST['movement_date'] : '';
$notes = is_string($_POST['notes'] ?? null) ? trim($_POST['notes']) : '';
$user_id = (int) ($_SESSION['user_id'] ?? 0);

if (!is_array($item_ids) || !$item_ids || $from_room_id === false || $to_room_id === false || $movement_date === '' || $user_id < 1) {
    header('Location: movements.php?error=empty');
    exit;
}

if ($from_room_id === $to_room_id) {
    header('Location: movements.php?error=same_room');
    exit;
}

$validated_ids = [];
foreach ($item_ids as $id) {
    $valid_id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($valid_id === false) {
        header('Location: movements.php?error=invalid_data');
        exit;
    }
    $validated_ids[] = $valid_id;
}

if (count($validated_ids) !== count(array_unique($validated_ids))) {
    header('Location: movements.php?error=invalid_data');
    exit;
}

$date = DateTime::createFromFormat('!Y-m-d', $movement_date);
if (!$date || $date->format('Y-m-d') !== $movement_date || $movement_date > date('Y-m-d')) {
    header('Location: movements.php?error=invalid_date');
    exit;
}

mysqli_begin_transaction($conn);

try {
    $stmt_item = mysqli_prepare($conn, "SELECT room_id, asset_status FROM items WHERE id = ? FOR UPDATE");
    $stmt_movement = mysqli_prepare($conn, "
        INSERT INTO item_movements (item_id, user_id, from_room_id, to_room_id, movement_date, notes)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt_update = mysqli_prepare($conn, "
        UPDATE items SET room_id = ?, updated_at = NOW()
        WHERE id = ? AND room_id = ? AND asset_status = 'aktif'
    ");

    if (!$stmt_item || !$stmt_movement || !$stmt_update) {
        throw new Exception('prepare_failed');
    }

    foreach ($validated_ids as $item_id) {
        mysqli_stmt_bind_param($stmt_item, 'i', $item_id);
        if (!mysqli_stmt_execute($stmt_item)) {
            throw new Exception('check_item_failed');
        }
        $result = mysqli_stmt_get_result($stmt_item);
        $item = $result ? mysqli_fetch_assoc($result) : null;
        if ($result) {
            mysqli_free_result($result);
        }

        if (!$item || $item['asset_status'] !== 'aktif' || (int) $item['room_id'] !== $from_room_id) {
            throw new Exception('invalid_item');
        }

        mysqli_stmt_bind_param($stmt_movement, 'iiiiss', $item_id, $user_id, $from_room_id, $to_room_id, $movement_date, $notes);
        if (!mysqli_stmt_execute($stmt_movement)) {
            throw new Exception('movement_insert_failed');
        }

        mysqli_stmt_bind_param($stmt_update, 'iii', $to_room_id, $item_id, $from_room_id);
        if (!mysqli_stmt_execute($stmt_update) || mysqli_stmt_affected_rows($stmt_update) !== 1) {
            throw new Exception('item_update_failed');
        }
    }

    mysqli_stmt_close($stmt_item);
    mysqli_stmt_close($stmt_movement);
    mysqli_stmt_close($stmt_update);

    if (!mysqli_commit($conn)) {
        throw new Exception('commit_failed');
    }

    header('Location: movements.php?success=movement_saved&count=' . count($validated_ids));
    exit;
} catch (Throwable $e) {
    mysqli_rollback($conn);
    error_log('Perpindahan barang gagal: ' . $e->getMessage());
    $error = $e->getMessage() === 'invalid_item' ? 'invalid_item' :
        ($e->getMessage() === 'item_update_failed' ? 'update_failed' :
        ($e->getMessage() === 'commit_failed' ? 'commit_failed' : 'save_failed'));
    header('Location: movements.php?error=' . $error);
    exit;
}

?>