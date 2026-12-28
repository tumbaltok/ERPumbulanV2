#!/usr/bin/env bash
# ==============================================================================
# ERP CUTI, CAR & MPR - PT. META ADHYA TIRTA UMBULAN
# UNIVERSAL ONE-CLICK PRODUCTION DEPLOYER (WINDOWS EDITION)
# Kompatibel dengan Git Bash / MSYS2, Laragon, XAMPP, dan Windows Server
# Cara menjalankan (via Git Bash / Laragon Terminal): bash DEPLOYwindows.sh
# ==============================================================================
set -e

# 1. Tentukan Direktori Proyek Utama & Helper Konversi Path Windows <-> POSIX
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

to_win_forward() {
    if command -v cygpath >/dev/null 2>&1; then
        cygpath -m "$1"
    elif command -v wslpath >/dev/null 2>&1; then
        wslpath -m "$1"
    else
        printf '%s\n' "$1"
    fi
}

to_win_backslash() {
    if command -v cygpath >/dev/null 2>&1; then
        cygpath -w "$1"
    elif command -v wslpath >/dev/null 2>&1; then
        wslpath -w "$1"
    else
        printf '%s\n' "$1" | sed 's|/|\\|g'
    fi
}

to_posix_path() {
    if command -v cygpath >/dev/null 2>&1; then
        cygpath -u "$1"
    elif command -v wslpath >/dev/null 2>&1; then
        wslpath -u "$1"
    else
        printf '%s\n' "$1"
    fi
}

WIN_APP_DIR="$(to_win_forward "$APP_DIR")"
WIN_APP_DIR_BSLASH="$(to_win_backslash "$APP_DIR")"

export HOME="${HOME:-${USERPROFILE:-$APP_DIR}}"
export COMPOSER_HOME="${COMPOSER_HOME:-$HOME/.composer}"

# Tambahkan lokasi umum Node.js & Composer di Windows ke akhir PATH sebagai fallback
for extra_dir in \
    /c/laragon/bin/nodejs/node-* \
    /d/laragon/bin/nodejs/node-* \
    "/c/Program Files/nodejs" \
    "/c/ProgramData/ComposerSetup/bin" \
    /c/laragon/bin/composer \
    /d/laragon/bin/composer \
    "$HOME/AppData/Roaming/Composer/vendor/bin" \
    "$HOME/AppData/Roaming/npm"; do
    [ -d "$extra_dir" ] && export PATH="$PATH:$extra_dir"
done

echo "=================================================================="
echo "  MEMULAI ONE-CLICK DEPLOYMENT WINDOWS: ERP CUTI, CAR & MPR       "
echo "  Lokasi Proyek: $WIN_APP_DIR_BSLASH                              "
echo "=================================================================="

# 2. Deteksi Interpreter PHP (Minimum PHP 8.3 sesuai composer.json)
is_php_valid() {
    local bin="$1"
    [ -n "$bin" ] && [ -x "$bin" ] || return 1
    local ok
    ok="$("$bin" -r 'echo version_compare(PHP_VERSION, "8.3.0", ">=") ? "1" : "0";' 2>/dev/null | tr -d '\r')"
    [ "$ok" = "1" ]
}

check_php_list() {
    local candidate
    while IFS= read -r candidate; do
        if is_php_valid "$candidate"; then
            printf '%s\n' "$candidate"
            return 0
        fi
    done < <(
        for candidate in "$@"; do
            [ -f "$candidate" ] && printf '%s\n' "$candidate"
        done | sort -Vr
    )
    return 1
}

find_valid_php() {
    local cmd_php
    cmd_php="$(command -v php 2>/dev/null || command -v php.exe 2>/dev/null || true)"
    if is_php_valid "$cmd_php"; then
        printf '%s\n' "$cmd_php"
        return 0
    fi

    # Prioritas Windows: Laragon -> XAMPP -> PHP Standalone / Program Files -> WSL mount
    check_php_list /c/laragon/bin/php/php-*/php.exe /d/laragon/bin/php/php-*/php.exe && return 0
    check_php_list /c/xampp/php/php.exe /d/xampp/php/php.exe && return 0
    check_php_list "/c/Program Files/PHP"*/php.exe /c/php/php.exe /c/tools/php*/php.exe && return 0
    check_php_list /mnt/c/laragon/bin/php/php-*/php.exe && return 0

    return 1
}

PHP_BIN="$(find_valid_php || true)"
if [ -z "$PHP_BIN" ]; then
    echo "[ERROR] PHP 8.3+ tidak ditemukan di PATH maupun folder Laragon/XAMPP."
    echo "Harap install PHP 8.3+ atau aktifkan versi PHP 8.3+ pada Laragon terlebih dahulu."
    exit 1
