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

// 2. PROSES UPLOAD SAAT TOMBOL DIKLIK
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $author = mysqli_real_escape_string($conn, $_POST['author']);
    $category_id = (int) $_POST['category_id'];
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $year = (int) $_POST['year'];

    // --- PENGATURAN FOLDER TUJUAN ---
    $book_dir = "../uploads/books/";
    $cover_dir = "../uploads/covers/";

    // Pastikan folder ada di server, jika belum maka dibuat otomatis
    if (!is_dir($book_dir)) mkdir($book_dir, 0777, true);
    if (!is_dir($cover_dir)) mkdir($cover_dir, 0777, true);

    $uploadOk = true;

    // A. PROSES FILE EPUB
    $epubValidation = validateEpub($_FILES['epub_file'], 20); // Validasi maks 20MB
    if ($epubValidation['status'] === false) {
        $message = "<div class='alert error'>" . $epubValidation['message'] . "</div>";
        $uploadOk = false;
    } else {
        $epub_ext = pathinfo($_FILES['epub_file']['name'], PATHINFO_EXTENSION);
        $epub_original_name = pathinfo($_FILES['epub_file']['name'], PATHINFO_FILENAME);
        // Bersihkan nama file dari spasi/karakter aneh
        $epub_clean_name = time() . "_" . preg_replace("/[^a-zA-Z0-9]/", "_", $epub_original_name) . "." . $epub_ext;

        $epub_target = $book_dir . $epub_clean_name; // Ke folder /books/
        $epub_size = $_FILES['epub_file']['size'];
    }

    // B. PROSES FILE COVER
    if ($uploadOk) {
        $cover_ext = pathinfo($_FILES['cover_file']['name'], PATHINFO_EXTENSION);
        $cover_original_name = pathinfo($_FILES['cover_file']['name'], PATHINFO_FILENAME);
        $cover_clean_name = time() . "_cover_" . preg_replace("/[^a-zA-Z0-9]/", "_", $cover_original_name) . "." . $cover_ext;

        $cover_target = $cover_dir . $cover_name = $cover_clean_name; // Ke folder /covers/

        // Cek apakah benar-benar gambar
        if (getimagesize($_FILES['cover_file']['tmp_name']) === false) {
            $message = "<div class='alert error'>File cover bukan gambar yang valid!</div>";
            $uploadOk = false;
        }
    }

    // C. EKSEKUSI PEMINDAHAN FILE DAN SIMPAN KE DATABASE
    if ($uploadOk) {
        // 1. Pindahkan EPUB
        if (move_uploaded_file($_FILES['epub_file']['tmp_name'], $epub_target)) {

            // 2. Pindahkan COVER
            if (move_uploaded_file($_FILES['cover_file']['tmp_name'], $cover_target)) {

                // Path cover yang akan disimpan di database (untuk dipanggil di Dashboard)
                $db_cover_path = "../uploads/covers/" . $cover_clean_name;

                // 3. Simpan ke Database
                $query = "INSERT INTO books (title, author, category_id, description, year_published, file_name, file_size, cover_path, uploaded_by, upload_date)
                          VALUES ('$title', '$author', $category_id, '$description', $year, '$epub_clean_name', $epub_size, '$db_cover_path', $currentUserId, NOW())";

                if (mysqli_query($conn, $query)) {
                    $message = "<div class='alert success'>
                                <b>Berhasil!</b> Buku '$title' telah ditambahkan.<br>
                                <small>File buku: /uploads/books/ dan Cover: /uploads/covers/</small>
                                </div>";
                } else {
                    $message = "<div class='alert error'>Gagal Database: " . mysqli_error($conn) . "</div>";
                    unlink($epub_target); // Hapus file jika DB gagal
                    unlink($cover_target);
                }
            } else {
                $message = "<div class='alert error'>Gagal memindahkan file Cover ke folder tujuan.</div>";
                unlink($epub_target); // Hapus epub jika cover gagal
            }
        } else {
            $message = "<div class='alert error'>Gagal memindahkan file ePub ke folder tujuan.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Buku Baru - Admin</title>
    <style>
        :root {
            --primary: #1e3a8a;
            --bg: #f3f4f6;
            --white: #fff;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: var(--bg);
            color: #333;
            padding: 40px 20px;
        }

        .container {
            max-width: 700px;
            margin: 0 auto;
            background: var(--white);
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        h1 {
            color: var(--primary);
            margin-bottom: 25px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 7px;
            color: #444;
        }

        input[type="text"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            box-sizing: border-box;
        }

        textarea {
            height: 100px;
            resize: vertical;
        }

        .file-box {
            background: #f9fafb;
            border: 2px dashed #ccc;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 20px;
        }

        .btn-submit {
            background: var(--primary);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background: #1e40af;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.95rem;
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

        .back-link {
            text-decoration: none;
            color: #666;
            margin-bottom: 20px;
            display: inline-block;
        }
    </style>
</head>

<body>

    <div class="container">
        <a href="../admin/index.php" class="back-link">&larr; Kembali ke Dashboard</a>
        <h1>Tambah Buku Baru</h1>

        <?= $message; ?>

        <form action="" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Judul Buku</label>
                <input type="text" name="title" required placeholder="Judul e-book">
            </div>

            <div style="display: flex; gap: 20px;">
                <div class="form-group" style="flex: 1;">
                    <label>Penulis</label>
                    <input type="text" name="author" required placeholder="Nama penulis">
                </div>
                <div class="form-group" style="flex: 1;">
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
                <label>Sinopsis / Deskripsi</label>
                <textarea name="description" placeholder="Ringkasan singkat isi buku"></textarea>
            </div>

            <div class="file-box">
                <label>📖 Upload File E-Book (.epub)</label>
                <input type="file" name="epub_file" accept=".epub" required style="margin-top: 10px;">
            </div>

            <div class="file-box">
                <label>🖼️ Upload Cover Buku (.jpg, .png)</label>
                <input type="file" name="cover_file" accept="image/*" required style="margin-top: 10px;">
            </div>

            <button type="submit" class="btn-submit">Simpan ke Koleksi</button>
        </form>
    </div>

</body>

</html>