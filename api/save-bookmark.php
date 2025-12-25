<?php
// ============================================
// FILE: api/save-bookmark.php
// Save bookmark baru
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
$cfi_range = isset($input['cfi_range']) ? trim($input['cfi_range']) : '';
$label = isset($input['label']) ? trim($input['label']) : 'Bookmark';
$chapter_name = isset($input['chapter_name']) ? trim($input['chapter_name']) : '';

// VALIDASI
if ($book_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid book ID.'
    ]);
    exit;
}

if (empty($cfi_range)) {
    echo json_encode([
        'success' => false,
        'message' => 'CFI range is required.'
    ]);
    exit;
}

// CEK DUPLIKAT
$check_query = "SELECT id FROM bookmarks WHERE user_id = ? AND book_id = ? AND cfi_range = ?";
$stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($stmt, "iis", $user_id, $book_id, $cfi_range);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Bookmark already exists at this position.'
    ]);
    exit;
}

// SIMPAN BOOKMARK
$insert_query = "INSERT INTO bookmarks (user_id, book_id, cfi_range, label, chapter_name) 
                 VALUES (?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $insert_query);
mysqli_stmt_bind_param($stmt, "iisss", $user_id, $book_id, $cfi_range, $label, $chapter_name);

if (mysqli_stmt_execute($stmt)) {
    $bookmark_id = mysqli_insert_id($conn);
    echo json_encode([
        'success' => true,
        'message' => 'Bookmark saved successfully.',
        'data' => [
            'bookmark_id' => $bookmark_id,
            'user_id' => $user_id,
            'book_id' => $book_id,
            'cfi_range' => $cfi_range,
            'label' => $label,
            'chapter_name' => $chapter_name
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save bookmark: ' . mysqli_error($conn)
    ]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>

<?php