<?php
// Hubungkan ke database
require_once __DIR__ . '/../config/database.php';

// Set header agar browser tahu ini adalah data JSON
header('Content-Type: application/json');

// Ambil kata kunci dari URL (misal: ?q=fil)
$query = isset($_GET['q']) ? $_GET['q'] : '';

// Jika kosong, kembalikan array kosong
if (strlen($query) < 1) {
    echo json_encode([]);
    exit;
}

// Cari buku yang judulnya MIRIP inputan (LIMIT 5 agar tidak kepanjangan)
$sql = "SELECT id, title, author FROM books WHERE title LIKE ? LIMIT 5";
$stmt = mysqli_prepare($conn, $sql);

// Tambahkan wildcard % di depan dan belakang (atau belakang saja)
// Di sini saya pakai %keyword% agar 'fil' bisa ketemu 'Filosofi' atau 'Profil'
$searchTerm = "%" . $query . "%";
mysqli_stmt_bind_param($stmt, "s", $searchTerm);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$suggestions = [];

while ($row = mysqli_fetch_assoc($result)) {
    $suggestions[] = $row;
}

// Kirim hasil dalam format JSON
echo json_encode($suggestions);
?>