#!/usr/bin/env bash
# ==============================================================================
# SIARSUK v1.03 - Skrip Penghapusan Instalasi (Uninstaller) untuk Ubuntu Server
# Menghapus konfigurasi Nginx, PHP, database (opsional), dan file instalasi.
# ==============================================================================
set -euo pipefail

if [ "${EUID}" -ne 0 ]; then
    echo "Harap jalankan skrip ini sebagai root atau dengan sudo:"
    echo "  sudo bash uninstall.sh"
    exit 1
fi

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

echo "=================================================="
echo "  SIARSUK v1.03 - Uninstaller Ubuntu Server"
echo "=================================================="
echo "Lokasi aplikasi: ${APP_DIR}"
echo ""
read -rp "Apakah Anda yakin ingin menghapus instalasi SIARSUK? [y/N]: " CONFIRM
if [[ ! "${CONFIRM}" =~ ^[Yy]$ ]]; then
    echo "Penghapusan dibatalkan."
    exit 0
fi

# Ambil info port dari konfigurasi Nginx jika ada
WEB_PORT=""
if [ -f /etc/nginx/sites-available/siarsuk ]; then
    WEB_PORT="$(grep -E '^[[:space:]]*listen[[:space:]]+[0-9]+' /etc/nginx/sites-available/siarsuk | head -n 1 | awk '{print $2}' | tr -d ';')"
fi

# Ambil info database dari config/db.php jika ada (tanpa membuka koneksi DB)
DB_NAME=""
DB_USER=""
if [ -f "${APP_DIR}/config/db.php" ] && command -v php >/dev/null 2>&1; then
    DB_NAME="$(APP_DIR="${APP_DIR}" php -r '
        $c = @file_get_contents(getenv("APP_DIR") . "/config/db.php");
        $p = "/" . preg_quote(chr(36) . "db", "/") . "\\s*=\\s*\x27((?:\\\\.|[^\x27])*)\x27/";
        if ($c && preg_match($p, $c, $m)) echo stripcslashes($m[1]);
    ' 2>/dev/null || true)"
    DB_USER="$(APP_DIR="${APP_DIR}" php -r '
        $c = @file_get_contents(getenv("APP_DIR") . "/config/db.php");
        $p = "/" . preg_quote(chr(36) . "user", "/") . "\\s*=\\s*\x27((?:\\\\.|[^\x27])*)\x27/";
        if ($c && preg_match($p, $c, $m)) echo stripcslashes($m[1]);
    ' 2>/dev/null || true)"
fi

echo ""
echo ">>> [1/4] Menghapus konfigurasi Nginx SIARSUK..."
rm -f /etc/nginx/sites-enabled/siarsuk
rm -f /etc/nginx/sites-available/siarsuk

# Kembalikan site default Nginx bila tidak ada site lain yang aktif
if [ -f /etc/nginx/sites-available/default ] && [ -z "$(ls -A /etc/nginx/sites-enabled 2>/dev/null)" ]; then
    ln -sf /etc/nginx/sites-available/default /etc/nginx/sites-enabled/default
fi

if command -v nginx >/dev/null 2>&1; then
    nginx -t && systemctl reload nginx || true
fi

echo ">>> [2/4] Menghapus konfigurasi limit PHP SIARSUK..."
for INI_FILE in /etc/php/*/fpm/conf.d/99-siarsuk.ini /etc/php/*/cli/conf.d/99-siarsuk.ini; do
    if [ -f "${INI_FILE}" ]; then
        rm -f "${INI_FILE}"
    fi
done

if command -v php >/dev/null 2>&1; then
    PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')"
    if systemctl is-active --quiet "php${PHP_VER}-fpm"; then
        systemctl reload "php${PHP_VER}-fpm" || true
    fi
fi

# Opsional tutup rule UFW jika memakai port khusus selain 80
if [ -n "${WEB_PORT}" ] && [ "${WEB_PORT}" != "80" ] && command -v ufw >/dev/null 2>&1 && ufw status | grep -q "Status: active"; then
    read -rp "Tutup port ${WEB_PORT}/tcp di firewall UFW? [y/N]: " CLOSE_UFW
    if [[ "${CLOSE_UFW}" =~ ^[Yy]$ ]]; then
        ufw delete allow "${WEB_PORT}/tcp" >/dev/null || true
    fi
fi

echo ">>> [3/4] Penghapusan Database MariaDB (Opsional)..."
read -rp "Hapus database dan user MariaDB SIARSUK? (PERINGATAN: seluruh data surat akan hilang!) [y/N]: " DROP_DB
if [[ "${DROP_DB}" =~ ^[Yy]$ ]]; then
    if [ -z "${DB_NAME}" ]; then
        read -rp "Nama Database MariaDB yang akan dihapus [siarsuk]: " DB_NAME
        DB_NAME="${DB_NAME:-siarsuk}"
    fi
    if [ -z "${DB_USER}" ]; then
        read -rp "Username Database MariaDB yang akan dihapus [siarsuk_user]: " DB_USER
        DB_USER="${DB_USER:-siarsuk_user}"
    fi

    DB_NAME_ESC="${DB_NAME//\`/}"
    DB_USER_ESC="${DB_USER//\'/\'\'}"

    mariadb <<SQL
DROP DATABASE IF EXISTS \`${DB_NAME_ESC}\`;
DROP USER IF EXISTS '${DB_USER_ESC}'@'localhost';
FLUSH PRIVILEGES;
SQL
    echo "Database '${DB_NAME_ESC}' dan user '${DB_USER_ESC}' telah dihapus."
else
    echo "Database MariaDB dipertahankan."
fi

echo ">>> [4/4] Pembersihan File Aplikasi..."
echo "Pilih tindakan untuk file aplikasi di ${APP_DIR}:"
echo "  1) Hanya hapus config/db.php (kode & arsip uploads/ tetap aman)"
echo "  2) Hapus config/db.php dan seluruh isi folder uploads/"
echo "  3) Hapus SELURUH folder instalasi (${APP_DIR})"
read -rp "Pilihan [1]: " FILE_CHOICE
FILE_CHOICE="${FILE_CHOICE:-1}"

case "${FILE_CHOICE}" in
    2)
        rm -f "${APP_DIR}/config/db.php"
        find "${APP_DIR}/uploads" -mindepth 1 ! -name '.gitkeep' ! -name '.htaccess' -delete 2>/dev/null || true
        echo "File config/db.php dan seluruh arsip di uploads/ telah dihapus."
        ;;
    3)
        cd /tmp
        rm -rf "${APP_DIR}"
        echo "Seluruh folder ${APP_DIR} telah dihapus."
        ;;
    *)
        rm -f "${APP_DIR}/config/db.php"
        echo "File config/db.php telah dihapus. Kode dan folder uploads/ dipertahankan."
        ;;
esac

echo ""
echo "=================================================="
echo "  Proses Uninstall SIARSUK v1.03 Selesai."
echo "=================================================="
