#!/bin/sh
# Run by a PHP project's test targets in its directory, before its tests: regenerates its vendor's autoload when its
# composer.json or its composer.lock is newer than the autoload, so that the tests find a class mapped since the last
# install. Only the autoload: the dependencies stay as installed. Composer may find nothing to change in the autoload
# and leave it as it is: the autoload is touched, so that the next run does not regenerate it.
AUTOLOAD=vendor/autoload.php
INSTALLED=vendor/composer/installed.json

if [ ! -f "$INSTALLED" ]; then
	echo "The Composer dependencies are not installed: run make vendor from the repository's root." >&2
	exit 1
fi

if [ composer.json -nt "$AUTOLOAD" ] || [ composer.lock -nt "$AUTOLOAD" ]; then
	composer dump-autoload --quiet && touch "$AUTOLOAD"
fi
