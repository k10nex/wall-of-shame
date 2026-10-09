#!/bin/sh

set -eu

MIGRATIONS_DIR="/migrations"

database_command() {
    mariadb \
        --protocol=tcp \
        --host="$DB_HOST" \
        --port="$DB_PORT" \
        --user="$DB_USER" \
        "--password=$DB_PASSWORD" \
        --database="$DB_NAME" \
        "$@"
}

echo "Preparing migration history..."

database_command <<'SQL'
CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(255) NOT NULL,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (version)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
SQL

for migration_path in "$MIGRATIONS_DIR"/*.sql; do
    if [ ! -f "$migration_path" ]; then
        continue
    fi

    migration_name="$(basename "$migration_path")"

    case "$migration_name" in
        [0-9][0-9][0-9]_*.sql)
            ;;
        *)
            echo "Invalid migration filename: $migration_name" >&2
            exit 1
            ;;
    esac

    case "$migration_name" in
        *[!A-Za-z0-9_.-]*)
            echo "Migration filename contains unsupported characters: $migration_name" >&2
            exit 1
            ;;
    esac

    is_applied="$(
        database_command \
            --batch \
            --skip-column-names \
            --execute="
                SELECT COUNT(*)
                FROM schema_migrations
                WHERE version = '$migration_name';
            "
    )"

    if [ "$is_applied" = "1" ]; then
        echo "Skipping $migration_name: already applied."
        continue
    fi

    echo "Applying $migration_name..."

    database_command < "$migration_path"

    database_command --execute="
        INSERT INTO schema_migrations (version)
        VALUES ('$migration_name');
    "

    echo "Applied $migration_name."
done

echo "Database schema is up to date."