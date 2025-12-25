<?php
session_start();
global $conn;
require_once '../config/database.php';

if (!isset($_SESSION["login"])) {
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_SESSION["role"]) && $_SESSION["role"] === 'admin') {
    header("Location: ../admin/index.php");
    exit;
}

$namaUser = $_SESSION['username'];
$user_id = $_SESSION['user_id'];

// Cek tema
$themeCSS = (isset($_SESSION['theme_mode']) && $_SESSION['theme_mode'] === 'dark')
    ? '../assets/css/dark-mode.css'
    : '../assets/css/style.css';

// Query Buku Terbaru
$query = "SELECT * FROM books ORDER BY id DESC LIMIT 9";
$result_books = mysqli_query($conn, $query);

// Fetch Statistics
$books_query = "SELECT COUNT(DISTINCT book_id) as total FROM reading_stats WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $books_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$total_books = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

$time_query = "SELECT SUM(total_reading_time_minutes) as total FROM reading_stats WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $time_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$total_time = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?: 0;

$bookmarks_query = "SELECT COUNT(*) as total FROM bookmarks WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $bookmarks_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$total_bookmarks = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

$highlights_query = "SELECT COUNT(*) as total FROM highlights WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $highlights_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$total_highlights = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Buku yang sedang dibaca
$reading_query = "SELECT rs.*, b.title, b.cover_path, b.author 
                  FROM reading_stats rs 
                  JOIN books b ON rs.book_id = b.id 
                  WHERE rs.user_id = ? AND rs.progress_percentage < 100 
                  ORDER BY rs.last_read_at DESC 
                  LIMIT 5";
