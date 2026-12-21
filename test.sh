#!/bin/sh
# Run the unit tests (phpunit.dist.xml). Extra arguments go to PHPUnit.
# PHP: set PHP to another PHP 8.4 binary or wrapper if `php` isn't one.
set -e
cd "$(dirname "$0")"
PHP=${PHP:-php}
$PHP vendor/bin/phpunit "$@"
