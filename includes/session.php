<?php
require_once 'functions.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Logika: Jika user SUDAH login, dilarang masuk ke halaman ini (login/register)
if (isset($_SESSION["login"])) {
    // Ambil role dari session, default ke 'user' jika tidak ada
    $role = isset($_SESSION['role']) ? $_SESSION['role'] : 'user';

    // Pastikan fungsi ini tersedia. 
    // Kita asumsikan file ini akan di-include SETELAH functions.php
    if (function_exists('redirectBasedOnRole')) {
        redirectBasedOnRole($role);
    } else {
        // Fallback jika fungsi tidak ditemukan (jaga-jaga)
        header("Location: ../index.php");
        exit;
    }
}
