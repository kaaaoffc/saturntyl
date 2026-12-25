#!/usr/bin/env bash
set -Eeuo pipefail
PANEL="${PANEL:-/var/www/pterodactyl}"
LAYOUT="$PANEL/resources/views/templates/base/core.blade.php"
ROOT="/var/backups/saturntyl"
[[ $EUID -eq 0 ]] || { echo "Run as root."; exit 1; }
LATEST="$(find "$ROOT" -mindepth 1 -maxdepth 1 -type d 2>/dev/null | sort | tail -1)"
[[ -n "$LATEST" && -f "$LATEST/core.blade.php" && -f "$LAYOUT" ]] || { echo "Backup not found; stopped."; exit 1; }
cp -a "$LATEST/core.blade.php" "$LAYOUT"
rm -rf "$PANEL/public/assets/saturntyl"
(crontab -l 2>/dev/null | grep -v 'saturn-expiry.php run' || true) | crontab -
cd "$PANEL"; php artisan view:clear; php artisan cache:clear
echo "Visual rollback complete. Expiry DB retained; already suspended servers are NOT automatically unsuspended."
