#!/bin/sh
# Prod/staging: compile the assets into public/assets/ (Apache serves them as
# files) and link the card images. Dev mode serves assets/ directly: don't
# compile there, or delete public/assets/ again afterwards.
# Usage: ./install_assets.sh [path to the card images]
#   e.g. ./install_assets.sh /home/azeroth/cards/arkhamdb-card-images
# PHP: uses ./php.sh if present (a local wrapper), else `php`; or set PHP=...
set -e
cd "$(dirname "$0")"
[ -n "$PHP" ] || { [ -x ./php.sh ] && PHP=./php.sh || PHP=php; }
$PHP bin/console asset-map:compile
if [ -n "$1" ]; then
    mkdir -p public/bundles
    ln -sfn "$1" public/bundles/cards
fi
