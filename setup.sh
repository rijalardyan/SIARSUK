#!/usr/bin/env bash
# ==============================================================================
# SIARSUK v1.02 - Skrip Instalasi Otomatis untuk Ubuntu Server (20.04/22.04/24.04)
# Menjalankan aplikasi standalone dengan Nginx/Apache + PHP + MariaDB (tanpa phpMyAdmin)
# ==============================================================================
set -euo pipefail

if [ "${EUID}" -ne 0 ]; then
    echo "Harap jalankan skrip ini sebagai root atau dengan sudo:"
    echo "  sudo bash setup.sh"
    exit 1
fi

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

echo "=================================================="
echo "  SIARSUK v1.02 - Installer Ubuntu Server"
echo "=================================================="
echo "Lokasi aplikasi: ${APP_DIR}"
echo ""

# 1. Input Konfigurasi
echo "Pilih Web Server:"
echo "  1) Nginx + PHP-FPM (Direkomendasikan - lebih ringan)"
echo "  2) Apache2 + mod_php"
read -rp "Pilihan [1]: " WEB_CHOICE
WEB_CHOICE="${WEB_CHOICE:-1}"

read -rp "Nama Instansi [Instansi / Sekolah]: " APP_INSTANSI
APP_INSTANSI="${APP_INSTANSI:-Instansi / Sekolah}"

read -rp "Server Name / Domain (isi _ untuk semua IP/domain) [_]: " SERVER_NAME
SERVER_NAME="${SERVER_NAME:-_}"

read -rp "Port Web Server (contoh: 80, atau 8780 jika berdampingan dgn web lain) [80]: " WEB_PORT
WEB_PORT="${WEB_PORT:-80}"
if ! [[ "${WEB_PORT}" =~ ^[0-9]+$ ]] || [ "${WEB_PORT}" -lt 1 ] || [ "${WEB_PORT}" -gt 65535 ]; then
    echo "Port tidak valid: ${WEB_PORT}"
    exit 1
fi

read -rp "Nama Database MariaDB [siarsuk]: " DB_NAME
DB_NAME="${DB_NAME:-siarsuk}"

read -rp "Username Database MariaDB [siarsuk_user]: " DB_USER
DB_USER="${DB_USER:-siarsuk_user}"

DEFAULT_DB_PASS="$(tr -dc 'A-Za-z0-9' </dev/urandom | head -c 16 || echo 'SiarsukDb2026')"
read -rp "Password Database MariaDB [auto-generate]: " DB_PASS
DB_PASS="${DB_PASS:-$DEFAULT_DB_PASS}"

read -rp "Username Admin TU awal [admin]: " ADMIN_USER
ADMIN_USER="${ADMIN_USER:-admin}"

read -rp "Password Admin TU awal [admin123]: " ADMIN_PASS
ADMIN_PASS="${ADMIN_PASS:-admin123}"

echo ""
echo ">>> [1/6] Memperbarui indeks paket & menginstal dependensi..."
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq

COMMON_PKGS=(mariadb-server php-cli php-mysql php-mbstring php-fileinfo)
if [ "${WEB_CHOICE}" = "2" ]; then
    apt-get install -y "${COMMON_PKGS[@]}" apache2 libapache2-mod-php
else
    apt-get install -y "${COMMON_PKGS[@]}" nginx php-fpm
fi

echo ">>> [2/6] Menyalakan layanan MariaDB..."
systemctl enable --now mariadb

echo ">>> [3/6] Membuat database dan user MariaDB..."
DB_NAME_ESC="${DB_NAME//\`/}"
DB_USER_ESC="${DB_USER//\'/\'\'}"
DB_PASS_ESC="${DB_PASS//\'/\'\'}"

