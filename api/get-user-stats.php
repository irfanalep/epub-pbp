<?php
// ============================================
// FILE: api/get-user-stats.php
// Ambil statistik lengkap user (untuk dashboard)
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

$user_id = $_SESSION['user_id'];

// 1. TOTAL BUKU YANG PERNAH DIBACA
$books_query = "SELECT COUNT(DISTINCT book_id) as total FROM reading_stats WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $books_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$books_result = mysqli_stmt_get_result($stmt);
$total_books = mysqli_fetch_assoc($books_result)['total'];

// 2. TOTAL WAKTU BACA (dalam menit)
$time_query = "SELECT SUM(total_reading_time_minutes) as total FROM reading_stats WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $time_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$time_result = mysqli_stmt_get_result($stmt);
$total_time = mysqli_fetch_assoc($time_result)['total'] ?: 0;

// 3. TOTAL BOOKMARKS
$bookmarks_query = "SELECT COUNT(*) as total FROM bookmarks WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $bookmarks_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$bookmarks_result = mysqli_stmt_get_result($stmt);
$total_bookmarks = mysqli_fetch_assoc($bookmarks_result)['total'];

// 4. TOTAL HIGHLIGHTS
$highlights_query = "SELECT COUNT(*) as total FROM highlights WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $highlights_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$highlights_result = mysqli_stmt_get_result($stmt);
$total_highlights = mysqli_fetch_assoc($highlights_result)['total'];

// 5. BUKU YANG SEDANG DIBACA (progress < 100%)
$reading_query = "SELECT rs.*, b.title, b.cover_path, b.author 
                  FROM reading_stats rs 
                  JOIN books b ON rs.book_id = b.id 
                  WHERE rs.user_id = ? AND rs.progress_percentage < 100 
                  ORDER BY rs.last_read_at DESC 
                  LIMIT 5";
$stmt = mysqli_prepare($conn, $reading_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$reading_result = mysqli_stmt_get_result($stmt);
$currently_reading = [];
while ($row = mysqli_fetch_assoc($reading_result)) {
    $currently_reading[] = $row;
}

// 6. READING TIME PER BOOK (untuk chart)
$chart_query = "SELECT b.title, rs.total_reading_time_minutes 
                FROM reading_stats rs 
                JOIN books b ON rs.book_id = b.id 
                WHERE rs.user_id = ? AND rs.total_reading_time_minutes > 0
                ORDER BY rs.total_reading_time_minutes DESC 
                LIMIT 10";
$stmt = mysqli_prepare($conn, $chart_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$chart_result = mysqli_stmt_get_result($stmt);
$reading_chart = [];
while ($row = mysqli_fetch_assoc($chart_result)) {
    $reading_chart[] = $row;
}

echo json_encode([
    'success' => true,
    'message' => 'User statistics retrieved successfully.',
    'data' => [
        'total_books_read' => $total_books,
        'total_reading_time_minutes' => $total_time,
        'total_bookmarks' => $total_bookmarks,
        'total_highlights' => $total_highlights,
        'currently_reading' => $currently_reading,
        'reading_chart' => $reading_chart
    ]
]);

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>