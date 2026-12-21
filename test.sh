#!/bin/sh
# Run the unit tests (phpunit.dist.xml). Extra arguments go to PHPUnit.
# PHP: uses ./php.sh if present (a local wrapper), else `php`; or set PHP=...
set -e
cd "$(dirname "$0")"
[ -n "$PHP" ] || { [ -x ./php.sh ] && PHP=./php.sh || PHP=php; }
$PHP vendor/bin/phpunit "$@"
