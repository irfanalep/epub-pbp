<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php'; // Butuh ini untuk dropdown kategori

// 1. CEK AKSES ADMIN
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$message = "";
$editMode = false;
$editData = null;

// ==========================================
// A. LOGIKA DELETE (HAPUS DATA & FILE)
// ==========================================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // 1. Ambil info file dulu sebelum hapus record database
    $querySelect = mysqli_query($conn, "SELECT file_name, cover_path FROM books WHERE id = $id");
    $data = mysqli_fetch_assoc($querySelect);

    if ($data) {
        $file_epub = "../uploads/" . $data['file_name'];
        // Cover path di DB kadang lengkap/relatif, kita sesuaikan
        // Asumsi di DB tersimpan "../uploads/nama.jpg"
        $file_cover = $data['cover_path']; 

        // 2. Hapus File Fisik
        if (file_exists($file_epub)) unlink($file_epub);
        if (file_exists($file_cover)) unlink($file_cover);

        // 3. Hapus Record Database
        $queryDelete = "DELETE FROM books WHERE id = $id";
        if (mysqli_query($conn, $queryDelete)) {
            $message = "<div class='alert success'>Buku dan file berhasil dihapus permanen.</div>";
        } else {
            $message = "<div class='alert error'>Gagal menghapus data database.</div>";
        }
    }
}

// ==========================================
// B. LOGIKA EDIT (AMBIL DATA)
// ==========================================
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $result = mysqli_query($conn, "SELECT * FROM books WHERE id = $id");
    if ($editData = mysqli_fetch_assoc($result)) {
        $editMode = true;
    }
}

