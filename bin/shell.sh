#!/usr/bin/env bash
set -euo pipefail

container exec -it "${BLOG_APP_CONTAINER:-blog-app}" sh