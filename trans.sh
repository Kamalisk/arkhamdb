#!/bin/sh
# Import card translations from a checkout of https://github.com/Kamalisk/arkhamdb-json-data
# (expected at /home/azeroth/dump/arkhamdb-json-data, i.e. ../../dump from <site>/www).
# Locales must match supported_locales in app/config/config.yml.
#
# Note: don't add `translation:update --force` here. It fills new UI strings with
# "__"-prefixed placeholders (in every language, including English).
php bin/console app:import:trans -l de ../../dump/arkhamdb-json-data/
php bin/console app:import:trans -l it ../../dump/arkhamdb-json-data/
php bin/console app:import:trans -l es ../../dump/arkhamdb-json-data/
php bin/console app:import:trans -l fr ../../dump/arkhamdb-json-data/
php bin/console app:import:trans -l ko ../../dump/arkhamdb-json-data/
php bin/console app:import:trans -l uk ../../dump/arkhamdb-json-data/
php bin/console app:import:trans -l pl ../../dump/arkhamdb-json-data/
php bin/console app:import:trans -l ru ../../dump/arkhamdb-json-data/
php bin/console app:import:trans -l zh ../../dump/arkhamdb-json-data/
php bin/console app:import:trans -l pt ../../dump/arkhamdb-json-data/
