#!/bin/sh
# AI Safe Space Driven Analysis Production
# Dump safe_space with mysqldump. Set DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASS.
# Example cron, daily at 02:10:
#   10 2 * * * DB_USER=safe_space DB_PASS='your-password' /path/to/scripts/backup_db.sh

set -eu

ROOT=$(CDPATH= cd -- "$(dirname "$0")/.." && pwd)
OUT="$ROOT/logs/backups"
mkdir -p "$OUT"

DB_HOST=${DB_HOST:-127.0.0.1}
DB_PORT=${DB_PORT:-3306}
DB_NAME=${DB_NAME:-safe_space}

if [ -z "${DB_USER:-}" ] || [ -z "${DB_PASS:-}" ]; then
    echo "Set DB_USER and DB_PASS before running this backup." >&2
    exit 1
fi

STAMP=$(date +%Y%m%d_%H%M%S)
FILE="$OUT/${DB_NAME}_${STAMP}.sql"
CNF=$(mktemp)
chmod 600 "$CNF"
trap 'rm -f "$CNF"' EXIT

cat > "$CNF" <<EOF
[client]
host=$DB_HOST
port=$DB_PORT
user=$DB_USER
password=$DB_PASS
EOF

mysqldump --defaults-extra-file="$CNF" --single-transaction --no-tablespaces "$DB_NAME" > "$FILE"
echo "Wrote $FILE"
