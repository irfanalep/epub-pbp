<?php
// ============================================
// FILE: api/get-highlights.php
// Ambil semua highlight user untuk buku tertentu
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

// QUERY HIGHLIGHTS
$query = "SELECT id, cfi_range, highlight_text, note, color, created_at, updated_at 
          FROM highlights 
          WHERE user_id = ? AND book_id = ? 
          ORDER BY created_at DESC";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $user_id, $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$highlights = [];
while ($row = mysqli_fetch_assoc($result)) {
    $highlights[] = $row;
}

echo json_encode([
    'success' => true,
    'message' => 'Highlights retrieved successfully.',
    'count' => count($highlights),
    'data' => $highlights
]);

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>

<?php