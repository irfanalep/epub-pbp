<?php
// ============================================
// FILE: api/update-reading-stats.php
// Update progress & waktu baca (AUTO-SAVE)
// ============================================
global $conn;
header('Content-Type: application/json');
session_start();

require_once '../config/database.php';

// CEK LOGIN
if (!isset($_SESSION['login']) || !isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Please login first.'
    ]);
    exit;
}

// CEK METHOD
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Use POST.'
    ]);
    exit;
}

// AMBIL DATA
$input = json_decode(file_get_contents('php://input'), true);
$user_id = $_SESSION['user_id'];
$book_id = isset($input['book_id']) ? intval($input['book_id']) : 0;
$last_location_cfi = isset($input['last_location_cfi']) ? trim($input['last_location_cfi']) : null;
$progress_percentage = isset($input['progress_percentage']) ? floatval($input['progress_percentage']) : 0;
$reading_time_minutes = isset($input['reading_time_minutes']) ? intval($input['reading_time_minutes']) : 0;

// VALIDASI
if ($book_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid book ID.'
    ]);
    exit;
}

// Pastikan progress dalam range 0-100
$progress_percentage = max(0, min(100, $progress_percentage));

// CEK APAKAH RECORD SUDAH ADA
$check_query = "SELECT id, total_reading_time_minutes FROM reading_stats 
                WHERE user_id = ? AND book_id = ?";
$stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($stmt, "ii", $user_id, $book_id);
mysqli_stmt_execute($stmt);
$check_result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($check_result) > 0) {
    // UPDATE EXISTING RECORD
    $row = mysqli_fetch_assoc($check_result);
    $current_reading_time = intval($row['total_reading_time_minutes']);
    $new_reading_time = $current_reading_time + $reading_time_minutes;

    $update_query = "UPDATE reading_stats 
                     SET last_location_cfi = ?,
                         progress_percentage = ?,
                         total_reading_time_minutes = ?
                     WHERE user_id = ? AND book_id = ?";

    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, "sdiii", $last_location_cfi, $progress_percentage, $new_reading_time, $user_id, $book_id);

    if (mysqli_stmt_execute($stmt)) {
        echo json_encode([
            'success' => true,
            'message' => 'Reading stats updated successfully.',
            'data' => [
                'user_id' => $user_id,
                'book_id' => $book_id,
                'last_location_cfi' => $last_location_cfi,
                'progress_percentage' => $progress_percentage,
                'total_reading_time_minutes' => $new_reading_time
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update stats: ' . mysqli_error($conn)
        ]);
    }
} else {
    // INSERT NEW RECORD
    $insert_query = "INSERT INTO reading_stats 
                     (user_id, book_id, last_location_cfi, progress_percentage, total_reading_time_minutes) 
                     VALUES (?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $insert_query);
    mysqli_stmt_bind_param($stmt, "iisdi", $user_id, $book_id, $last_location_cfi, $progress_percentage, $reading_time_minutes);

    if (mysqli_stmt_execute($stmt)) {
        echo json_encode([
            'success' => true,
            'message' => 'Reading stats created successfully.',
            'data' => [
                'user_id' => $user_id,
                'book_id' => $book_id,
                'last_location_cfi' => $last_location_cfi,
                'progress_percentage' => $progress_percentage,
                'total_reading_time_minutes' => $reading_time_minutes
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to create stats: ' . mysqli_error($conn)
        ]);
    }
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>