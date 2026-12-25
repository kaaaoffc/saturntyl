#!/usr/bin/env bash
set -Eeuo pipefail
PANEL="${PANEL:-/var/www/pterodactyl}"
PKG="$(cd "$(dirname "$0")" && pwd)"
BACK="/var/backups/saturntyl/$(date +%Y%m%d-%H%M%S)"
LAYOUT="$PANEL/resources/views/templates/base/core.blade.php"
[[ $EUID -eq 0 ]] || { echo "Run as root."; exit 1; }
[[ -f "$PANEL/artisan" && -f "$LAYOUT" ]] || { echo "Panel/layout not found; stopped."; exit 1; }
V="$(cd "$PANEL" && php artisan p:info 2>/dev/null | awk '/Panel Version/{print $NF;exit}')"
[[ "$V" == 1.15.3 ]] || { echo "This build targets exactly 1.15.3; detected ${V:-unknown}. No changes made."; exit 1; }
php -m | grep -qi '^curl$' || { echo "Install PHP cURL extension first."; exit 1; }
php -m | grep -qi '^sqlite3$' || { echo "Install PHP SQLite extension first."; exit 1; }
mkdir -p "$BACK" "$PANEL/public/assets/saturntyl" "$(dirname "$PKG")/storage"
cp -a "$LAYOUT" "$BACK/core.blade.php"
cp "$PKG/theme/saturntyl.css" "$PANEL/public/assets/saturntyl/saturntyl.css"
if ! grep -q SATURNTYL_ASSET_LINK "$LAYOUT"; then
python3 - "$LAYOUT" <<'PY'
import pathlib,sys
p=pathlib.Path(sys.argv[1]); s=p.read_text()
if '</head>' not in s: raise SystemExit('Layout head not found; aborting.')
s=s.replace('</head>','<!-- SATURNTYL_ASSET_LINK --><link rel="stylesheet" href="{{ asset("assets/saturntyl/saturntyl.css") }}">\\n</head>',1)
p.write_text(s)
PY
fi
mkdir -p /opt/saturntyl
cp -a "$PKG/." /opt/saturntyl/
chmod 600 /opt/saturntyl/config/config.php
chmod +x /opt/saturntyl/bin/saturn-expiry.php
cd "$PANEL"; php artisan view:clear; php artisan cache:clear
echo "SATURNTYL visual layer installed. Backup: $BACK"
echo "Configure /opt/saturntyl/config/config.php before enabling expiry."
if [[ "${1:-}" == "--enable-expiry" ]]; then
  (crontab -l 2>/dev/null | grep -v 'saturn-expiry.php run' || true; echo '*/5 * * * * /usr/bin/php /opt/saturntyl/bin/saturn-expiry.php run >> /var/log/saturntyl-expiry.log 2>&1') | crontab -
  echo "Expiry cron enabled. Review API key/config and run list first."
fi
