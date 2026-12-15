#!/usr/bin/env bash
set -euo pipefail

script_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
: "${PGHOST:?Set PGHOST}"
: "${PGUSER:?Set PGUSER}"
: "${PGPASSFILE:?Set PGPASSFILE to a restricted PostgreSQL password file}"
maintenance_database="${PGMAINTENANCE_DB:-postgres}"

for command in age age-keygen createdb dropdb psql; do
    command -v "$command" >/dev/null 2>&1 || {
        printf 'Required command is missing: %s\n' "$command" >&2
        exit 127
    }
done

test_directory="$(mktemp -d)"
source_database="afree_backup_source_$(date -u +%s)_$$"
target_database="afree_backup_target_$(date -u +%s)_$$"

cleanup() {
    dropdb --if-exists --no-password --maintenance-db="$maintenance_database" "$source_database" >/dev/null 2>&1 || true
    dropdb --if-exists --no-password --maintenance-db="$maintenance_database" "$target_database" >/dev/null 2>&1 || true
    rm -rf -- "$test_directory"
}
trap cleanup EXIT

umask 077
age-keygen -o "$test_directory/identity" >/dev/null 2>&1
recipient="$(age-keygen -y "$test_directory/identity")"
mkdir -p "$test_directory/backups"

createdb --no-password --maintenance-db="$maintenance_database" "$source_database"
PGDATABASE="$source_database" psql --no-password --set=ON_ERROR_STOP=1 <<'SQL'
CREATE TABLE backup_restore_probe (id integer PRIMARY KEY, payload text NOT NULL);
INSERT INTO backup_restore_probe (id, payload) VALUES (1, 'restore-verified');
SQL

PGDATABASE="$source_database" \
    BACKUP_DIR="$test_directory/backups" \
    BACKUP_AGE_RECIPIENT="$recipient" \
    bash "$script_dir/postgres-backup.sh"

backup_file="$(find "$test_directory/backups" -maxdepth 1 -type f -name '*.dump.age' -print -quit)"
[[ -n "$backup_file" ]] || {
    printf 'Backup script did not create an encrypted dump.\n' >&2
    exit 1
}

createdb --no-password --maintenance-db="$maintenance_database" "$target_database"
PGDATABASE="$target_database" \
    BACKUP_AGE_IDENTITY_FILE="$test_directory/identity" \
    bash "$script_dir/postgres-restore.sh" "$backup_file"

restored_value="$(PGDATABASE="$target_database" psql --no-password --set=ON_ERROR_STOP=1 \
    --tuples-only --no-align --command='SELECT payload FROM backup_restore_probe WHERE id = 1')"
[[ "$restored_value" == 'restore-verified' ]] || {
    printf 'Restored database did not contain the expected probe row.\n' >&2
    exit 1
}

if PGDATABASE="$target_database" BACKUP_AGE_IDENTITY_FILE="$test_directory/identity" \
    bash "$script_dir/postgres-restore.sh" "$backup_file"; then
    printf 'Restore unexpectedly accepted a non-empty target.\n' >&2
    exit 1
fi

cp -- "$backup_file" "$test_directory/corrupt.dump.age"
cp -- "$backup_file.sha256" "$test_directory/corrupt.dump.age.sha256"
printf 'tamper' >> "$test_directory/corrupt.dump.age"
if PGDATABASE="$source_database" BACKUP_AGE_IDENTITY_FILE="$test_directory/identity" \
    bash "$script_dir/postgres-restore.sh" "$test_directory/corrupt.dump.age"; then
    printf 'Restore unexpectedly accepted a checksum mismatch.\n' >&2
    exit 1
fi

printf 'Encrypted PostgreSQL backup, checksum validation, and isolated restore passed.\n'
