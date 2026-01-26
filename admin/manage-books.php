<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// 1. KEAMANAN: Cek Login & Role Admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$message = "";
$editMode = false;
$editData = null;

// Penentuan Tema Dinamis
$themeCSS = (isset($_SESSION['theme_mode']) && $_SESSION['theme_mode'] === 'dark')
    ? '../assets/css/dark-mode.css'
    : '../assets/css/style.css';

// ==========================================
// A. LOGIKA DELETE & UPDATE (Sesuai kode asli Anda)
// ==========================================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $querySelect = mysqli_query($conn, "SELECT file_name, cover_path FROM books WHERE id = $id");
    $data = mysqli_fetch_assoc($querySelect);

    if ($data) {
        $file_epub = "../uploads/" . $data['file_name'];
        $file_cover = $data['cover_path'];
        if (file_exists($file_epub)) unlink($file_epub);
        if (file_exists($file_cover)) unlink($file_cover);

        if (mysqli_query($conn, "DELETE FROM books WHERE id = $id")) {
            $message = "<div class='alert success'>Buku dan file berhasil dihapus permanen.</div>";
        }
    }
}

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $result = mysqli_query($conn, "SELECT * FROM books WHERE id = $id");
    if ($editData = mysqli_fetch_assoc($result)) {
        $editMode = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'])) {
    $id = (int)$_POST['update_id'];
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $author = mysqli_real_escape_string($conn, $_POST['author']);
    $cat_id = (int)$_POST['category_id'];
    $year = (int)$_POST['year'];

    $query = "UPDATE books SET title='$title', author='$author', category_id=$cat_id, year_published=$year WHERE id=$id";

    if (mysqli_query($conn, $query)) {
        $message = "<div class='alert success'>Data buku diperbarui! <a href='manage-books.php' style='color:inherit; font-weight:bold;'>Refresh List</a></div>";
        $editMode = false;
        $editData = null;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Koleksi - ePub Admin</title>
    <link id="theme-style" rel="stylesheet" href="<?= $themeCSS; ?>">
    <style>
        .manage-container {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 25px;
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }

        /* Table Styling */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th {
            text-align: left;
            padding: 15px;
            background: rgba(0, 0, 0, 0.05);
            color: var(--text-grey);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-dark);
            vertical-align: middle;
        }

        .thumb-cover {
            width: 45px;
            height: 65px;
            object-fit: cover;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            background: #eee;
        }

        .cat-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            background: rgba(59, 130, 246, 0.1);
            color: var(--primary-color);
        }

        .action-btns {
            display: flex;
            gap: 8px;
        }

        .btn-sm {
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-edit {
            background: #fef3c7;
            color: #92400e;
        }

        .btn-delete {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-edit:hover {
            background: #fde68a;
        }

        .btn-delete:hover {
            background: #fecaca;
        }

        @media (max-width: 992px) {
            .manage-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="landing-page">

    <nav class="navbar">
        <a href="index.php" class="brand-logo" style="text-decoration: none;">
            <svg class="book-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                <path d="M11.25 4.533A9.707 9.707 0 006 3a9.735 9.735 0 00-3.25.555.75.75 0 00-.5.707v14.25a.75.75 0 001 .707A8.237 8.237 0 016 18.75c1.99 0 3.823.707 5.25 1.886V4.533zM12.75 20.636A8.214 8.214 0 0118 18.75c.966 0 1.89.166 2.75.47a.75.75 0 001-.708V4.262a.75.75 0 00-.5-.707A9.735 9.735 0 0018 3a9.707 9.707 0 00-5.25 1.533v16.103z" />
            </svg>
            <span>ePub</span>
        </a>
        <div class="nav-links">
            <button id="theme-toggle" class="btn-icon">
                <svg id="icon-sun" style="display: none;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                </svg>
                <svg id="icon-moon" style="display: block;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                </svg>
            </button>
            <a href="index.php" class="nav-item">Dashboard</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <div style="margin-bottom: 20px; padding: 0 20px;">
            <h2 class="section-title">Kelola Koleksi Buku</h2>
            <p style="color: var(--text-grey);">Edit informasi buku atau hapus koleksi dari sistem.</p>
        </div>

        <?= $message; ?>

        <div class="manage-container">
            <div class="card" style="height: fit-content;">
                <?php if ($editMode): ?>
                    <h3 style="margin-bottom: 20px; color: var(--primary-color);">Edit Metadata</h3>
                    <form action="" method="POST">
                        <input type="hidden" name="update_id" value="<?= $editData['id']; ?>">
                        <div class="input-group">
                            <label>Judul Buku</label>
                            <input type="text" name="title" required value="<?= htmlspecialchars($editData['title']); ?>">
                        </div>
                        <div class="input-group">
                            <label>Penulis</label>
                            <input type="text" name="author" required value="<?= htmlspecialchars($editData['author']); ?>">
                        </div>
                        <div class="input-group">
                            <label>Tahun Terbit</label>
                            <input type="number" name="year" required value="<?= htmlspecialchars($editData['year_published']); ?>">
                        </div>
                        <div class="input-group">
                            <label>Kategori</label>
                            <select name="category_id" style="width:100%; padding:12px; border-radius:8px; border:1px solid var(--border-color); background:var(--input-bg); color:var(--text-dark);">
                                <?php
                                $cats = getAllCategories($conn);
                                while ($c = mysqli_fetch_assoc($cats)): ?>
                                    <option value="<?= $c['id']; ?>" <?= ($editData['category_id'] == $c['id']) ? 'selected' : ''; ?>>
                                        <?= $c['name']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn-primary" style="width: 100%; margin-top: 10px;">Simpan Perubahan</button>
                        <a href="manage-books.php" style="display:block; text-align:center; margin-top:15px; color:var(--text-grey); font-size:0.85rem; text-decoration:none;">Batal Edit</a>
                    </form>
                <?php else: ?>
                    <h3 style="margin-bottom: 15px; color: var(--primary-color);">Tambah Koleksi</h3>
                    <p style="font-size: 0.9rem; color: var(--text-grey); margin-bottom: 20px; line-height: 1.5;">
                        Untuk menambahkan buku baru beserta file <b>.epub</b>, silakan gunakan modul upload.
                    </p>
                    <a href="../books/upload.php" class="btn-primary" style="display:block; text-align:center; text-decoration:none;">+ Upload Buku Baru</a>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Cover</th>
                                <th>Detail Buku</th>
                                <th>Kategori</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT books.*, categories.name as cat_name FROM books 
                                      LEFT JOIN categories ON books.category_id = categories.id ORDER BY books.id DESC";
                            $books = mysqli_query($conn, $query);

                            if (mysqli_num_rows($books) > 0):
                                while ($row = mysqli_fetch_assoc($books)):
                            ?>
                                    <tr>
                                        <td>
                                            <img src="<?= htmlspecialchars($row['cover_path']); ?>" class="thumb-cover" onerror="this.src='../assets/images/default-cover.jpg'">
                                        </td>
                                        <td>
                                            <div style="font-weight:700; color:var(--text-dark); margin-bottom:4px;"><?= htmlspecialchars($row['title']); ?></div>
                                            <div style="font-size:0.8rem; color:var(--text-grey);"><?= htmlspecialchars($row['author']); ?> (<?= $row['year_published']; ?>)</div>
                                        </td>
                                        <td>
                                            <span class="cat-badge"><?= htmlspecialchars($row['cat_name'] ?? 'Umum'); ?></span>
                                        </td>
                                        <td class="action-btns">
                                            <a href="?edit=<?= $row['id']; ?>" class="btn-sm btn-edit">Edit</a>
                                            <a href="?delete=<?= $row['id']; ?>" class="btn-sm btn-delete" onclick="return confirm('Hapus buku dan file secara permanen?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endwhile;
                            else: ?>
                                <tr>
                                    <td colspan="4" style="text-align:center; padding:40px; color:var(--text-grey);">Belum ada koleksi buku.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; <?= date('Y'); ?> ePub Admin Panel.</p>
    </footer>

    <script src="../assets/js/theme-switcher.js"></script>
</body>

</html>