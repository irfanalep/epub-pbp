<?php
/**
 * Fungsi untuk memvalidasi file ePub
 * * @param array $fileInput  : Array dari $_FILES['nama_input']
 * @param int $maxSizeMB    : Batas maksimal ukuran dalam MB (Default 20MB)
 * @return array            : ['status' => bool, 'message' => string]
 */
function validateEpub($fileInput, $maxSizeMB = 20) {
    // 1. Cek apakah ada error dari server (misal file kosong/corrupt saat upload)
    if ($fileInput['error'] !== 0) {
        return ['status' => false, 'message' => 'Terjadi kesalahan saat mengupload file (Error Code: ' . $fileInput['error'] . ')'];
    }

    // 2. Cek Ukuran File
    $maxSizeBytes = $maxSizeMB * 1024 * 1024; // Konversi MB ke Bytes
    if ($fileInput['size'] > $maxSizeBytes) {
        return ['status' => false, 'message' => "Ukuran file terlalu besar! Maksimal {$maxSizeMB}MB."];
    }

    // 3. Cek Ekstensi File (Harus .epub)
    $fileExt = strtolower(pathinfo($fileInput['name'], PATHINFO_EXTENSION));
    if ($fileExt !== 'epub') {
        return ['status' => false, 'message' => 'Format file tidak valid. Hanya file berekstensi <b>.epub</b> yang diperbolehkan.'];
    }

    // 4. Cek MIME Type (Keamanan Tambahan)
    // Memastikan isi file benar-benar format epub/zip, bukan file php yang diganti namanya
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $fileInput['tmp_name']);
    finfo_close($finfo);

    // ePub sebenarnya adalah file ZIP khusus, jadi kita izinkan mime zip dan epub
    $allowedMimes = [
        'application/epub+zip',
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream' // Terkadang XAMPP mendeteksi ini
    ];

    if (!in_array($mimeType, $allowedMimes)) {
        return ['status' => false, 'message' => 'File terdeteksi korup atau bukan ePub yang valid.'];
    }

    // Jika lolos semua cek
    return ['status' => true, 'message' => 'File valid'];
}
?>