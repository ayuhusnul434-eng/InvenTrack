<?php
require_once __DIR__ . '/session.php';

if (!isset($_SESSION['user_id'])) {
    $base_path = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
    header('Location: ' . $base_path . '/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_token_is_valid()) {
    http_response_code(403);
    exit('Permintaan tidak valid atau sesi formulir telah berakhir. Silakan kembali dan muat ulang halaman.');
}

?>
