<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Dashboard';

// ============================================================
// 1. STATISTIK UTAMA
// ============================================================
$totalSurat = 0;
$res = $conn->query("SELECT COUNT(*) AS c FROM surat");
if ($res) $totalSurat = (int) $res->fetch_assoc()['c'];

$suratBulanIni = 0;
$res = $conn->query(
    "SELECT COUNT(*) AS c FROM surat 
     WHERE MONTH(tanggal) = MONTH(CURDATE()) 
     AND YEAR(tanggal) = YEAR(CURDATE())"
);
if ($res) $suratBulanIni = (int) $res->fetch_assoc()['c'];

// ============================================================
// 2. NOMOR URUT TERAKHIR TAHUN INI
// ============================================================
$nomorTerakhir = 0;
$resCounter = $conn->query(
    "SELECT counter FROM log_nomor WHERE tahun = YEAR(CURDATE())"
);
if ($resCounter) {
    $rowCounter = $resCounter->fetch_assoc();
    $nomorTerakhir = $rowCounter ? (int) $rowCounter['counter'] : 0;
}

// ============================================================
// 3. TOTAL KLASIFIKASI
// ============================================================
$totalKategori = 0;
$res = $conn->query("SELECT COUNT(*) AS c FROM kategori");
if ($res) $totalKategori = (int) $res->fetch_assoc()['c'];

// ============================================================
// 4. TOTAL USER (khusus Administrator)
// ============================================================
$totalUser = 0;
if ($_SESSION['role'] === 'admin_tu') {
    $res = $conn->query("SELECT COUNT(*) AS c FROM users");
    if ($res) $totalUser = (int) $res->fetch_assoc()['c'];
}

// ============================================================
// 5. SURAT 5 TERBARU
// ============================================================
$suratTerbaru = $conn->query(
    "SELECT s.id, s.no_surat, s.tujuan, s.tanggal,
            k.nama AS kategori_nama, k.kode AS kategori_kode
     FROM surat s 
     JOIN kategori k ON s.kategori_id = k.id 
     ORDER BY s.created_at DESC 
     LIMIT 5"
);

// ============================================================
// 6. DATA GRAFIK — JUMLAH SURAT PER KLASIFIKASI
// ============================================================
$labels = [];
$values = [];
$grafikData = $conn->query(
    "SELECT k.nama, COUNT(s.id) AS jumlah 
     FROM kategori k 
     LEFT JOIN surat s ON s.kategori_id = k.id 
     GROUP BY k.id, k.nama 
     ORDER BY jumlah DESC"
);
if ($grafikData) {
    while ($g = $grafikData->fetch_assoc()) {
        $labels[] = $g['nama'];
        $values[] = (int) $g['jumlah'];
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-header">
        <div>
            <h1>Dashboard</h1>
            <p class="text-muted">Selamat datang, <?= htmlspecialchars($_SESSION['nama']) ?>!</p>
        </div>
        <div class="datetime-box">
            <div id="clockNow" class="clock-now"><?= date('H:i:s') ?></div>
            <div class="date-now"><?= date('d F Y') ?></div>
        </div>
    </div>

    <!-- ============ STAT CARDS ============ -->
    <div class="stats-grid">
        <div class="stat-card stat-blue">
            <div class="stat-icon">📋</div>
            <div>
                <h3><?= $totalSurat ?></h3>
                <p>Total Surat</p>
            </div>
        </div>
        <div class="stat-card stat-green">
            <div class="stat-icon">📅</div>
            <div>
                <h3><?= $suratBulanIni ?></h3>
                <p>Surat Bulan Ini</p>
            </div>
        </div>
        <div class="stat-card stat-orange">
            <div class="stat-icon">🔢</div>
            <div>
                <h3><?= str_pad((string) $nomorTerakhir, 3, '0', STR_PAD_LEFT) ?></h3>
                <p>Nomor Terakhir <?= date('Y') ?></p>
            </div>
        </div>
        <div class="stat-card stat-purple">
            <div class="stat-icon">🏷️</div>
            <div>
                <h3><?= $totalKategori ?></h3>
                <p>Klasifikasi Arsip</p>
            </div>
        </div>
        <?php if ($_SESSION['role'] === 'admin_tu'): ?>
        <div class="stat-card stat-blue">
            <div class="stat-icon">👥</div>
            <div>
                <h3><?= $totalUser ?></h3>
                <p>Pengguna Sistem</p>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ============ GRID: SURAT TERBARU + GRAFIK ============ -->
    <div class="dashboard-grid">
        <div class="card">
            <div class="card-header">
                <h2>Surat Terbaru</h2>
                <a href="surat_list.php" class="btn-link">Lihat Semua →</a>
            </div>
            <table class="table-compact">
                <thead>
                    <tr>
                        <th>Nomor Surat</th>
                        <th>Kategori</th>
                        <th>Tujuan</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$suratTerbaru || $suratTerbaru->num_rows === 0): ?>
                    <tr><td colspan="4" class="text-center">Belum ada data surat.</td></tr>
                <?php else: ?>
                    <?php while ($s = $suratTerbaru->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <a href="surat_edit.php?id=<?= (int) $s['id'] ?>">
                                <?= htmlspecialchars($s['no_surat']) ?>
                            </a>
                        </td>
                        <td>
                            <span class="badge-kode"><?= htmlspecialchars($s['kategori_kode']) ?></span>
                            <small><?= htmlspecialchars($s['kategori_nama']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($s['tujuan']) ?></td>
                        <td><?= date('d/m/Y', strtotime($s['tanggal'])) ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Surat per Kategori</h2>
            </div>
            <?php if (empty($labels)): ?>
                <p class="text-center text-muted">Belum ada data untuk ditampilkan.</p>
            <?php else: ?>
                <canvas id="chartKategori" height="220"></canvas>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
(function () {
    const clockEl = document.getElementById('clockNow');
    if (!clockEl) return;

    const serverOffset = <?= time() * 1000 ?> - Date.now();
    const formatter = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Jakarta',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
    });

    function updateClock() {
        clockEl.textContent = formatter.format(new Date(Date.now() + serverOffset));
    }
    updateClock();
    setInterval(updateClock, 1000);
})();
</script>

<?php if (!empty($labels)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
if (typeof Chart !== 'undefined') {
    const ctx = document.getElementById('chartKategori');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                label: 'Jumlah Surat',
                data: <?= json_encode($values) ?>,
                backgroundColor: ['#3498db','#2ecc71','#f39c12','#9b59b6','#e74c3c','#1abc9c'],
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
}
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
