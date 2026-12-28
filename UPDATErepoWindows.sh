#!/usr/bin/env bash
# ==============================================================================
# ERP CUTI, CAR & MPR - PT. META ADHYA TIRTA UMBULAN
# MANUAL REPO UPDATER & RE-DEPLOYER (WINDOWS EDITION)
# Pengganti webhook otomatis aaPanel untuk dijalankan secara manual di Windows:
#   - Menarik perubahan kode terbaru dari remote Git (git pull --ff-only)
#   - Jika ada pembaruan commit (atau dipicu dengan --force), otomatis
#     menjalankan DEPLOYwindows.sh (Composer, Vite Build, Migrate, Cache)
# Cara menjalankan (via Git Bash / Terminal Laragon):
#   bash UPDATErepoWindows.sh           (pull + deploy bila ada commit baru)
#   bash UPDATErepoWindows.sh --force   (pull + paksa jalankan DEPLOYwindows.sh)
#   bash UPDATErepoWindows.sh --pull-only (hanya git pull tanpa DEPLOYwindows.sh)
# ==============================================================================
set -e

FORCE_DEPLOY=false
PULL_ONLY=false

for arg in "$@"; do
    case "$arg" in
        --force|-f)
            FORCE_DEPLOY=true
            ;;
        --pull-only|-p)
            PULL_ONLY=true
            ;;
        --help|-h)
            echo "Penggunaan: bash UPDATErepoWindows.sh [--force | --pull-only]"
            echo "  (tanpa argumen) : git pull, lalu jalankan DEPLOYwindows.sh jika ada perubahan baru."
            echo "  --force, -f     : tetap jalankan DEPLOYwindows.sh walau repo sudah versi terbaru."
            echo "  --pull-only, -p : hanya jalankan git pull tanpa menjalankan DEPLOYwindows.sh."
            exit 0
            ;;
        *)
            echo "[ERROR] Opsi tidak dikenal: $arg"
            echo "Gunakan --help untuk melihat daftar opsi."
            exit 1
            ;;
    esac
done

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

WIN_APP_DIR="$(to_win_forward "$APP_DIR")"
WIN_APP_DIR_BSLASH="$(to_win_backslash "$APP_DIR")"

for git_dir in \
    /c/laragon/bin/git/bin \
    /d/laragon/bin/git/bin \
    "/c/Program Files/Git/cmd" \
    "/c/Program Files/Git/bin"; do
    [ -d "$git_dir" ] && export PATH="$PATH:$git_dir"
done

echo "=================================================================="
echo "  MANUAL UPDATE REPO & DEPLOY WINDOWS: ERP CUTI, CAR & MPR        "
echo "  Lokasi Proyek : $WIN_APP_DIR_BSLASH                             "
echo "  Waktu         : $(date '+%Y-%m-%d %H:%M:%S')                    "
echo "=================================================================="

if ! command -v git >/dev/null 2>&1; then
    echo "[ERROR] Git tidak ditemukan di sistem. Pastikan Git / Laragon Git terpasang."
    exit 1
fi

if [ ! -d "$APP_DIR/.git" ]; then
    echo "[ERROR] Folder ini bukan repositori Git (.git tidak ditemukan)."
    exit 1
fi

for safe_path in "$APP_DIR" "$WIN_APP_DIR"; do
    if ! git config --global --get-all safe.directory 2>/dev/null | grep -Fxq "$safe_path"; then
        git config --global --add safe.directory "$safe_path" 2>/dev/null || true
    fi
done

if [ -n "$(git status --porcelain --untracked-files=no 2>/dev/null)" ]; then
    echo "[PERINGATAN] Terdapat perubahan lokal pada file ter-track Git:"
    git status --short --untracked-files=no
    echo "Jika bertabrakan dengan pembaruan dari GitHub, proses git pull akan dihentikan demi keamanan."
    echo ""
fi

CURRENT_BRANCH="$(git rev-parse --abbrev-ref HEAD 2>/dev/null || echo "main")"
if [ "$CURRENT_BRANCH" = "HEAD" ]; then
    echo "[ERROR] Repositori berada dalam kondisi detached HEAD. Checkout branch terlebih dahulu (misal: git checkout main)."
    exit 1
fi

BEFORE_COMMIT="$(git rev-parse HEAD 2>/dev/null || true)"
echo "[1/3] Mengambil informasi terbaru dari remote (branch: $CURRENT_BRANCH)..."
if ! git fetch origin "$CURRENT_BRANCH"; then
    echo "[ERROR] Gagal terhubung ke remote GitHub (origin/$CURRENT_BRANCH). Periksa koneksi internet atau akses remote."
    exit 1
fi

echo "[2/3] Menarik pembaruan kode (git pull --ff-only origin $CURRENT_BRANCH)..."
if ! git pull --ff-only origin "$CURRENT_BRANCH"; then
    echo "[ERROR] git pull gagal (ada perubahan lokal atau histori cabang berbeda)."
    echo "Periksa dengan 'git status' atau 'git diff' sebelum menjalankan ulang."
    exit 1
fi

AFTER_COMMIT="$(git rev-parse HEAD 2>/dev/null || true)"
SHORT_BEFORE="$(git rev-parse --short "${BEFORE_COMMIT:-HEAD}" 2>/dev/null || echo "-")"
SHORT_AFTER="$(git rev-parse --short "${AFTER_COMMIT:-HEAD}" 2>/dev/null || echo "-")"

write_update_log() {
    local status_msg="$1"
    if [ -d "$APP_DIR/storage/logs" ]; then
        printf '[%s] branch=%s before=%s after=%s status=%s\n' \
            "$(date '+%Y-%m-%d %H:%M:%S')" \
            "$CURRENT_BRANCH" \
            "$SHORT_BEFORE" \
            "$SHORT_AFTER" \
            "$status_msg" >> "$APP_DIR/storage/logs/update-repo-windows.log"
    fi
}

if [ "$BEFORE_COMMIT" != "$AFTER_COMMIT" ]; then
    echo ""
    echo "[PERUBAHAN DITEMUKAN] Commit diperbarui: $SHORT_BEFORE -> $SHORT_AFTER"
    echo "Daftar commit terbaru:"
    git --no-pager log --oneline "${BEFORE_COMMIT}..${AFTER_COMMIT}"
    echo ""
else
    echo "[INFO] Repositori sudah berada di versi terbaru ($SHORT_AFTER)."
fi

if [ "$PULL_ONLY" = "true" ]; then
    write_update_log "pull_only"
    echo "[3/3] Selesai (--pull-only: DEPLOYwindows.sh dilewati)."
    exit 0
fi

if [ "$BEFORE_COMMIT" = "$AFTER_COMMIT" ] && [ "$FORCE_DEPLOY" != "true" ]; then
    write_update_log "up_to_date_skipped_deploy"
    echo "[3/3] Tidak ada commit baru, sehingga DEPLOYwindows.sh dilewati."
    echo "      Jalankan 'bash UPDATErepoWindows.sh --force' bila tetap ingin deploy ulang."
    exit 0
fi

if [ ! -f "$APP_DIR/DEPLOYwindows.sh" ]; then
    echo "[ERROR] File DEPLOYwindows.sh tidak ditemukan di $WIN_APP_DIR_BSLASH."
    exit 1
fi

echo "[3/3] Menjalankan DEPLOYwindows.sh untuk memperbarui dependensi, build asset, migrasi & cache..."
echo ""
SKIP_GIT_PULL=1 "${BASH:-bash}" "$APP_DIR/DEPLOYwindows.sh"
write_update_log "updated_and_deployed"
