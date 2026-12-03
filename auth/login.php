<?php
require_once __DIR__ . '/../includes/app.php';
if (file_exists(__DIR__ . '/../config/db.php')) {
    require_once __DIR__ . '/../config/db.php';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Arsip Surat Keluar</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/css/style.css')) ?>">
</head>
<body class="login-page">
    <div class="login-box">
        <h2>Sistem Arsip Surat Keluar</h2>
        <?php if (isset($_GET['error'])): ?>
            <div class="alert-error">Username atau password salah!</div>
        <?php endif; ?>
        <form action="proses_login.php" method="POST">
            <label>Username</label>
            <input type="text" name="username" required autofocus>
            <label>Password</label>
            <input type="password" name="password" required>
            <button type="submit">Masuk</button>
        </form>
        <div class="login-version">
            <small>===== SIARSUK <?= htmlspecialchars(APP_VERSION) ?> =====</small><br>
            <small>====== Project Ard ======</small>
        </div>
    </div>
</body>
</html>
