<?php
require_once __DIR__ . '/../includes/auth.php';
cekRole('admin_tu');
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Kelola User';

// Tambah user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);
    $role     = $_POST['role'] ?? 'staf';

    $stmt = $conn->prepare(
        "INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param('ssss', $nama, $username, $password, $role);
    try {
        $stmt->execute();
        $sukses = 'User berhasil ditambahkan.';
    } catch (Exception $e) {
        $error = 'Username sudah digunakan.';
    }
}

// Edit user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'edit') {
    $id       = (int) ($_POST['id'] ?? 0);
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role     = $_POST['role'] ?? 'staf';

    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            "UPDATE users SET nama = ?, username = ?, password = ?, role = ? WHERE id = ?"
        );
        $stmt->bind_param('ssssi', $nama, $username, $password, $role, $id);
    } else {
        $stmt = $conn->prepare(
            "UPDATE users SET nama = ?, username = ?, role = ? WHERE id = ?"
        );
        $stmt->bind_param('sssi', $nama, $username, $role, $id);
    }
    try {
        $stmt->execute();
        $sukses = 'User berhasil diperbarui.';
    } catch (Exception $e) {
        $error = 'Gagal memperbarui user.';
    }
}

// Hapus
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    if ($id === (int) $_SESSION['user_id']) {
        $error = 'Anda tidak bisa menghapus akun sendiri.';
    } else {
        $del = $conn->prepare("DELETE FROM users WHERE id = ?");
        $del->bind_param('i', $id);
        try {
            $del->execute();
            $sukses = 'User berhasil dihapus.';
        } catch (Exception $e) {
            $error = 'User tidak dapat dihapus karena masih memiliki arsip surat.';
        }
    }
}

// Data edit
$editData = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT id, nama, username, role FROM users WHERE id = ?");
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
}

$list = $conn->query("SELECT id, nama, username, role, created_at FROM users ORDER BY role, nama");

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-header">
        <h1>Kelola User</h1>
    </div>

    <?php if (isset($sukses)): ?>
        <div class="alert-success"><?= htmlspecialchars($sukses) ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="two-col">
        <div class="card">
            <div class="card-header">
                <h2><?= $editData ? 'Edit User' : 'Tambah User' ?></h2>
            </div>
            <form method="POST" class="form-stack">
                <input type="hidden" name="aksi" value="<?= $editData ? 'edit' : 'tambah' ?>">
                <?php if ($editData): ?>
                    <input type="hidden" name="id" value="<?= (int) $editData['id'] ?>">
                <?php endif; ?>

                <label>Nama Lengkap</label>
                <input type="text" name="nama" required maxlength="100"
                       value="<?= $editData ? htmlspecialchars($editData['nama']) : '' ?>">

                <label>Username</label>
                <input type="text" name="username" required maxlength="50"
                       value="<?= $editData ? htmlspecialchars($editData['username']) : '' ?>">

                <label>Password <?= $editData ? '(kosongkan jika tidak diubah)' : '' ?></label>
                <input type="password" name="password" <?= $editData ? '' : 'required' ?> minlength="6">

                <label>Role</label>
                <select name="role" required>
                    <option value="staf"     <?= ($editData && $editData['role'] === 'staf') ? 'selected' : '' ?>>Staf</option>
                    <option value="admin_tu" <?= ($editData && $editData['role'] === 'admin_tu') ? 'selected' : '' ?>>Administrator</option>
                    <option value="kepsek"   <?= ($editData && $editData['role'] === 'kepsek') ? 'selected' : '' ?>>Kepala/Pimpinan</option>
                </select>

                <div class="form-actions">
                    <button type="submit"><?= $editData ? 'Simpan' : 'Tambah' ?></button>
                    <?php if ($editData): ?>
                        <a href="user.php" class="btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Daftar User</h2>
                <span class="badge"><?= $list->num_rows ?> user</span>
            </div>
            <table>
                <thead>
                    <tr><th>No</th><th>Nama</th><th>Username</th><th>Role</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php $no = 1; while ($u = $list->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($u['nama']) ?></td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td>
                            <span class="badge-role badge-<?= htmlspecialchars($u['role']) ?>">
                                <?= htmlspecialchars(role_label($u['role'])) ?>
                            </span>
                        </td>
                        <td class="action-cell">
                            <a href="?edit=<?= (int) $u['id'] ?>" class="btn-icon btn-edit" title="Edit">✏️</a>
                            <?php if ((int) $u['id'] !== (int) $_SESSION['user_id']): ?>
                                <a href="?hapus=<?= (int) $u['id'] ?>"
                                   onclick="return confirm('Yakin hapus user ini?')"
                                   class="btn-icon btn-delete" title="Hapus">🗑️</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>
