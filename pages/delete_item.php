<?php
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: items.php');
    exit;
}

$item_id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);

if ($item_id === false) {
    header('Location: items.php?error=invalid_data');
    exit;
}

// Kunci barang agar riwayat tidak berubah di tengah pemeriksaan penghapusan.
mysqli_begin_transaction($conn);

try {
    $stmt = mysqli_prepare($conn, "SELECT id FROM items WHERE id = ? FOR UPDATE");
    if (!$stmt) {
        throw new Exception('prepare_item');
    }

    mysqli_stmt_bind_param($stmt, 'i', $item_id);
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('check_item');
    }

    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        throw new Exception('read_item');
    }

    if (mysqli_num_rows($result) === 0) {
        mysqli_stmt_close($stmt);
        mysqli_rollback($conn);
        header('Location: items.php?error=not_found');
        exit;
    }
    mysqli_stmt_close($stmt);

    // Barang yang sudah memiliki riwayat tidak boleh dihapus.
    $stmt = mysqli_prepare($conn, "
        SELECT
            (SELECT COUNT(*) FROM stock_transactions WHERE item_id = ?) AS total_transactions,
            (SELECT COUNT(*) FROM item_movements WHERE item_id = ?) AS total_movements,
            (SELECT COUNT(*) FROM condition_histories WHERE item_id = ?) AS total_histories
    ");
    if (!$stmt) {
        throw new Exception('prepare_history');
    }

    mysqli_stmt_bind_param($stmt, 'iii', $item_id, $item_id, $item_id);
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('check_history');
    }

    $result = mysqli_stmt_get_result($stmt);
    $history = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    if (!$history) {
        throw new Exception('read_history');
    }

    if (
        (int) $history['total_transactions'] > 0 ||
        (int) $history['total_movements'] > 0 ||
        (int) $history['total_histories'] > 0
    ) {
        mysqli_rollback($conn);
        header('Location: items.php?error=has_history');
        exit;
    }

    $stmt = mysqli_prepare($conn, 'DELETE FROM items WHERE id = ?');
    if (!$stmt) {
        throw new Exception('prepare_delete');
    }

    mysqli_stmt_bind_param($stmt, 'i', $item_id);
    if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) !== 1) {
        throw new Exception('delete_failed');
    }
    mysqli_stmt_close($stmt);

    if (!mysqli_commit($conn)) {
        throw new Exception('commit_failed');
    }

    header('Location: items.php?success=deleted');
    exit;
} catch (Throwable $e) {
    mysqli_rollback($conn);
    error_log('Penghapusan barang gagal: ' . $e->getMessage());
    header('Location: items.php?error=delete_failed');
    exit;
}

?>
