<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Token CSRF dibuat sekali untuk setiap sesi pengguna.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Memastikan token dari formulir sesuai dengan token sesi.
function csrf_token_is_valid(): bool
{
    $submitted_token = $_POST['csrf_token'] ?? '';

    return is_string($submitted_token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submitted_token);
}

?>