<?php
// includes/upload_helper.php
// Helper terpusat untuk validasi & penyimpanan arsip surat keluar di folder uploads/.

/**
 * Validasi dan simpan file arsip ke folder uploads/.
 *
 * @param array      $file      Entri $_FILES['file_arsip']
 * @param int|string $noUrut    Nomor urut surat untuk penamaan file
 * @param string|null &$error   Pesan error jika gagal
 * @return string|null          Nama file tersimpan atau null jika gagal
 */
function simpanFileArsip(array $file, $noUrut, ?string &$error): ?string
{
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf', 'jpg', 'jpeg', 'png'];

    if (!in_array($ext, $allowed, true)) {
        $error = 'Format file harus PDF, JPG, atau PNG.';
        return null;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        $error = 'Ukuran file maksimal 5 MB.';
        return null;
    }

    // Validasi MIME type asli jika ekstensi fileinfo tersedia
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
        $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
        if ($mime !== '' && !in_array($mime, $allowedMimes, true)) {
            $error = 'Isi file tidak valid. Hanya file PDF, JPG, atau PNG asli yang diizinkan.';
            return null;
        }
    }

    $prefix    = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $noUrut) ?: 'surat';
    $fileArsip = 'arsip_' . $prefix . '_' . date('YmdHis') . '.' . $ext;
    $targetDir = __DIR__ . '/../uploads/';

    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        $error = 'Gagal membuat folder uploads/.';
        return null;
    }

    if (!move_uploaded_file($file['tmp_name'], $targetDir . $fileArsip)) {
        $error = 'Gagal mengunggah file. Cek permission folder uploads/.';
        return null;
    }

    return $fileArsip;
}
