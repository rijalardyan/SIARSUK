<?php
// includes/sidebar.php
require_once __DIR__ . '/app.php';
$currentPage = basename($_SERVER['PHP_SELF']);
function isActive($file)
{
    global $currentPage;
    return $currentPage === $file ? 'active' : '';
}
?>
<aside class="sidebar no-print">
    <div class="sidebar-brand">
        <h3>Sistem Arsip Surat Keluar</h3>
        <small><?= htmlspecialchars(APP_VERSION) ?></small>
        <small class="sidebar-instansi-label">Instansi</small>
        <span class="sidebar-instansi"><?= htmlspecialchars(app_instansi()) ?></span>
    </div>

    <div class="sidebar-user">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['nama'], 0, 1)) ?></div>
        <div class="user-info">
            <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong>
            <span class="badge-role badge-<?= htmlspecialchars($_SESSION['role']) ?>">
                <?= htmlspecialchars(role_label($_SESSION['role'])) ?>
            </span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="<?= htmlspecialchars(base_url('pages/dashboard.php')) ?>" class="<?= isActive('dashboard.php') ?>">
            <span class="icon">📊</span> Dashboard
        </a>
        <a href="<?= htmlspecialchars(base_url('pages/surat_list.php')) ?>" class="<?= isActive('surat_list.php') ?>">
            <span class="icon">📋</span> Daftar Surat
        </a>
        <?php if ($_SESSION['role'] !== 'kepsek'): ?>
        <a href="<?= htmlspecialchars(base_url('pages/surat_create.php')) ?>" class="<?= isActive('surat_create.php') ?>">
            <span class="icon">➕</span> Tambah Surat
        </a>
        <?php endif; ?>
        <?php if ($_SESSION['role'] === 'admin_tu'): ?>
        <a href="<?= htmlspecialchars(base_url('pages/klasifikasi.php')) ?>" class="<?= isActive('klasifikasi.php') ?>">
            <span class="icon">🏷️</span> Klasifikasi
        </a>
        <a href="<?= htmlspecialchars(base_url('pages/user.php')) ?>" class="<?= isActive('user.php') ?>">
            <span class="icon">👥</span> Kelola User
        </a>
        <?php endif; ?>
        <a href="<?= htmlspecialchars(base_url('pages/laporan.php')) ?>" class="<?= isActive('laporan.php') ?>">
            <span class="icon">📈</span> Laporan
        </a>
        <a href="<?= htmlspecialchars(base_url('auth/logout.php')) ?>"
           onclick="return confirm('Yakin ingin logout?')" class="logout-link">
            <span class="icon">🚪</span> Logout
        </a>
    </nav>
</aside>
