#!/bin/sh
set -eu

# Cria as tabelas caso ainda não existam (idempotente). O script tenta de novo
# por alguns segundos enquanto o MySQL termina de subir.
php /var/www/html/bin/init-db.php

exec docker-php-entrypoint "$@"
