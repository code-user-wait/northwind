#!/usr/bin/env bash
set -euo pipefail

echo "--- app ---"
container logs "${BLOG_APP_CONTAINER:-blog-app}" 2>&1 | tail -n "${LINES:-40}"
echo "--- database ---"
container logs "${BLOG_DB_CONTAINER:-blog-db}" 2>&1 | tail -n "${LINES:-40}"