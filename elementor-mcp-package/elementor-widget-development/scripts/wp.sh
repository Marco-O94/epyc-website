#!/usr/bin/env bash
# Dockerized WP-CLI for the epyc stack.
# Usage: bash wp.sh <wp subcommand and args...>
#   bash wp.sh plugin list --status=active
#   bash wp.sh eval 'echo "ok";'
#
# Resolves the repo's wordpress/ dir relative to this script (two levels up from
# .claude/skills/elementor-widget-development/scripts/ ... -> repo root), so it works
# regardless of the current working directory. Override with WP_DUMMY_ROOT=/path/to/repo.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# repo root = scripts/ -> elementor-widget-development/ -> skills/ -> .claude/ -> repo
REPO_ROOT="${WP_DUMMY_ROOT:-$(cd "$SCRIPT_DIR/../../../.." && pwd)}"
WP_DIR="$REPO_ROOT/wordpress"

if [ ! -d "$WP_DIR" ]; then
  echo "wp.sh: WordPress dir not found at $WP_DIR (set WP_DUMMY_ROOT to the repo root)" >&2
  exit 1
fi

NETWORK="${WP_DUMMY_NETWORK:-epyc_default}"

exec docker run --rm -i \
  --network "$NETWORK" \
  -v "$WP_DIR:/var/www/html" \
  -e WORDPRESS_DB_HOST=db \
  -e WORDPRESS_DB_USER=wordpress \
  -e WORDPRESS_DB_PASSWORD=wordpress \
  -e WORDPRESS_DB_NAME=wordpress \
  wordpress:cli wp "$@" --allow-root
