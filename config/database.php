<?php
// File: database.php

$db_host = "localhost";
$db_user = "root";
$db_pass = "";        // Kosongkan jika pakai XAMPP default
$db_name = "epub"; // Ganti dengan nama database yang sudah dibuat

// Mencoba terhubung ke database
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Cek jika koneksi gagal
if (!$conn) {
    // Hentikan proses dan tampilkan error
    die("Gagal terhubung ke database: " . mysqli_connect_error());
}
