<?php
// ============================================
// FILE: api/delete-highlight.php
// Hapus highlight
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
$highlight_id = isset($input['highlight_id']) ? intval($input['highlight_id']) : 0;

// VALIDASI
if ($highlight_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid highlight ID.'
    ]);
    exit;
}

// CEK OWNERSHIP
$check_query = "SELECT id FROM highlights WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($stmt, "ii", $highlight_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Highlight not found or unauthorized.'
    ]);
    exit;
}

// DELETE HIGHLIGHT
$delete_query = "DELETE FROM highlights WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $delete_query);
mysqli_stmt_bind_param($stmt, "ii", $highlight_id, $user_id);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        'success' => true,
        'message' => 'Highlight deleted successfully.',
        'data' => [
            'highlight_id' => $highlight_id
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete highlight: ' . mysqli_error($conn)
    ]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>