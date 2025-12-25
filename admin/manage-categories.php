<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php"); exit;
}

$message = "";

// Handle Tambah Kategori
if (isset($_POST['add_category'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $slug = strtolower(str_replace(' ', '-', $name));
    $query = "INSERT INTO categories (name, slug) VALUES ('$name', '$slug')";
    if (mysqli_query($conn, $query)) {
        $message = "<div class='alert success'>Kategori berhasil ditambahkan!</div>";
    }
}

// Handle Hapus Kategori
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM categories WHERE id = $id");
    $message = "<div class='alert success'>Kategori dihapus.</div>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Kategori - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css"> <style>
        /* Tambahkan style minimalis sesuai tema admin Anda */
        .cat-container { max-width: 800px; margin: 40px auto; padding: 20px; background: white; border-radius: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; }
    </style>
</head>
<body class="landing-page">
    <div class="cat-container">
        <a href="index.php" class="btn-outline"> Kembali</a>
        <h2>Kelola Kategori</h2>
        <?= $message; ?>
        
        <form method="POST" style="margin-bottom: 30px; display: flex; gap: 10px;">
            <input type="text" name="name" placeholder="Nama Kategori Baru" required style="flex: 1; padding: 10px; border-radius: 8px; border: 1px solid #ddd;">
            <button type="submit" name="add_category" class="btn-primary" style="width: auto; padding: 10px 20px;">Tambah</button>
        </form>

        <table>
            <thead><tr><th>ID</th><th>Nama Kategori</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php
                $result = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");
                while($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $row['id']; ?></td>
                    <td><?= $row['name']; ?></td>
                    <td><a href="?delete=<?= $row['id']; ?>" class="btn-delete" onclick="return confirm('Hapus kategori ini?')">Hapus</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>