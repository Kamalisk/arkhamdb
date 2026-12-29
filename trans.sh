#!/bin/sh
# Import card translations from a checkout of https://github.com/Kamalisk/arkhamdb-json-data
# Usage: ./trans.sh path/to/arkhamdb-json-data
#   or set JSON_DATA=/path/to/arkhamdb-json-data (e.g. in your shell profile) and leave the argument out.
# Locales must match supported_locales in config/services.yaml (English is the base data).
# PHP: uses ./php.sh if present (a local wrapper), else `php`; or set PHP=...
#
# Note: don't add `translation:extract --force` (was translation:update) here. It fills new UI strings with
# "__"-prefixed placeholders (in every language, including English).
set -e
cd "$(dirname "$0")"
[ -n "$PHP" ] || { [ -x ./php.sh ] && PHP=./php.sh || PHP=php; }
DATA=${1:-$JSON_DATA}
[ -n "$DATA" ] || { echo "Usage: $0 path/to/arkhamdb-json-data (or set JSON_DATA)" >&2; exit 1; }
for locale in de it es fr ko uk pl ru zh pt; do
    $PHP bin/console app:import:trans -l "$locale" "$DATA"
done
