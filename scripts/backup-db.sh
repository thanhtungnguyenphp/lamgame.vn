#!/bin/bash
# Daily MySQL backup for lamgame. Keeps the last 7 days. Credentials read from .env.
set -euo pipefail
APP=/data/www/lamgame.vn
OUT=$APP/storage/app/db-backups
KEEP_DAYS=7
get() { grep -E "^$1=" "$APP/.env" | head -1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/'; }

CNF=$(mktemp); trap 'rm -f "$CNF"' EXIT; chmod 600 "$CNF"
printf '[client]\nuser=%s\npassword="%s"\nhost=127.0.0.1\nport=%s\n' \
  "$(get DB_USERNAME)" "$(get DB_PASSWORD)" "$(get DB_PORT)" > "$CNF"

mkdir -p "$OUT"; chmod 700 "$OUT"
F="$OUT/lamgame_$(date +%Y%m%d_%H%M%S).sql.gz"
mysqldump --defaults-extra-file="$CNF" --single-transaction --quick --no-tablespaces --routines --triggers \
  "$(get DB_DATABASE)" | gzip -9 > "$F.tmp"
gzip -t "$F.tmp" && mv "$F.tmp" "$F"
find "$OUT" -name 'lamgame_*.sql.gz' -mtime +$KEEP_DAYS -delete
echo "$(date -Is) backup ok: $F ($(du -h "$F" | cut -f1))"