fi

WIN_PHP_BIN="$(to_win_forward "$PHP_BIN")"
WIN_PHP_BSLASH="$(to_win_backslash "$PHP_BIN")"
PHP_WIN_EXE="$(dirname "$PHP_BIN")/php-win.exe"
if [ -f "$PHP_WIN_EXE" ]; then
    WIN_PHP_SILENT_BSLASH="$(to_win_backslash "$PHP_WIN_EXE")"
else
    WIN_PHP_SILENT_BSLASH="$WIN_PHP_BSLASH"
fi

echo "[PHP] Menggunakan interpreter: $("$PHP_BIN" -v | head -n 1 | tr -d '\r') ($WIN_PHP_BSLASH)"

# Helper aman untuk update/set key pada file .env (mendukung CRLF & baris terkomentar)
set_env_value() {
    local KEY="$1"
    local VALUE="${2%$'\r'}"
    local ESCAPED_VAL
    ESCAPED_VAL="$(printf '%s\n' "$VALUE" | sed -e 's/[\\\/&|]/\\&/g')"

    if grep -qE "^#?[[:space:]]*${KEY}=" "$APP_DIR/.env"; then
        sed -i -E "s|^#?[[:space:]]*${KEY}=.*|${KEY}=${ESCAPED_VAL}|" "$APP_DIR/.env"
    else
        printf '%s=%s\n' "$KEY" "$VALUE" >> "$APP_DIR/.env"
    fi
}

read_env_value() {
    local KEY="$1"
    grep -E "^${KEY}=" "$APP_DIR/.env" 2>/dev/null | head -n 1 | cut -d '=' -f2- | tr -d '"' | tr -d "'" | tr -d '[:space:]\r'
}

# 3. Deteksi Composer yang Selaras dengan PHP_BIN (Auto-install composer.phar bila perlu)
COMPOSER_PHAR=""
CMD_COMPOSER="$(command -v composer 2>/dev/null || true)"
if [ -n "$CMD_COMPOSER" ] && [ -f "$(dirname "$CMD_COMPOSER")/composer.phar" ]; then
    COMPOSER_PHAR="$(dirname "$CMD_COMPOSER")/composer.phar"
elif [ -f "/c/laragon/bin/composer/composer.phar" ]; then
    COMPOSER_PHAR="/c/laragon/bin/composer/composer.phar"
elif [ -f "/d/laragon/bin/composer/composer.phar" ]; then
    COMPOSER_PHAR="/d/laragon/bin/composer/composer.phar"
elif [ -f "/c/ProgramData/ComposerSetup/bin/composer.phar" ]; then
    COMPOSER_PHAR="/c/ProgramData/ComposerSetup/bin/composer.phar"
elif [ -f "$APP_DIR/composer.phar" ]; then
    COMPOSER_PHAR="$APP_DIR/composer.phar"
fi

run_composer() {
    if [ -n "$COMPOSER_PHAR" ]; then
        "$PHP_BIN" "$(to_win_forward "$COMPOSER_PHAR")" "$@"
    elif command -v composer >/dev/null 2>&1; then
        composer "$@"
    elif command -v composer.bat >/dev/null 2>&1; then
        MSYS_NO_PATHCONV=1 cmd.exe //c composer.bat "$@"
    else
        return 1
    fi
}

if [ -z "$COMPOSER_PHAR" ] && ! command -v composer >/dev/null 2>&1 && ! command -v composer.bat >/dev/null 2>&1; then
    echo "[COMPOSER] Mengunduh composer.phar dengan verifikasi SHA-384..."
    EXPECTED_CHECKSUM="$("$PHP_BIN" -r 'copy("https://composer.github.io/installer.sig", "php://stdout");' | tr -d '[:space:]\r')"
    "$PHP_BIN" -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    ACTUAL_CHECKSUM="$("$PHP_BIN" -r "echo hash_file('sha384', 'composer-setup.php');" | tr -d '[:space:]\r')"
    if [ "$EXPECTED_CHECKSUM" != "$ACTUAL_CHECKSUM" ]; then
        echo "[ERROR] Verifikasi checksum installer Composer gagal!"
        rm -f composer-setup.php
        exit 1
    fi
    "$PHP_BIN" composer-setup.php --quiet
    rm -f composer-setup.php
    COMPOSER_PHAR="$APP_DIR/composer.phar"
fi

