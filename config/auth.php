<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function cekLogin($requiredRole = null) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit;
    }
    if ($requiredRole && $_SESSION['role'] !== $requiredRole) {
        header("Location: ../index.php?error=akses_ditolak");
        exit;
    }
}

function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
?>
