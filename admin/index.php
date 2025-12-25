<?php
session_start();

// 1. Cek apakah sudah login
if (!isset($_SESSION["login"])) {
    header("Location: ../auth/login.php");
    exit;
}

// 2. Cek apakah role-nya ADMIN
if ($_SESSION["role"] !== 'admin') {
    // Jika user biasa coba masuk admin, lempar balik ke dashboard user
    header("Location: ../user/dashboard.php");
    exit;
}

$namaAdmin = $_SESSION['username'];
$themeCSS = (isset($_SESSION['theme_mode']) && $_SESSION['theme_mode'] === 'dark')
    ? '../assets/css/dark-mode.css'
    : '../assets/css/style.css';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ePub</title>
    <link id="theme-style" rel="stylesheet" href="<?= $themeCSS; ?>">


    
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
                <svg id="icon-sun" style="display: none;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                </svg>

                <svg id="icon-moon" style="display: block;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                </svg>
            </button>
            <span style="color: #4b5563; margin-right: 15px;">Hai, <b><?= htmlspecialchars($namaAdmin); ?></b></span>
            <a href="../auth/logout.php" class="btn-outline" style="padding: 8px 16px; font-size: 0.9rem;">Keluar</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <h2 class="section-title">Ringkasan Sistem</h2>

        <div class="dashboard-grid">
            <div class="card stat-card">
                <div class="stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM3.751 20.105a8.25 8.25 0 0116.498 0 .75.75 0 01-.437.695A18.683 18.683 0 0112 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 01-.437-.695z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="stat-info">
                    <h3>120</h3>
                    <p>Total Pengguna</p>
                </div>
            </div>

            <div class="card stat-card">
                <div class="stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M11.25 4.533A9.707 9.707 0 006 3a9.735 9.735 0 00-3.25.555.75.75 0 00-.5.707v14.25a.75.75 0 001 .707A8.237 8.237 0 016 18.75c1.99 0 3.823.707 5.25 1.886V4.533zM12.75 20.636A8.214 8.214 0 0118 18.75c.966 0 1.89.166 2.75.47a.75.75 0 001-.708V4.262a.75.75 0 00-.5-.707A9.735 9.735 0 0018 3a9.707 9.707 0 00-5.25 1.533v16.103z" />
                    </svg>
                </div>
                <div class="stat-info">
                    <h3>450</h3>
                    <p>Koleksi Buku</p>
                </div>
            </div>

            <div class="card stat-card">
                <div class="stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm11.378-3.917c-.89-.777-2.366-.777-3.255 0a.75.75 0 01-.988-1.129c1.454-1.272 3.765-1.272 5.219 0a.75.75 0 01-.976 1.13zM12 9a.75.75 0 00-.75.75v3c0 .414.336.75.75.75h3a.75.75 0 00.75-.75.75.75 0 00-.75-.75h-2.25v-2.25A.75.75 0 0012 9z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="stat-info">
                    <h3>12</h3>
                    <p>Laporan Baru</p>
                </div>
            </div>
        </div>

        <h2 class="section-title">Menu Cepat</h2>
     <div class="quick-menu">
    
    <a href="../books/upload.php" class="btn-primary" style="padding: 12px 20px; text-decoration: none; color: white; background: #1e3a8a; border-radius: 8px; margin-right: 10px;">
        + Tambah Buku Baru
    </a>

  
      <a href="manage-users.php" class="btn-outline" style="padding: 12px 20px; text-decoration: none; color: #1e3a8a; background: white; border: 1px solid #1e3a8a; border-radius: 8px; font-weight: 600; display: inline-block;">
    Kelola Pengguna
</a>
        
 

    <a href="manage-books.php" class="btn-outline" style="margin-left: 10px; padding: 12px 20px; text-decoration: none; color: #1e3a8a; border: 1px solid #1e3a8a; border-radius: 8px;">
        Kelola Koleksi Buku
    </a>

</div>

    <footer>
        <p>&copy; <?= date('Y'); ?> ePub Admin Panel.</p>
    </footer>
    <script src="../assets/js/theme-switcher.js"></script>

</body>

</html>