# Helper NPM & PM2 yang aman di Git Bash / cmd.exe Windows
run_npm() {
    if command -v npm >/dev/null 2>&1; then
        npm "$@"
    elif command -v npm.cmd >/dev/null 2>&1; then
        MSYS_NO_PATHCONV=1 cmd.exe //c npm.cmd "$@"
    else
        return 1
    fi
}

run_pm2() {
    if command -v pm2 >/dev/null 2>&1; then
        pm2 "$@"
    elif command -v pm2.cmd >/dev/null 2>&1; then
        MSYS_NO_PATHCONV=1 cmd.exe //c pm2.cmd "$@"
    else
        return 1
    fi
}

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
        read -r -p "  Nama Database MySQL di Laragon/Server           : " INPUT_DB_NAME
        read -r -p "  Username Database MySQL                         : " INPUT_DB_USER
        read -r -s -p "  Password Database MySQL                         : " INPUT_DB_PASS
        echo ""

        INPUT_APP_URL="${INPUT_APP_URL%$'\r'}"
        INPUT_DB_NAME="${INPUT_DB_NAME%$'\r'}"
        INPUT_DB_USER="${INPUT_DB_USER%$'\r'}"
        INPUT_DB_PASS="${INPUT_DB_PASS%$'\r'}"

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
            "$PHP_BIN" artisan up 2>/dev/null || true
        fi
    fi
}
trap cleanup EXIT ERR

# 6. Mode Pemeliharaan Sementara (Maintenance Mode)
if [ -d "$APP_DIR/vendor" ] && [ -f "$APP_DIR/vendor/autoload.php" ]; then
    BYPASS_SECRET="$("$PHP_BIN" -r 'echo bin2hex(random_bytes(16));' 2>/dev/null | tr -d '\r' || echo "erpumbulan_maint_$(date +%s)")"
    echo "[1/11] Mengaktifkan Mode Pemeliharaan Sementara..."
    echo "Bypass Token: $BYPASS_SECRET"
    "$PHP_BIN" artisan down --render="errors::503" --secret="$BYPASS_SECRET" 2>/dev/null || true
else
    echo "[1/11] Inisialisasi instalasi awal (mode pemeliharaan dilewati)..."
fi

# 7. Tarik Pembaruan Kode Terbaru dari Git (bila direktori .git tersedia & tidak dilewati)
if [ "${SKIP_GIT_PULL:-0}" != "1" ] && [ -d "$APP_DIR/.git" ] && command -v git >/dev/null 2>&1; then
    echo "[2/11] Memeriksa pembaruan kode Git..."
    for safe_path in "$APP_DIR" "$WIN_APP_DIR"; do
        if ! git config --global --get-all safe.directory 2>/dev/null | grep -Fxq "$safe_path"; then
            git config --global --add safe.directory "$safe_path" 2>/dev/null || true
        fi
    done
    CURRENT_BRANCH="$(git rev-parse --abbrev-ref HEAD 2>/dev/null || echo "main")"
    git pull origin "$CURRENT_BRANCH" 2>/dev/null || git pull 2>/dev/null || echo "[INFO] Git pull dilewati atau sudah versi terbaru."
elif [ "${SKIP_GIT_PULL:-0}" = "1" ]; then
    echo "[2/11] Git pull dilewati (sudah ditarik oleh UPDATErepoWindows.sh)."
fi

# 8. Pasang & Perbarui Dependensi PHP (Termasuk DomPDF untuk Cetak PDF Cuti/CAR/MPR)
echo "[3/11] Memasang dependensi PHP (Composer)..."
run_composer install --no-dev --optimize-autoloader --no-interaction

# 9. Pastikan APP_KEY Terbuat
if ! grep -q "^APP_KEY=base64:" "$APP_DIR/.env"; then
    echo "[4/11] Menghasilkan APP_KEY produksi baru..."
    "$PHP_BIN" artisan key:generate --force
else
    echo "[4/11] APP_KEY sudah tersedia."
fi

# 10. Periksa Node.js / NPM & Bangun Asset Frontend (Vite + Tailwind CSS v4)
if command -v npm >/dev/null 2>&1 || command -v npm.cmd >/dev/null 2>&1; then
    if [ -f "$APP_DIR/package.json" ]; then
        echo "[5/11] Membangun asset frontend Vite & Tailwind CSS..."
        run_npm ci 2>/dev/null || run_npm install --no-audit --no-fund
        run_npm run build
    else
        echo "[5/11] Build asset frontend dilewati (package.json tidak ditemukan)."
    fi
else
    echo "[PERINGATAN] Node.js/NPM tidak terdeteksi di Windows PATH maupun Laragon."
    echo "[5/11] Build asset frontend dilewati. Pastikan Node.js terpasang atau folder public/build sudah tersedia."
