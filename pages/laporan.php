<?php
require_once __DIR__ . '/../includes/auth.php';
cekRole(['admin_tu', 'staf', 'kepsek']);
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Laporan Rekapitulasi';

// ============ FILTER ============
$tahunSekarang = (int) date('Y');
$tglAwal       = $_GET['tgl_awal']  ?? "{$tahunSekarang}-01-01";
$tglAkhir      = $_GET['tgl_akhir'] ?? "{$tahunSekarang}-12-31";
$kategoriId    = $_GET['kategori'] ?? '';

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAwal))  $tglAwal  = "{$tahunSekarang}-01-01";
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAkhir)) $tglAkhir = "{$tahunSekarang}-12-31";

$tahunAwal    = (int) substr($tglAwal, 0, 4);
$tahunAkhir   = (int) substr($tglAkhir, 0, 4);
$tahun        = $tahunAwal;
$tahunDisplay = ($tahunAwal === $tahunAkhir) ? (string) $tahunAwal : "{$tahunAwal}–{$tahunAkhir}";

// ============ QUERY DATA ============
$sql = "SELECT s.*, k.kode AS kategori_kode, k.nama AS kategori_nama,
               u.nama AS pencatat
        FROM surat s
        JOIN kategori k ON s.kategori_id = k.id
        JOIN users u    ON s.user_id     = u.id
        WHERE s.tanggal BETWEEN ? AND ?";

$params = [$tglAwal, $tglAkhir];
$types  = 'ss';

if ($kategoriId !== '') {
    $sql .= " AND s.kategori_id = ?";
    $params[] = (int) $kategoriId;
    $types   .= 'i';
}

$sql .= " ORDER BY s.tanggal ASC, s.id ASC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Prepare gagal: ' . $conn->error);
}
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// ============ AMBIL DATA + REKAP ============
$rows        = [];
$perKategori = [];

while ($r = $result->fetch_assoc()) {
    $noUrut = '-';
    if (preg_match('#/(\d+)/\d{4}$#', $r['no_surat'], $m)) {
        $noUrut = (int) $m[1];
    }
    $r['no_urut'] = $noUrut;

    $rows[] = $r;
    $key = $r['kategori_kode'] . ' — ' . $r['kategori_nama'];
    $perKategori[$key] = ($perKategori[$key] ?? 0) + 1;
}

// ============ EXPORT CSV ============
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-surat-' . $tglAwal . '_sd_' . $tglAkhir . '.csv"');
    $output = fopen('php://output', 'w');

    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM Excel

    fputcsv($output, ['No', 'No Urut', 'Nomor Surat', 'Kode Kategori', 'Nama Kategori',
                      'Tujuan', 'Perihal', 'Tanggal', 'Pencatat']);
    foreach ($rows as $i => $r) {
        fputcsv($output, [
            $i + 1,
            str_pad((string) $r['no_urut'], 3, '0', STR_PAD_LEFT),
            $r['no_surat'],
            $r['kategori_kode'],
            $r['kategori_nama'],
            $r['tujuan'],
            $r['perihal'],
            date('d/m/Y', strtotime($r['tanggal'])),
            $r['pencatat'],
        ]);
    }
    fclose($output);
    exit;
}

// ============ DOWNLOAD ARSIP ZIP ============
if (isset($_GET['export']) && $_GET['export'] === 'zip') {
    if (!class_exists('ZipArchive')) {
        $error = 'Ekstensi PHP Zip (php-zip) belum aktif di server.';
    } else {
        $uploadDir = __DIR__ . '/../uploads/';
        $arsipFiles = [];
        foreach ($rows as $i => $r) {
            if (!empty($r['file'])) {
                $fullPath = $uploadDir . basename($r['file']);
                if (is_file($fullPath)) {
                    $safeNo = preg_replace('/[^A-Za-z0-9._-]/', '-', $r['no_surat']);
                    $entryName = sprintf('%03d_%s_%s', $i + 1, $safeNo, basename($r['file']));
                    $arsipFiles[] = ['path' => $fullPath, 'name' => $entryName];
                }
            }
        }

        if (empty($arsipFiles)) {
            $error = 'Tidak ada file arsip yang dapat diunduh pada periode ini.';
        } else {
            $tmpBase = tempnam(sys_get_temp_dir(), 'siarsuk_zip_');
            $zipPath = $tmpBase . '.zip';
            @unlink($tmpBase);

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                $error = 'Gagal membuat file arsip ZIP.';
            } else {
                foreach ($arsipFiles as $item) {
                    $zip->addFile($item['path'], $item['name']);
                }
                $zip->close();

                while (ob_get_level()) {
                    ob_end_clean();
                }

                $zipFilename = 'arsip-surat-' . $tglAwal . '_sd_' . $tglAkhir . '.zip';
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
                header('Content-Length: ' . filesize($zipPath));
                header('Pragma: public');
                readfile($zipPath);
                @unlink($zipPath);
                exit;
            }
        }
    }
}

