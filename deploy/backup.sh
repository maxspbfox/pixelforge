#!/usr/bin/env bash
# Dump of the database; the last 14 are kept.
# Cron: 45 3 * * * /opt/pixelforge/backup.sh
set -euo pipefail
umask 077
cd "$(dirname "$(readlink -f "$0")")"

mkdir -p backups
name="$(date +%Y%m%d-%H%M%S)"

./dc exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -u root --single-transaction --no-tablespaces "$MYSQL_DATABASE"' \
    < /dev/null | gzip > "backups/db-$name.sql.gz.part"
mv "backups/db-$name.sql.gz.part" "backups/db-$name.sql.gz"

{ ls -1t backups/db-*.gz 2>/dev/null || true; } | tail -n +15 | xargs -r rm --

echo "Backup: $name"
