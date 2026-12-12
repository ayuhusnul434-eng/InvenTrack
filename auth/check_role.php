<?php
require_once __DIR__ . '/check_auth.php';

if (!isset($required_role)) {
    exit('Role halaman belum ditentukan.');
}

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'user'], true)) {
    session_unset();
    session_destroy();
    $base_path = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
    header('Location: ' . $base_path . '/index.php');
    exit;
}

if ($_SESSION['role'] !== $required_role) {
    $base_path = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
    $destination = $_SESSION['role'] === 'admin' ? 'dashboard.php' : 'dashboard_user.php';
    header('Location: ' . $base_path . '/pages/' . $destination);
    exit;
}

?>