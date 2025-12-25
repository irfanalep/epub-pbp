<?php
session_start();
require_once '../config/database.php';
global $conn;
// 1. Proteksi Halaman
if (!isset($_SESSION["login"])) {
    header("Location: ../auth/login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

if ($id <= 0) {
    die("Buku tidak valid. <a href='../user/dashboard.php'>Kembali</a>");
}

// 2. Ambil data buku
$query = mysqli_query($conn, "SELECT * FROM books WHERE id = $id");
$bookData = mysqli_fetch_assoc($query);

if (!$bookData) {
    die("Buku tidak ditemukan di database.");
}

$pathBuku = "../uploads/books/" . $bookData['file_name'];

if (!file_exists($pathBuku)) {
    die("File ePub tidak ditemukan di server.");
}

// Ambil data buku sekaligus lokasi terakhir dari tabel reading_stats
$query = mysqli_query($conn, "
    SELECT b.*, rs.last_location_cfi 
    FROM books b 
    LEFT JOIN reading_stats rs ON b.id = rs.book_id AND rs.user_id = $user_id 
    WHERE b.id = $id
");
$bookData = mysqli_fetch_assoc($query);

// Jika di reading_stats belum ada record, last_location_cfi akan bernilai null
$lastLocation = $bookData['last_location_cfi'] ?? "";
?>


<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membaca: <?= htmlspecialchars($bookData['title']); ?></title>

    <script src="../assets/libs/jszip.min.js"></script>
    <script src="../assets/libs/epub.js/dist/epub.min.js"></script>
    <!-- Bookmark & Highlight CSS -->
    <link rel="stylesheet" href="../assets/css/bookmark-highlight.css">

    <style>
        :root {
            --primary: #1e3a8a;
            --bg-reader: #f3f4f6;
            --white: #ffffff;
            --text: #333;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', sans-serif;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: var(--bg-reader);
            color: var(--text);
        }

        .reader-header {
            height: 60px;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .btn-back {
            color: white;
            text-decoration: none;
            border: 1px solid rgba(255, 255, 255, 0.5);
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 0.85rem;
        }

        .btn-tool {
            background: white;
            border: none;
            padding: 6px 14px;
            border-radius: 6px;
            cursor: pointer;
            color: var(--primary);
            font-weight: bold;
            font-size: 0.85rem;
        }

        #viewer-container {
            flex: 1;
            position: relative;
            display: flex;
            justify-content: center;
            padding: 15px;
        }

        #viewer {
            width: 100%;
            max-width: 850px;
            height: 100%;
            background: white;
            border-radius: 8px;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.05);
        }

        .nav-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 50px;
            height: 80px;
            background: rgba(0, 0, 0, 0.03);
            border: none;
            cursor: pointer;
            font-size: 2.5rem;
            color: var(--primary);
            z-index: 10;
            border-radius: 8px;
        }

        #prev {
            left: 10px;
        }

        #next {
            right: 10px;
        }

        .sidebar {
            position: fixed;
            left: -320px;
            top: 60px;
            bottom: 0;
            width: 300px;
            background: var(--white);
            border-right: 1px solid #ddd;
            z-index: 999;
            transition: 0.3s;
            overflow-y: auto;
            padding: 20px;
        }

        .sidebar.active {
            left: 0;
        }

        .list-nav {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .list-nav li {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            font-size: 0.9rem;
            transition: 0.2s;
        }

        .list-nav li:hover {
            background: #f0f4ff;
        }

        body.dark-mode {
            --bg-reader: #121212;
            --white: #1e1e1e;
            --text: #e0e0e0;
        }

        body.sepia-mode {
            --bg-reader: #f4ecd8;
            --white: #fbf0d9;
            --text: #5b4636;
        }
    </style>
</head>

<body class="<?= (isset($_SESSION['theme_mode']) && $_SESSION['theme_mode'] === 'dark') ? 'dark-mode' : ''; ?>">

    <header class="reader-header">
        <a href="../user/dashboard.php" class="btn-back">← Selesai</a>
        <div style="font-weight: 600;"><?= htmlspecialchars($bookData['title']); ?></div>
        <div class="controls">
            <button class="btn-tool" onclick="toggleSidebar('toc-sidebar')">☰ Bab</button>
            <button class="btn-tool" onclick="toggleSidebar('search-sidebar')">🔍 Cari</button>
            <button class="btn-tool" onclick="changeFontSize(-10)">A-</button>
            <button class="btn-tool" onclick="changeFontSize(10)">A+</button>
            <button class="btn-tool" onclick="applyTheme('sepia')" style="background:#f4ecd8; color:#5b4636;">Sepia</button>

            <!-- NEW: Bookmark & Highlight Buttons -->
            <button id="btn-add-bookmark" class="btn-tool">📌 Bookmark</button>
            <button class="btn-tool" onclick="toggleSidebar('bookmark-sidebar')">📑 Bookmarks</button>
            <button class="btn-tool" onclick="toggleSidebar('highlight-sidebar')">🖍️ Highlights</button>
            <button class="btn-tool" onclick="toggleSidebar('translate-sidebar')" style="background:#22c55e; color:white;">🌐 Translate</button>
        </div>
    </header>

    <div id="toc-sidebar" class="sidebar">
        <h3>Daftar Isi</h3>
        <ul id="toc-list" class="list-nav"></ul>
    </div>

    <div id="search-sidebar" class="sidebar">
        <h3>Cari Kata</h3>
        <div style="display:flex; gap:5px; margin-bottom: 15px;">
            <input type="text" id="search-input" placeholder="Masukkan kata..." style="flex:1; padding:8px; border:1px solid #ddd; border-radius:4px;">
            <button onclick="doSearch()" style="background:var(--primary); color:white; border:none; padding:8px; border-radius:4px; cursor:pointer;">Cari</button>
        </div>
        <ul id="search-results" class="list-nav"></ul>
    </div>

    <!-- NEW: Bookmark Sidebar -->
    <div id="bookmark-sidebar" class="sidebar">
        <h3>📌 My Bookmarks</h3>
        <ul id="bookmark-list" class="list-nav"></ul>
    </div>

    <!-- NEW: Highlight Sidebar -->
    <div id="highlight-sidebar" class="sidebar">
        <h3>🖍️ My Highlights</h3>
        <ul id="highlight-list" class="list-nav"></ul>
    </div>

    <div id="translate-sidebar" class="sidebar">
        <h3>🌐 Terjemahan Halaman</h3>
        <div style="margin-bottom: 10px;">
            <select id="lang-target" style="width: 100%; padding: 5px;">
                <option value="id-ID">Indonesia</option>
                <option value="en-GB">Inggris</option>
            </select>
        </div>
        <button onclick="translateCurrentPage()" id="btn-do-translate" style="width: 100%; background: var(--primary); color: white; border: none; padding: 10px; border-radius: 4px; cursor: pointer;">Terjemahkan Halaman Ini</button>
        <hr style="margin: 15px 0;">
        <div id="translation-result" style="font-size: 0.9rem; line-height: 1.6; color: var(--text);">
            Hasil terjemahan akan muncul di sini...
        </div>
    </div>

    <main id="viewer-container">
        <button id="prev" class="nav-arrow">‹</button>
        <div id="viewer"></div>
        <button id="next" class="nav-arrow">›</button>
    </main>

    <footer style="height:35px; background:var(--white); display:flex; align-items:center; justify-content:space-between; padding:0 20px; border-top:1px solid #ddd; font-size:0.8rem; color:#666;">
        <span id="progress-val">Memuat buku...</span>
        <span id="reading-time-display">⏱️ Waktu baca: 0s</span>
    </footer>

    <script>
        // 1. Inisialisasi
        const bookPath = "<?= $pathBuku ?>";
        const book = ePub(bookPath);
        const rendition = book.renderTo("viewer", {
            width: "100%",
            height: "100%",
            flow: "paginated",
            manager: "default"
        });

        // Ambil variabel PHP ke JS
        const savedLocation = "<?= $lastLocation ?>";

        book.opened.then(() => {
            return book.locations.generate(1024);
        }).then(() => {
            // Jika ada lokasi tersimpan, tampilkan lokasi tersebut. 
            // Jika tidak (buku baru), tampilkan halaman pertama.
            if (savedLocation && savedLocation !== "") {
                rendition.display(savedLocation);
            } else {
                rendition.display();
            }
        });

        // 3. Tema & Font
        rendition.themes.register("dark", {
            body: {
                "color": "#e0e0e0",
                "background": "#1e1e1e"
            }
        });
        rendition.themes.register("sepia", {
            body: {
                "color": "#5b4636",
                "background": "#fbf0d9"
            }
        });

        function applyTheme(t) {
            document.body.classList.remove('dark-mode', 'sepia-mode');
            if (t === 'dark') document.body.classList.add('dark-mode');
            if (t === 'sepia') document.body.classList.add('sepia-mode');
            rendition.themes.select(t);
        }

        let currentFontSize = 100;

        function changeFontSize(v) {
            currentFontSize += v;
            if (currentFontSize < 60) currentFontSize = 60;
            if (currentFontSize > 250) currentFontSize = 250;
            rendition.themes.fontSize(currentFontSize + "%");
        }

        // 4. Daftar Isi (TOC) - Diperbaiki agar tidak duplikat
        book.loaded.navigation.then(nav => {
            const tocList = document.getElementById("toc-list");
            tocList.innerHTML = "";
            nav.toc.forEach(chapter => {
                const li = document.createElement("li");
                li.textContent = chapter.label;
                li.onclick = () => {
                    rendition.display(chapter.href);
                    toggleSidebar('toc-sidebar');
                };
                tocList.appendChild(li);
            });
        });

        // 5. Fungsi Pencarian - Diperbaiki dengan Safe Query
        async function doSearch() {
            const q = document.getElementById("search-input").value;
            const resUl = document.getElementById("search-results");
            if (!q) return;

            resUl.innerHTML = "<li>Mencari...</li>";
            const safeQuery = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); // Safety Regex

            const results = await Promise.all(
                book.spine.spineItems.map(item => item.load(book.load.bind(book)).then(item.find.bind(item, q)).finally(item.unload.bind(item)))
            );
            const flatResults = [].concat.apply([], results);
            resUl.innerHTML = "";

            if (flatResults.length === 0) resUl.innerHTML = "<li>Tidak ditemukan.</li>";

            flatResults.forEach(res => {
                const li = document.createElement("li");
                li.innerHTML = `"...${res.excerpt.replace(new RegExp(safeQuery, 'gi'), '<b>$&</b>')}..."`;
                li.onclick = () => {
                    rendition.display(res.cfi);
                    toggleSidebar('search-sidebar');
                };
                resUl.appendChild(li);
            });
        }

        // 6. Navigasi & Keyboard Fix (Iframe Focus)
        function handleKey(e) {
            if (e.key === "ArrowLeft") rendition.prev();
            if (e.key === "ArrowRight") rendition.next();
        }

        document.addEventListener("keyup", handleKey); // Listener halaman utama
        rendition.on("keyup", handleKey); // Listener area buku (iframe)

        document.getElementById("next").onclick = () => rendition.next();
        document.getElementById("prev").onclick = () => rendition.prev();

        // 7. Progress Tracking Visual
        rendition.on("relocated", location => {
            const progress = book.locations.percentageFromCfi(location.start.cfi);
            const percentage = Math.floor(progress * 100);
            document.getElementById("progress-val").innerText = `Progres: ${percentage}%`;

            const currentCfi = location.start.cfi;
            const formData = new FormData();
            formData.append('book_id', <?= $id ?>);
            formData.append('last_location', currentCfi); // Diterima sebagai last_location di PHP
            formData.append('progress_percent', percentage);

            fetch('save-progress.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .catch(err => console.error("Save Error:", err));
        });

        function toggleSidebar(id) {
            const sidebar = document.getElementById(id);
            const isActive = sidebar.classList.contains('active');
            document.querySelectorAll('.sidebar').forEach(s => s.classList.remove('active'));
            if (!isActive) sidebar.classList.add('active');
        }
    </script>

    <!-- NEW: Bookmark, Highlight & Stats Scripts -->
    <script src="../assets/js/bookmark.js"></script>
    <script src="../assets/js/highlight.js"></script>
    <script src="../assets/js/language-switcher.js"></script>
    <script src="../assets/js/reading-stats.js"></script>

    <script>
        // Initialize setelah rendition ready
        rendition.display().then(() => {
            console.log('Rendition ready, initializing managers...');

            // Initialize Bookmark Manager
            window.bookmarkManager = new BookmarkManager(<?= $id ?>, rendition);

            // Initialize Highlight Manager
            window.highlightManager = new HighlightManager(<?= $id ?>, rendition);

            // Initialize Reading Stats Tracker
            window.statsTracker = new ReadingStatsTracker(<?= $id ?>, rendition);

            console.log('✅ All managers initialized!');
        });
    </script>
</body>

</html>