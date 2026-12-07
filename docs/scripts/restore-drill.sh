#!/usr/bin/env bash
set -euo pipefail

# Skrip Uji Pemulihan (Restore Drill) Pra-Go-Live & Berkala (PRD Bab 15.6 & 22)
# Pemakaian: ./docs/scripts/restore-drill.sh [path-file-backup.zip]

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$APP_DIR"

ARCHIVE="${1:-$(ls -1t storage/app/backups/webdesa-backup-*.zip 2>/dev/null | head -n 1 || true)}"

if [[ -z "${ARCHIVE:-}" || ! -f "$ARCHIVE" ]]; then
    echo "Arsip backup belum ditemukan. Jalankan terlebih dahulu: php artisan portal:backup"
    exit 1
fi

echo "=== MENJALANKAN RESTORE DRILL PADA ARSIP: $ARCHIVE ==="
php artisan portal:restore "$ARCHIVE" --verify-only
echo "=== RESTORE DRILL SELESAI ==="
