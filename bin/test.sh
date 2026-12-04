#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

container exec "${BLOG_APP_CONTAINER:-blog-app}" php artisan test "$@"