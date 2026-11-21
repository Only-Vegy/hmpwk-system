<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function check_access($allowed_roles = []) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /hmpwk-system/modules/auth/login.php");
        exit;
    }

    if (!empty($allowed_roles) && !in_array($_SESSION['role'], $allowed_roles)) {
        echo "<script>alert('Akses Ditolak! Anda tidak memiliki hak akses.'); window.location.href='/hmpwk-system/index.php';</script>";
        exit;
    }
}
?>