fi

# 11. Info Sistem Notifikasi Portal Web
echo "[6/11] Notifikasi persetujuan Cuti, CAR & MPR aktif via Database Notifications Portal Web."

# 12. Migrasi Database & Sinkronisasi Awal Hari Libur Nasional
echo "[7/11] Memeriksa koneksi database & menjalankan migrasi..."
DB_CONN_TYPE="$(read_env_value "DB_CONNECTION")"
if [ "$DB_CONN_TYPE" = "sqlite" ]; then
    DB_PATH_VAL="$(read_env_value "DB_DATABASE")"
    if [ -z "$DB_PATH_VAL" ]; then
        DB_POSIX_PATH="$APP_DIR/database/database.sqlite"
    else
        DB_POSIX_PATH="$(to_posix_path "$DB_PATH_VAL")"
    fi
    mkdir -p "$(dirname "$DB_POSIX_PATH")"
    [ -f "$DB_POSIX_PATH" ] || touch "$DB_POSIX_PATH"
fi

"$PHP_BIN" artisan config:clear >/dev/null 2>&1 || true

DB_MIGRATED=false
if "$PHP_BIN" artisan migrate --force; then
    DB_MIGRATED=true
    echo "Database berhasil dimigrasikan (termasuk tabel cache, sessions & data master bawaan)."
    "$PHP_BIN" artisan holidays:sync >/dev/null 2>&1 || true
else
    echo "[PERINGATAN] Migrasi database gagal atau database belum siap."
    echo "Pastikan service MySQL di Laragon/Windows berjalan dan kredensial DB_* di .env sudah benar."
fi

# 13. Symlink Storage / NTFS Directory Junction & Direktori Upload Windows
echo "[8/11] Memastikan Storage Link & direktori upload Windows aktif..."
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

if [ ! -e "$APP_DIR/public/storage" ] && [ ! -L "$APP_DIR/public/storage" ]; then
    "$PHP_BIN" artisan storage:link 2>/dev/null || true
fi

# Fallback NTFS Directory Junction (/J): berjalan di Windows tanpa hak akses Administrator
if [ ! -e "$APP_DIR/public/storage" ] && command -v cmd.exe >/dev/null 2>&1; then
    [ -L "$APP_DIR/public/storage" ] && rm -f "$APP_DIR/public/storage" 2>/dev/null || true
    WIN_PUBLIC_STORAGE="$(to_win_backslash "$APP_DIR/public/storage")"
    WIN_STORAGE_PUBLIC="$(to_win_backslash "$APP_DIR/storage/app/public")"
    MSYS_NO_PATHCONV=1 cmd.exe //c mklink //J "$WIN_PUBLIC_STORAGE" "$WIN_STORAGE_PUBLIC" >/dev/null 2>&1 || true
fi

if [ -e "$APP_DIR/public/storage" ]; then
    echo "Storage link / junction public\\storage aktif."
else
    echo "[PERINGATAN] Gagal membuat public\\storage otomatis. Jalankan manual via Command Prompt:"
    echo "  mklink /J \"$WIN_APP_DIR_BSLASH\\public\\storage\" \"$WIN_APP_DIR_BSLASH\\storage\\app\\public\""
fi

# 14. Menjalankan Background Queue Worker di Windows (PM2 jika tersedia)
echo "[9/11] Memeriksa Laravel Queue Worker untuk Windows..."
WORKER_STARTED=false

if command -v pm2 >/dev/null 2>&1 || command -v pm2.cmd >/dev/null 2>&1; then
    if run_pm2 describe erpumbulan-worker >/dev/null 2>&1; then
        run_pm2 restart erpumbulan-worker
        run_pm2 save >/dev/null 2>&1 || true
        echo "Queue Worker aktif via PM2 (erpumbulan-worker)."
        WORKER_STARTED=true
    else
        run_pm2 start "$WIN_APP_DIR/artisan" --name erpumbulan-worker --interpreter "$WIN_PHP_BIN" -- queue:work database --sleep=3 --tries=3 --max-time=3600 --timeout=90
        run_pm2 save >/dev/null 2>&1 || true
        echo "Queue Worker didaftarkan & dijalankan via PM2 (erpumbulan-worker)."
        WORKER_STARTED=true
    fi
else
    echo "[INFO] PM2 tidak terpasang (aplikasi tetap berjalan karena notifikasi portal tersimpan di database)."
    echo "       Opsional: untuk menjalankan Queue Worker di background Windows, install PM2 atau jalankan:"
    echo "       \"$WIN_PHP_BSLASH\" \"$WIN_APP_DIR_BSLASH\\artisan\" queue:work database --sleep=3 --tries=3 --max-time=3600 --timeout=90"
