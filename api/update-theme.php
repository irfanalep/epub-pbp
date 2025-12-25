<?php
session_start();
require_once dirname(__DIR__) . '/config/config.php';

// Pastikan user login
if (!isset($_SESSION['login'])) {
    http_response_code(403);
    exit;
}

if (isset($_POST['theme_mode'])) {
    $theme_mode = $_POST['theme_mode']; // 'light' atau 'dark'
    $username = $_SESSION['username'];

    // Update database
    $query = "UPDATE users SET theme_mode = '$theme_mode' WHERE username = '$username'";
    if (mysqli_query($conn, $query)) {
        // Update session juga agar sinkron
        $_SESSION['theme_mode'] = $theme_mode;
        echo "success";
    } else {
        echo "error";
    }
}
