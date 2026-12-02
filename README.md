# SIARSUK (Sistem Arsip Surat Keluar) — v1.02

Aplikasi web berbasis PHP & MariaDB/MySQL untuk pencatatan, penomoran otomatis, pengarsipan file scan, dan pelaporan surat keluar instansi.

Versi **1.02** dirancang agar siap disimpan di GitHub dan dapat langsung diunduh serta dijalankan secara mandiri (*standalone*) di **Ubuntu Server** **tanpa memerlukan phpMyAdmin**.

---

## Fitur Utama
- **Penomoran Surat Otomatis & Atomic** per tahun (`log_nomor` dengan transaksi `FOR UPDATE`) + preview nomor sebelum disimpan.
- **Upload & Preview Arsip Surat** (PDF, JPG, PNG maksimal 5 MB) dengan validasi ekstensi & MIME type.
- **Manajemen Klasifikasi Arsip** (khusus `admin_tu`) dengan kode fleksibel (`A-Z`, `0-9`, `.`, `,`, `/`, `-`, `_`).
- **Manajemen Pengguna & Hak Akses** (`admin_tu`, `staf`, `kepsek`).
- **Laporan Rekapitulasi**, export **CSV** (UTF-8 BOM untuk Excel), serta **Cetak Buku Agenda** siap print A4 landscape.

---

## Perubahan Penting di v1.02
1. **Siap GitHub & Ubuntu Server:**
   - Memisahkan kredensial ke `config/db.example.php` (file `config/db.php` & isi `uploads/` diabaikan di `.gitignore`).
   - Menambahkan skema SQL siap pakai di `database/siarsuk.sql`.
   - Menambahkan skrip instalasi otomatis `setup.sh` (Nginx/Apache + PHP + MariaDB).
   - URL & nama instansi dinamis lewat `includes/app.php` (`base_url()` & `APP_INSTANSI`) sehingga bisa berjalan di root domain maupun subfolder.
2. **Perbaikan Bug dari v1.01:**
   - `pages/surat_edit.php`: Memperbaiki nama kolom database `file_arsip` → `file` dan mengganti akses `$surat['no_urut']` menjadi parsing dari `no_surat`.
   - Standardisasi seluruh jalur penyimpanan ke folder `uploads/` (dilengkapi `uploads/.gitkeep` & `uploads/.htaccess`).
   - `pages/klasifikasi.php`: Membatasi akses hanya untuk `admin_tu` (menghapus akses `staf`).
   - `assets/js/script.js`: Menyesuaikan filter input kode kategori agar mengizinkan karakter `. , / - _`.
   - Peningkatan keamanan login (`session_regenerate_id`) dan validasi MIME upload (`includes/upload_helper.php`).

---

## Cara Instalasi di Ubuntu Server (Otomatis)

Aplikasi ini menggunakan **MariaDB** (ringan dan kompatibel 100% dengan skema SQL) serta berjalan langsung melalui web server tanpa phpMyAdmin.

```bash
# 1. Unduh repository ke server Ubuntu
sudo git clone https://github.com/rijalardyan/siarsuk.git /var/www/siarsuk
cd /var/www/siarsuk

# 2. Jalankan skrip setup otomatis
sudo bash setup.sh
```

Skrip `setup.sh` akan otomatis:
- Menginstal **Nginx** (atau Apache2), **PHP**, dan **MariaDB**.
- Membuat database & user MariaDB lalu mengimpor `database/siarsuk.sql`.
- Membuat akun `admin_tu` pertama.
- Menghasilkan file `config/db.php` dan mengatur izin tulis folder `uploads/` untuk `www-data`.
- Mengonfigurasi Virtual Host serta memblokir akses publik ke `config/`, `database/`, dan eksekusi PHP di `uploads/`.

---

## Cara Instalasi Manual (Opsional )

1. Salin `config/db.example.php` menjadi `config/db.php`, lalu sesuaikan `$host`, `$user`, `$pass`, `$db`, dan `APP_INSTANSI`.
2. Buat database di MariaDB/MySQL lalu impor `database/siarsuk.sql`:
   ```bash
   mariadb -u root -p -e "CREATE DATABASE siarsuk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mariadb -u root -p siarsuk < database/siarsuk.sql
   ```
3. Buat user `admin_tu` awal (ganti `admin123` dengan password Anda):
   ```bash
   HASH=$(php -r "echo password_hash('admin123', PASSWORD_DEFAULT);")
   mariadb -u root -p siarsuk -e "INSERT INTO users (nama, username, password, role) VALUES ('Administrator TU', 'admin', '${HASH}', 'admin_tu');"
   ```
4. Pastikan folder `uploads/` memiliki izin tulis dari web server (`chown -R www-data:www-data uploads/` di Linux).

---

## Struktur Direktori

```text
.
├── .gitattributes
├── .gitignore
├── README.md
├── setup.sh
├── index.php
├── assets/
│   ├── css/style.css
│   └── js/script.js
├── auth/
│   ├── login.php
│   ├── logout.php
│   └── proses_login.php
├── config/
│   ├── NomorSurat.php
│   └── db.example.php
├── database/
│   └── siarsuk.sql
├── includes/
│   ├── app.php
│   ├── auth.php
│   ├── footer.php
│   ├── header.php
│   ├── sidebar.php
│   └── upload_helper.php
├── pages/
│   ├── dashboard.php
│   ├── klasifikasi.php
│   ├── laporan.php
│   ├── laporan_cetak.php
│   ├── surat_create.php
│   ├── surat_edit.php
│   ├── surat_list.php
│   └── user.php
└── uploads/
    ├── .gitkeep
    └── .htaccess
```