// ============ DAFTAR KATEGORI UNTUK FILTER ============
$kategoriList = $conn->query("SELECT id, kode, nama FROM kategori ORDER BY kode");

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-header">
        <div>
            <h1>Laporan Rekapitulasi Surat</h1>
            <p class="text-muted">
                Periode: <?= date('d/m/Y', strtotime($tglAwal)) ?> —
                          <?= date('d/m/Y', strtotime($tglAkhir)) ?>
            </p>
        </div>
        <div class="header-actions no-print">
            <a href="laporan_cetak.php?tahun=<?= $tahun ?>&tgl_awal=<?= urlencode($tglAwal) ?>&tgl_akhir=<?= urlencode($tglAkhir) ?>&kategori=<?= urlencode($kategoriId) ?>"
               target="_blank" class="btn-print">🖨️ Cetak Buku Agenda</a>
            <a href="?tgl_awal=<?= urlencode($tglAwal) ?>&tgl_akhir=<?= urlencode($tglAkhir) ?>&kategori=<?= urlencode($kategoriId) ?>&export=csv"
               class="btn-export">⬇ Export CSV</a>
            <a href="?tgl_awal=<?= urlencode($tglAwal) ?>&tgl_akhir=<?= urlencode($tglAkhir) ?>&kategori=<?= urlencode($kategoriId) ?>&export=zip"
               class="btn-export">📦 Download Arsip (ZIP)</a>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert-error no-print"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card no-print">
        <form method="GET" class="filter-bar">
            <div>
                <label>Tanggal Awal</label>
                <input type="date" name="tgl_awal" value="<?= htmlspecialchars($tglAwal) ?>" required>
            </div>
            <div>
                <label>Tanggal Akhir</label>
                <input type="date" name="tgl_akhir" value="<?= htmlspecialchars($tglAkhir) ?>" required>
            </div>
            <div>
                <label>Kategori</label>
                <select name="kategori">
                    <option value="">Semua Kategori</option>
                    <?php while ($k = $kategoriList->fetch_assoc()): ?>
                        <option value="<?= (int) $k['id'] ?>"
                            <?= (string) $kategoriId === (string) $k['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['kode']) ?> — <?= htmlspecialchars($k['nama']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="filter-action">
                <button type="submit">Tampilkan</button>
                <a href="laporan.php" class="btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="stats-grid no-print">
        <div class="stat-card stat-blue">
            <div class="stat-icon">📋</div>
            <div><h3><?= count($rows) ?></h3><p>Total Surat</p></div>
        </div>
        <div class="stat-card stat-green">
            <div class="stat-icon">🏷️</div>
            <div><h3><?= count($perKategori) ?></h3><p>Kategori Terpakai</p></div>
        </div>
        <div class="stat-card stat-orange">
            <div class="stat-icon">📅</div>
            <div><h3><?= htmlspecialchars($tahunDisplay) ?></h3><p>Tahun Periode</p></div>
        </div>
    </div>

    <?php if (count($perKategori) > 0): ?>
    <div class="card no-print">
        <div class="card-header">
            <h2>Rekap per Kategori</h2>
        </div>
        <table class="table-compact">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th style="text-align:right;">Jumlah</th>
                    <th style="text-align:right;">Persentase</th>
                </tr>
            </thead>
            <tbody>
                <?php $total = count($rows); foreach ($perKategori as $nama => $jml): ?>
                <tr>
                    <td><?= htmlspecialchars($nama) ?></td>
                    <td style="text-align:right;"><?= $jml ?></td>
                    <td style="text-align:right;"><?= number_format($jml / $total * 100, 1) ?>%</td>
                </tr>
                <?php endforeach; ?>
                <tr style="background:#f8f9fb;font-weight:bold;">
                    <td>TOTAL</td>
                    <td style="text-align:right;"><?= $total ?></td>
                    <td style="text-align:right;">100%</td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h2>Detail Buku Agenda</h2>
        </div>
        <table>
            <thead>
                <tr>
                    <th>No Urut</th>
                    <th>Nomor Surat</th>
                    <th>Klasifikasi</th>
                    <th>Tujuan</th>
                    <th>Perihal</th>
                    <th>Tanggal</th>
                    <th>Pencatat</th>
                    <th>Arsip</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="8" class="text-center">Tidak ada data pada periode ini.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td>
                            <span class="badge-kode">
                                <?= str_pad((string) $r['no_urut'], 3, '0', STR_PAD_LEFT) ?>
                            </span>
                        </td>
                        <td><b><?= htmlspecialchars($r['no_surat']) ?></b></td>
                        <td>
                            <span class="badge-kode"><?= htmlspecialchars($r['kategori_kode']) ?></span>
                        </td>
                        <td><?= htmlspecialchars($r['tujuan']) ?></td>
                        <td><?= htmlspecialchars($r['perihal']) ?></td>
                        <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
                        <td><?= htmlspecialchars($r['pencatat']) ?></td>
                        <td>
                            <?php if (!empty($r['file'])): ?>
                                <a href="../uploads/<?= htmlspecialchars($r['file']) ?>"
                                   target="_blank" class="btn-link">👁️ Lihat</a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
