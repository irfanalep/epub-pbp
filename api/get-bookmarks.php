<?php
// ============================================
// FILE: api/get-bookmarks.php
// Ambil semua bookmark user untuk buku tertentu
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

// AMBIL PARAMETER
$user_id = $_SESSION['user_id'];
$book_id = isset($_GET['book_id']) ? intval($_GET['book_id']) : 0;

// VALIDASI
if ($book_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid book ID.'
    ]);
    exit;
}

// QUERY BOOKMARKS
$query = "SELECT id, cfi_range, label, chapter_name, created_at 
          FROM bookmarks 
          WHERE user_id = ? AND book_id = ? 
          ORDER BY created_at DESC";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $user_id, $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$bookmarks = [];
while ($row = mysqli_fetch_assoc($result)) {
    $bookmarks[] = $row;
}

echo json_encode([
    'success' => true,
    'message' => 'Bookmarks retrieved successfully.',
    'count' => count($bookmarks),
    'data' => $bookmarks
]);

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>