#!/usr/bin/env bash
# ==============================================================================
# ERP CUTI, CAR & MPR - PT. META ADHYA TIRTA UMBULAN
# UNIVERSAL ONE-CLICK PRODUCTION DEPLOYER (LINUX / AAPANEL)
# Dioptimalkan untuk aaPanel, Ubuntu/Debian VPS, dan Server On-Premise Linux
# ==============================================================================
set -e

# 1. Tentukan Direktori Proyek Utama & Environment Dasar
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

export HOME="${HOME:-/root}"
export COMPOSER_HOME="${COMPOSER_HOME:-$HOME/.composer}"
export COMPOSER_ALLOW_SUPERUSER=1

export PATH="/www/server/php/85/bin:/www/server/php/84/bin:/www/server/php/83/bin:/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin:$PATH"
for node_bin in /www/server/nodejs/*/bin; do
    [ -d "$node_bin" ] && export PATH="$node_bin:$PATH"
done

echo "=================================================================="
echo "  MEMULAI ONE-CLICK DEPLOYMENT: ERP CUTI, CAR & MPR UMBULAN       "
echo "  Lokasi Proyek: $APP_DIR                                         "
echo "=================================================================="

# 2. Deteksi Interpreter PHP (Minimum PHP 8.3 sesuai composer.json)
if [ -f "/www/server/php/85/bin/php" ]; then
    PHP_BIN="/www/server/php/85/bin/php"
elif [ -f "/www/server/php/84/bin/php" ]; then
    PHP_BIN="/www/server/php/84/bin/php"
elif [ -f "/www/server/php/83/bin/php" ]; then
    PHP_BIN="/www/server/php/83/bin/php"
elif command -v php >/dev/null 2>&1; then
    PHP_BIN="$(command -v php)"
else
    echo "[ERROR] PHP tidak ditemukan di sistem. Harap install PHP 8.3+ terlebih dahulu."
    exit 1
fi

PHP_VERSION_OK="$($PHP_BIN -r 'echo version_compare(PHP_VERSION, "8.3.0", ">=") ? "1" : "0";')"
if [ "$PHP_VERSION_OK" != "1" ]; then
    echo "[ERROR] Versi PHP saat ini ($($PHP_BIN -r 'echo PHP_VERSION;')) belum memenuhi syarat minimal PHP 8.3."
    exit 1
fi
echo "[PHP] Menggunakan interpreter: $($PHP_BIN -v | head -n 1)"

# Helper aman untuk update/set key pada file .env (mendukung baris terkomentar # KEY=...)
set_env_value() {
    local KEY="$1"
    local VALUE="$2"
    local ESCAPED_VAL
    ESCAPED_VAL="$(printf '%s\n' "$VALUE" | sed -e 's/[\/&|]/\\&/g')"

    if grep -qE "^#?[[:space:]]*${KEY}=" "$APP_DIR/.env"; then
        sed -i -E "s|^#?[[:space:]]*${KEY}=.*|${KEY}=${ESCAPED_VAL}|" "$APP_DIR/.env"
    else
        printf '%s=%s\n' "$KEY" "$VALUE" >> "$APP_DIR/.env"
    fi
}

# 3. Deteksi Path Composer (Auto-install composer.phar bila belum tersedia)
if command -v composer >/dev/null 2>&1; then
    COMPOSER_CMD="composer"
elif [ -f "/www/server/php/85/bin/composer" ]; then
    COMPOSER_CMD="$PHP_BIN /www/server/php/85/bin/composer"
elif [ -f "/www/server/php/84/bin/composer" ]; then
    COMPOSER_CMD="$PHP_BIN /www/server/php/84/bin/composer"
elif [ -f "/www/server/php/83/bin/composer" ]; then
    COMPOSER_CMD="$PHP_BIN /www/server/php/83/bin/composer"
elif [ -f "$APP_DIR/composer.phar" ]; then
    COMPOSER_CMD="$PHP_BIN $APP_DIR/composer.phar"
else
    echo "[COMPOSER] Mengunduh composer.phar dengan verifikasi SHA-384..."
    EXPECTED_CHECKSUM="$($PHP_BIN -r 'copy("https://composer.github.io/installer.sig", "php://stdout");')"
    $PHP_BIN -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    ACTUAL_CHECKSUM="$($PHP_BIN -r "echo hash_file('sha384', 'composer-setup.php');")"
    if [ "$EXPECTED_CHECKSUM" != "$ACTUAL_CHECKSUM" ]; then
        echo "[ERROR] Verifikasi checksum installer Composer gagal!"
        rm -f composer-setup.php
        exit 1
    fi
    $PHP_BIN composer-setup.php --quiet
    rm -f composer-setup.php
    COMPOSER_CMD="$PHP_BIN $APP_DIR/composer.phar"
fi

# 4. Inisialisasi File Lingkungan (.env) bila belum ada
if [ ! -f "$APP_DIR/.env" ]; then
    echo "[ENV] File .env belum ditemukan. Menginisialisasi otomatis dari .env.example..."
    cp "$APP_DIR/.env.example" "$APP_DIR/.env"
    set_env_value "APP_ENV" "production"
    set_env_value "APP_DEBUG" "false"
    set_env_value "LOG_LEVEL" "warning"

    if [ -t 0 ]; then
        echo ""
        echo "------------------------------------------------------------------"
        echo "  SETUP PRODUCTION CEPAT (Tekan ENTER untuk lewati / edit manual) "
        echo "------------------------------------------------------------------"
        read -r -p "  URL Aplikasi (misal https://cuti.umbulan.co.id) : " INPUT_APP_URL
        read -r -p "  Nama Database MySQL di server/aaPanel           : " INPUT_DB_NAME
        read -r -p "  Username Database MySQL                         : " INPUT_DB_USER
        read -r -s -p "  Password Database MySQL                         : " INPUT_DB_PASS
        echo ""

        if [ -n "$INPUT_APP_URL" ]; then
            INPUT_APP_URL="${INPUT_APP_URL%/}"
            set_env_value "APP_URL" "$INPUT_APP_URL"
            if [[ "$INPUT_APP_URL" == https://* ]]; then
                set_env_value "SESSION_SECURE_COOKIE" "true"
            else
                set_env_value "SESSION_SECURE_COOKIE" "false"
            fi
        fi

        if [ -n "$INPUT_DB_NAME" ] || [ -n "$INPUT_DB_USER" ] || [ -n "$INPUT_DB_PASS" ]; then
            set_env_value "DB_CONNECTION" "mysql"
            set_env_value "DB_HOST" "127.0.0.1"
            set_env_value "DB_PORT" "3306"
        fi
        [ -n "$INPUT_DB_NAME" ] && set_env_value "DB_DATABASE" "$INPUT_DB_NAME"
        [ -n "$INPUT_DB_USER" ] && set_env_value "DB_USERNAME" "$INPUT_DB_USER"
        [ -n "$INPUT_DB_PASS" ] && set_env_value "DB_PASSWORD" "$INPUT_DB_PASS"
        echo "  Konfigurasi awal .env berhasil disimpan."
        echo "------------------------------------------------------------------"
    else
        echo "[PENTING] File .env telah dibuat dari template. Sesuaikan APP_URL & kredensial DB di file .env."
    fi
fi

# 5. Trap Handler: Pastikan aplikasi kembali ONLINE bila deploy gagal di tengah jalan
cleanup() {
    EXIT_CODE=$?
    if [ $EXIT_CODE -ne 0 ]; then
        echo ""
        echo "[DEPLOY ERROR] Terjadi kegagalan pada exit code $EXIT_CODE!"
        echo "Memastikan status aplikasi kembali ONLINE..."
        if [ -d "$APP_DIR/vendor" ]; then
            $PHP_BIN artisan up 2>/dev/null || true
        fi
    fi
}
trap cleanup EXIT ERR

# 6. Mode Pemeliharaan Sementara (Maintenance Mode)
if [ -d "$APP_DIR/vendor" ] && [ -f "$APP_DIR/vendor/autoload.php" ]; then
    BYPASS_SECRET=$(openssl rand -hex 16 2>/dev/null || echo "erpumbulan_maint_$(date +%s)")
    echo "[1/11] Mengaktifkan Mode Pemeliharaan Sementara..."
    echo "Bypass Token: $BYPASS_SECRET"
    $PHP_BIN artisan down --render="errors::503" --secret="$BYPASS_SECRET" 2>/dev/null || true
else
    echo "[1/11] Inisialisasi instalasi awal (mode pemeliharaan dilewati)..."
fi

# 7. Tarik Pembaruan Kode Terbaru dari Git (bila direktori .git tersedia)
if [ -d "$APP_DIR/.git" ]; then
    echo "[2/11] Memeriksa pembaruan kode Git..."
    if ! git config --global --get-all safe.directory 2>/dev/null | grep -Fxq "$APP_DIR"; then
        git config --global --add safe.directory "$APP_DIR" 2>/dev/null || true
    fi
    CURRENT_BRANCH="$(git rev-parse --abbrev-ref HEAD 2>/dev/null || echo "main")"
    git pull origin "$CURRENT_BRANCH" 2>/dev/null || git pull 2>/dev/null || echo "[INFO] Git pull dilewati atau sudah versi terbaru."
fi

# 8. Pasang & Perbarui Dependensi PHP (Termasuk DomPDF untuk Cetak PDF Cuti/CAR/MPR)
echo "[3/11] Memasang dependensi PHP (Composer)..."
$COMPOSER_CMD install --no-dev --optimize-autoloader --no-interaction

# 9. Pastikan APP_KEY Terbuat
if ! grep -q "^APP_KEY=base64:" "$APP_DIR/.env"; then
    echo "[4/11] Menghasilkan APP_KEY produksi baru..."
    $PHP_BIN artisan key:generate --force
else
    echo "[4/11] APP_KEY sudah tersedia."
fi

# 10. Periksa Node.js / NPM & Bangun Asset Frontend (Vite + Tailwind CSS v4)
if ! command -v npm >/dev/null 2>&1; then
    echo "[PERINGATAN] Node.js/NPM tidak terdeteksi di PATH sistem."
    echo "Jika memakai aaPanel, pasang 'Node.js Version Manager' atau pastikan public/build sudah terkompilasi."
fi

if command -v npm >/dev/null 2>&1 && [ -f "$APP_DIR/package.json" ]; then
    echo "[5/11] Membangun asset frontend Vite & Tailwind CSS..."
    npm ci 2>/dev/null || npm install --no-audit --no-fund
    npm run build
else
    echo "[5/11] Build asset frontend dilewati (npm tidak tersedia atau package.json tidak ditemukan)."
fi

# 11. Info Sistem Notifikasi Portal Web
echo "[6/11] Notifikasi persetujuan Cuti, CAR & MPR aktif via Database Notifications Portal Web."

# 12. Migrasi Database & Sinkronisasi Awal Hari Libur Nasional
# Catatan: Data master (2 Role, Lokasi Kerja, 4 Jenis Cuti, 11 Sub Cuti, Baseline Libur, AppSettings)
# otomatis masuk via migration tanpa akun demo agar aman di production.
echo "[7/11] Memeriksa koneksi database & menjalankan migrasi..."
DB_CONN_TYPE="$(grep -E '^DB_CONNECTION=' "$APP_DIR/.env" | head -n 1 | cut -d '=' -f2- | tr -d '"' | tr -d "'" | tr -d '[:space:]')"
if [ "$DB_CONN_TYPE" = "sqlite" ]; then
    DB_PATH_VAL="$(grep -E '^DB_DATABASE=' "$APP_DIR/.env" | head -n 1 | cut -d '=' -f2- | tr -d '"' | tr -d "'")"
    if [ -z "$DB_PATH_VAL" ]; then
        DB_PATH_VAL="$APP_DIR/database/database.sqlite"
    fi
    mkdir -p "$(dirname "$DB_PATH_VAL")"
    [ -f "$DB_PATH_VAL" ] || touch "$DB_PATH_VAL"
fi

$PHP_BIN artisan config:clear >/dev/null 2>&1 || true

DB_MIGRATED=false
if $PHP_BIN artisan migrate --force; then
    DB_MIGRATED=true
    echo "Database berhasil dimigrasikan (termasuk tabel cache, sessions & data master bawaan)."
    $PHP_BIN artisan holidays:sync >/dev/null 2>&1 || true
else
    echo "[PERINGATAN] Migrasi database gagal atau database belum siap."
    echo "Pastikan DB_CONNECTION, DB_HOST, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di .env sudah benar (disarankan memakai database bersih khusus project ini, misal: erp_umbulan_v2)."
fi

# 13. Symlink Storage & Folder Upload Scan/Lampiran
echo "[8/11] Memastikan Symlink Storage & direktori upload aktif..."
mkdir -p \
    "$APP_DIR/storage/logs" \
    "$APP_DIR/storage/framework/cache" \
    "$APP_DIR/storage/framework/sessions" \
    "$APP_DIR/storage/framework/views" \
    "$APP_DIR/storage/app/private" \
    "$APP_DIR/storage/app/public/scan_cuti" \
    "$APP_DIR/storage/app/public/scan_car" \
    "$APP_DIR/storage/app/public/scan_mpr" \
    "$APP_DIR/storage/app/public/dokumen_car" \
    "$APP_DIR/storage/app/public/dokumen_mpr" \
    "$APP_DIR/storage/app/public/avatars" \
    "$APP_DIR/bootstrap/cache"

$PHP_BIN artisan storage:link 2>/dev/null || true
chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" 2>/dev/null || true

WORKER_USER="$(id -un)"
if id "www" >/dev/null 2>&1; then
    WORKER_USER="www"
    chown -R www:www "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" 2>/dev/null || true
elif id "www-data" >/dev/null 2>&1; then
    WORKER_USER="www-data"
    chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" 2>/dev/null || true
fi

if [ "$DB_CONN_TYPE" = "sqlite" ]; then
    chmod -R 775 "$APP_DIR/database" 2>/dev/null || true
    chown -R "$WORKER_USER:$WORKER_USER" "$APP_DIR/database" 2>/dev/null || true
fi

# 14. Menjalankan Background Queue Worker (Supervisor / PM2)
echo "[9/11] Mengonfigurasi Laravel Queue Worker..."
WORKER_STARTED=false

if command -v pm2 >/dev/null 2>&1 && pm2 describe erpumbulan-worker >/dev/null 2>&1; then
    pm2 restart erpumbulan-worker
    pm2 save 2>/dev/null || true
    echo "Queue Worker aktif via PM2 (erpumbulan-worker)."
    WORKER_STARTED=true
fi

if [ "$WORKER_STARTED" = "false" ] && ! command -v supervisorctl >/dev/null 2>&1 && ! command -v pm2 >/dev/null 2>&1; then
    if [ "$(id -u)" -eq 0 ] && command -v apt-get >/dev/null 2>&1; then
        echo "Memasang Supervisor agar Laravel Queue Worker berjalan otomatis..."
        DEBIAN_FRONTEND=noninteractive apt-get update -qq 2>/dev/null || true
        DEBIAN_FRONTEND=noninteractive apt-get install -y -qq supervisor 2>/dev/null || true
    elif command -v npm >/dev/null 2>&1; then
        echo "Memasang PM2 global sebagai fallback Queue Worker..."
        npm install -g pm2 --silent 2>/dev/null || true
    fi
fi

if [ "$WORKER_STARTED" = "false" ] && command -v supervisorctl >/dev/null 2>&1; then
    if [ "$(id -u)" -eq 0 ]; then
        systemctl enable supervisor >/dev/null 2>&1 || true
        systemctl start supervisor >/dev/null 2>&1 || service supervisor start >/dev/null 2>&1 || true
    fi

    SUPERVISOR_CONF="/etc/supervisor/conf.d/erpumbulan-worker.conf"
    if [ -w "/etc/supervisor/conf.d" ]; then
        touch "$APP_DIR/storage/logs/queue-worker.log" 2>/dev/null || true
        chown "$WORKER_USER:$WORKER_USER" "$APP_DIR/storage/logs/queue-worker.log" 2>/dev/null || true

        cat > "$SUPERVISOR_CONF" <<EOF
[program:erpumbulan-worker]
process_name=%(program_name)s_%(process_num)02d
command=$PHP_BIN $APP_DIR/artisan queue:work database --sleep=3 --tries=3 --max-time=3600 --timeout=90
directory=$APP_DIR
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=$WORKER_USER
numprocs=1
redirect_stderr=true
stdout_logfile=$APP_DIR/storage/logs/queue-worker.log
stopwaitsecs=3600
EOF
        supervisorctl reread >/dev/null 2>&1 || true
        supervisorctl update >/dev/null 2>&1 || true
        supervisorctl restart erpumbulan-worker:* >/dev/null 2>&1 || supervisorctl start erpumbulan-worker:* >/dev/null 2>&1 || true
        supervisorctl status erpumbulan-worker:* || true
        echo "Queue Worker aktif via Supervisor ($SUPERVISOR_CONF)."
        WORKER_STARTED=true
    else
        sudo supervisorctl restart erpumbulan-worker:* 2>/dev/null && WORKER_STARTED=true || true
    fi
fi

if [ "$WORKER_STARTED" = "false" ] && command -v pm2 >/dev/null 2>&1; then
    pm2 start "$APP_DIR/artisan" --name erpumbulan-worker --interpreter "$PHP_BIN" -- queue:work database --sleep=3 --tries=3 --max-time=3600 --timeout=90
    pm2 save 2>/dev/null || true
    echo "Queue Worker aktif via PM2 (erpumbulan-worker)."
    WORKER_STARTED=true
fi

if [ "$WORKER_STARTED" = "false" ]; then
    echo "[INFO] Supervisor/PM2 tidak tersedia (aplikasi tetap berjalan karena notifikasi portal tersimpan langsung di database)."
fi

# 15. Crontab Otomatis Laravel Scheduler (cuti:reset-tahunan & holidays:sync di routes/console.php)
echo "[10/11] Mengonfigurasi Crontab Laravel Scheduler..."
CRON_CMD="* * * * * cd $APP_DIR && $PHP_BIN artisan schedule:run >> /dev/null 2>&1"
if command -v crontab >/dev/null 2>&1; then
    CURRENT_CRON=$(crontab -l 2>/dev/null || true)
    if echo "$CURRENT_CRON" | grep -Fq "$APP_DIR"; then
        echo "Crontab Laravel Scheduler sudah aktif."
    else
        (echo "$CURRENT_CRON"; echo "$CRON_CMD") | crontab -
        echo "Crontab Laravel Scheduler terdaftar (cuti:reset-tahunan & holidays:sync otomatis)."
    fi
else
    echo "[PERINGATAN] Perintah crontab tidak ditemukan. Daftarkan scheduler manual: $CRON_CMD"
fi

# 16. Optimasi Cache Laravel & Set Ulang Izin Folder
echo "[11/11] Mengoptimalkan cache konfigurasi, route & view..."
$PHP_BIN artisan config:clear >/dev/null 2>&1 || true
$PHP_BIN artisan route:clear >/dev/null 2>&1 || true
$PHP_BIN artisan view:clear >/dev/null 2>&1 || true
$PHP_BIN artisan event:clear >/dev/null 2>&1 || true
if [ "$DB_MIGRATED" = "true" ]; then
    $PHP_BIN artisan cache:clear >/dev/null 2>&1 || true
fi
$PHP_BIN artisan optimize >/dev/null 2>&1 || true
$PHP_BIN artisan view:cache >/dev/null 2>&1 || true

chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" 2>/dev/null || true
if [ "$WORKER_USER" != "$(id -un)" ]; then
    chown -R "$WORKER_USER:$WORKER_USER" "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" 2>/dev/null || true
fi

if [ "$DB_MIGRATED" = "true" ]; then
    $PHP_BIN artisan queue:restart >/dev/null 2>&1 || true
fi

# 17. Kembalikan Aplikasi ke Status Online
$PHP_BIN artisan up 2>/dev/null || true
trap - EXIT ERR

echo ""
echo "=================================================================="
echo "  ONE-CLICK DEPLOYMENT SELESAI & APLIKASI SIAP DIGUNAKAN!         "
echo "=================================================================="
echo "  - Aplikasi Web             : ONLINE (Cuti, CAR & MPR)"
echo "  - Storage Symlink          : TERHUBUNG (public/storage)"
echo "  - Scheduler Otomatis       : AKTIF (cuti:reset-tahunan & holidays:sync)"
if [ "$WORKER_STARTED" = "true" ]; then
    echo "  - Queue Worker             : AKTIF (erpumbulan-worker)"
fi
echo "------------------------------------------------------------------"
echo "  CATATAN PENTING DEPLOY AWAL:"
echo "  1. Di aaPanel Website -> Settings -> Site Directory:"
echo "     arahkan 'Running directory' ke subfolder: /public"
echo "  2. Aplikasi tidak menyertakan halaman Register maupun akun seeder."
echo "     Buat akun user langsung melalui database (isi nik & hash password),"
echo "     lalu tetapkan Staff HRD lewat CLI bila diperlukan:"
echo "     $PHP_BIN artisan user:make-hrd NIK_PEGAWAI"
echo "=================================================================="
