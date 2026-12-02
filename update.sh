#!/usr/bin/env bash
# ==============================================================================
# SIARSUK - Skrip Update Otomatis dari GitHub untuk Ubuntu Server
# Menarik pembaruan kode dari GitHub tanpa menimpa config/db.php dan arsip uploads/
# Pemakaian:
#   sudo bash update.sh            -> Update ke commit terbaru di branch aktif
#   sudo bash update.sh v1.04      -> Update / pindah ke tag atau branch tertentu
# ==============================================================================
set -euo pipefail

if [ "${EUID}" -ne 0 ]; then
    echo "Harap jalankan skrip ini sebagai root atau dengan sudo:"
    echo "  sudo bash update.sh"
    exit 1
fi

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
TARGET_REF="${1:-}"

if ! command -v git >/dev/null 2>&1; then
    echo "ERROR: Perintah 'git' belum terpasang. Jalankan: sudo apt-get install -y git"
    exit 1
fi

if [ ! -d "${APP_DIR}/.git" ]; then
    echo "ERROR: Folder ${APP_DIR} bukan repository Git (.git tidak ditemukan)."
    echo "Update otomatis hanya bisa dijalankan pada instalasi hasil 'git clone'."
    exit 1
fi

GIT_CMD=(git -C "${APP_DIR}" -c "safe.directory=${APP_DIR}")

get_app_version() {
    if [ -f "${APP_DIR}/includes/app.php" ] && command -v php >/dev/null 2>&1; then
        APP_DIR="${APP_DIR}" php -r '
            $c = @file_get_contents(getenv("APP_DIR") . "/includes/app.php");
            if ($c && preg_match("/define\s*\(\s*\x27APP_VERSION\x27\s*,\s*\x27([^\x27]+)\x27\s*\)/", $c, $m)) {
                echo $m[1];
            }
        ' 2>/dev/null || echo "unknown"
    else
        echo "unknown"
    fi
}

OLD_VERSION="$(get_app_version)"
OLD_COMMIT="$("${GIT_CMD[@]}" rev-parse --short HEAD 2>/dev/null || echo '-')"
CURRENT_BRANCH="$("${GIT_CMD[@]}" rev-parse --abbrev-ref HEAD 2>/dev/null || echo 'HEAD')"

echo "=================================================="
echo "  SIARSUK - Update Aplikasi dari GitHub"
echo "=================================================="
echo "Lokasi aplikasi : ${APP_DIR}"
echo "Versi saat ini  : ${OLD_VERSION} (${OLD_COMMIT}, branch: ${CURRENT_BRANCH})"
if [ -n "${TARGET_REF}" ]; then
    echo "Target update   : ${TARGET_REF}"
fi
echo ""

# 1. Backup database & config/db.php sebelum update
BACKUP_DIR="/var/backups/siarsuk"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

if [ -f "${APP_DIR}/config/db.php" ]; then
    cp "${APP_DIR}/config/db.php" "${BACKUP_DIR}/db.php.${TIMESTAMP}.bak"
    chmod 600 "${BACKUP_DIR}/db.php.${TIMESTAMP}.bak"
    echo ">>> [1/5] Backup config/db.php disimpan ke ${BACKUP_DIR}/db.php.${TIMESTAMP}.bak"

    if command -v mariadb-dump >/dev/null 2>&1 && command -v php >/dev/null 2>&1; then
        DB_NAME="$(APP_DIR="${APP_DIR}" php -r '
            $c = @file_get_contents(getenv("APP_DIR") . "/config/db.php");
            $p = "/" . preg_quote(chr(36) . "db", "/") . "\\s*=\\s*\x27((?:\\\\.|[^\x27])*)\x27/";
            if ($c && preg_match($p, $c, $m)) echo stripcslashes($m[1]);
        ' 2>/dev/null || true)"
        if [ -n "${DB_NAME}" ]; then
            if mariadb-dump "${DB_NAME}" > "${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql" 2>/dev/null; then
                chmod 600 "${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql"
                echo "          Backup database '${DB_NAME}' disimpan ke ${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql"
            else
                rm -f "${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql"
                echo "          [INFO] Backup database otomatis dilewati (tidak bisa akses mariadb-dump tanpa password)."
            fi
        fi
    fi
