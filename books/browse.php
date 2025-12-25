<?php
session_start();
include '../config/database.php';
include '../includes/functions.php';

// 1. Tangkap Filter & Identitas (Sesuai Dashboard)
$cat_filter = isset($_GET['cat']) ? $_GET['cat'] : null;
$search_keyword = isset($_GET['search']) ? $_GET['search'] : null;
$namaUser = isset($_SESSION['username']) ? $_SESSION['username'] : 'Tamu';

// 2. Cek Tema
$themeCSS = (isset($_SESSION['theme_mode']) && $_SESSION['theme_mode'] === 'dark')
    ? '../assets/css/dark-mode.css'
    : '../assets/css/style.css';

// 3. Ambil Data Buku
$books = getBooks($conn, $cat_filter, $search_keyword);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jelajah Koleksi - ePub</title>
    <link id="theme-style" rel="stylesheet" href="<?= $themeCSS; ?>">
    <style>
        /* Style Tambahan Spesifik Halaman Browse */
        .category-scroll {
            display: flex;
            gap: 12px;
            overflow-x: auto;
            padding: 10px 0 20px 0;
            margin-bottom: 20px;
            scrollbar-width: none;
            /* Sembunyikan scrollbar di Firefox */
        }

        .category-scroll::-webkit-scrollbar {
            display: none;
        }

        /* Sembunyikan scrollbar di Chrome/Safari */

        .cat-chip {
            padding: 10px 24px;
            border-radius: 50px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-grey);
            font-size: 0.9rem;
            white-space: nowrap;
            transition: all 0.3s ease;
            text-decoration: none;
            font-weight: 500;
        }

        .cat-chip:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .cat-chip.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        .search-hero {
            background: rgba(59, 130, 246, 0.05);
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 40px;
            text-align: center;
        }

        .search-input-large {
            width: 100%;
            max-width: 600px;
            padding: 15px 25px;
            border-radius: 50px;
            border: 1px solid var(--border-color);
            background: var(--bg-card);
            color: var(--text-dark);
            font-size: 1rem;
            outline: none;
            transition: 0.3s;
        }

        .search-input-large:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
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
            <?php if (isset($_SESSION['login'])): ?>
                <a href="../user/dashboard.php" class="nav-item">Dashboard</a>
            <?php else: ?>
                <a href="../auth/login.php" class="btn-primary" style="width: auto; padding: 8px 20px;">Login</a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="dashboard-container">
        <div class="search-hero">
            <h1 style="font-family: 'Georgia', serif; color: var(--primary-color); margin-bottom: 15px;">Temukan Bacaan Berikutnya</h1>
            <form action="browse.php" method="GET" style="display: flex; justify-content: center; gap: 10px;">
                <?php if ($cat_filter): ?>
                    <input type="hidden" name="cat" value="<?= htmlspecialchars($cat_filter); ?>">
                <?php endif; ?>
                <input type="text" name="search" class="search-input-large" placeholder="Cari judul, penulis, atau kata kunci..." autofocus autovalue="<?= htmlspecialchars($search_keyword ?? ''); ?>">
                <button type="submit" class="btn-primary" style="width: auto; padding: 0 30px; border-radius: 50px;">Cari</button>
            </form>
        </div>

        <h3 class="section-title" style="font-size: 1.1rem; border: none; margin-bottom: 10px;">Kategori</h3>
        <div class="category-scroll">
            <?php
            $cats = getAllCategories($conn);
            while ($c = mysqli_fetch_assoc($cats)):
                // 1. Buat array untuk menampung parameter URL
                $params = [];

                // 2. Tambahkan kategori yang sedang di-loop
                $params['cat'] = $c['id'];

                // 3. CEK: Jika sedang ada pencarian, masukkan ke parameter
                if ($search_keyword) {
                    $params['search'] = $search_keyword;
                }

                // 4. Gabungkan menjadi query string (hasilnya: cat=1&search=buku)
                $queryString = http_build_query($params);
                $link = "browse.php?" . $queryString;
            ?>
                <a href="<?= $link; ?>" class="cat-chip <?= $cat_filter == $c['id'] ? 'active' : '' ?>">
                    <?= htmlspecialchars($c['name']); ?>
                </a>
            <?php endwhile; ?>
        </div>

        <?php if ($search_keyword): ?>
            <div style="background: rgba(59, 130, 246, 0.1); padding: 15px 20px; border-radius: 12px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center;">
                <span style="color: var(--text-dark);">Hasil untuk: <strong>"<?= htmlspecialchars($search_keyword); ?>"</strong></span>
                <a href="browse.php<?= $cat_filter ? '?cat=' . $cat_filter : '' ?>" style="color: var(--primary-color); font-weight: 600; font-size: 0.9rem;">Hapus Pencarian</a>
            </div>
        <?php endif; ?>

        <div class="dashboard-grid">
            <?php if (mysqli_num_rows($books) > 0): ?>
                <?php while ($book = mysqli_fetch_assoc($books)): ?>
                    <div class="card book-card">
                        <div class="book-cover" style="background-image: url('<?= htmlspecialchars($book['cover_path']); ?>'); height: 300px;"></div>
                        <div class="book-title" style="margin-top: 15px;"><?= htmlspecialchars($book['title']); ?></div>
                        <div class="book-author"><?= htmlspecialchars($book['author']); ?></div>
                        <div class="book-action">
                            <a href="detail.php?id=<?= $book['id']; ?>" class="btn-primary" style="padding: 10px; display: block; text-decoration: none;">Lihat Detail</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 80px 0;">
                    <div style="font-size: 4rem; margin-bottom: 20px;">🔍</div>
                    <h3 style="color: var(--text-dark);">Tidak ada buku yang ditemukan</h3>
                    <p style="color: var(--text-grey);">Coba gunakan kata kunci lain atau pilih kategori yang berbeda.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>&copy; <?= date('Y'); ?> ePub Digital Library. Selamat Membaca.</p>
    </footer>

    <script src="../assets/js/theme-switcher.js"></script>
</body>

</html>