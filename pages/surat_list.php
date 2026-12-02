<?php
require_once __DIR__ . '/../includes/auth.php';
cekRole(['admin_tu', 'staf', 'kepsek']);
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Buku Agenda Surat Keluar';
$filter    = trim($_GET['q'] ?? '');

$sql = "SELECT s.*, 
               k.kode AS kategori_kode, k.nama AS kategori_nama,
               u.nama AS pencatat
        FROM surat s
        JOIN kategori k ON s.kategori_id = k.id
        JOIN users u    ON s.user_id     = u.id";

$params = [];
$types  = '';

if ($filter !== '') {
    $sql .= " WHERE s.no_surat LIKE ? OR s.tujuan LIKE ? OR s.perihal LIKE ?";
    $like   = '%' . $filter . '%';
    $params = [$like, $like, $like];
    $types  = 'sss';
}

$sql .= " ORDER BY s.tanggal DESC, s.id DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Prepare gagal: ' . $conn->error);
}
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$data = $stmt->get_result();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <div>
            <h1>Arsip Buku Agenda Surat Keluar</h1>
            <p class="text-muted">Pencatatan &amp; arsip surat keluar</p>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert-success">
            Nomor surat berhasil dicatat: <b><?= htmlspecialchars($_GET['no'] ?? '') ?></b>
        </div>
    <?php endif; ?>

    <form method="GET" class="search-box">
        <input type="text" name="q" placeholder="Cari nomor / tujuan / perihal..."
               value="<?= htmlspecialchars($filter) ?>">
        <button type="submit">Cari</button>
        <?php if ($filter !== ''): ?>
            <a href="surat_list.php" class="btn-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <div class="card">
        <div class="card-header">
            <h2>Daftar Surat Keluar</h2>
            <span class="badge"><?= $data->num_rows ?> surat</span>
        </div>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nomor Surat</th>
                    <th>Kategori</th>
                    <th>Tujuan</th>
                    <th>Perihal</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($data->num_rows === 0): ?>
                <tr><td colspan="7" class="text-center">Belum ada data surat.</td></tr>
            <?php else: ?>
                <?php $no = 1; while ($s = $data->fetch_assoc()): ?>
                <?php
                    $tglTampil = '-';
                    if (!empty($s['tanggal'])) {
                        $ts = strtotime($s['tanggal']);
                        if ($ts !== false) $tglTampil = date('d/m/Y', $ts);
                    }
                ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><b><?= htmlspecialchars($s['no_surat']) ?></b></td>
                        <td>
                            <span class="badge-kode"><?= htmlspecialchars($s['kategori_kode']) ?></span>
                            <small><?= htmlspecialchars($s['kategori_nama']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($s['tujuan']) ?></td>
                        <td><?= htmlspecialchars($s['perihal']) ?></td>
                        <td><?= $tglTampil ?></td>
                        <td class="action-cell">
                            <?php if ($_SESSION['role'] !== 'kepsek'): ?>
                                <a href="surat_edit.php?id=<?= (int) $s['id'] ?>"
                                   class="btn-icon btn-edit" title="Edit data surat">✏️ Edit</a>
                            <?php endif; ?>
                            <?php if (!empty($s['file'])): ?>
                                <a href="../uploads/<?= htmlspecialchars($s['file']) ?>"
                                   target="_blank"
                                   class="btn-icon btn-preview" title="Preview arsip">👁️ Preview</a>
                            <?php else: ?>
                                <span class="btn-icon btn-disabled" title="Belum ada arsip">— Tidak ada arsip</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
