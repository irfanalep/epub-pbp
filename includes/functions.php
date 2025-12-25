<?php
// Gunakan require_once agar database juga tidak double load
require_once __DIR__ . '/../config/database.php';





// Ambil semua kategori
function getAllCategories($conn) {
    return mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");
}

// Ambil semua buku (bisa difilter kategori)
// includes/functions.php

function getBooks($conn, $cat_id = null, $search = null) {
    $sql = "SELECT books.*, categories.name as cat_name 
            FROM books 
            LEFT JOIN categories ON books.category_id = categories.id 
            WHERE 1=1"; // Trik agar bisa nambah AND dinamis

    $params = [];
    $types = "";

    // 1. Cek Filter Kategori
    if ($cat_id) {
        $sql .= " AND category_id = ?";
        $types .= "i";
        $params[] = $cat_id;
    }

    // 2. Cek Filter Pencarian (Judul ATAU Penulis)
    if ($search) {
        $sql .= " AND (title LIKE ? OR author LIKE ?)";
        $types .= "ss";
        $searchTerm = "%" . $search . "%"; // Tambahkan wildcard %
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    $sql .= " ORDER BY books.id DESC";

    $stmt = mysqli_prepare($conn, $sql);

    // Binding parameter dinamis (Agak tricky di PHP native, tapi ini cara amannya)
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

// Ambil detail 1 buku
function getBookById($conn, $id) {
    $stmt = mysqli_prepare($conn, "SELECT books.*, categories.name as cat_name, users.username as uploader FROM books LEFT JOIN categories ON books.category_id = categories.id LEFT JOIN users ON books.uploaded_by = users.id WHERE books.id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt)->fetch_assoc();
}


// Cek apakah fungsi query sudah ada? Jika belum, buat.
if (!function_exists('query')) {
    function query($query)
    {
        global $conn;
        $result = mysqli_query($conn, $query);
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        return $rows;
    }
}

// Cek apakah fungsi registrasi sudah ada?
if (!function_exists('registrasi')) {
    function registrasi($data)
    {
        global $conn;
        $username = strtolower(stripslashes($data["username"]));
        $password = mysqli_real_escape_string($conn, $data["password"]);
        $password2 = mysqli_real_escape_string($conn, $data["password2"]);

        // cek username sudah ada atau belum 
        $result = mysqli_query($conn, "SELECT username FROM users WHERE username = '$username'");
        if (mysqli_fetch_assoc($result)) {
            echo "<script>
                    alert('username sudah terdaftar');
                 </script>";
            return false;
        }

        // cek konfirmasi password 
        if ($password !== $password2) {
            echo "<script>
                    alert('konfirmasi password tidak sesuai');
                 </script>";
            return false;
        }

        // enkripsi password
        $password = password_hash($password, PASSWORD_DEFAULT);

        // tambahkan user baru ke database
        mysqli_query($conn, "INSERT INTO users (username, password) VALUES('$username', '$password')");

        return mysqli_affected_rows($conn);
    }
}

// Cek apakah fungsi redirectBasedOnRole sudah ada?
if (!function_exists('redirectBasedOnRole')) {
    function redirectBasedOnRole($role)
    {
        // Pastikan path (alamat) di bawah ini sesuai dengan struktur folder Anda
        if ($role === 'admin') {
            header("Location: ../admin/index.php");
        } else {
            // Default untuk user biasa atau role yang tidak dikenal
            header("Location: ../user/dashboard.php"); // Pastikan path ini benar
        }
        exit; // Penting agar script di bawahnya tidak dieksekusi
    }
}

// Fungsi untuk mengecek Cookie dan melakukan Auto-Login
function checkCookieLogin()
{
    global $conn;

    // Cek apakah session belum ada TAPI cookie ada
    if (!isset($_SESSION['login']) && isset($_COOKIE['id']) && isset($_COOKIE['key'])) {
        $id = $_COOKIE['id'];
        $key = $_COOKIE['key'];

        // Ambil username dan role berdasarkan id
        $result = mysqli_query($conn, "SELECT username, role FROM users WHERE id = $id");

        // Pastikan user ditemukan
        if (mysqli_num_rows($result) === 1) {
            $row = mysqli_fetch_assoc($result);

            // Cek kecocokan cookie key
            if ($key === hash('sha256', $row['username'])) {
                // Set Session
                $_SESSION['login'] = true;
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role'];

                // Kembalikan true (berarti berhasil auto-login)
                return true;
            }
        }
    }
    return false; // Gagal auto-login atau tidak ada cookie
}
?>