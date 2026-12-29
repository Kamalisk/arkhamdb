#!/bin/sh
# Rebuild public/cards-*.json (the data behind /api/public/cards/), e.g. after
# an import. The API caches the files in APCu for up to 60 s.
# Usage: ./data.sh [locale]    (no locale: all of them)
# PHP: uses ./php.sh if present (a local wrapper), else `php`; or set PHP=...
set -e
cd "$(dirname "$0")"
[ -n "$PHP" ] || { [ -x ./php.sh ] && PHP=./php.sh || PHP=php; }
$PHP -d memory_limit=1G bin/console app:static "$@"
