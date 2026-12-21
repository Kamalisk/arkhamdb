#!/bin/sh
# Import cards, packs, cycles etc. from a checkout of
# https://github.com/Kamalisk/arkhamdb-json-data
# Usage: ./import.sh [path to arkhamdb-json-data]   (default ../../dump/arkhamdb-json-data/)
# Afterwards rebuild the card JSON files: bin/console app:static
# PHP: set PHP to another PHP 8.4 binary or wrapper if `php` isn't one.
set -e
cd "$(dirname "$0")"
PHP=${PHP:-php}
$PHP bin/console app:import:std "${1:-../../dump/arkhamdb-json-data/}"
