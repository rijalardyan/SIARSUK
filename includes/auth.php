<?php
require_once __DIR__ . '/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . base_url('auth/login.php'));
    exit;
}

function cekRole($roles)
{
    if (!in_array($_SESSION['role'] ?? '', (array) $roles, true)) {
        header('Location: ' . base_url('pages/dashboard.php?error=akses'));
        exit;
    }
}