// ==========================================
// C. LOGIKA UPDATE (SIMPAN PERUBAHAN)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'])) {
    $id = (int)$_POST['update_id'];
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $author = mysqli_real_escape_string($conn, $_POST['author']);
    $cat_id = (int)$_POST['category_id'];
    $year = (int)$_POST['year'];
    
    // Update data teks saja (File tidak diubah di sini demi keamanan/kesederhanaan)
    // Jika ingin ganti file, sebaiknya hapus dan upload ulang atau buat fitur khusus
    $query = "UPDATE books SET 
              title = '$title', 
              author = '$author', 
              category_id = $cat_id, 
              year_published = $year 
              WHERE id = $id";

    if (mysqli_query($conn, $query)) {
        $message = "<div class='alert success'>Data buku berhasil diperbarui! <a href='manage-books.php'>Refresh</a></div>";
        $editMode = false;
        $editData = null;
    } else {
        $message = "<div class='alert error'>Gagal update: " . mysqli_error($conn) . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Buku - Admin</title>
    <style>
        :root { --primary: #1e3a8a; --white: #fff; --bg: #f3f4f6; --danger: #ef4444; --warning: #f59e0b; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--bg); padding: 40px 20px; color: #1f2937; }
        
        .container { max-width: 1200px; margin: 0 auto; display: flex; gap: 30px; flex-wrap: wrap; }
        .back-link { text-decoration: none; color: #6b7280; margin-bottom: 20px; display: inline-block; font-weight: 500; }
        
        /* Card Styles */
        .card-form { flex: 1; min-width: 300px; background: var(--white); padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); height: fit-content; }
        .card-table { flex: 2; min-width: 500px; background: var(--white); padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }

        h2 { margin-top: 0; color: var(--primary); border-bottom: 2px solid #e5e7eb; padding-bottom: 10px; margin-bottom: 20px; }

        /* Form */
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; }
        input, select { width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box; }
        .btn-submit { width: 100%; background: var(--primary); color: white; padding: 10px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; margin-top: 10px; }
        .btn-cancel { background: #6b7280; margin-top: 10px; }

        /* Table */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #f3f4f6; vertical-align: middle; }
        th { background-color: #f9fafb; font-weight: 600; color: #4b5563; }
        
        .thumb-cover { width: 40px; height: 60px; object-fit: cover; border-radius: 4px; background: #eee; }
        
        .action-links a { text-decoration: none; font-size: 0.85rem; margin-right: 8px; font-weight: 600; }
        .btn-edit { color: var(--warning); }
        .btn-delete { color: var(--danger); }
        .btn-add-new { display: inline-block; background: var(--primary); color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-size: 0.9rem; float: right; }

        .alert { padding: 12px; border-radius: 6px; margin-bottom: 20px; width: 100%; }
        .success { background: #dcfce7; color: #166534; }
        .error { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

    <div style="max-width: 1200px; margin: 0 auto;">
        <a href="index.php" class="back-link">&larr; Kembali ke Dashboard</a>
        <?= $message; ?>
    </div>

    <div class="container">
        
        <div class="card-form">
            <?php if($editMode): ?>
                <h2>Edit Data Buku</h2>
                <form action="" method="POST">
                    <input type="hidden" name="update_id" value="<?= $editData['id']; ?>">

                    <div class="form-group">
                        <label>Judul Buku</label>
                        <input type="text" name="title" required value="<?= htmlspecialchars($editData['title']); ?>">
                    </div>

                    <div class="form-group">
                        <label>Penulis</label>
                        <input type="text" name="author" required value="<?= htmlspecialchars($editData['author']); ?>">
                    </div>

                    <div class="form-group">
                        <label>Tahun</label>
                        <input type="number" name="year" required value="<?= htmlspecialchars($editData['year_published']); ?>">
                    </div>

                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="category_id">
                            <?php 
                            $cats = getAllCategories($conn);
                            while($c = mysqli_fetch_assoc($cats)): ?>
                                <option value="<?= $c['id']; ?>" <?= ($editData['category_id'] == $c['id']) ? 'selected' : ''; ?>>
                                    <?= $c['name']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn-submit">Simpan Perubahan</button>
                    <a href="manage-books.php"><button type="button" class="btn-submit btn-cancel">Batal</button></a>
                </form>
            
            <?php else: ?>
                <h2>Tambah Buku</h2>
                <p style="color: #6b7280; line-height: 1.6;">
                    Untuk menambahkan buku baru (upload file .epub dan cover), silakan gunakan halaman khusus upload.
                </p>
                <a href="../books/upload.php" class="btn-submit" style="display:block; text-align:center; text-decoration:none;">
                    + Ke Halaman Upload
                </a>
            <?php endif; ?>
        </div>

        <div class="card-table">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <h2 style="margin:0; border:none;">Daftar Koleksi</h2>
                <a href="../books/upload.php" class="btn-add-new">+ Upload Baru</a>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th width="60">Cover</th>
                        <th>Info Buku</th>
                        <th>Kategori</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Ambil buku + nama kategorinya
                    $query = "SELECT books.*, categories.name as cat_name 
                              FROM books 
                              LEFT JOIN categories ON books.category_id = categories.id 
                              ORDER BY books.id DESC";
                    $books = mysqli_query($conn, $query);
                    
                    if (mysqli_num_rows($books) > 0):
                        while($row = mysqli_fetch_assoc($books)): 
                    ?>
                    <tr>
                        <td>
                            <img src="<?= htmlspecialchars($row['cover_path']); ?>" class="thumb-cover" onerror="this.src='../assets/images/default-cover.jpg'">
                        </td>
                        <td>
                            <div style="font-weight:bold; color:#1e3a8a;"><?= htmlspecialchars($row['title']); ?></div>
                            <div style="font-size:0.85rem; color:#6b7280;"><?= htmlspecialchars($row['author']); ?></div>
                        </td>
                        <td>
                            <span style="background:#eff6ff; color:#1e3a8a; padding:3px 8px; border-radius:10px; font-size:0.8rem;">
                                <?= htmlspecialchars($row['cat_name'] ?? 'Uncategorized'); ?>
                            </span>
                        </td>
                        <td class="action-links">
                            <a href="?edit=<?= $row['id']; ?>" class="btn-edit">Edit</a>
                            <a href="?delete=<?= $row['id']; ?>" class="btn-delete" onclick="return confirm('PERINGATAN: Menghapus buku ini juga akan menghapus file ePub dan Cover dari server. Lanjutkan?');">Hapus</a>
                        </td>
                    </tr>
                    <?php 
                        endwhile;
                    else: 
                    ?>
                        <tr><td colspan="4" style="text-align:center; padding:20px;">Belum ada buku yang diupload.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>