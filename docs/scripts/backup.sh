#!/usr/bin/env bash
set -euo pipefail

# Skrip Cron Backup Harian Portal Desa Satria Mekar (PRD Bab 11.6)
# Contoh crontab (jalankan pukul 02:00 WIB setiap hari):
# 0 2 * * * /var/www/webdesa/docs/scripts/backup.sh >> /var/log/webdesa-backup.log 2>&1

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
RETENTION_DAYS="${RETENTION_DAYS:-14}"

cd "$APP_DIR"
echo "[$(date -Iseconds)] Memulai backup harian Portal Desa..."
php artisan portal:backup --retention="$RETENTION_DAYS"

LATEST_ARCHIVE="$(ls -1t storage/app/backups/webdesa-backup-*.zip | head -n 1)"
if [[ -n "${LATEST_ARCHIVE:-}" ]]; then
    echo "[$(date -Iseconds)] Memverifikasi arsip terbaru ($LATEST_ARCHIVE)..."
    php artisan portal:restore "$LATEST_ARCHIVE" --verify-only

    # Opsional: sinkronisasi salinan ke off-site backup / mount terpisah jika OFFSITE_BACKUP_DIR diatur
    if [[ -n "${OFFSITE_BACKUP_DIR:-}" ]]; then
        mkdir -p "$OFFSITE_BACKUP_DIR"
        cp -f "$LATEST_ARCHIVE" "$OFFSITE_BACKUP_DIR/"
        echo "[$(date -Iseconds)] Salinan off-site tersimpan di $OFFSITE_BACKUP_DIR"
    fi
fi
