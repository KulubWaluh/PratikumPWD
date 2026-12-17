<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'db_perpustakaan';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_exception_handler(function (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('Aplikasi mengalami kendala. Pastikan MySQL XAMPP aktif dan periksa log PHP.');
});

$conn = mysqli_connect($host, $user, $pass);

if (!$conn) {
    die('Koneksi MySQL gagal: ' . mysqli_connect_error() . '. Pastikan MySQL di XAMPP sudah dijalankan.');
}

mysqli_set_charset($conn, 'utf8mb4');

$createDbSql = "CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if (!mysqli_query($conn, $createDbSql)) {
    die('Gagal membuat database: ' . mysqli_error($conn));
}

if (!mysqli_select_db($conn, $dbname)) {
    die('Gagal memilih database: ' . mysqli_error($conn));
}

$createTableSql = "CREATE TABLE IF NOT EXISTS `buku` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `judul` VARCHAR(150) NOT NULL,
    `penulis` VARCHAR(120) NOT NULL,
    `edisi` VARCHAR(60) NOT NULL,
    `stok` INT NOT NULL DEFAULT 0,
    `kategori` VARCHAR(60) NOT NULL DEFAULT 'Umum',
    `tahun_terbit` INT NOT NULL DEFAULT 2024,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (!mysqli_query($conn, $createTableSql)) {
    die('Gagal membuat tabel buku: ' . mysqli_error($conn));
}

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS pengguna (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
)");
