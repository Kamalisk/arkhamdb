#!/bin/sh
# Import cards, packs, cycles etc. from a checkout of
# https://github.com/Kamalisk/arkhamdb-json-data
# Usage: ./import.sh path/to/arkhamdb-json-data
#   or set JSON_DATA=/path/to/arkhamdb-json-data (e.g. in your shell profile) and leave the argument out.
# Afterwards rebuild the card JSON files: ./data.sh
# PHP: uses ./php.sh if present (a local wrapper), else `php`; or set PHP=...
set -e
cd "$(dirname "$0")"
[ -n "$PHP" ] || { [ -x ./php.sh ] && PHP=./php.sh || PHP=php; }
DATA=${1:-$JSON_DATA}
[ -n "$DATA" ] || { echo "Usage: $0 path/to/arkhamdb-json-data (or set JSON_DATA)" >&2; exit 1; }
$PHP bin/console app:import:std "$DATA"
