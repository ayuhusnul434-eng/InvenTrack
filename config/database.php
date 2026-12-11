<?php

$host = "localhost";
$username = "root";
$password = "";
$database = "inventrack";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    error_log("Koneksi database gagal: " . mysqli_connect_error());
    exit("Koneksi database gagal. Periksa konfigurasi database.");
}

mysqli_set_charset($conn, "utf8mb4");

?>