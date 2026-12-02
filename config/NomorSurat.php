<?php
// config/NomorSurat.php
class NomorSurat
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    /** Hitung nomor berikutnya TANPA menaikkan counter (untuk preview). */
    public function peek($kodeKategori)
    {
        $tahun = (int) date('Y');

        $stmt = $this->conn->prepare(
            "SELECT counter FROM log_nomor WHERE tahun = ? LIMIT 1"
        );
        $stmt->bind_param('i', $tahun);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        $counterBaru = ($row ? (int) $row['counter'] : 0) + 1;
        $noUrutPad   = str_pad((string) $counterBaru, 3, '0', STR_PAD_LEFT);

        return [
            'no_surat' => "{$kodeKategori}/{$noUrutPad}/{$tahun}",
            'no_urut'  => $counterBaru,
            'tahun'    => $tahun,
        ];
    }

    /** Generate nomor final (atomic increment). Counter GLOBAL per tahun. */
    public function generate($kodeKategori)
    {
        $tahun = (int) date('Y');

        $this->conn->begin_transaction();

        try {
            // Pastikan baris tahun ada
            $stmtIns = $this->conn->prepare(
                "INSERT INTO log_nomor (tahun, counter) VALUES (?, 0)
                 ON DUPLICATE KEY UPDATE tahun = tahun"
            );
            $stmtIns->bind_param('i', $tahun);
            $stmtIns->execute();

            // Lock baris tahun ini
            $stmtCek = $this->conn->prepare(
                "SELECT counter FROM log_nomor WHERE tahun = ? FOR UPDATE"
            );
            $stmtCek->bind_param('i', $tahun);
            $stmtCek->execute();
            $counter = (int) $stmtCek->get_result()->fetch_assoc()['counter'];

            $counterBaru = $counter + 1;

            $stmtUpd = $this->conn->prepare(
                "UPDATE log_nomor SET counter = ? WHERE tahun = ?"
            );
            $stmtUpd->bind_param('ii', $counterBaru, $tahun);
            $stmtUpd->execute();

            $this->conn->commit();

            $noUrutPad = str_pad((string) $counterBaru, 3, '0', STR_PAD_LEFT);

            return [
                'no_surat' => "{$kodeKategori}/{$noUrutPad}/{$tahun}",
                'no_urut'  => $counterBaru,
                'tahun'    => $tahun,
            ];
        } catch (Exception $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    /** Preview nomor berdasarkan kategori id. */
    public function previewByKategori($kategoriId)
    {
        $stmt = $this->conn->prepare("SELECT kode FROM kategori WHERE id = ?");
        $stmt->bind_param('i', $kategoriId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row) {
            return null;
        }
        return $this->peek($row['kode']);
    }
}
