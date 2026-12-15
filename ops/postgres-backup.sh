#!/usr/bin/env bash
set -euo pipefail

: "${PGDATABASE:?Set PGDATABASE to the source database}"
: "${PGHOST:?Set PGHOST}"
: "${PGUSER:?Set PGUSER}"
: "${PGPASSFILE:?Set PGPASSFILE to a restricted PostgreSQL password file}"
: "${BACKUP_DIR:?Set BACKUP_DIR to a protected backup directory}"
: "${BACKUP_AGE_RECIPIENT:?Set BACKUP_AGE_RECIPIENT to the age public recipient}"

for command in pg_dump age sha256sum; do
    command -v "$command" >/dev/null 2>&1 || {
        printf 'Required command is missing: %s\n' "$command" >&2
        exit 127
    }
done

[[ -r "$PGPASSFILE" ]] || {
    printf 'PostgreSQL password file is not readable: %s\n' "$PGPASSFILE" >&2
    exit 1
}
[[ "$PGDATABASE" =~ ^[A-Za-z0-9_.-]+$ ]] || {
    printf 'PGDATABASE contains characters unsafe for a backup filename.\n' >&2
    exit 1
}

umask 077
mkdir -p -- "$BACKUP_DIR"
timestamp="$(date -u +%Y%m%dT%H%M%SZ)"
backup_file="$BACKUP_DIR/$PGDATABASE-$timestamp-$$.dump.age"
manifest_file="$backup_file.sha256"
temporary_backup="$(mktemp "$backup_file.tmp.XXXXXX")"
temporary_manifest=''

cleanup() {
    [[ -z "$temporary_backup" ]] || rm -f -- "$temporary_backup"
    [[ -z "$temporary_manifest" ]] || rm -f -- "$temporary_manifest"
}
trap cleanup EXIT

pg_dump --no-password --format=custom --no-owner --no-acl --dbname="$PGDATABASE" \
    | age --encrypt --recipient "$BACKUP_AGE_RECIPIENT" > "$temporary_backup"
mv -- "$temporary_backup" "$backup_file"
temporary_backup=''

digest="$(sha256sum -- "$backup_file" | cut -d ' ' -f 1)"
temporary_manifest="$(mktemp "$manifest_file.tmp.XXXXXX")"
printf '%s\n' "$digest" > "$temporary_manifest"
mv -- "$temporary_manifest" "$manifest_file"
temporary_manifest=''

printf 'Encrypted database backup created: %s\n' "$backup_file"
