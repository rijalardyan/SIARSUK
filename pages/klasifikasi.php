<?php
require_once __DIR__ . '/../includes/auth.php';
cekRole('admin_tu');
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Kelola Klasifikasi Arsip';

// ============ VALIDASI KODE ============
function validasiKode($kode, &$err)
{
    $kode = trim($kode);
    if ($kode === '') {
        $err = 'Kode wajib diisi.';
        return null;
    }
    // Izinkan huruf, angka, titik, slash, koma, strip, underscore. 2–20 char.
    if (!preg_match('/^[A-Za-z0-9.,\/_\-]{2,20}$/', $kode)) {
        $err = 'Kode hanya boleh berisi huruf, angka, dan karakter . , / - _ (2–20 karakter).';
        return null;
    }
    return strtoupper($kode);
}

// ============ PROSES TAMBAH ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {
    $nama = trim($_POST['nama'] ?? '');
    $kode = validasiKode($_POST['kode'] ?? '', $errKode);

    if ($kode === null) {
        $error = $errKode;
    } elseif ($nama === '') {
        $error = 'Nama wajib diisi.';
    } else {
        $stmt = $conn->prepare("INSERT INTO kategori (kode, nama) VALUES (?, ?)");
        $stmt->bind_param('ss', $kode, $nama);
        try {
            $stmt->execute();
            $sukses = 'Kategori berhasil ditambahkan.';
        } catch (Exception $e) {
            $error = 'Kode kategori sudah digunakan.';
        }
    }
}

// ============ PROSES EDIT ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'edit') {
    $id   = (int) ($_POST['id'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');
    $kode = validasiKode($_POST['kode'] ?? '', $errKode);

    if ($kode === null) {
        $error = $errKode;
    } elseif ($nama === '') {
        $error = 'Nama wajib diisi.';
    } else {
        $stmt = $conn->prepare("UPDATE kategori SET kode = ?, nama = ? WHERE id = ?");
        $stmt->bind_param('ssi', $kode, $nama, $id);
        try {
            $stmt->execute();
            $sukses = 'Kategori berhasil diperbarui.';
        } catch (Exception $e) {
            $error = 'Gagal memperbarui. Kode mungkin sudah dipakai.';
        }
    }
}

// ============ PROSES HAPUS ============
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    $cek = $conn->prepare("SELECT COUNT(*) AS c FROM surat WHERE kategori_id = ?");
    $cek->bind_param('i', $id);
    $cek->execute();

    if ($cek->get_result()->fetch_assoc()['c'] > 0) {
        $error = 'Kategori tidak bisa dihapus karena masih dipakai oleh surat.';
    } else {
        $del = $conn->prepare("DELETE FROM kategori WHERE id = ?");
        $del->bind_param('i', $id);
        $del->execute();
        $sukses = 'Kategori berhasil dihapus.';
    }
}

// ============ DATA EDIT ============
$editData = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM kategori WHERE id = ?");
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
}

// ============ LIST DATA ============
$list = $conn->query(
    "SELECT k.*, COUNT(s.id) AS jumlah_surat 
     FROM kategori k 
     LEFT JOIN surat s ON s.kategori_id = k.id 
     GROUP BY k.id 
     ORDER BY k.kode"
);

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-header">
        <div>
            <h1>Kelola Klasifikasi Arsip</h1>
            <p class="text-muted">Kode klasifikasi digunakan sebagai prefix nomor surat</p>
        </div>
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
                <h2><?= $editData ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
            </div>
            <form method="POST" class="form-stack">
                <input type="hidden" name="aksi" value="<?= $editData ? 'edit' : 'tambah' ?>">
                <?php if ($editData): ?>
                    <input type="hidden" name="id" value="<?= (int) $editData['id'] ?>">
                <?php endif; ?>

                <label>Kode Kategori</label>
                <input type="text" name="kode" required maxlength="20"
                       value="<?= $editData ? htmlspecialchars($editData['kode']) : '' ?>"
                       placeholder="Contoh: KEP.008 atau 421.3/SU"
                       style="text-transform:uppercase">
                <small class="text-muted" style="display:block;margin-top:-10px;margin-bottom:14px;">
                    Boleh huruf, angka, dan karakter <code>. , / - _</code> (2–20 karakter).<br>
                    Contoh: <code>UM.01</code>, <code>KEP.008</code>, <code>421.3/SU</code>
                </small>

                <label>Nama Kategori</label>
                <input type="text" name="nama" required maxlength="100"
                       value="<?= $editData ? htmlspecialchars($editData['nama']) : '' ?>"
                       placeholder="Contoh: Undangan Rapat">

                <div class="form-actions">
                    <button type="submit"><?= $editData ? 'Simpan Perubahan' : 'Tambah' ?></button>
                    <?php if ($editData): ?>
                        <a href="klasifikasi.php" class="btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Daftar Klasifikasi</h2>
                <span class="badge"><?= $list->num_rows ?> kategori</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Jumlah Surat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php $no = 1; while ($k = $list->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><span class="badge-kode"><?= htmlspecialchars($k['kode']) ?></span></td>
                        <td><?= htmlspecialchars($k['nama']) ?></td>
                        <td><?= (int) $k['jumlah_surat'] ?></td>
                        <td class="action-cell">
                            <a href="?edit=<?= (int) $k['id'] ?>" class="btn-icon btn-edit" title="Edit">✏️</a>
                            <a href="?hapus=<?= (int) $k['id'] ?>"
                               onclick="return confirm('Yakin hapus klasifikasi ini?')"
                               class="btn-icon btn-delete" title="Hapus">🗑️</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
