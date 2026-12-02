<?php
require_once __DIR__ . '/../includes/auth.php';
cekRole(['admin_tu', 'staf']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/upload_helper.php';

$pageTitle = 'Edit Surat';

$id = (int) ($_GET['id'] ?? 0);

// Ambil data surat
$stmt = $conn->prepare(
    "SELECT s.*, k.kode AS kategori_kode, k.nama AS kategori_nama
     FROM surat s 
     JOIN kategori k ON s.kategori_id = k.id 
     WHERE s.id = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$surat = $stmt->get_result()->fetch_assoc();

if (!$surat) {
    header('Location: surat_list.php');
    exit;
}

// Ambil nomor urut dari no_surat (format KODE/001/TAHUN)
$noUrut = null;
if (preg_match('#/(\d+)/\d{4}$#', $surat['no_surat'], $m)) {
    $noUrut = (int) $m[1];
}

// Proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tujuan    = trim($_POST['tujuan'] ?? '');
    $perihal   = trim($_POST['perihal'] ?? '');
    $tanggal   = $_POST['tanggal'] ?? '';
    $fileArsip = $surat['file'];

    // Handle upload arsip baru (opsional)
    if (isset($_FILES['file_arsip']) && $_FILES['file_arsip']['error'] === UPLOAD_ERR_OK) {
        $uploadErr = null;
        $fileBaru  = simpanFileArsip($_FILES['file_arsip'], $noUrut ?? $id, $uploadErr);
        if ($fileBaru !== null) {
            // Hapus file lama jika ada
            if (!empty($surat['file']) && file_exists(__DIR__ . '/../uploads/' . $surat['file'])) {
                unlink(__DIR__ . '/../uploads/' . $surat['file']);
            }
            $fileArsip = $fileBaru;
        } else {
            $error = $uploadErr;
        }
    }

    if (!isset($error)) {
        $upd = $conn->prepare(
            "UPDATE surat SET tujuan = ?, perihal = ?, tanggal = ?, file = ? WHERE id = ?"
        );
        $upd->bind_param('ssssi', $tujuan, $perihal, $tanggal, $fileArsip, $id);
        $upd->execute();
        $sukses = 'Data surat berhasil diperbarui.';

        // Refresh data di halaman
        $surat['tujuan']  = $tujuan;
        $surat['perihal'] = $perihal;
        $surat['tanggal'] = $tanggal;
        $surat['file']    = $fileArsip;
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <div>
            <h1>Edit Data Surat</h1>
            <p class="text-muted">Nomor surat tidak dapat diubah</p>
        </div>
    </div>

    <?php if (isset($sukses)): ?>
        <div class="alert-success"><?= htmlspecialchars($sukses) ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h2>Nomor Surat (permanen)</h2>
        </div>
        <div class="nomor-result">
            <h2 class="nomor-big"><?= htmlspecialchars($surat['no_surat']) ?></h2>
            <small>No urut <?= $noUrut !== null ? str_pad((string) $noUrut, 3, '0', STR_PAD_LEFT) : '-' ?> — Klasifikasi
                  <?= htmlspecialchars($surat['kategori_kode']) ?>
                  (<?= htmlspecialchars($surat['kategori_nama']) ?>)</small>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Data Surat</h2>
        </div>
        <form method="POST" class="form-stack" enctype="multipart/form-data">
            <label>Tujuan</label>
            <input type="text" name="tujuan" required maxlength="255"
                   value="<?= htmlspecialchars($surat['tujuan']) ?>">

            <label>Perihal</label>
            <input type="text" name="perihal" required maxlength="255"
                   value="<?= htmlspecialchars($surat['perihal']) ?>">

            <label>Tanggal</label>
            <input type="date" name="tanggal" required
                   value="<?= htmlspecialchars($surat['tanggal']) ?>">

            <label>Arsip Surat</label>
            <?php if (!empty($surat['file'])): ?>
                <div class="arsip-current">
                    📎 File saat ini:
                    <a href="../uploads/<?= htmlspecialchars($surat['file']) ?>" target="_blank">
                        <?= htmlspecialchars($surat['file']) ?>
                    </a>
                </div>
            <?php else: ?>
                <div class="arsip-current text-muted">Belum ada arsip diunggah.</div>
            <?php endif; ?>
            <input type="file" name="file_arsip" accept=".pdf,.jpg,.jpeg,.png">
            <small class="text-muted">Kosongkan jika tidak ingin mengganti arsip.</small>

            <div class="form-actions">
                <button type="submit">Simpan Perubahan</button>
                <a href="surat_list.php" class="btn-secondary">Kembali</a>
            </div>
        </form>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