$stmt = mysqli_prepare($conn, $reading_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$currently_reading = mysqli_stmt_get_result($stmt);

$hours = floor($total_time / 60);
$minutes = $total_time % 60;
$reading_time_formatted = $hours > 0 ? "{$hours}j {$minutes}m" : "{$minutes}m";
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perpustakaan Saya - ePub</title>
    <link id="theme-style" rel="stylesheet" href="<?= $themeCSS; ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* Override & Fix untuk Mode Gelap */
        .search-container {
            position: relative;
            flex: 1;
            margin: 0 40px;
            max-width: 500px;
        }

        .search-input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--border-color);
            border-radius: 8px 0 0 8px;
            outline: none;
            font-size: 0.95rem;
            background-color: var(--input-bg);
            color: var(--text-dark);
        }

        #suggestion-box {
            position: absolute;
            top: 100%;
            left: 0;
            width: 100%;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-top: none;
            border-radius: 0 0 8px 8px;
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            display: none;
            max-height: 300px;
            overflow-y: auto;
        }

        .suggestion-item {
            padding: 12px 15px;
            cursor: pointer;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-dark);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .suggestion-item:hover {
            background-color: var(--primary-color);
            color: white;
        }

        .suggestion-item:hover .suggestion-author {
            color: #e0e0e0;
        }

        .suggestion-author {
            font-size: 0.75rem;
            color: var(--text-grey);
        }

        /* Hero Banner adaptif */
        .welcome-banner {
            margin-bottom: 40px;
            background: var(--bg-card);
            padding: 30px;
            border-radius: 16px;
            border: 1px solid var(--border-color);
        }

        /* Section Container Putih di Light, Gelap di Dark */
        .content-section {
            background: var(--bg-card);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            border: 1px solid var(--border-color);
        }

        .book-cover {
            width: 100%;
            height: 250px;
            background-size: cover;
            background-position: center;
            border-radius: 8px 8px 0 0;
            background-color: var(--border-color);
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

        <div class="search-container">
            <form id="search-form" action="../books/browse.php" method="GET" style="display: flex;">
                <input type="text" id="keyword" name="search" class="search-input" placeholder="Cari judul buku favoritmu..." autocomplete="off">
                <button type="submit" style="background: var(--primary-color); color: white; border: none; padding: 0 15px; border-radius: 0 8px 8px 0; cursor: pointer;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </form>
            <div id="suggestion-box"></div>
        </div>

        <div class="nav-links">
            <button id="theme-toggle" class="btn-icon" title="Ganti Tema">
                <svg id="icon-sun" style="display: none;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                </svg>
                <svg id="icon-moon" style="display: block;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                </svg>
            </button>

            <a href="../books/browse.php" class="nav-item">Koleksi</a>
            <a href="upload.php" class="nav-item" style="display: flex; align-items: center; gap: 5px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="17 8 12 3 7 8"></polyline>
                    <line x1="12" y1="3" x2="12" y2="15"></line>
                </svg>
                Upload
            </a>

            <div style="border-left: 1px solid var(--border-color); height: 20px; margin: 0 10px;"></div>
            <span style="color: var(--text-dark);">Hai, <b><?= htmlspecialchars($namaUser); ?></b></span>
            <a href="../auth/logout.php" class="btn-outline" style="padding: 8px 16px; font-size: 0.9rem;">Keluar</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <div class="welcome-banner">
            <h1 style="font-family: 'Georgia', serif; color: var(--primary-color);">Selamat Datang Kembali!</h1>
            <p style="color: var(--text-grey);">Lanjutkan petualangan membaca Anda dari tempat terakhir Anda berhenti.</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">

            <div style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); color: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
                <div style="display: flex; align-items: center; gap: 8px; font-size: 0.9rem; opacity: 0.9; margin-bottom: 8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                    </svg>
                    Total Buku Dibaca
                </div>
                <div style="font-size: 2.5rem; font-weight: bold;"><?= $total_books ?></div>
                <div style="font-size: 0.85rem; opacity: 0.8; margin-top: 8px;">Buku yang pernah dibuka</div>
            </div>

            <div style="background: linear-gradient(135deg, #db2777 0%, #e11d48 100%); color: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
                <div style="display: flex; align-items: center; gap: 8px; font-size: 0.9rem; opacity: 0.9; margin-bottom: 8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    Waktu Baca Total
                </div>
                <div style="font-size: 2.5rem; font-weight: bold;"><?= $reading_time_formatted ?></div>
                <div style="font-size: 0.85rem; opacity: 0.8; margin-top: 8px;"><?= $total_time ?> menit membaca</div>
            </div>

            <div style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
                <div style="display: flex; align-items: center; gap: 8px; font-size: 0.9rem; opacity: 0.9; margin-bottom: 8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                    </svg>
                    Total Bookmarks
                </div>
                <div style="font-size: 2.5rem; font-weight: bold;"><?= $total_bookmarks ?></div>
                <div style="font-size: 0.85rem; opacity: 0.8; margin-top: 8px;">Halaman tersimpan</div>
            </div>

            <div style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
                <div style="display: flex; align-items: center; gap: 8px; font-size: 0.9rem; opacity: 0.9; margin-bottom: 8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 19l7-7 3 3-7 7-3-3z"></path>
                        <path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"></path>
                        <path d="M2 2l1.5 1.5"></path>
                    </svg>
                    Total Highlights
                </div>
                <div style="font-size: 2.5rem; font-weight: bold;"><?= $total_highlights ?></div>
                <div style="font-size: 0.85rem; opacity: 0.8; margin-top: 8px;">Teks yang di-highlight</div>
            </div>
        </div>

        <div class="content-section">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--primary-color)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                </svg>
                <h3 style="margin: 0; color: var(--text-dark); font-size: 1.3rem;">Sedang Dibaca</h3>
            </div>

            <?php if (mysqli_num_rows($currently_reading) > 0): ?>
                <div style="display: grid; gap: 15px;">
                    <?php while ($book = mysqli_fetch_assoc($currently_reading)): ?>
                        <div class="card" style="display: flex; gap: 15px; padding: 15px; border: 1px solid var(--border-color); border-radius: 12px; align-items: center; transition: transform 0.2s;">
                            <img src="<?= htmlspecialchars($book['cover_path']) ?>"
                                alt="Cover"
                                style="width: 65px; height: 90px; object-fit: cover; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">

                            <div style="flex: 1;">
                                <div style="font-weight: 700; color: var(--text-dark); margin-bottom: 4px; font-size: 1rem;">
                                    <?= htmlspecialchars($book['title']) ?>
                                </div>
                                <div style="font-size: 0.85rem; color: var(--text-grey); margin-bottom: 12px; display: flex; align-items: center; gap: 5px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                    <?= htmlspecialchars($book['author']) ?>
                                </div>

                                <div style="width: 100%; max-width: 300px;">
                                    <div style="background: var(--border-color); height: 6px; border-radius: 10px; overflow: hidden;">
                                        <div style="background: var(--primary-color); height: 100%; width: <?= $book['progress_percentage'] ?>%; transition: width 0.5s ease-in-out;"></div>
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-grey); margin-top: 6px; font-weight: 500;">
                                        <?= number_format($book['progress_percentage'], 1) ?>% selesai
                                    </div>
                                </div>
                            </div>

                            <div>
                                <a href="../reader/index.php?id=<?= $book['book_id'] ?>" class="btn-primary"
                                    style="padding: 10px 20px; font-size: 0.85rem; text-decoration:none; border-radius:8px; display:flex; align-items:center; gap:8px;">
                                    <span>Lanjutkan</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="5" y1="12" x2="19" y2="12"></line>
                                        <polyline points="12 5 19 12 12 19"></polyline>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 50px; background: rgba(0,0,0,0.02); border-radius: 12px; border: 1px dashed var(--border-color);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--text-grey)" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.5; margin-bottom: 15px;">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                    </svg>
                    <div style="color: var(--text-grey); font-weight: 500;">Belum ada buku yang sedang dibaca</div>
                    <a href="../books/browse.php" style="color: var(--primary-color); font-size: 0.9rem; text-decoration: none; margin-top: 10px; display: inline-block;">Cari buku sekarang →</a>
                </div>
            <?php endif; ?>
        </div>

        <h2 class="section-title">Buku Terbaru</h2>
        <div class="dashboard-grid">
            <?php if (mysqli_num_rows($result_books) > 0): ?>
                <?php while ($book = mysqli_fetch_assoc($result_books)): ?>
                    <div class="card book-card">
                        <div class="book-cover" style="background-image: url('<?= htmlspecialchars($book['cover_path']); ?>');"></div>
                        <div style="padding: 15px;">
                            <div class="book-title" style="color: var(--text-dark);"><?= htmlspecialchars($book['title']); ?></div>
                            <div class="book-author" style="color: var(--text-grey);"><?= htmlspecialchars($book['author']); ?></div>
                            <div class="book-action">
                                <a href="../books/detail.php?id=<?= $book['id']; ?>" class="btn-primary" style="text-decoration:none; display:block; text-align:center; padding:10px; border-radius:8px;">Lihat Detail</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="grid-column: 1/-1; text-align: center; color: var(--text-grey);">Belum ada buku yang diupload.</p>
            <?php endif; ?>
        </div>

        <div class="content-section">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--primary-color)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="20" x2="18" y2="10"></line>
                    <line x1="12" y1="20" x2="12" y2="4"></line>
                    <line x1="6" y1="20" x2="6" y2="14"></line>
                </svg>
                <h3 style="margin: 0; color: var(--text-dark); font-size: 1.3rem;">Waktu Baca Per Buku</h3>
            </div>

            <div style="position: relative; width: 100%; min-height: 300px;">
                <canvas id="readingChart"></canvas>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; <?= date('Y'); ?> ePub Digital Library. Selamat Membaca.</p>
    </footer>

    <script src="../assets/js/theme-switcher.js"></script>

    <script>
        // Suggestion Box Logic
        const inputSearch = document.getElementById('keyword');
        const suggestionBox = document.getElementById('suggestion-box');

        inputSearch.addEventListener('input', function() {
            let query = this.value;
            if (query.length < 1) {
                suggestionBox.style.display = 'none';
                return;
            }
            fetch(`../api/search-suggestions.php?q=${query}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        let listHtml = '';
                        data.forEach(book => {
                            listHtml += `<div class="suggestion-item" onclick="selectBook('${book.title}')">
                                            <strong>${book.title}</strong>
                                            <span class="suggestion-author">${book.author}</span>
                                         </div>`;
                        });
                        suggestionBox.innerHTML = listHtml;
                        suggestionBox.style.display = 'block';
                    } else {
                        suggestionBox.style.display = 'none';
                    }
                });
        });

        function selectBook(title) {
            inputSearch.value = title;
            suggestionBox.style.display = 'none';
            document.getElementById('search-form').submit();
        }

        // Chart Initialization Script dengan Theme Awareness
        fetch('../api/get-user-stats.php')
            .then(response => response.json())
            .then(result => {
                if (result.success && result.data.reading_chart.length > 0) {
                    // Deteksi Mode Gelap secara dinamis
                    const isDark = document.body.classList.contains('dark-mode') ||
                        (localStorage.getItem('theme') === 'dark');

                    // Tentukan warna berdasarkan tema
                    const textColor = isDark ? '#9ca3af' : '#4b5563'; // Abu terang di dark, abu gelap di light
                    const gridColor = isDark ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.05)';
                    const barColor = isDark ? '#3b82f6' : '#4f46e5';

                    const chartData = result.data.reading_chart;
                    const ctx = document.getElementById('readingChart').getContext('2d');

                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: chartData.map(item => item.title),
                            datasets: [{
                                label: 'Waktu Baca (menit)',
                                data: chartData.map(item => item.total_reading_time_minutes),
                                backgroundColor: barColor,
                                borderRadius: 6,
                                hoverBackgroundColor: isDark ? '#60a5fa' : '#4338ca'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: {
                                        color: gridColor
                                    },
                                    ticks: {
                                        color: textColor,
                                        callback: value => value + ' m'
                                    }
                                },
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        color: textColor
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: isDark ? '#1e293b' : '#ffffff',
                                    titleColor: isDark ? '#f3f4f6' : '#111827',
                                    bodyColor: isDark ? '#f3f4f6' : '#111827',
                                    borderColor: gridColor,
                                    borderWidth: 1
                                }
                            }
                        }
                    });
                }
            });
    </script>
</body>

</html>