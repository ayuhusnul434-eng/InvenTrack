<?php
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: add_transaction.php');
    exit;
}

$item_ids = $_POST['item_ids'] ?? [];
$transaction_type = $_POST['transaction_type'] ?? '';
$transaction_date = is_string($_POST['transaction_date'] ?? null) ? $_POST['transaction_date'] : '';
$notes = is_string($_POST['notes'] ?? null) ? trim($_POST['notes']) : '';
$user_id = (int) ($_SESSION['user_id'] ?? 0);

if (!is_array($item_ids) || !$item_ids || !in_array($transaction_type, ['masuk', 'keluar'], true) || $user_id < 1) {
    header('Location: add_transaction.php?error=invalid_selection');
    exit;
}

// Setiap pilihan harus berupa ID positif dan tidak boleh duplikat.
$validated_ids = [];
foreach ($item_ids as $id) {
    $valid_id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($valid_id === false) {
        header('Location: add_transaction.php?error=invalid_selection');
        exit;
    }
    $validated_ids[] = $valid_id;
}

if (count($validated_ids) !== count(array_unique($validated_ids))) {
    header('Location: add_transaction.php?error=invalid_selection');
    exit;
}

$date = DateTime::createFromFormat('!Y-m-d', $transaction_date);
if (!$date || $date->format('Y-m-d') !== $transaction_date || $transaction_date > date('Y-m-d')) {
    header('Location: add_transaction.php?error=invalid_date');
    exit;
}

mysqli_begin_transaction($conn);

try {
    $stmt_item = mysqli_prepare($conn, "SELECT id, asset_status FROM items WHERE id = ? FOR UPDATE");
    $stmt_stock = mysqli_prepare($conn, "
        SELECT COALESCE(SUM(CASE
            WHEN transaction_type = 'masuk' THEN quantity
            WHEN transaction_type = 'keluar' THEN -quantity
            ELSE 0 END), 0) AS current_stock
        FROM stock_transactions WHERE item_id = ?
    ");
    $stmt_first_in = mysqli_prepare($conn, "
        SELECT COUNT(*) AS total FROM stock_transactions
        WHERE item_id = ? AND transaction_type = 'masuk'
    ");
    $stmt_insert = mysqli_prepare($conn, "
        INSERT INTO stock_transactions
        (item_id, user_id, transaction_type, quantity, transaction_date, notes)
        VALUES (?, ?, ?, 1, ?, ?)
    ");
    $stmt_update = mysqli_prepare($conn, "UPDATE items SET asset_status = ? WHERE id = ?");

    if (!$stmt_item || !$stmt_stock || !$stmt_first_in || !$stmt_insert || !$stmt_update) {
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
        if (!$item) {
            throw new Exception('item_not_found');
        }

        mysqli_stmt_bind_param($stmt_stock, 'i', $item_id);
        if (!mysqli_stmt_execute($stmt_stock)) {
            throw new Exception('stock_check_failed');
        }
        $stock_result = mysqli_stmt_get_result($stmt_stock);
        $stock_data = $stock_result ? mysqli_fetch_assoc($stock_result) : null;
        if ($stock_result) {
            mysqli_free_result($stock_result);
        }
        if (!$stock_data) {
            throw new Exception('stock_check_failed');
        }
        $current_stock = (int) $stock_data['current_stock'];

        if ($transaction_type === 'keluar') {
            if ($item['asset_status'] !== 'aktif' || $current_stock < 1) {
                throw new Exception('insufficient_stock');
            }
        } else {
            // Barang aktif hanya boleh menerima transaksi masuk pertama kali.
            // Barang berstatus keluar boleh menerima transaksi masuk sebagai pengembalian.
            if ($item['asset_status'] === 'aktif') {
                mysqli_stmt_bind_param($stmt_first_in, 'i', $item_id);
                if (!mysqli_stmt_execute($stmt_first_in)) {
                    throw new Exception('history_check_failed');
                }
                $history_result = mysqli_stmt_get_result($stmt_first_in);
                $history = $history_result ? mysqli_fetch_assoc($history_result) : null;
                if ($history_result) {
                    mysqli_free_result($history_result);
                }
                if (!$history || (int) $history['total'] > 0) {
                    throw new Exception('already_received');
                }
            } elseif ($item['asset_status'] !== 'keluar') {
                throw new Exception('invalid_item');
            }
        }

        mysqli_stmt_bind_param($stmt_insert, 'iisss', $item_id, $user_id, $transaction_type, $transaction_date, $notes);
        if (!mysqli_stmt_execute($stmt_insert)) {
            throw new Exception('insert_failed');
        }

        $new_status = $transaction_type === 'keluar' ? 'keluar' : 'aktif';
        mysqli_stmt_bind_param($stmt_update, 'si', $new_status, $item_id);
        if (!mysqli_stmt_execute($stmt_update)) {
            throw new Exception('status_update_failed');
        }
    }

    mysqli_stmt_close($stmt_item);
    mysqli_stmt_close($stmt_stock);
    mysqli_stmt_close($stmt_first_in);
    mysqli_stmt_close($stmt_insert);
    mysqli_stmt_close($stmt_update);

    if (!mysqli_commit($conn)) {
        throw new Exception('commit_failed');
    }

    header('Location: transactions.php?success=added');
    exit;
} catch (Throwable $e) {
    mysqli_rollback($conn);
    error_log('Transaksi barang gagal: ' . $e->getMessage());
    $error = $e->getMessage() === 'insufficient_stock' ? 'insufficient_stock' :
        ($e->getMessage() === 'already_received' ? 'already_received' :
        ($e->getMessage() === 'invalid_item' || $e->getMessage() === 'item_not_found' ? 'invalid_item' : 'save_failed'));
    header('Location: add_transaction.php?error=' . $error);
    exit;
}

?>