else
    echo ">>> [1/5] Melewati backup (config/db.php belum ada)."
fi

# 2. Cek perubahan lokal pada file yang dilacak Git
if [ -n "$("${GIT_CMD[@]}" status --porcelain)" ]; then
    echo ""
    echo "[PERINGATAN] Terdeteksi perubahan lokal pada file proyek:"
    "${GIT_CMD[@]}" status --short
    read -rp "Simpan sementara perubahan lokal (git stash) agar update dapat lanjut? [y/N]: " DO_STASH
    if [[ "${DO_STASH}" =~ ^[Yy]$ ]]; then
        "${GIT_CMD[@]}" stash push -m "siarsuk-pre-update-${TIMESTAMP}"
    else
        echo "Update dibatalkan. Rapikan atau commit perubahan lokal terlebih dahulu."
        exit 1
    fi
fi

# 3. Ambil pembaruan dari GitHub
echo ">>> [2/5] Mengambil pembaruan terbaru dari GitHub (origin)..."
"${GIT_CMD[@]}" fetch origin --tags --prune

echo ">>> [3/5] Menerapkan pembaruan kode..."
if [ -n "${TARGET_REF}" ]; then
    "${GIT_CMD[@]}" checkout "${TARGET_REF}"
    if "${GIT_CMD[@]}" show-ref --verify --quiet "refs/remotes/origin/${TARGET_REF}"; then
        "${GIT_CMD[@]}" pull --ff-only origin "${TARGET_REF}"
    fi
else
    if [ "${CURRENT_BRANCH}" = "HEAD" ]; then
        read -rp "Repo sedang dalam posisi tag/detached HEAD. Nama branch tujuan [main]: " TARGET_BRANCH
        TARGET_BRANCH="${TARGET_BRANCH:-main}"
        "${GIT_CMD[@]}" checkout "${TARGET_BRANCH}"
        CURRENT_BRANCH="${TARGET_BRANCH}"
    fi
    "${GIT_CMD[@]}" pull --ff-only origin "${CURRENT_BRANCH}"
fi

# 4. Atur ulang permission penting
echo ">>> [4/5] Memastikan permission uploads/, config/db.php, dan skrip .sh..."
mkdir -p "${APP_DIR}/uploads"
chown -R www-data:www-data "${APP_DIR}/uploads"
chmod -R 755 "${APP_DIR}/uploads"

if [ -f "${APP_DIR}/config/db.php" ]; then
    chown root:www-data "${APP_DIR}/config/db.php"
    chmod 640 "${APP_DIR}/config/db.php"
fi

chmod +x "${APP_DIR}"/*.sh 2>/dev/null || true

# 5. Reload PHP-FPM & Nginx
echo ">>> [5/5] Me-reload PHP-FPM dan Nginx..."
if command -v php >/dev/null 2>&1; then
    PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')"
    if systemctl is-active --quiet "php${PHP_VER}-fpm"; then
        systemctl reload "php${PHP_VER}-fpm"
    fi
fi

if command -v nginx >/dev/null 2>&1 && systemctl is-active --quiet nginx; then
    nginx -t && systemctl reload nginx
fi

NEW_VERSION="$(get_app_version)"
NEW_COMMIT="$("${GIT_CMD[@]}" rev-parse --short HEAD 2>/dev/null || echo '-')"

echo ""
echo "=================================================="
echo "  Update SIARSUK Selesai!"
echo "=================================================="
echo "Versi sebelumnya : ${OLD_VERSION} (${OLD_COMMIT})"
echo "Versi sekarang   : ${NEW_VERSION} (${NEW_COMMIT})"
echo "Folder backup    : ${BACKUP_DIR}"
if [ -d "${APP_DIR}/database/migrations" ]; then
    echo "INFO: Ditemukan folder database/migrations/. Periksa README versi baru bila ada migrasi SQL."
fi
echo "=================================================="
