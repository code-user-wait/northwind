#!/usr/bin/env bash
set -euo pipefail

APP_CONTAINER="${BLOG_APP_CONTAINER:-blog-app}"
DB_CONTAINER="${BLOG_DB_CONTAINER:-blog-db}"

container stop "$APP_CONTAINER" >/dev/null 2>&1 || true
container stop "$DB_CONTAINER" >/dev/null 2>&1 || true

echo "Stopped ${APP_CONTAINER} and ${DB_CONTAINER}. The database volume is preserved."