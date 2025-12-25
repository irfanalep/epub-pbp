<?php
// File: config.php

// 1. Atur URL dasar website
// Ganti 'folder_proyek_kamu' sesuai nama folder di htdocs
$base_url = "http://localhost/epub-reader";

// 2. Panggil file koneksi database
// Menggunakan require_once agar tidak dipanggil ganda
require_once 'database.php';

// 3. (Opsional) Fungsi bantuan sederhana
// Fungsi untuk mempersingkat pemanggilan URL
function url($path = "")
{
    global $base_url;
    return $base_url . $path;
}
