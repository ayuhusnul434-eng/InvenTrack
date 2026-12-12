<?php
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: conditions.php');
    exit;
}

$item_id = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$new_condition = is_string($_POST['new_condition'] ?? null) ? $_POST['new_condition'] : '';
$notes = is_string($_POST['notes'] ?? null) ? trim($_POST['notes']) : '';
$allowed_conditions = ['baik', 'rusak ringan', 'rusak berat'];

if ($item_id === false || $new_condition === '') {
    header('Location: conditions.php?error=empty');
    exit;
}

if (!in_array($new_condition, $allowed_conditions, true)) {
    header('Location: conditions.php?error=invalid_condition');
    exit;
}

$user_id = (int) ($_SESSION['user_id'] ?? 0);
if ($user_id < 1) {
    header('Location: conditions.php?error=save_failed');
    exit;
}

mysqli_begin_transaction($conn);

try {
    // Kunci barang agar kondisi tidak berubah saat riwayat sedang dicatat.
    $stmt = mysqli_prepare($conn, "SELECT condition_status FROM items WHERE id = ? AND asset_status = 'aktif' FOR UPDATE");
    if (!$stmt) {
        throw new Exception('prepare_item');
    }
    mysqli_stmt_bind_param($stmt, 'i', $item_id);
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('check_item');
    }
    $result = mysqli_stmt_get_result($stmt);
    $item = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    if (!$item) {
        mysqli_rollback($conn);
        header('Location: conditions.php?error=item_not_found');
        exit;
    }

    $old_condition = $item['condition_status'];
    if ($old_condition === $new_condition) {
        mysqli_rollback($conn);
        header('Location: conditions.php?error=same_condition');
        exit;
    }

    $stmt = mysqli_prepare($conn, "
        INSERT INTO condition_histories (item_id, user_id, old_condition, new_condition, notes)
        VALUES (?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        throw new Exception('prepare_history');
    }
    mysqli_stmt_bind_param($stmt, 'iisss', $item_id, $user_id, $old_condition, $new_condition, $notes);
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('insert_history');
    }
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "
        UPDATE items SET condition_status = ?, updated_at = NOW()
        WHERE id = ? AND asset_status = 'aktif'
    ");
    if (!$stmt) {
        throw new Exception('prepare_update');
    }
    mysqli_stmt_bind_param($stmt, 'si', $new_condition, $item_id);
    if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) !== 1) {
        throw new Exception('update_item');
    }
    mysqli_stmt_close($stmt);

    if (!mysqli_commit($conn)) {
        throw new Exception('commit');
    }

    header('Location: conditions.php?success=updated');
    exit;
} catch (Throwable $e) {
    mysqli_rollback($conn);
    error_log('Pembaruan kondisi barang gagal: ' . $e->getMessage());
    header('Location: conditions.php?error=save_failed');
    exit;
}

?>