fi

# 15. Konfigurasi Windows Task Scheduler untuk Laravel Scheduler (pengganti Crontab Linux)
echo "[10/11] Memeriksa Windows Task Scheduler (cuti:reset-tahunan & holidays:sync)..."
SCHEDULER_TASK_NAME="ERPumbulan-Scheduler"
SCHEDULER_READY=false

if command -v schtasks.exe >/dev/null 2>&1; then
    if MSYS_NO_PATHCONV=1 schtasks.exe //Query //TN "$SCHEDULER_TASK_NAME" >/dev/null 2>&1; then
        echo "Windows Task Scheduler '$SCHEDULER_TASK_NAME' sudah terdaftar."
        SCHEDULER_READY=true
    elif MSYS_NO_PATHCONV=1 schtasks.exe //Create //F //SC MINUTE //MO 1 //TN "$SCHEDULER_TASK_NAME" //TR "\"$WIN_PHP_SILENT_BSLASH\" \"$WIN_APP_DIR_BSLASH\\artisan\" schedule:run" >/dev/null 2>&1; then
        echo "Windows Task Scheduler '$SCHEDULER_TASK_NAME' berhasil didaftarkan (setiap 1 menit)."
        SCHEDULER_READY=true
    else
        echo "[INFO] Tidak dapat mendaftarkan Task Scheduler otomatis (memerlukan izin Windows/Admin)."
        echo "       Jalankan manual sebagai Administrator jika perlu jadwal otomatis:"
        echo "       schtasks /Create /F /SC MINUTE /MO 1 /TN \"$SCHEDULER_TASK_NAME\" /TR \"\\\"$WIN_PHP_SILENT_BSLASH\\\" \\\"$WIN_APP_DIR_BSLASH\\artisan\\\" schedule:run\""
    fi
else
    echo "[INFO] Utilitas schtasks.exe tidak tersedia pada shell ini."
fi

# 16. Optimasi Cache Laravel
echo "[11/11] Mengoptimalkan cache konfigurasi, route & view..."
"$PHP_BIN" artisan config:clear >/dev/null 2>&1 || true
"$PHP_BIN" artisan route:clear >/dev/null 2>&1 || true
"$PHP_BIN" artisan view:clear >/dev/null 2>&1 || true
"$PHP_BIN" artisan event:clear >/dev/null 2>&1 || true
if [ "$DB_MIGRATED" = "true" ]; then
    "$PHP_BIN" artisan cache:clear >/dev/null 2>&1 || true
fi
"$PHP_BIN" artisan optimize >/dev/null 2>&1 || true
"$PHP_BIN" artisan view:cache >/dev/null 2>&1 || true

if [ "$DB_MIGRATED" = "true" ]; then
    "$PHP_BIN" artisan queue:restart >/dev/null 2>&1 || true
fi

# 17. Kembalikan Aplikasi ke Status Online
"$PHP_BIN" artisan up 2>/dev/null || true
trap - EXIT ERR

echo ""
echo "=================================================================="
echo "  ONE-CLICK DEPLOYMENT WINDOWS SELESAI & SIAP DIGUNAKAN!          "
echo "=================================================================="
echo "  - Aplikasi Web             : ONLINE (Cuti, CAR & MPR)"
if [ -e "$APP_DIR/public/storage" ]; then
    echo "  - Storage Link             : TERHUBUNG (public\\storage)"
fi
if [ "$SCHEDULER_READY" = "true" ]; then
    echo "  - Windows Task Scheduler   : AKTIF ($SCHEDULER_TASK_NAME)"
fi
if [ "$WORKER_STARTED" = "true" ]; then
    echo "  - Queue Worker             : AKTIF (PM2: erpumbulan-worker)"
fi
echo "------------------------------------------------------------------"
echo "  CATATAN PENTING DEPLOY WINDOWS (LARAGON / IIS / NGINX):"
echo "  1. Pastikan DocumentRoot / Root web server mengarah ke:"
echo "     $WIN_APP_DIR_BSLASH\\public"
echo "     (Di Laragon, klik Stop -> Start All agar vhost ter-refresh)."
echo "  2. Aplikasi tidak menyertakan halaman Register maupun akun seeder."
echo "     Buat akun user langsung melalui database (isi nik & hash password),"
echo "     lalu tetapkan Staff HRD lewat CLI bila diperlukan:"
echo "     \"$WIN_PHP_BSLASH\" \"$WIN_APP_DIR_BSLASH\\artisan\" user:make-hrd NIK_PEGAWAI"
echo "=================================================================="
