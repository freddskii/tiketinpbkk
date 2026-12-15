#!/bin/sh
# Apache runs as www-data and must be able to write these folders, also on a Linux bind mount.
mkdir -p writable/cache writable/logs writable/session writable/debugbar writable/uploads 2>/dev/null
chmod -R a+rwX writable public/uploads 2>/dev/null
exec docker-php-entrypoint "$@"
