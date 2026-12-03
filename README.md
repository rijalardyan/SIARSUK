# SIARSUK (Sistem Arsip Surat Keluar) — v1.03

Aplikasi web berbasis PHP & MariaDB/MySQL untuk pencatatan, penomoran otomatis, pengarsipan file scan, dan pelaporan surat keluar instansi.

Versi **1.04** dirancang agar mempermudah penggunaan aplikasi.

---

## Fitur Utama
- **Penomoran Surat Otomatis & Atomic** per tahun (`log_nomor` dengan transaksi `FOR UPDATE`) + preview nomor sebelum disimpan.
- **Upload & Preview Arsip Surat** (PDF, JPG, PNG maksimal 5 MB) dengan validasi ekstensi & MIME type.
- **Manajemen Klasifikasi Arsip** (khusus `Administrator`) dengan kode fleksibel (`A-Z`, `0-9`, `.`, `,`, `/`, `-`, `_`).
- **Manajemen Pengguna & Hak Akses** (`Administrator`, `Staf`, `Kepala/Pimpinan`).
- **Laporan Rekapitulasi**, export **CSV** (UTF-8 BOM untuk Excel), serta **Cetak Buku Agenda** siap print A4 landscape.

---

## Perubahan Penting di v1.03
1. **Installer & Uninstaller Ubuntu Server (`setup.sh` & `uninstall.sh`):**
   - `setup.sh` kini fokus menggunakan **Nginx + PHP-FPM + MariaDB** tanpa pilihan Apache2.
   - Prompt `Server Name / Domain` pada `setup.sh` otomatis mendeteksi dan menampilkan **IP device** yang sedang diinstal.
   - Menambahkan **`uninstall.sh`** untuk menghapus konfigurasi Nginx, limit PHP, database/user MariaDB (opsional), dan file instalasi secara bersih.
2. **Pembaruan Tampilan & Label Role:**
   - Menampilkan versi aplikasi **`v1.03`** di bawah judul *Sistem Arsip Surat Keluar* pada sidebar (`includes/sidebar.php`).
   - Mengubah label tampilan role `admin_tu` menjadi **`Administrator`** dan `kepsek` menjadi **`Kepala/Pimpinan`** (`includes/app.php`, `includes/sidebar.php`, `pages/user.php`).
   - Menghapus placeholder contoh pada form input di `pages/surat_create.php` dan `pages/klasifikasi.php` serta teks bantuan kode di `pages/klasifikasi.php`.
---

## Perubahan Penting di v1.04
1. ** Penambahan tombol download arsip dengan posisi sebelah tombol download csv pada halaman laporan. Yang mana file arsip yang terunduh tersebut otomatis dikompres dengan file zip sesuai periode yang dipilih. **
2. Menghapus label dan input tahun pada "card no-print" karena pada pilihan tanggal awal dan tanggal akhir sudah ada tahun nya
3. mengubah form Jenis Pimpinan yang mana memberikan pilihan lainnya jika pilihan lainnya dipilih maka dibawahnya muncul textbox yang mengisikan sendiri jenis pimpinan yang akan dicantumkan.
4. menghapus label small pada persiapan Cetak Buku Agenda yang bertuliskan "Kosongkan jika bukan "Kepala Sekolah" - atau pilih dari daftar"
5. pada tampilan dashboard tampilkan juga jam digital berjalan saat ini diatas tanggal saat ini
6. mengubah warna nama instansi pada sidebar agar lebih terlihat dan sedikit memperbesar ukuran fontnya.
7. menampilkan versi saat ini pada halaman login dibawah tombol masuk dengan tulisan 

---

## Cara Instalasi di Ubuntu Server (Otomatis)

Aplikasi ini menggunakan **Nginx + PHP-FPM + MariaDB** dan berjalan langsung tanpa phpMyAdmin.

```bash
# 1. Unduh repository ke server Ubuntu
sudo git clone https://github.com/<username-anda>/siarsuk.git /var/www/siarsuk
cd /var/www/siarsuk

# 2. Jalankan skrip setup otomatis
sudo bash setup.sh
```

Skrip `setup.sh` akan otomatis:
- Menginstal **Nginx**, **PHP-FPM**, dan **MariaDB**.
- Mendeteksi IP perangkat saat ini sebagai referensi pengisian `Server Name / Domain`.
- Membuat database & user MariaDB lalu mengimpor `database/siarsuk.sql`.
- Membuat akun `Administrator` pertama.
- Menghasilkan file `config/db.php` dan mengatur izin tulis folder `uploads/` untuk `www-data`.
- Mengonfigurasi Virtual Host Nginx (termasuk port custom jika diinginkan) serta memblokir akses publik ke `config/`, `database/`, `includes/`, `setup.sh`, `uninstall.sh`, `update.sh`, dan eksekusi PHP di `uploads/`.

