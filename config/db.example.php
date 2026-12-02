<?php
// config/db.example.php
// Salin file ini menjadi config/db.php lalu sesuaikan dengan kredensial server Anda.
// Pada Ubuntu Server, file config/db.php otomatis dibuat oleh setup.sh.

define('APP_INSTANSI', 'Nama Instansi Anda');
// Kosongkan '' untuk deteksi otomatis (mendukung root domain maupun subfolder),
// atau isi manual misalnya '/siarsuk'.
define('BASE_URL', '');

$host = 'localhost';
$user = 'siarsuk_user';
$pass = 'GANTI_PASSWORD_AMAN';
$db   = 'siarsuk';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $pass, $db);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die('Koneksi database gagal. Periksa konfigurasi di config/db.php.');
}

date_default_timezone_set('Asia/Jakarta');
