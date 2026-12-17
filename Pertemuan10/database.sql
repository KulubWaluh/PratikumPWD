CREATE DATABASE IF NOT EXISTS db_perpustakaan
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_perpustakaan;

CREATE TABLE IF NOT EXISTS pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS buku (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(150) NOT NULL,
  penulis VARCHAR(120) NOT NULL,
  edisi VARCHAR(60) NOT NULL,
  stok INT NOT NULL DEFAULT 0,
  kategori VARCHAR(60) NOT NULL DEFAULT 'Umum',
  tahun_terbit INT NOT NULL DEFAULT 2024,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO buku (judul, penulis, edisi, stok, kategori, tahun_terbit) VALUES
('Bumi Manusia', 'Pramoedya Ananta Toer', 'Edisi ke-12', 7, 'Fiksi', 2019),
('Clean Code', 'Robert C. Martin', 'Edisi ke-1', 4, 'Teknologi', 2008),
('Sapiens', 'Yuval Noah Harari', 'Edisi Revisi', 2, 'Sejarah', 2021),
('Laskar Pelangi', 'Andrea Hirata', 'Edisi ke-8', 0, 'Fiksi', 2015),
('Struktur Data dan Algoritma', 'Rinaldi Munir', 'Edisi ke-3', 9, 'Referensi', 2022);
