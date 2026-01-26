<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/epub-validator.php';

// 1. KEAMANAN: Cek Login & Role Admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$message = "";
$currentUserId = (int) $_SESSION['user_id'];
$namaAdmin = $_SESSION['username'];

// Penentuan Tema Dinamis
$themeCSS = (isset($_SESSION['theme_mode']) && $_SESSION['theme_mode'] === 'dark')
    ? '../assets/css/dark-mode.css'
    : '../assets/css/style.css';

// 2. PROSES UPLOAD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $author = mysqli_real_escape_string($conn, $_POST['author']);
    $category_id = (int) $_POST['category_id'];
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $year = (int) $_POST['year'];

    $book_dir = "../uploads/books/";
    $cover_dir = "../uploads/covers/";

    if (!is_dir($book_dir)) mkdir($book_dir, 0777, true);
    if (!is_dir($cover_dir)) mkdir($cover_dir, 0777, true);

    $uploadOk = true;

    // A. Validasi EPUB
    $epubValidation = validateEpub($_FILES['epub_file'], 20);
    if ($epubValidation['status'] === false) {
        $message = "<div class='alert error'>" . $epubValidation['message'] . "</div>";
        $uploadOk = false;
    } else {
        $epub_ext = pathinfo($_FILES['epub_file']['name'], PATHINFO_EXTENSION);
        $epub_original_name = pathinfo($_FILES['epub_file']['name'], PATHINFO_FILENAME);
        $epub_clean_name = time() . "_" . preg_replace("/[^a-zA-Z0-9]/", "_", $epub_original_name) . "." . $epub_ext;
        $epub_target = $book_dir . $epub_clean_name;
        $epub_size = $_FILES['epub_file']['size'];
    }

    // B. Validasi Cover
    if ($uploadOk) {
        $cover_ext = pathinfo($_FILES['cover_file']['name'], PATHINFO_EXTENSION);
        $cover_original_name = pathinfo($_FILES['cover_file']['name'], PATHINFO_FILENAME);
        $cover_clean_name = time() . "_cover_" . preg_replace("/[^a-zA-Z0-9]/", "_", $cover_original_name) . "." . $cover_ext;
        $cover_target = $cover_dir . $cover_clean_name;

        if (getimagesize($_FILES['cover_file']['tmp_name']) === false) {
            $message = "<div class='alert error'>File cover bukan gambar yang valid!</div>";
            $uploadOk = false;
        }
    }

    // C. Eksekusi Simpan
    if ($uploadOk) {
        if (move_uploaded_file($_FILES['epub_file']['tmp_name'], $epub_target)) {
            if (move_uploaded_file($_FILES['cover_file']['tmp_name'], $cover_target)) {
                $db_cover_path = "../uploads/covers/" . $cover_clean_name;
                $query = "INSERT INTO books (title, author, category_id, description, year_published, file_name, file_size, cover_path, uploaded_by, upload_date)
                          VALUES ('$title', '$author', $category_id, '$description', $year, '$epub_clean_name', $epub_size, '$db_cover_path', $currentUserId, NOW())";

                if (mysqli_query($conn, $query)) {
                    $message = "<div class='alert success'><b>Berhasil!</b> Buku '$title' telah ditambahkan.</div>";
                } else {
                    $message = "<div class='alert error'>Gagal Database: " . mysqli_error($conn) . "</div>";
                    unlink($epub_target);
                    unlink($cover_target);
                }
            } else {
                $message = "<div class='alert error'>Gagal memindahkan file Cover.</div>";
                unlink($epub_target);
            }
        } else {
            $message = "<div class='alert error'>Gagal memindahkan file ePub.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Buku Baru - ePub Admin</title>
    <link id="theme-style" rel="stylesheet" href="<?= $themeCSS; ?>">
    <style>
        /* Styling khusus agar form tampil elegan di tengah container */
        .upload-card {
            max-width: 800px;
            margin: 20px auto;
            padding: 40px;
        }

        .form-row {
            display: flex;
            gap: 20px;
        }

        .form-row .input-group {
            flex: 1;
        }

        .file-upload-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 10px;
        }

        .file-box {
            border: 2px dashed var(--border-color);
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            background: var(--bg-light);
            transition: all 0.3s ease;
        }

        .file-box:hover {
            border-color: var(--primary-color);
            background: rgba(59, 130, 246, 0.05);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
        }

        .alert.success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .alert.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* Styling khusus untuk Textarea Sinopsis */
        .input-group textarea {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--input-bg);
            color: var(--text-dark);
            font-family: inherit;
            /* Agar font sama dengan input lainnya */
            font-size: 14px;
            line-height: 1.5;
            resize: vertical;
            /* Membatasi agar user hanya bisa tarik ke bawah, bukan ke samping */
            transition: all 0.3s ease;
            outline: none;
        }

        .input-group textarea:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
            /* Efek glow tipis saat diklik */
        }

        /* Penyesuaian warna placeholder */
        .input-group textarea::placeholder {
            color: #64748b;
        }

        @media (max-width: 768px) {

            .form-row,
            .file-upload-section {
                flex-direction: column;
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="landing-page">

    <nav class="navbar">
        <a href="../admin/index.php" class="brand-logo" style="text-decoration: none;">
            <svg class="book-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                <path d="M11.25 4.533A9.707 9.707 0 006 3a9.735 9.735 0 00-3.25.555.75.75 0 00-.5.707v14.25a.75.75 0 001 .707A8.237 8.237 0 016 18.75c1.99 0 3.823.707 5.25 1.886V4.533zM12.75 20.636A8.214 8.214 0 0118 18.75c.966 0 1.89.166 2.75.47a.75.75 0 001-.708V4.262a.75.75 0 00-.5-.707A9.735 9.735 0 0018 3a9.707 9.707 0 00-5.25 1.533v16.103z" />
            </svg>
            <span>ePub</span>
        </a>
        <div class="nav-links">
            <button id="theme-toggle" class="btn-icon" title="Ganti Tema">
                <svg id="icon-sun" style="display: none;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                </svg>
                <svg id="icon-moon" style="display: block;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                </svg>
            </button>
            <a href="../admin/index.php" class="nav-item">Dashboard</a>
        </div>
    </nav>

    <div class="dashboard-container">

        <div class="card upload-card">
            <h2 class="section-title">Tambah Buku Baru</h2>
            <p style="color: var(--text-grey); margin-bottom: 30px;">Isi formulir di bawah ini untuk menambahkan e-book ke sistem.</p>

            <?= $message; ?>

            <form action="" method="POST" enctype="multipart/form-data">
                <div class="input-group">
                    <label>Judul Buku</label>
                    <input type="text" name="title" required placeholder="Masukkan judul buku">
                </div>

                <div class="form-row">
                    <div class="input-group">
                        <label>Penulis</label>
                        <input type="text" name="author" required placeholder="Nama penulis">
                    </div>
                    <div class="input-group">
                        <label>Tahun Terbit</label>
                        <input type="number" name="year" required placeholder="2026">
                    </div>
                </div>

                <div class="input-group">
                    <label>Kategori</label>
                    <select name="category_id" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--input-bg); color: var(--text-dark);">
                        <option value="">-- Pilih Kategori --</option>
                        <?php
                        $cats = getAllCategories($conn);
                        while ($c = mysqli_fetch_assoc($cats)) {
                            echo "<option value='{$c['id']}'>{$c['name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="input-group">
                    <label>Sinopsis / Deskripsi</label>
                    <textarea name="description" placeholder="Tuliskan deskripsi singkat buku di sini..." rows="5"></textarea>
                </div>

                <div class="file-upload-section">
                    <div class="file-box">
                        <label>
                            <strong>📖 File E-Book (.epub)</strong>
                            <input type="file" name="epub_file" accept=".epub" required style="margin-top: 10px; width: 100%;">
                        </label>
                    </div>

                    <div class="file-box">
                        <label>
                            <strong>🖼️ Cover Buku (JPG/PNG)</strong>
                            <input type="file" name="cover_file" accept="image/*" required style="margin-top: 10px; width: 100%;">
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn-primary" style="margin-top: 25px;">Simpan ke Koleksi</button>
            </form>
        </div>
    </div>

    <footer>
        <p>&copy; <?= date('Y'); ?> ePub Admin Panel.</p>
    </footer>

    <script src="../assets/js/theme-switcher.js"></script>

</body>

</html>