---

## Cara Update Aplikasi dari GitHub (Ubuntu Server)

Karena `config/db.php` dan isi folder `uploads/` diabaikan oleh `.gitignore`, proses update dari GitHub **tidak akan menimpa pengaturan database maupun file arsip surat yang sudah tersimpan**.

### Opsi A: Update Otomatis Menggunakan `update.sh` (Direkomendasikan)

1. Masuk ke folder instalasi SIARSUK di server Ubuntu (default: `/var/www/siarsuk`):
   ```bash
   cd /var/www/siarsuk
   ```
2. Tarik versi terbaru dari branch utama GitHub:
   ```bash
   sudo bash update.sh
   ```
3. *(Opsional)* Jika ingin update atau pindah ke tag/versi rilis tertentu (misalnya `v1.04`):
   ```bash
   sudo bash update.sh v1.04
   ```

Skrip `update.sh` akan otomatis:
- Membuat backup `config/db.php` dan dump database MariaDB ke `/var/backups/siarsuk/`.
- Mengambil pembaruan terbaru dari GitHub (`git fetch` & `git pull --ff-only`).
- Memastikan permission `uploads/` (`www-data:www-data`) dan `config/db.php` (`640`) tetap aman.
- Me-reload `php-fpm` dan `nginx` tanpa memutus layanan lama.

### Opsi B: Update Manual via Git CLI

Jika ingin menjalankan perintah Git secara manual:
```bash
cd /var/www/siarsuk
# 1. (Disarankan) Backup database lebih dulu
sudo mariadb-dump siarsuk > ~/backup-siarsuk-$(date +%F).sql

# 2. Tarik pembaruan dari GitHub
sudo git pull origin main

# 3. Pastikan izin folder uploads/ tetap milik www-data
sudo chown -R www-data:www-data /var/www/siarsuk/uploads
sudo chmod -R 755 /var/www/siarsuk/uploads

# 4. Reload PHP-FPM & Nginx
sudo systemctl reload nginx
```

### Cara Rollback (Jika Terjadi Masalah Setelah Update)
Jika ingin kembali ke versi/commit sebelumnya:
```bash
cd /var/www/siarsuk
git tag                  # lihat daftar versi yang tersedia
sudo bash update.sh v1.03
```
*(Jika pembaruan sempat mengubah struktur database, pulihkan juga file `.sql` dari `/var/backups/siarsuk/` dengan perintah `sudo mariadb siarsuk < /var/backups/siarsuk/<nama_file>.sql`.)*

---

## Cara Menghapus Instalasi (Uninstall) di Ubuntu Server

Untuk menghapus instalasi SIARSUK dari Ubuntu Server, jalankan skrip `uninstall.sh`:

```bash
cd /var/www/siarsuk
sudo bash uninstall.sh
```

Skrip `uninstall.sh` akan memandu Anda untuk:
1. Menghapus konfigurasi site Nginx SIARSUK (dan mengembalikan site default bila sebelumnya dinonaktifkan).
2. Menghapus konfigurasi limit PHP (`99-siarsuk.ini`) serta menutup port custom di UFW (opsional).
3. Menghapus database & user MariaDB SIARSUK (opsional, dengan konfirmasi agar data tidak hilang tanpa sengaja).
4. Memilih pembersihan file aplikasi: hapus `config/db.php` saja, hapus `config/db.php` + isi `uploads/`, atau hapus seluruh folder instalasi.

---

## Cara Instalasi Manual (Opsional)

1. Salin `config/db.example.php` menjadi `config/db.php`, lalu sesuaikan `$host`, `$user`, `$pass`, `$db`, dan `APP_INSTANSI`.
2. Buat database di MariaDB/MySQL lalu impor `database/siarsuk.sql`:
   ```bash
   mariadb -u root -p -e "CREATE DATABASE siarsuk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mariadb -u root -p siarsuk < database/siarsuk.sql
   ```
3. Buat user `Administrator` awal (ganti `admin123` dengan password Anda):
   ```bash
   HASH=$(php -r "echo password_hash('admin123', PASSWORD_DEFAULT);")
   mariadb -u root -p siarsuk -e "INSERT INTO users (nama, username, password, role) VALUES ('Administrator', 'admin', '${HASH}', 'admin_tu');"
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
├── uninstall.sh
├── update.sh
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
