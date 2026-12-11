#!/bin/sh
# First-start bootstrap for the Bhromon BD container, then hand over to Apache.
#
#   docker compose up -d --build          → this script runs, then apache2-foreground
#   docker compose run --rm cli php tests/run.php   → this script runs, then php …
#
# What it does, in order:
#   1. writes config.php from config.example.php + the BHROMON_* variables
#   2. creates the writable folders (and the folder for an out-of-tree database)
#   3. restores public/uploads/.htaccess, which a named volume hides
#   4. fixes ownership when it is running as root
#   5. creates the schema and loads the sample tours (idempotent)
#   6. creates an administrator if ADMIN_EMAIL and ADMIN_PASSWORD are set
#
# Every step is safe to repeat: `docker compose restart` changes nothing.
#
# NOT runtime-tested inside a container: Docker is not available in the
# environment where this was written. The script is executed on every start, so
# keep it boring. See docs/docker.md.

set -eu

APP_DIR="${APP_DIR:-/var/www/html}"
PHP_BIN="${PHP_BIN:-php}"
RUN_USER="${RUN_USER:-www-data}"
UPLOADS_DEFAULTS="${UPLOADS_DEFAULTS:-/usr/share/bhromon/uploads-default}"

log() { printf '[bhromon] %s\n' "$*"; }

cd "$APP_DIR"

DB_FILE="${BHROMON_DB:-}"

# ---- 1. config.php -----------------------------------------------------------
if [ -f config.php ]; then
	log 'config.php is present: leaving it alone'
else
	log 'first start: writing config.php from config.example.php'
	"$PHP_BIN" docker/make-config.php
fi

# ---- 2. writable folders -----------------------------------------------------
mkdir -p database public/uploads
if [ -n "$DB_FILE" ]; then
	mkdir -p "$(dirname "$DB_FILE")"
	log "database file will be ${DB_FILE}"
fi

# ---- 3. the uploads guard files a volume hides -------------------------------
if [ -d "$UPLOADS_DEFAULTS" ]; then
	for name in .htaccess .gitkeep; do
		if [ -f "${UPLOADS_DEFAULTS}/${name}" ] && [ ! -e "public/uploads/${name}" ]; then
			cp "${UPLOADS_DEFAULTS}/${name}" "public/uploads/${name}"
			log "restored public/uploads/${name} from the image"
		fi
	done
fi

# ---- 4. ownership ------------------------------------------------------------
if [ "$(id -u)" = '0' ] && id "$RUN_USER" >/dev/null 2>&1; then
	chown -R "${RUN_USER}:${RUN_USER}" database public/uploads config.php
	if [ -n "$DB_FILE" ]; then
		chown -R "${RUN_USER}:${RUN_USER}" "$(dirname "$DB_FILE")"
	fi
fi

# ---- 5. schema and sample data ----------------------------------------------
"$PHP_BIN" bin/init-db.php

# ---- 6. an administrator, only if asked for ----------------------------------
if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
	log "creating administrator ${ADMIN_EMAIL}"
	if ! "$PHP_BIN" bin/create-admin.php \
		--name="${ADMIN_NAME:-Admin}" \
		--email="${ADMIN_EMAIL}" \
		--password="${ADMIN_PASSWORD}" \
		--promote; then
		log 'WARNING: the administrator was not created — starting anyway'
	fi
else
	log 'ADMIN_EMAIL/ADMIN_PASSWORD not set: no administrator, and the admin area stays closed'
	log 'create one later with: docker compose --profile tools run --rm cli php bin/create-admin.php'
fi

# ---- hand over ---------------------------------------------------------------
log "starting: $*"
exec "$@"
