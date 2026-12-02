<?php
require_once __DIR__ . '/../includes/auth.php';
cekRole(['admin_tu', 'staf']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/NomorSurat.php';
require_once __DIR__ . '/../includes/upload_helper.php';

$pageTitle = 'Catat Surat Keluar';

$kategoriList = $conn->query("SELECT * FROM kategori ORDER BY kode");

// ============================================================
// ENDPOINT AJAX: Preview Nomor
// ============================================================
if (isset($_GET['ajax']) && $_GET['ajax'] === 'preview') {
    header('Content-Type: application/json');
    $kategoriId = (int) ($_GET['kategori_id'] ?? 0);
    if (!$kategoriId) {
        echo json_encode(['ok' => false, 'msg' => 'Kategori belum dipilih']);
        exit;
    }
    try {
        $service = new NomorSurat($conn);
        $prev    = $service->previewByKategori($kategoriId);
        if (!$prev) {
            echo json_encode(['ok' => false, 'msg' => 'Kategori tidak ditemukan']);
        } else {
            echo json_encode(['ok' => true, 'no_surat' => $prev['no_surat']]);
        }
    } catch (Exception $e) {
        echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
    }
    exit;
}

// ============================================================
// TAHAP 1: Generate Nomor (tombol "Pakai Nomor")
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'generate') {
    $kategoriId = (int) ($_POST['kategori_id'] ?? 0);
    $tujuan     = trim($_POST['tujuan'] ?? '');
    $perihal    = trim($_POST['perihal'] ?? '');
    $tanggal    = $_POST['tanggal'] ?? '';

    if (!$kategoriId || $tujuan === '' || $perihal === '' || $tanggal === '') {
        $error = 'Semua field wajib diisi.';
    } else {
        $stmt = $conn->prepare("SELECT kode FROM kategori WHERE id = ?");
        $stmt->bind_param('i', $kategoriId);
        $stmt->execute();
        $klas = $stmt->get_result()->fetch_assoc();

        if (!$klas) {
            $error = 'Kategori tidak ditemukan.';
        } else {
            try {
                $service = new NomorSurat($conn);
                $hasil   = $service->generate($klas['kode']);

                $_SESSION['tmp_surat'] = [
                    'no_surat'    => $hasil['no_surat'],
                    'no_urut'     => $hasil['no_urut'],
                    'tahun'       => $hasil['tahun'],
                    'kategori_id' => $kategoriId,
                    'tujuan'      => $tujuan,
                    'perihal'     => $perihal,
                    'tanggal'     => $tanggal,
                ];
            } catch (Exception $e) {
                $error = 'Gagal generate nomor: ' . $e->getMessage();
            }
        }
    }
}

// ============================================================
// TAHAP 2: Upload Arsip + Simpan Final
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan') {
    if (!isset($_SESSION['tmp_surat'])) {
        $error = 'Sesi habis. Silakan ulangi generate nomor.';
    } else {
        $tmp       = $_SESSION['tmp_surat'];
        $fileArsip = null;
        $error     = null;

        if (isset($_FILES['file_arsip']) && $_FILES['file_arsip']['error'] === UPLOAD_ERR_OK) {
            $fileArsip = simpanFileArsip($_FILES['file_arsip'], $tmp['no_urut'], $error);
        }

        if ($error === null) {
            try {
                $sql = "INSERT INTO surat 
                        (no_surat, kategori_id, tujuan, perihal, tanggal, file, user_id)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception('Prepare gagal: ' . $conn->error);
                }

                $userId = (int) $_SESSION['user_id'];

                $stmt->bind_param(
                    'sissssi',
                    $tmp['no_surat'],
                    $tmp['kategori_id'],
                    $tmp['tujuan'],
                    $tmp['perihal'],
                    $tmp['tanggal'],
                    $fileArsip,
                    $userId
                );

                if (!$stmt->execute()) {
                    throw new Exception('Execute gagal: ' . $stmt->error);
                }

                unset($_SESSION['tmp_surat']);
                header('Location: surat_list.php?success=1&no=' . urlencode($tmp['no_surat']));
                exit;
            } catch (Exception $e) {
                $error = 'Gagal menyimpan: ' . $e->getMessage();
                if ($fileArsip && file_exists(__DIR__ . '/../uploads/' . $fileArsip)) {
                    unlink(__DIR__ . '/../uploads/' . $fileArsip);
                }
            }
        }
    }
}

