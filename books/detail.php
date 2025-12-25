<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// 1. Cek Login (Sesuai Logika Dashboard)
if (!isset($_SESSION["login"])) {
    header("Location: ../auth/login.php");
    exit;
}

// 2. Tangkap ID dari URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$namaUser = $_SESSION['username'];

// 3. Cek Tema (Agar konsisten dengan mode yang dipilih)
$themeCSS = (isset($_SESSION['theme_mode']) && $_SESSION['theme_mode'] === 'dark')
    ? '../assets/css/dark-mode.css'
    : '../assets/css/style.css';

// 4. QUERY: Detail Buku
$sql = "SELECT books.*, 
               categories.name as category_name,
               users.username as uploader_name 
        FROM books 
        LEFT JOIN categories ON books.category_id = categories.id 
        LEFT JOIN users ON books.uploaded_by = users.id 
        WHERE books.id = $id";

$result = mysqli_query($conn, $sql);
$book = mysqli_fetch_assoc($result);

if (!$book) {
    echo "<div style='text-align:center; padding:100px; font-family:sans-serif; background:#f3f4f6; height:100vh;'>
            <h1 style='font-size:5rem; color:#d1d5db;'>404</h1>
            <h3>Buku tidak ditemukan!</h3><br>
            <a href='browse.php' style='color:#1e3a8a; text-decoration:none; font-weight:bold;'>← Kembali ke Jelajah</a>
          </div>";
    exit;
}

function formatSizeUnits($bytes)
{
    if ($bytes >= 1073741824) {
        $bytes = number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        $bytes = number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        $bytes = number_format($bytes / 1024, 2) . ' KB';
    } else {
        $bytes = $bytes . ' bytes';
    }
    return $bytes;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($book['title']); ?> - ePub Detail</title>
    <link id="theme-style" rel="stylesheet" href="<?= $themeCSS; ?>">
    <style>
        /* Tambahan style spesifik detail yang belum ada di style.css */
        .category-badge {
            display: inline-block;
            background: rgba(59, 130, 246, 0.1);
            color: var(--primary-color);
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 15px;
            text-transform: uppercase;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            background: rgba(0, 0, 0, 0.02);
            padding: 20px;
            border-radius: 12px;
            margin: 25px 0;
            border: 1px solid var(--border-color);
        }

        .meta-label {
            font-size: 0.75rem;
            color: var(--text-grey);
            font-weight: 700;
            text-transform: uppercase;
        }

        .meta-value {
            font-size: 0.95rem;
            color: var(--text-dark);
            font-weight: 500;
        }

        .synopsis-text {
            line-height: 1.8;
            color: var(--text-grey);
            text-align: justify;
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
            <a href="browse.php" class="nav-item">Koleksi</a>
            <a href="../user/dashboard.php" class="nav-item">Dashboard</a>
        </div>
    </nav>

    <div class="dashboard-container">

        <div class="card" style="display: flex; flex-wrap: wrap; gap: 40px; padding: 40px; align-items: flex-start;">

            <div style="flex: 1; min-width: 250px; max-width: 300px;">
                <img src="<?= htmlspecialchars($book['cover_path']); ?>"
                    alt="Cover"
                    style="width: 100%; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); transition: 0.3s;"
                    onerror="this.src='../assets/images/default-cover.jpg';">
            </div>

            <div style="flex: 2; min-width: 300px;">
                <span class="category-badge"><?= htmlspecialchars($book['category_name'] ?? 'Umum'); ?></span>

                <h1 style="font-family: 'Georgia', serif; font-size: 2.8rem; color: var(--primary-color); margin-bottom: 5px;">
                    <?= htmlspecialchars($book['title']); ?>
                </h1>
                <p style="font-size: 1.2rem; color: var(--text-grey); margin-bottom: 30px;">Oleh: <b><?= htmlspecialchars($book['author']); ?></b></p>

                <div style="display: flex; gap: 15px; margin-bottom: 35px;">
                    <a href="../reader/index.php?id=<?= $book['id']; ?>" class="btn-primary" style="width: auto; padding: 12px 35px; display: flex; align-items: center; gap: 10px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                        </svg>
                        Baca Sekarang
                    </a>
                    <a href="../uploads/books/<?= htmlspecialchars($book['file_name']); ?>" class="btn-outline" style="padding: 12px 25px;" download>
                        Download ePub
                    </a>
                </div>

                <h3 class="section-title" style="font-size: 1.2rem; border-bottom: none;">Metadata Buku</h3>
                <div class="meta-grid">
                    <div class="meta-item">
                        <span class="meta-label">Uploader</span>
                        <span class="meta-value"><?= htmlspecialchars($book['uploader_name'] ?? 'Sistem'); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Tahun Terbit</span>
                        <span class="meta-value"><?= htmlspecialchars($book['year_published'] ?? '-'); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Ukuran</span>
                        <span class="meta-value"><?= formatSizeUnits($book['file_size']); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Halaman</span>
                        <span class="meta-value"><?= htmlspecialchars($book['total_pages'] ?? '-'); ?> Hal.</span>
                    </div>
                </div>

                <h3 class="section-title" style="font-size: 1.2rem; border-bottom: none; margin-top: 20px;">Sinopsis</h3>
                <div class="synopsis-text">
                    <?= !empty($book['description']) ? nl2br(htmlspecialchars($book['description'])) : "Belum ada deskripsi untuk buku ini."; ?>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; <?= date('Y'); ?> ePub Digital Library. Selamat Membaca.</p>
    </footer>

    <script src="../assets/js/theme-switcher.js"></script>
</body>

</html>