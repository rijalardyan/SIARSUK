<?php
require_once __DIR__ . '/includes/app.php';

if (!file_exists(__DIR__ . '/config/db.php')) {
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Setup SIARSUK</title>
        <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/css/style.css')) ?>">
    </head>
    <body class="login-page">
        <div class="login-box">
            <h2>SIARSUK Belum Dikonfigurasi</h2>
            <p class="text-muted" style="margin-bottom:14px;">
                File <code>config/db.php</code> belum ditemukan.
            </p>
            <p style="font-size:13px;">
                Di Ubuntu Server, jalankan <code>sudo bash setup.sh</code> di folder aplikasi,
                atau salin <code>config/db.example.php</code> menjadi <code>config/db.php</code> lalu impor <code>database/siarsuk.sql</code>.
            </p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: ' . base_url('pages/dashboard.php'));
} else {
    header('Location: ' . base_url('auth/login.php'));
}
exit;
