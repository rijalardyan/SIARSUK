<?php
require_once __DIR__ . '/../includes/auth.php';
cekRole(['admin_tu', 'staf', 'kepsek']);
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Cetak Buku Agenda';

// ============ AMBIL FILTER (support GET & POST) ============
$tglAwal    = $_POST['tgl_awal']  ?? $_GET['tgl_awal']  ?? date('Y') . '-01-01';
$tglAkhir   = $_POST['tgl_akhir'] ?? $_GET['tgl_akhir'] ?? date('Y') . '-12-31';
$kategoriId = $_POST['kategori']  ?? $_GET['kategori']  ?? '';

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAwal))  $tglAwal  = date('Y') . '-01-01';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAkhir)) $tglAkhir = date('Y') . '-12-31';

$tahun = (int) ($_POST['tahun'] ?? $_GET['tahun'] ?? substr($tglAwal, 0, 4));

// ============ MODE: CETAK ============
$mode = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cetak'])) ? 'cetak' : 'form';

// ============ DATA INSTANSI & TTD ============
$instansi       = trim($_POST['instansi']        ?? (defined('APP_INSTANSI') ? APP_INSTANSI : ''));
$alamat         = trim($_POST['alamat']          ?? '');
$kota           = trim($_POST['kota']            ?? '');
$tanggalCetak   = trim($_POST['tanggal_cetak']   ?? '');
$jabatanOpts    = ['Kepala Sekolah', 'Kepala Madrasah', 'Direktur', 'Ketua', 'Kepala Dinas'];
$jabatanPilih   = trim($_POST['jabatan']         ?? 'Kepala Sekolah');
$jabatanLainnya = trim($_POST['jabatan_lainnya'] ?? '');
$jabatan        = ($jabatanPilih === 'Lainnya')
    ? ($jabatanLainnya !== '' ? $jabatanLainnya : 'Pimpinan')
    : $jabatanPilih;
$namaPimpinan   = trim($_POST['nama_pimpinan']   ?? '');
$nip            = trim($_POST['nip']             ?? '');

// ============ QUERY DATA SURAT ============
$rows        = [];
$perKategori = [];
$totalSemua  = 0;

if ($mode === 'cetak') {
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

    while ($r = $result->fetch_assoc()) {
        $noUrut = null;
        if (preg_match('#/(\d+)/\d{4}$#', $r['no_surat'], $m)) {
            $noUrut = (int) $m[1];
        }
        $r['no_urut'] = $noUrut;
        $rows[]       = $r;
        $totalSemua++;

        $key = $r['kategori_kode'] . ' — ' . $r['kategori_nama'];
        $perKategori[$key] = ($perKategori[$key] ?? 0) + 1;
    }
}

// ============ DAFTAR KATEGORI (untuk form) ============
$kategoriList = $conn->query("SELECT id, kode, nama FROM kategori ORDER BY kode");

// Format tanggal Indonesia
function tglIndo($iso)
{
    if (!$iso) return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $ts = strtotime($iso);
    if ($ts === false) return '-';
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}
?>

