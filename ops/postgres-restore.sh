#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 1 ]]; then
    printf 'Usage: PGDATABASE=<empty-target> %s <backup-file.dump.age>\n' "$0" >&2
    exit 64
fi

backup_file="$1"
: "${PGDATABASE:?Set PGDATABASE to a newly created, empty restore target}"
: "${PGHOST:?Set PGHOST}"
: "${PGUSER:?Set PGUSER}"
: "${PGPASSFILE:?Set PGPASSFILE to a restricted PostgreSQL password file}"
: "${BACKUP_AGE_IDENTITY_FILE:?Set BACKUP_AGE_IDENTITY_FILE to the protected age private identity}"

for command in age pg_restore psql sha256sum; do
    command -v "$command" >/dev/null 2>&1 || {
        printf 'Required command is missing: %s\n' "$command" >&2
        exit 127
    }
done

[[ -r "$PGPASSFILE" ]] || {
    printf 'PostgreSQL password file is not readable: %s\n' "$PGPASSFILE" >&2
    exit 1
}
[[ -r "$BACKUP_AGE_IDENTITY_FILE" ]] || {
    printf 'The age private identity is not readable.\n' >&2
    exit 1
}
[[ -r "$backup_file" ]] || {
    printf 'Backup file is not readable: %s\n' "$backup_file" >&2
    exit 1
}

manifest_file="$backup_file.sha256"
[[ -r "$manifest_file" ]] || {
    printf 'Backup checksum manifest is missing: %s\n' "$manifest_file" >&2
    exit 1
}

expected_digest="$(cat -- "$manifest_file")"
[[ "$expected_digest" =~ ^[[:xdigit:]]{64}$ ]] || {
    printf 'Backup checksum manifest is invalid.\n' >&2
    exit 1
}
actual_digest="$(sha256sum -- "$backup_file" | cut -d ' ' -f 1)"
[[ "$actual_digest" == "$expected_digest" ]] || {
    printf 'Backup checksum verification failed.\n' >&2
    exit 1
}

table_count="$(psql --no-password --set=ON_ERROR_STOP=1 --tuples-only --no-align \
    --dbname="$PGDATABASE" \
    --command="SELECT count(*) FROM information_schema.tables WHERE table_schema NOT IN ('pg_catalog', 'information_schema')")"
[[ "$table_count" =~ ^[0-9]+$ ]] || {
    printf 'Could not verify that the restore target is empty.\n' >&2
    exit 1
}
[[ "$table_count" == "0" ]] || {
    printf 'Restore target database is not empty; refusing to modify it.\n' >&2
    exit 1
}

age --decrypt --identity "$BACKUP_AGE_IDENTITY_FILE" "$backup_file" \
    | pg_restore --no-password --no-owner --no-acl --exit-on-error \
        --single-transaction --dbname="$PGDATABASE" -

printf 'Database restored to the empty target: %s\n' "$PGDATABASE"
