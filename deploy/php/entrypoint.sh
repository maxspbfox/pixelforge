#!/bin/sh
set -e

# The settings come from the environment of the container, so they are cached on start.
php artisan optimize --quiet

exec "$@"
