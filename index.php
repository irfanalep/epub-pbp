<?php
session_start();

// Panggil koneksi dan fungsi (gunakan path absolut/dirname agar aman)
require_once __DIR__ . '/includes/functions.php';

// 1. COBA AUTO LOGIN LEWAT COOKIE
// Jika user punya cookie valid, checkCookieLogin() akan membuat session
checkCookieLogin();

// 2. CEK STATUS LOGIN
$isLoggedIn = isset($_SESSION['login']);
$dashboardLink = "";

if ($isLoggedIn) {
    // ... logika link dashboard seperti sebelumnya ...
    $dashboardLink = (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') ? 'admin/index.php' : 'user/dashboard.php';
}

$themeCSS = (isset($_SESSION['theme_mode']) && $_SESSION['theme_mode'] === 'dark')
    ? 'assets/css/dark-mode.css'
    : 'assets/css/style.css';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ePub - Baca Buku Dimana Saja</title>
    <link id="theme-style" rel="stylesheet" href="<?= $themeCSS; ?>">
</head>

<body class="landing-page">

    <nav class="navbar">
        <div class="brand-logo">
            <svg class="book-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                <path d="M11.25 4.533A9.707 9.707 0 006 3a9.735 9.735 0 00-3.25.555.75.75 0 00-.5.707v14.25a.75.75 0 001 .707A8.237 8.237 0 016 18.75c1.99 0 3.823.707 5.25 1.886V4.533zM12.75 20.636A8.214 8.214 0 0118 18.75c.966 0 1.89.166 2.75.47a.75.75 0 001-.708V4.262a.75.75 0 00-.5-.707A9.735 9.735 0 0018 3a9.707 9.707 0 00-5.25 1.533v16.103z" />
            </svg>
            <span>ePub</span>
        </div>

        <div class="nav-links">

            <?php if ($isLoggedIn) : ?>
                <span style="color: #4b5563;">Halo, <b><?= htmlspecialchars($_SESSION['username']); ?></b></span>
                <a href="<?= $dashboardLink; ?>" class="btn-primary-link">Dashboard</a>
            <?php else : ?>
                <a href="auth/login.php" class="nav-item">Login</a>
                <a href="auth/register.php" class="btn-primary-link">Daftar Sekarang</a>
            <?php endif; ?>
        </div>
    </nav>

    <section class="hero">
        <div class="hero-text">
            <h1>Jelajahi Dunia<br>Lewat Kata-kata.</h1>
            <p>
                Akses ribuan koleksi buku digital dari berbagai genre.
                Nikmati pengalaman membaca yang nyaman, personal, dan dapat diakses kapan saja, di mana saja.
            </p>

            <div class="cta-buttons">
                <?php if ($isLoggedIn) : ?>
                    <a href="<?= $dashboardLink; ?>" class="btn-primary-link">Lanjut Membaca</a>
                <?php else : ?>
                    <a href="auth/register.php" class="btn-primary-link">Mulai Gratis</a>
                    <a href="auth/login.php" class="btn-outline">Login</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="hero-image">
            <div class="hero-bg"></div>
        </div>
    </section>

    <section class="contact-section" id="contact">
        <div class="contact-wrapper scroll-zoom-in">

            <div class="contact-info">
                <h2>Hubungi Kami</h2>
                <p>Ada pertanyaan seputar koleksi buku atau kendala teknis? Tim ePub siap membantu Anda kapan saja.</p>

                <div class="info-items">
                    <div class="item">
                        <a href="https://www.instagram.com/irfanalep"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="icon"
                            style="text-decoration: none;"> <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
                            </svg>
                        </a>

                        <div>
                            <h4>Instagram</h4>
                            <p>@fannwrld</p>
                        </div>
                    </div>

                    <div class="item">
                        <a href="https://www.instagram.com/qolbi1292"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="icon"
                            style="text-decoration: none;"> <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
                            </svg>
                        </a>

                        <div>
                            <h4>Instagram</h4>
                            <p>@sajitsingh</p>
                        </div>
                    </div>

                    <div class="item">
                        <a href="https://www.instagram.com/reiray72"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="icon"
                            style="text-decoration: none;"> <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
                            </svg>
                        </a>

                        <div>
                            <h4>Instagram</h4>
                            <p>@kohrian</p>
                        </div>
                    </div>

                    <div class="item">
                        <a href="https://www.instagram.com/mravsann"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="icon"
                            style="text-decoration: none;"> <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
                            </svg>
                        </a>

                        <div>
                            <h4>Instagram</h4>
                            <p>@maulanarapis</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="contact-form-card">
                <form action="" method="post">
                    <div class="input-group">
                        <label for="name">Nama Lengkap</label>
                        <input type="text" id="name" name="name" placeholder="Nama Anda" required>
                    </div>

                    <div class="input-group">
                        <label for="email">Alamat Email</label>
                        <input type="email" id="email" name="email" placeholder="email@contoh.com" required>
                    </div>

                    <div class="input-group">
                        <label for="message">Pesan</label>
                        <textarea id="message" name="message" rows="4" placeholder="Tulis pesan Anda di sini..." required></textarea>
                    </div>

                    <button type="submit" class="btn-primary">Kirim Pesan</button>
                </form>
            </div>

        </div>
    </section>

    <footer>
        <p>&copy; <?= date('Y'); ?> ePub Digital Library. All rights reserved.</p>
    </footer>

    <script>
        // Membuat Observer untuk mendeteksi scroll
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                // Jika elemen terlihat di layar
                if (entry.isIntersecting) {
                    // Tambahkan class 'active' untuk memicu animasi CSS
                    entry.target.classList.add('active');
                }
            });
        }, {
            threshold: 0.1 // Animasi mulai saat 10% elemen terlihat
        });

        // Targetkan elemen yang mau dianimasikan
        const target = document.querySelector('.scroll-zoom-in');
        if (target) {
            observer.observe(target);
        }
    </script>
</body>

</html>

</body>

</html>