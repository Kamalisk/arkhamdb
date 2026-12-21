#!/bin/sh
# Import cards, packs, cycles etc. from a checkout of
# https://github.com/Kamalisk/arkhamdb-json-data
# Usage: ./import.sh [path to arkhamdb-json-data]   (default ../../dump/arkhamdb-json-data/)
# Afterwards rebuild the card JSON files: ./data.sh
# PHP: uses ./php.sh if present (a local wrapper), else `php`; or set PHP=...
set -e
cd "$(dirname "$0")"
[ -n "$PHP" ] || { [ -x ./php.sh ] && PHP=./php.sh || PHP=php; }
$PHP bin/console app:import:std "${1:-../../dump/arkhamdb-json-data/}"
