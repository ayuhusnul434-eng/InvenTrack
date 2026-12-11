
<?php

require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

// Memastikan data dikirim melalui POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: items.php");
    exit;
}

// Mengambil dan memvalidasi data dari formulir
$item_id = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$inventory_code = isset($_POST['inventory_code']) && is_string($_POST['inventory_code'])
    ? trim($_POST['inventory_code'])
    : '';

$item_name = isset($_POST['item_name']) && is_string($_POST['item_name'])
    ? trim($_POST['item_name'])
    : '';

$category_id = filter_var(
    $_POST['category_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$acquisition_date = isset($_POST['acquisition_date']) && is_string($_POST['acquisition_date'])
    ? $_POST['acquisition_date']
    : '';

$description = isset($_POST['description']) && is_string($_POST['description'])
    ? trim($_POST['description'])
    : '';

// Validasi input wajib
if (
    $item_id === false ||
    $inventory_code === '' ||
    $item_name === '' ||
    $category_id === false
) {
    header("Location: items.php?error=invalid_data");
    exit;
}

// Validasi tanggal perolehan
if ($acquisition_date === '') {

    $acquisition_date = null;

} else {

    $date = DateTime::createFromFormat('!Y-m-d', $acquisition_date);

    if (
        !$date ||
        $date->format('Y-m-d') !== $acquisition_date ||
        $acquisition_date > date('Y-m-d')
    ) {
        header("Location: edit_item.php?id=" . $item_id . "&error=invalid_date");
        exit;
    }
}

// Memastikan barang tersedia
$check_item = mysqli_prepare($conn, "
    SELECT id
    FROM items
    WHERE id = ?
");

if (!$check_item) {
    error_log("Gagal menyiapkan pemeriksaan barang: " . mysqli_error($conn));
    header("Location: items.php?error=update_failed");
    exit;
}

mysqli_stmt_bind_param($check_item, "i", $item_id);

if (!mysqli_stmt_execute($check_item)) {
    error_log("Gagal memeriksa barang: " . mysqli_stmt_error($check_item));
    mysqli_stmt_close($check_item);
    header("Location: items.php?error=update_failed");
    exit;
}

$item_result = mysqli_stmt_get_result($check_item);

if (!$item_result) {
    error_log("Gagal mengambil hasil pemeriksaan barang: " . mysqli_stmt_error($check_item));
    mysqli_stmt_close($check_item);
    header("Location: items.php?error=update_failed");
    exit;
}

if (mysqli_num_rows($item_result) === 0) {
    mysqli_stmt_close($check_item);
    header("Location: items.php?error=not_found");
    exit;
}

mysqli_stmt_close($check_item);

// Memastikan kategori tersedia
$check_category = mysqli_prepare($conn, "
    SELECT id
    FROM categories
    WHERE id = ?
");

if (!$check_category) {
    error_log("Gagal menyiapkan pemeriksaan kategori: " . mysqli_error($conn));
    header("Location: items.php?error=update_failed");
    exit;
}

mysqli_stmt_bind_param($check_category, "i", $category_id);

if (!mysqli_stmt_execute($check_category)) {
    error_log("Gagal memeriksa kategori: " . mysqli_stmt_error($check_category));
    mysqli_stmt_close($check_category);
    header("Location: items.php?error=update_failed");
    exit;
}

$category_result = mysqli_stmt_get_result($check_category);

if (!$category_result) {
    error_log("Gagal mengambil hasil pemeriksaan kategori: " . mysqli_stmt_error($check_category));
    mysqli_stmt_close($check_category);
    header("Location: items.php?error=update_failed");
    exit;
}

if (mysqli_num_rows($category_result) === 0) {
    mysqli_stmt_close($check_category);
    header("Location: edit_item.php?id=" . $item_id . "&error=invalid_category");
    exit;
}

mysqli_stmt_close($check_category);

// Memastikan kode inventaris tidak digunakan barang lain
$check_code = mysqli_prepare($conn, "
    SELECT id
    FROM items
    WHERE inventory_code = ?
    AND id != ?
");

if (!$check_code) {
    error_log("Gagal menyiapkan pemeriksaan kode inventaris: " . mysqli_error($conn));
    header("Location: items.php?error=update_failed");
    exit;
}

mysqli_stmt_bind_param(
    $check_code,
    "si",
    $inventory_code,
    $item_id
);

if (!mysqli_stmt_execute($check_code)) {
    error_log("Gagal memeriksa kode inventaris: " . mysqli_stmt_error($check_code));
    mysqli_stmt_close($check_code);
    header("Location: items.php?error=update_failed");
    exit;
}

$code_result = mysqli_stmt_get_result($check_code);

if (!$code_result) {
    error_log("Gagal mengambil hasil pemeriksaan kode inventaris: " . mysqli_stmt_error($check_code));
    mysqli_stmt_close($check_code);
    header("Location: items.php?error=update_failed");
    exit;
}

if (mysqli_num_rows($code_result) > 0) {
    mysqli_stmt_close($check_code);
    header("Location: edit_item.php?id=" . $item_id . "&error=duplicate");
    exit;
}

mysqli_stmt_close($check_code);

// Menyiapkan query pembaruan data barang
$stmt = mysqli_prepare($conn, "
    UPDATE items
    SET
        inventory_code = ?,
        item_name = ?,
        category_id = ?,
        acquisition_date = ?,
        description = ?
    WHERE id = ?
");

if (!$stmt) {
    error_log("Gagal menyiapkan UPDATE barang: " . mysqli_error($conn));
    header("Location: items.php?error=update_failed");
    exit;
}

// Menghubungkan data ke query UPDATE
mysqli_stmt_bind_param(
    $stmt,
    "ssissi",
    $inventory_code,
    $item_name,
    $category_id,
    $acquisition_date,
    $description,
    $item_id
);

// Menjalankan pembaruan
if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header("Location: items.php?success=updated");
    exit;

} else {

    error_log("Gagal memperbarui barang: " . mysqli_stmt_error($stmt));

    mysqli_stmt_close($stmt);

    header("Location: items.php?error=update_failed");
    exit;
}

?>
