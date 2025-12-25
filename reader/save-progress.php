<?php
session_start();
require_once '../config/database.php';

if (isset($_POST['book_id']) && isset($_POST['last_location'])) {
    $bookId = (int)$_POST['book_id'];
    $userId = (int)$_SESSION['user_id'];
    $location = mysqli_real_escape_string($conn, $_POST['last_location']);
    $percentage = isset($_POST['progress_percent']) ? (float)$_POST['progress_percent'] : 0;

    // Gunakan ON DUPLICATE KEY UPDATE agar kode lebih efisien
    // Pastikan ada UNIQUE index pada kolom (user_id, book_id) di tabel reading_stats
    $query = "INSERT INTO reading_stats (user_id, book_id, last_location_cfi, progress_percentage, last_read_at) 
              VALUES ($userId, $bookId, '$location', $percentage, NOW())
              ON DUPLICATE KEY UPDATE 
              last_location_cfi = '$location', 
              progress_percentage = $percentage, 
              last_read_at = NOW()";

    if (mysqli_query($conn, $query)) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
    }
}
