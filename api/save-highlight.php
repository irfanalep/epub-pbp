<?php
// ============================================
// FILE: api/save-highlight.php
// Save highlight dengan note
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
$highlight_text = isset($input['highlight_text']) ? trim($input['highlight_text']) : '';
$note = isset($input['note']) ? trim($input['note']) : null;
$color = isset($input['color']) ? trim($input['color']) : 'yellow';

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

if (empty($highlight_text)) {
    echo json_encode([
        'success' => false,
        'message' => 'Highlight text is required.'
    ]);
    exit;
}

// VALIDASI COLOR
$allowed_colors = ['yellow', 'blue', 'green', 'pink'];
if (!in_array($color, $allowed_colors)) {
    $color = 'yellow';
}

// CEK DUPLIKAT
$check_query = "SELECT id FROM highlights WHERE user_id = ? AND book_id = ? AND cfi_range = ?";
$stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($stmt, "iis", $user_id, $book_id, $cfi_range);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Highlight already exists at this position.'
    ]);
    exit;
}

// SIMPAN HIGHLIGHT
$insert_query = "INSERT INTO highlights (user_id, book_id, cfi_range, highlight_text, note, color) 
                 VALUES (?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $insert_query);
mysqli_stmt_bind_param($stmt, "iissss", $user_id, $book_id, $cfi_range, $highlight_text, $note, $color);

if (mysqli_stmt_execute($stmt)) {
    $highlight_id = mysqli_insert_id($conn);
    echo json_encode([
        'success' => true,
        'message' => 'Highlight saved successfully.',
        'data' => [
            'highlight_id' => $highlight_id,
            'user_id' => $user_id,
            'book_id' => $book_id,
            'cfi_range' => $cfi_range,
            'highlight_text' => $highlight_text,
            'note' => $note,
            'color' => $color
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save highlight: ' . mysqli_error($conn)
    ]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>

<?php