<?php if ($mode === 'form'): ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Persiapan Cetak — <?= htmlspecialchars($pageTitle) ?></title>
<style>
    body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; padding: 30px 15px; color: #2c3e50; }
    .form-card { max-width: 640px; margin: 0 auto; background: #fff; padding: 28px 32px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,.08); }
    .form-card h1 { margin: 0 0 6px; font-size: 20px; }
    .sub { color: #7f8c8d; font-size: 13px; margin: 0 0 18px; }
    .info-periode { background: #f1f5f9; padding: 10px 14px; border-radius: 6px; font-size: 13px; margin-bottom: 18px; }
    label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; }
    input, textarea, select { width: 100%; box-sizing: border-box; padding: 9px 12px; margin-bottom: 14px; border: 1px solid #d5dbe0; border-radius: 6px; font-family: inherit; font-size: 13px; }
    textarea { min-height: 70px; resize: vertical; }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    .note { color: #7f8c8d; font-size: 12px; margin: -10px 0 14px; }
    .actions { display: flex; justify-content: space-between; gap: 10px; margin-top: 10px; }
    .btn { padding: 10px 18px; border-radius: 6px; border: none; text-decoration: none; font-size: 13px; font-weight: 600; cursor: pointer; }
    .btn-primary { background: #3498db; color: #fff; }
    .btn-secondary { background: #95a5a6; color: #fff; }
</style>
</head>
<body>
<form method="POST" class="form-card" autocomplete="off">
    <h1>🖨️ Persiapan Cetak Buku Agenda</h1>
    <p class="sub">Isi data instansi dan penandatangan. Setelah disimpan, halaman cetak akan tampil.</p>

    <div class="info-periode">
        <b>Periode:</b> <?= tglIndo($tglAwal) ?> — <?= tglIndo($tglAkhir) ?>
        &nbsp;|&nbsp; <b>Tahun:</b> <?= $tahun ?>
        <?php if ($kategoriId !== ''): ?>
            <?php $kategoriList->data_seek(0); while ($k = $kategoriList->fetch_assoc()): ?>
                <?php if ((string) $k['id'] === (string) $kategoriId): ?>
                    &nbsp;|&nbsp; <b>Kategori:</b> <?= htmlspecialchars($k['kode']) ?> — <?= htmlspecialchars($k['nama']) ?>
                <?php endif; ?>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <!-- Hidden: bawa filter dari halaman laporan -->
    <input type="hidden" name="tahun"      value="<?= $tahun ?>">
    <input type="hidden" name="tgl_awal"   value="<?= htmlspecialchars($tglAwal) ?>">
    <input type="hidden" name="tgl_akhir"  value="<?= htmlspecialchars($tglAkhir) ?>">
    <input type="hidden" name="kategori"   value="<?= htmlspecialchars($kategoriId) ?>">
    <input type="hidden" name="cetak"      value="1">

    <label>Nama Instansi <span style="color:#d00">*</span></label>
    <input type="text" name="instansi" required
           placeholder="Contoh: SMA Negeri 1 Bandung"
           value="<?= htmlspecialchars($instansi) ?>">

    <label>Alamat Instansi <span style="color:#d00">*</span></label>
    <textarea name="alamat" required
              placeholder="Contoh: Jl. Ahmad Yani No. 10, Bandung, Jawa Barat 40123"><?= htmlspecialchars($alamat) ?></textarea>

    <div class="grid-2">
        <div>
            <label>Kota/Kabupaten Cetak <span style="color:#d00">*</span></label>
            <input type="text" name="kota" required
                   placeholder="Contoh: Bandung"
                   value="<?= htmlspecialchars($kota) ?>">
        </div>
        <div>
            <label>Tanggal Cetak <span style="color:#d00">*</span></label>
            <input type="date" name="tanggal_cetak" required
                   value="<?= htmlspecialchars($tanggalCetak ?: date('Y-m-d')) ?>">
        </div>
    </div>

    <label>Jenis Pimpinan</label>
    <?php $isLainnya = ($jabatanPilih === 'Lainnya'); ?>
    <select name="jabatan" id="jabatanSelect">
        <?php
        foreach ($jabatanOpts as $opt):
            $sel = (!$isLainnya && $jabatanPilih === $opt) ? 'selected' : '';
        ?>
            <option value="<?= htmlspecialchars($opt) ?>" <?= $sel ?>>
                <?= htmlspecialchars($opt) ?>
            </option>
        <?php endforeach; ?>
        <option value="Lainnya" <?= $isLainnya ? 'selected' : '' ?>>Lainnya</option>
    </select>

    <div id="jabatanLainnyaWrap" style="display: <?= $isLainnya ? 'block' : 'none' ?>;">
        <label>Tulis Jenis Pimpinan <span style="color:#d00">*</span></label>
        <input type="text" name="jabatan_lainnya" id="jabatanLainnyaInput"
               placeholder="Contoh: Kepala Bagian Umum / Dekan / Rektor"
               value="<?= htmlspecialchars($jabatanLainnya) ?>"
               <?= $isLainnya ? 'required' : '' ?>>
    </div>

    <label>Nama Lengkap Pimpinan <span style="color:#d00">*</span></label>
    <input type="text" name="nama_pimpinan" required
           placeholder="Contoh: Drs. H. Ahmad Subarjo, M.Pd."
           value="<?= htmlspecialchars($namaPimpinan) ?>">

    <label>NIP</label>
    <input type="text" name="nip"
           placeholder="Contoh: 19700101 199512 1 001 (boleh dikosongkan)"
           value="<?= htmlspecialchars($nip) ?>">
    <div class="note">Jika dikosongkan, baris NIP tidak akan ditampilkan pada hasil cetak.</div>

    <div class="actions">
        <a href="laporan.php?tgl_awal=<?= urlencode($tglAwal) ?>&tgl_akhir=<?= urlencode($tglAkhir) ?>&kategori=<?= urlencode($kategoriId) ?>"
           class="btn btn-secondary">← Batal</a>
        <button type="submit" class="btn btn-primary">Lanjut ke Preview Cetak →</button>
    </div>
</form>

<script>
(function () {
    const sel  = document.getElementById('jabatanSelect');
    const wrap = document.getElementById('jabatanLainnyaWrap');
    const inp  = document.getElementById('jabatanLainnyaInput');
    if (!sel || !wrap || !inp) return;

    function toggleJabatanLainnya() {
        const isOther = sel.value === 'Lainnya';
        wrap.style.display = isOther ? 'block' : 'none';
        inp.required = isOther;
        if (isOther) {
            inp.focus();
        }
    }

    sel.addEventListener('change', toggleJabatanLainnya);
})();
</script>
</body>
</html>

<?php else: ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak Buku Agenda — <?= htmlspecialchars($instansi) ?></title>
<style>
    @page { size: A4 landscape; margin: 12mm 15mm; }
    * { box-sizing: border-box; }
    body {
        font-family: "Times New Roman", Times, serif;
        color: #000;
        margin: 0;
        padding: 20px;
        background: #f4f5f7;
        font-size: 12pt;
    }

    /* ===== KOP ===== */
    .kop {
        text-align: center;
        border-bottom: 3px double #000;
        padding-bottom: 8px;
        margin-bottom: 16px;
    }
    .kop h1 {
        font-size: 18pt;
        font-weight: bold;
        margin: 0 0 4px;
        letter-spacing: 1px;
    }
    .kop .instansi {
        font-size: 15pt;
        font-weight: bold;
        margin: 6px 0 2px;
    }
    .kop .alamat {
        font-size: 11pt;
        margin: 2px 0;
        font-style: italic;
    }
    .kop .tahun {
        font-size: 11pt;
        margin-top: 4px;
    }

    /* ===== TABEL ===== */
    table.data {
        width: 100%;
        border-collapse: collapse;
        font-size: 10.5pt;
    }
    table.data th, table.data td {
        border: 1px solid #333;
        padding: 5px 7px;
        vertical-align: top;
    }
    table.data th {
        background: #eaeaea;
        text-align: center;
        font-weight: bold;
    }
    table.data tr:nth-child(even) td {
        background: #fafafa;
    }
    table.data td.center { text-align: center; }
    table.data td.kanan  { text-align: right; }

    .rekap-title {
        margin: 18px 0 6px;
        font-size: 12pt;
        font-weight: bold;
    }
    table.rekap {
        width: auto;
        min-width: 45%;
        border-collapse: collapse;
        font-size: 10.5pt;
    }
    table.rekap th, table.rekap td {
        border: 1px solid #333;
        padding: 4px 10px;
    }
    table.rekap th { background: #eaeaea; }
    table.rekap td.kanan { text-align: right; }

    /* ===== TANDA TANGAN ===== */
    .ttd-wrapper {
        margin-top: 30px;
        page-break-inside: avoid;
    }
    .ttd-box {
        margin-left: auto;
        width: 280px;
        text-align: center;
        font-size: 12pt;
    }
    .ttd-box .tempat-tgl {
        margin-bottom: 4px;
    }
    .ttd-box .jabatan {
        margin: 0 0 60px;
    }
    .ttd-box .nama {
        font-weight: bold;
        text-decoration: underline;
        margin: 0;
    }
    .ttd-box .nip {
        margin: 4px 0 0;
        font-size: 11pt;
    }

    /* ===== TOOLBAR ===== */
    .toolbar {
        text-align: center;
        margin-bottom: 16px;
    }
    .toolbar button, .toolbar a {
        display: inline-block;
        padding: 9px 22px;
        margin: 0 4px;
        border: none;
        border-radius: 5px;
        font-size: 14px;
        font-family: Arial, sans-serif;
        cursor: pointer;
        text-decoration: none;
    }
    .btn-print   { background: #2f6feb; color: #fff; }
    .btn-print:hover { background: #1f57c8; }
    .btn-back    { background: #e4e7ec; color: #333; }
    .btn-back:hover { background: #d4d8e0; }

    /* ===== PRINT ===== */
    @media print {
        body { background: #fff; padding: 0; }
        .toolbar, .no-print { display: none !important; }
        @page { size: A4 landscape; margin: 12mm 15mm; }
    }
</style>
</head>
<body>

<div class="toolbar no-print">
    <button onclick="window.print()" class="btn-print">🖨️ Cetak Sekarang</button>
    <a href="laporan_cetak.php?tgl_awal=<?= urlencode($tglAwal) ?>&tgl_akhir=<?= urlencode($tglAkhir) ?>&kategori=<?= urlencode($kategoriId) ?>"
       class="btn-back">← Ubah Data</a>
    <a href="laporan.php?tgl_awal=<?= urlencode($tglAwal) ?>&tgl_akhir=<?= urlencode($tglAkhir) ?>&kategori=<?= urlencode($kategoriId) ?>"
       class="btn-back">↩ Kembali ke Laporan</a>
</div>

<!-- ================= KOP ================= -->
<div class="kop">
    <h1>BUKU AGENDA SURAT KELUAR</h1>
    <div class="instansi"><?= htmlspecialchars($instansi) ?></div>
    <div class="alamat"><?= nl2br(htmlspecialchars($alamat)) ?></div>
    <div class="tahun"><b>Tahun <?= $tahun ?></b></div>
</div>

<!-- ================= TABEL DETAIL ================= -->
<table class="data">
    <thead>
        <tr>
            <th style="width:30px;">No</th>
            <th style="width:50px;">No Urut</th>
            <th style="width:110px;">Nomor Surat</th>
            <th style="width:70px;">Kode</th>
            <th>Klasifikasi</th>
            <th>Kepada / Tujuan</th>
            <th>Perihal</th>
            <th style="width:90px;">Tanggal</th>
            <th style="width:90px;">Pencatat</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($rows)): ?>
        <tr>
            <td colspan="9" class="center">Tidak ada data pada periode ini.</td>
        </tr>
    <?php else: ?>
        <?php foreach ($rows as $i => $r): ?>
            <tr>
                <td class="center"><?= $i + 1 ?></td>
                <td class="center"><?= $r['no_urut'] !== null ? str_pad((string) $r['no_urut'], 3, '0', STR_PAD_LEFT) : '-' ?></td>
                <td><?= htmlspecialchars($r['no_surat']) ?></td>
                <td class="center"><?= htmlspecialchars($r['kategori_kode']) ?></td>
                <td><?= htmlspecialchars($r['kategori_nama']) ?></td>
                <td><?= htmlspecialchars($r['tujuan']) ?></td>
                <td><?= htmlspecialchars($r['perihal']) ?></td>
                <td class="center"><?= tglIndo($r['tanggal']) ?></td>
                <td><?= htmlspecialchars($r['pencatat']) ?></td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php if (!empty($perKategori)): ?>
    <div class="rekap-title">Rekapitulasi per Klasifikasi</div>
    <table class="rekap">
        <thead>
            <tr>
                <th>Klasifikasi</th>
                <th>Jumlah</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($perKategori as $nama => $jml): ?>
            <tr>
                <td><?= htmlspecialchars($nama) ?></td>
                <td class="kanan"><?= $jml ?></td>
            </tr>
        <?php endforeach; ?>
            <tr style="font-weight:bold;">
                <td>TOTAL</td>
                <td class="kanan"><?= $totalSemua ?></td>
            </tr>
        </tbody>
    </table>
<?php endif; ?>

<!-- ================= TANDA TANGAN ================= -->
<div class="ttd-wrapper">
    <div class="ttd-box">
        <div class="tempat-tgl">
            <?= htmlspecialchars($kota) ?>, <?= tglIndo($tanggalCetak) ?>
        </div>
        <div class="jabatan">
            <?= htmlspecialchars($jabatan ?: 'Kepala Sekolah') ?>,
        </div>
        <div style="height: 60px;"></div>
        <div class="nama"><?= htmlspecialchars($namaPimpinan) ?></div>
        <?php if ($nip !== ''): ?>
            <div class="nip">NIP. <?= htmlspecialchars($nip) ?></div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
<?php endif; ?>
