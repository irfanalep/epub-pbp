<?php
// ============================================
// FILE: api/update-highlight.php
// Update note atau color highlight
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
$note = isset($input['note']) ? trim($input['note']) : null;
$color = isset($input['color']) ? trim($input['color']) : null;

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

// BUILD UPDATE QUERY
$updates = [];
$params = [];
$types = '';

if ($note !== null) {
    $updates[] = "note = ?";
    $params[] = $note;
    $types .= 's';
}

if ($color !== null) {
    $allowed_colors = ['yellow', 'blue', 'green', 'pink'];
    if (in_array($color, $allowed_colors)) {
        $updates[] = "color = ?";
        $params[] = $color;
        $types .= 's';
    }
}

if (empty($updates)) {
    echo json_encode([
        'success' => false,
        'message' => 'No fields to update.'
    ]);
    exit;
}

// UPDATE HIGHLIGHT
$update_query = "UPDATE highlights SET " . implode(', ', $updates) . " WHERE id = ? AND user_id = ?";
$params[] = $highlight_id;
$params[] = $user_id;
$types .= 'ii';

$stmt = mysqli_prepare($conn, $update_query);
mysqli_stmt_bind_param($stmt, $types, ...$params);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        'success' => true,
        'message' => 'Highlight updated successfully.',
        'data' => [
            'highlight_id' => $highlight_id,
            'note' => $note,
            'color' => $color
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update highlight: ' . mysqli_error($conn)
    ]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>