if (isset($_GET['batal'])) {
    unset($_SESSION['tmp_surat']);
    header('Location: surat_create.php');
    exit;
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-header">
        <div>
            <h1>Catat Surat Keluar</h1>
            <p class="text-muted">Buku Agenda Kendali Surat Keluar</p>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!isset($_SESSION['tmp_surat'])): ?>
        <!-- ============ FORM TAHAP 1 ============ -->
        <div class="card">
            <div class="card-header">
                <h2>Langkah 1 — Data Surat</h2>
            </div>
            <form method="POST" class="form-stack" id="formGenerate">
                <input type="hidden" name="aksi" value="generate">

                <label>Kode Kategori Arsip</label>
                <select name="kategori_id" id="kategoriSelect" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php while ($k = $kategoriList->fetch_assoc()): ?>
                        <option value="<?= (int) $k['id'] ?>">
                            <?= htmlspecialchars($k['kode']) ?> — <?= htmlspecialchars($k['nama']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <!-- PREVIEW NOMOR -->
                <div id="nomorPreview" class="nomor-preview" style="display:none;">
                    <small class="text-muted">Nomor berikutnya yang akan dipakai:</small>
                    <div class="nomor-preview-value">—</div>
                </div>

                <label>Tujuan Surat</label>
                <input type="text" name="tujuan" required maxlength="255"
                       placeholder="Contoh: Dinas Pendidikan Kota X">

                <label>Perihal</label>
                <input type="text" name="perihal" required maxlength="255"
                       placeholder="Contoh: Permohonan Data Siswa">

                <label>Tanggal Surat</label>
                <input type="date" name="tanggal" required value="<?= date('Y-m-d') ?>">

                <div class="form-actions">
                    <button type="submit">📌 Pakai Nomor</button>
                </div>
            </form>
        </div>

    <?php else: ?>
        <?php $tmp = $_SESSION['tmp_surat']; ?>
        <!-- ============ FORM TAHAP 2 ============ -->
        <div class="card card-highlight">
            <div class="card-header">
                <h2>Langkah 2 — Konfirmasi &amp; Upload Arsip</h2>
            </div>

            <div class="nomor-result">
                <p>Nomor Surat Anda:</p>
                <h2 class="nomor-big"><?= htmlspecialchars($tmp['no_surat']) ?></h2>
                <small>Nomor ini otomatis tersimpan setelah Anda mengunggah arsip.</small>
            </div>

            <div class="detail-box">
                <table class="table-detail">
                    <tr><th>Tujuan</th><td><?= htmlspecialchars($tmp['tujuan']) ?></td></tr>
                    <tr><th>Perihal</th><td><?= htmlspecialchars($tmp['perihal']) ?></td></tr>
                    <tr><th>Tanggal</th><td><?= date('d/m/Y', strtotime($tmp['tanggal'])) ?></td></tr>
                </table>
            </div>

            <form method="POST" class="form-stack" enctype="multipart/form-data" id="formSimpan">
                <input type="hidden" name="aksi" value="simpan">

                <label>Upload Scan/Foto Surat (PDF/JPG/PNG, maks 5 MB)</label>
                <input type="file" name="file_arsip" accept=".pdf,.jpg,.jpeg,.png">

                <div class="form-actions">
                    <button type="submit">💾 Simpan ke Buku Agenda</button>
                    <a href="?batal=1" class="btn-secondary"
                       onclick="return confirm('Batalkan? Nomor yang digenerate akan hangus.')">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    <?php endif; ?>
</main>

<script>
(function () {
    const sel = document.getElementById('kategoriSelect');
    const box = document.getElementById('nomorPreview');
    const val = box ? box.querySelector('.nomor-preview-value') : null;
    if (!sel || !box || !val) return;

    sel.addEventListener('change', async function () {
        const id = this.value;
        if (!id) { box.style.display = 'none'; return; }

        val.textContent = '…';
        box.style.display = 'block';

        try {
            const res  = await fetch('surat_create.php?ajax=preview&kategori_id=' + encodeURIComponent(id));
            const data = await res.json();
            val.textContent = data.ok ? data.no_surat : '(' + (data.msg || 'Gagal memuat') + ')';
        } catch (e) {
            val.textContent = '(gagal memuat preview)';
        }
    });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
