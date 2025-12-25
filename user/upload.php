<?php
session_start();
include '../config/database.php';
include '../includes/functions.php';
include '../includes/epub-validator.php';

// 1. KEAMANAN & TEMA
if (!isset($_SESSION['login']) || !isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$namaUser = $_SESSION['username'];
$themeCSS = (isset($_SESSION['theme_mode']) && $_SESSION['theme_mode'] === 'dark')
    ? '../assets/css/dark-mode.css'
    : '../assets/css/style.css';

$message = "";
$currentUserId = (int) $_SESSION['user_id'];

// 2. PROSES UPLOAD (Logika PHP tetap sama)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $author = mysqli_real_escape_string($conn, $_POST['author']);
    $category_id = (int) $_POST['category_id'];
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $year = (int) $_POST['year'];

    $book_dir  = "../uploads/books/";
    $cover_dir = "../uploads/covers/";

    if (!file_exists($book_dir)) mkdir($book_dir, 0777, true);
    if (!file_exists($cover_dir)) mkdir($cover_dir, 0777, true);

    $uploadOk = true;

    $epubValidation = validateEpub($_FILES['epub_file'], 20);
    if ($epubValidation['status'] === false) {
        $message = "<div class='alert error'>" . $epubValidation['message'] . "</div>";
        $uploadOk = false;
    } else {
        $epub_ext = pathinfo($_FILES['epub_file']['name'], PATHINFO_EXTENSION);
        $epub_name = time() . '_' . uniqid() . '.' . $epub_ext;
        $epub_tmp = $_FILES['epub_file']['tmp_name'];
        $epub_target = $book_dir . $epub_name;
    }

    if ($uploadOk) {
        $cover_ext = pathinfo($_FILES['cover_file']['name'], PATHINFO_EXTENSION);
        $cover_name = time() . '_' . uniqid() . '_cover.' . $cover_ext;
        $cover_tmp = $_FILES['cover_file']['tmp_name'];
        $cover_target = $cover_dir . $cover_name;

        if (getimagesize($cover_tmp) === false) {
            $message = "<div class='alert error'>File cover harus berupa gambar!</div>";
            $uploadOk = false;
        }
    }

    if ($uploadOk) {
        if (move_uploaded_file($epub_tmp, $epub_target) && move_uploaded_file($cover_tmp, $cover_target)) {
            $db_cover_path = "../uploads/covers/" . $cover_name;
            $query = "INSERT INTO books (title, author, category_id, description, year_published, file_name, cover_path, uploaded_by, upload_date)
                      VALUES ('$title', '$author', $category_id, '$description', $year, '$epub_name', '$db_cover_path', $currentUserId, NOW())";

            if (mysqli_query($conn, $query)) {
                $message = "<div class='alert success'>✨ Berhasil! Buku Anda telah ditambahkan ke perpustakaan.</div>";
            } else {
                $message = "<div class='alert error'>Gagal Database: " . mysqli_error($conn) . "</div>";
                if (file_exists($epub_target)) unlink($epub_target);
                if (file_exists($cover_target)) unlink($cover_target);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Buku - ePub</title>
    <link id="theme-style" rel="stylesheet" href="<?= $themeCSS; ?>">
    <style>
        .upload-card {
            background: var(--bg-card);
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-color);
            margin-top: 20px;
        }

        .form-group {
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
        }

        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 0;
        }

        .form-row .form-group {
            flex: 1;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-dark);
            text-align: left;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--border-color) !important;
            border-radius: 8px;
            background: var(--input-bg) !important;
            color: var(--text-dark) !important;
            font-size: 1rem;
            box-sizing: border-box;
            outline: none;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        .file-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 25px 0;
        }

        .file-box {
            background: rgba(59, 130, 246, 0.05);
            border: 2px dashed var(--border-color);
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }

        .file-box label {
            display: block;
            margin-bottom: 10px;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        @media (max-width: 600px) {

            .form-row,
            .file-section {
                flex-direction: column;
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="landing-page">

    <nav class="navbar">
        <a href="../index.php" class="brand-logo" style="text-decoration: none;">
            <svg class="book-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                <path d="M11.25 4.533A9.707 9.707 0 006 3a9.735 9.735 0 00-3.25.555.75.75 0 00-.5.707v14.25a.75.75 0 001 .707A8.237 8.237 0 016 18.75c1.99 0 3.823.707 5.25 1.886V4.533zM12.75 20.636A8.214 8.214 0 0118 18.75c.966 0 1.89.166 2.75.47a.75.75 0 001-.708V4.262a.75.75 0 00-.5-.707A9.735 9.735 0 0018 3a9.707 9.707 0 00-5.25 1.533v16.103z" />
            </svg>
            <span>ePub</span>
        </a>
        <div class="nav-links">
            <button id="theme-toggle" class="btn-icon" title="Ganti Tema">
                <svg id="icon-sun" style="display: none;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                </svg>
                <svg id="icon-moon" style="display: block;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                </svg>
            </button>
            <a href="dashboard.php" class="nav-item">Dashboard</a>
        </div>
    </nav>

    <div class="dashboard-container" style="max-width: 800px;">
        <h1 class="section-title">Upload Buku Baru</h1>
        <?= $message; ?>

        <div class="upload-card">
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Judul Buku</label>
                    <input type="text" name="title" required placeholder="Seporsi Ayam Bali Sebelum Presentasi">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Penulis</label>
                        <input type="text" name="author" required placeholder="Flatlikeearth">
                    </div>
                    <div class="form-group">
                        <label>Tahun Terbit</label>
                        <input type="number" name="year" required placeholder="2024">
                    </div>
                </div>

                <div class="form-group">
                    <label>Kategori</label>
                    <select name="category_id" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php
                        $cats = getAllCategories($conn);
                        while ($c = mysqli_fetch_assoc($cats)) {
                            echo "<option value='{$c['id']}'>{$c['name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Sinopsis</label>
                    <textarea name="description" placeholder="Buku ini menceritakan seorang mahasiswa semester 5..."></textarea>
                </div>

                <div class="file-section">
                    <div class="file-box">
                        <label>📖 File Buku (.epub)</label>
                        <input type="file" name="epub_file" accept=".epub" required>
                    </div>
                    <div class="file-box">
                        <label>🖼️ Cover Buku (.jpg/.png)</label>
                        <input type="file" name="cover_file" accept="image/*" required>
                    </div>
                </div>

                <button type="submit" class="btn-primary">Simpan ke Perpustakaan</button>
            </form>
        </div>
    </div>

    <footer>
        <p>&copy; <?= date('Y'); ?> ePub Digital Library. Selamat Membaca.</p>
    </footer>

    <script src="../assets/js/theme-switcher.js"></script>
</body>

</html>