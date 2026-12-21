#!/bin/sh
# Import card translations from a checkout of https://github.com/Kamalisk/arkhamdb-json-data
# Usage: ./trans.sh [path to arkhamdb-json-data]   (default ../../dump/arkhamdb-json-data/)
# Locales must match supported_locales in config/services.yaml (English is the base data).
# PHP: set PHP to another PHP 8.4 binary or wrapper if `php` isn't one.
#
# Note: don't add `translation:extract --force` (was translation:update) here. It fills new UI strings with
# "__"-prefixed placeholders (in every language, including English).
set -e
cd "$(dirname "$0")"
PHP=${PHP:-php}
DATA=${1:-../../dump/arkhamdb-json-data/}
for locale in de it es fr ko uk pl ru zh pt; do
    $PHP bin/console app:import:trans -l "$locale" "$DATA"
done
