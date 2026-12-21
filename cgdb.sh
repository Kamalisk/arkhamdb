#!/bin/sh
# Download a pack's card data from CardGameDB as JSON for arkhamdb-json-data.
# Usage: ./cgdb.sh <file name, e.g. GT03-db>
# Writes <name>.json (player cards) and <name>_encounter.json.
# PHP: uses ./php.sh if present (a local wrapper), else `php`; or set PHP=...
set -e
[ -n "$1" ] || { echo "Usage: $0 <file name, e.g. GT03-db>" >&2; exit 1; }
cd "$(dirname "$0")"
[ -n "$PHP" ] || { [ -x ./php.sh ] && PHP=./php.sh || PHP=php; }
$PHP bin/console app:import:cards "$1" -y --player > "$1.json"
$PHP bin/console app:import:cards "$1" -y --encounter > "$1_encounter.json"
