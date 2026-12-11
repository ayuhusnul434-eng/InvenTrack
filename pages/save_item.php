<?php

require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../config/database.php';

// Memastikan data dikirim melalui POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: items.php");
    exit;
}

// Mengambil dan memvalidasi data dari form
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

$room_id = filter_var(
    $_POST['room_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$condition_status = isset($_POST['condition_status']) && is_string($_POST['condition_status'])
    ? $_POST['condition_status']
    : '';

$acquisition_date = isset($_POST['acquisition_date']) && is_string($_POST['acquisition_date'])
    ? $_POST['acquisition_date']
    : '';

$description = isset($_POST['description']) && is_string($_POST['description'])
    ? trim($_POST['description'])
    : '';

// Validasi data wajib
if (
    $inventory_code === '' ||
    $item_name === '' ||
    $category_id === false ||
    $room_id === false ||
    $condition_status === ''
) {
    header("Location: add_item.php?error=invalid_data");
    exit;
}

// Validasi kondisi barang
$allowed_conditions = ['baik', 'rusak ringan', 'rusak berat'];

if (!in_array($condition_status, $allowed_conditions, true)) {
    header("Location: add_item.php?error=invalid_condition");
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
        header("Location: add_item.php?error=invalid_date");
        exit;
    }
}

// Memeriksa kode inventaris yang sudah digunakan
$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM items WHERE inventory_code = ?"
);

if (!$stmt) {
    error_log("Gagal menyiapkan pemeriksaan kode inventaris: " . mysqli_error($conn));
    header("Location: add_item.php?error=failed");
    exit;
}

mysqli_stmt_bind_param($stmt, "s", $inventory_code);

if (!mysqli_stmt_execute($stmt)) {
    error_log("Gagal memeriksa kode inventaris: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    header("Location: add_item.php?error=failed");
    exit;
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    error_log("Gagal mengambil hasil pemeriksaan kode inventaris: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    header("Location: add_item.php?error=failed");
    exit;
}

if (mysqli_num_rows($result) > 0) {
    mysqli_stmt_close($stmt);
    header("Location: add_item.php?error=duplicate");
    exit;
}

mysqli_stmt_close($stmt);

// Memeriksa apakah kategori tersedia
$stmt_category = mysqli_prepare(
    $conn,
    "SELECT id FROM categories WHERE id = ?"
);

if (!$stmt_category) {
    error_log("Gagal menyiapkan pemeriksaan kategori: " . mysqli_error($conn));
    header("Location: add_item.php?error=failed");
    exit;
}

mysqli_stmt_bind_param($stmt_category, "i", $category_id);

if (!mysqli_stmt_execute($stmt_category)) {
    error_log("Gagal memeriksa kategori: " . mysqli_stmt_error($stmt_category));
    mysqli_stmt_close($stmt_category);
    header("Location: add_item.php?error=failed");
    exit;
}

$result_category = mysqli_stmt_get_result($stmt_category);

if (!$result_category) {
    error_log("Gagal mengambil hasil pemeriksaan kategori: " . mysqli_stmt_error($stmt_category));
    mysqli_stmt_close($stmt_category);
    header("Location: add_item.php?error=failed");
    exit;
}

if (mysqli_num_rows($result_category) === 0) {
    mysqli_stmt_close($stmt_category);
    header("Location: add_item.php?error=invalid_category");
    exit;
}

mysqli_stmt_close($stmt_category);

// Memeriksa apakah ruangan tersedia
$stmt_room = mysqli_prepare(
    $conn,
    "SELECT id FROM rooms WHERE id = ?"
);

if (!$stmt_room) {
    error_log("Gagal menyiapkan pemeriksaan ruangan: " . mysqli_error($conn));
    header("Location: add_item.php?error=failed");
    exit;
}

mysqli_stmt_bind_param($stmt_room, "i", $room_id);

if (!mysqli_stmt_execute($stmt_room)) {
    error_log("Gagal memeriksa ruangan: " . mysqli_stmt_error($stmt_room));
    mysqli_stmt_close($stmt_room);
    header("Location: add_item.php?error=failed");
    exit;
}

$result_room = mysqli_stmt_get_result($stmt_room);

if (!$result_room) {
    error_log("Gagal mengambil hasil pemeriksaan ruangan: " . mysqli_stmt_error($stmt_room));
    mysqli_stmt_close($stmt_room);
    header("Location: add_item.php?error=failed");
    exit;
}

if (mysqli_num_rows($result_room) === 0) {
    mysqli_stmt_close($stmt_room);
    header("Location: add_item.php?error=invalid_room");
    exit;
}

mysqli_stmt_close($stmt_room);

// Menyiapkan query penyimpanan barang
$stmt = mysqli_prepare($conn, "
    INSERT INTO items (
        inventory_code,
        item_name,
        category_id,
        room_id,
        condition_status,
        acquisition_date,
        description,
        asset_status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'aktif')
");

if (!$stmt) {
    error_log("Gagal menyiapkan penyimpanan barang: " . mysqli_error($conn));
    header("Location: add_item.php?error=failed");
    exit;
}

// Menghubungkan data dengan query
mysqli_stmt_bind_param(
    $stmt,
    "ssiisss",
    $inventory_code,
    $item_name,
    $category_id,
    $room_id,
    $condition_status,
    $acquisition_date,
    $description
);

// Menjalankan proses penyimpanan
if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header("Location: items.php?success=added");
    exit;

} else {

    error_log("Gagal menyimpan barang: " . mysqli_stmt_error($stmt));

    mysqli_stmt_close($stmt);

    header("Location: add_item.php?error=failed");
    exit;
}

?>
