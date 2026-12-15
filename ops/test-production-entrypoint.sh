#!/usr/bin/env bash
set -euo pipefail

script_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
test_directory="$(mktemp -d)"
trap 'rm -rf -- "$test_directory"' EXIT

mkdir -p "$test_directory/bin" "$test_directory/work/storage" "$test_directory/work/bootstrap/cache"
cat > "$test_directory/bin/php" <<'SH'
#!/usr/bin/env bash
printf '%s\n' "$*" >> "$ENTRYPOINT_CALLS"
SH
cat > "$test_directory/bin/chown" <<'SH'
#!/usr/bin/env bash
exit 0
SH
chmod +x "$test_directory/bin/php" "$test_directory/bin/chown"

(
    cd "$test_directory/work"
    APP_ENV=production \
        ENTRYPOINT_CALLS="$test_directory/production-calls" \
        PATH="$test_directory/bin:$PATH" \
        sh "$script_dir/../docker/php/entrypoint.sh" sh -c 'exit 0'
)
[[ ! -e "$test_directory/production-calls" ]] || {
    printf 'Production startup unexpectedly ran an Artisan command.\n' >&2
    exit 1
}

(
    cd "$test_directory/work"
    APP_ENV=local \
        ENTRYPOINT_CALLS="$test_directory/local-calls" \
        PATH="$test_directory/bin:$PATH" \
        sh "$script_dir/../docker/php/entrypoint.sh" sh -c 'exit 0'
)
expected_calls=$'artisan migrate --force\nartisan afree:modules:discover'
actual_calls="$(cat "$test_directory/local-calls")"
[[ "$actual_calls" == "$expected_calls" ]] || {
    printf 'Local startup did not preserve the migration and module-discovery steps.\n' >&2
    exit 1
}

printf 'Production entrypoint skips migrations; local startup behavior is preserved.\n'