mariadb <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME_ESC}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER_ESC}'@'localhost' IDENTIFIED BY '${DB_PASS_ESC}';
ALTER USER '${DB_USER_ESC}'@'localhost' IDENTIFIED BY '${DB_PASS_ESC}';
GRANT ALL PRIVILEGES ON \`${DB_NAME_ESC}\`.* TO '${DB_USER_ESC}'@'localhost';
FLUSH PRIVILEGES;
SQL

echo ">>> [4/6] Mengimpor skema database & membuat akun Admin TU awal..."
mariadb "${DB_NAME_ESC}" < "${APP_DIR}/database/siarsuk.sql"

# Buat config/db.php secara aman menggunakan PHP
APP_INSTANSI="${APP_INSTANSI}" DB_USER="${DB_USER}" DB_PASS="${DB_PASS}" DB_NAME="${DB_NAME_ESC}" APP_DIR="${APP_DIR}" \
php -r '
$content = "<?php\n"
    . "// config/db.php (dibuat otomatis oleh setup.sh)\n\n"
    . "define(\x27APP_INSTANSI\x27, " . var_export(getenv("APP_INSTANSI"), true) . ");\n"
    . "define(\x27BASE_URL\x27, \x27\x27);\n\n"
    . "\$host = \x27localhost\x27;\n"
    . "\$user = " . var_export(getenv("DB_USER"), true) . ";\n"
    . "\$pass = " . var_export(getenv("DB_PASS"), true) . ";\n"
    . "\$db   = " . var_export(getenv("DB_NAME"), true) . ";\n\n"
    . "mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);\n\n"
    . "try {\n"
    . "    \$conn = new mysqli(\$host, \$user, \$pass, \$db);\n"
    . "    \$conn->set_charset(\x27utf8mb4\x27);\n"
    . "} catch (mysqli_sql_exception \$e) {\n"
    . "    http_response_code(500);\n"
    . "    die(\x27Koneksi database gagal. Periksa konfigurasi di config/db.php.\x27);\n"
    . "}\n\n"
    . "date_default_timezone_set(\x27Asia/Jakarta\x27);\n";
file_put_contents(getenv("APP_DIR") . "/config/db.php", $content);
'

chown root:www-data "${APP_DIR}/config/db.php"
chmod 640 "${APP_DIR}/config/db.php"

# Buat/perbarui user admin_tu pertama menggunakan prepared statement
ADMIN_USER="${ADMIN_USER}" ADMIN_PASS="${ADMIN_PASS}" APP_DIR="${APP_DIR}" \
php -r '
require getenv("APP_DIR") . "/config/db.php";
$username = getenv("ADMIN_USER");
$hash = password_hash(getenv("ADMIN_PASS"), PASSWORD_DEFAULT);
$nama = "Administrator TU";
$role = "admin_tu";
$stmt = $conn->prepare(
    "INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE password = VALUES(password), role = VALUES(role)"
);
$stmt->bind_param("ssss", $nama, $username, $hash, $role);
$stmt->execute();
'

echo ">>> [5/6] Mengatur permission folder uploads/ dan limit PHP..."
mkdir -p "${APP_DIR}/uploads"
chown -R www-data:www-data "${APP_DIR}/uploads"
chmod -R 755 "${APP_DIR}/uploads"

PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')"
for SAPI in fpm apache2 cli; do
    if [ -d "/etc/php/${PHP_VER}/${SAPI}/conf.d" ]; then
        cat > "/etc/php/${PHP_VER}/${SAPI}/conf.d/99-siarsuk.ini" <<INI
upload_max_filesize = 10M
post_max_size = 12M
INI
    fi
done

echo ">>> [6/6] Mengonfigurasi Web Server (port ${WEB_PORT})..."
if [ "${WEB_CHOICE}" = "2" ]; then
    a2enmod rewrite >/dev/null
    if [ "${WEB_PORT}" != "80" ] && ! grep -Eq "^[[:space:]]*Listen[[:space:]]+${WEB_PORT}\b" /etc/apache2/ports.conf; then
        echo "Listen ${WEB_PORT}" >> /etc/apache2/ports.conf
    fi
    cat > /etc/apache2/sites-available/siarsuk.conf <<APACHE
<VirtualHost *:${WEB_PORT}>
    ServerName ${SERVER_NAME}
    DocumentRoot ${APP_DIR}

    <Directory ${APP_DIR}>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <DirectoryMatch "^${APP_DIR}/(config|database|includes)">
        Require all denied
    </DirectoryMatch>

    <FilesMatch "^\.">
        Require all denied
    </FilesMatch>

    ErrorLog \${APACHE_LOG_DIR}/siarsuk_error.log
    CustomLog \${APACHE_LOG_DIR}/siarsuk_access.log combined
</VirtualHost>
APACHE

    if [ "${WEB_PORT}" = "80" ]; then
        a2dissite 000-default.conf >/dev/null 2>&1 || true
    fi
    a2ensite siarsuk.conf >/dev/null
    apache2ctl configtest
    systemctl reload apache2
else
    PHP_SOCK="$(find /run/php -maxdepth 1 -name "php${PHP_VER}-fpm.sock" 2>/dev/null | head -n 1)"
    if [ -z "${PHP_SOCK}" ]; then
        PHP_SOCK="/run/php/php${PHP_VER}-fpm.sock"
    fi

    cat > /etc/nginx/sites-available/siarsuk <<NGINX
server {
    listen ${WEB_PORT};
    server_name ${SERVER_NAME};
    root ${APP_DIR};
    index index.php;

    client_max_body_size 10M;

    # Blokir akses langsung ke folder sensitif & file tersembunyi
    location ~* ^/(config|database|includes)/ {
        deny all;
        return 403;
    }

    location ~ /\.(?!well-known) {
        deny all;
        return 403;
    }

    location ~* /(setup\.sh|README\.md)$ {
        deny all;
        return 403;
    }

    # Blokir eksekusi PHP di dalam folder uploads
    location ~* ^/uploads/.*\.php$ {
        deny all;
        return 403;
    }

    location / {
        try_files \$uri \$uri/ =404;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:${PHP_SOCK};
    }
}
NGINX

    if [ "${WEB_PORT}" = "80" ]; then
        rm -f /etc/nginx/sites-enabled/default
    fi
    ln -sf /etc/nginx/sites-available/siarsuk /etc/nginx/sites-enabled/siarsuk
    nginx -t
    systemctl enable --now "php${PHP_VER}-fpm"
    systemctl reload "php${PHP_VER}-fpm"
    systemctl reload nginx
fi

if command -v ufw >/dev/null 2>&1 && ufw status | grep -q "Status: active"; then
    ufw allow "${WEB_PORT}/tcp" >/dev/null || true
fi

PORT_SUFFIX=""
if [ "${WEB_PORT}" != "80" ]; then
    PORT_SUFFIX=":${WEB_PORT}"
fi

echo ""
echo "=================================================="
echo "  Instalasi SIARSUK v1.02 Selesai!"
echo "=================================================="
echo "Akses aplikasi   : http://<IP-SERVER-UBUNTU>${PORT_SUFFIX}/"
echo "Username Admin   : ${ADMIN_USER}"
echo "Password Admin   : ${ADMIN_PASS}"
echo "Database         : ${DB_NAME_ESC} (user: ${DB_USER})"
echo ""
echo "PENTING: Segera login dan ubah password admin melalui menu Kelola User!"
echo "=================================================="
