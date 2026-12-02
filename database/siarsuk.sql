-- SIARSUK (Sistem Arsip Surat Keluar) - Skema Database v1.03
-- Kompatibel dengan MariaDB 10.x+ dan MySQL 8.x+

SET NAMES utf8mb4;

-- Tabel users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin_tu','kepsek','staf') DEFAULT 'staf',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel kategori surat
CREATE TABLE IF NOT EXISTS kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    kode VARCHAR(20) UNIQUE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel log counter nomor (untuk atomic increment per tahun)
CREATE TABLE IF NOT EXISTS log_nomor (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tahun YEAR NOT NULL UNIQUE,
    counter INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel surat
CREATE TABLE IF NOT EXISTS surat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_surat VARCHAR(50) UNIQUE NOT NULL,
    kategori_id INT NOT NULL,
    tujuan VARCHAR(255) NOT NULL,
    perihal VARCHAR(255) NOT NULL,
    tanggal DATE NOT NULL,
    file VARCHAR(255) DEFAULT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal contoh klasifikasi surat (dapat diubah/dihapus dari menu Klasifikasi)
INSERT IGNORE INTO kategori (nama, kode) VALUES
    ('Surat Umum / Pemberitahuan', 'UM.01'),
    ('Surat Keputusan', 'KEP.01'),
    ('Surat Undangan', 'UND.01'),
    ('Surat Tugas', 'ST.01');
