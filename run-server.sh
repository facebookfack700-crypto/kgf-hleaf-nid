#!/bin/sh
# লোকাল PHP সার্ভার চালু করে (মাল্টিপল worker সহ)
cd "$(dirname "$0")" || exit 1
if [ -f .env.secrets ]; then
    . ./.env.secrets
fi
PHP_CLI_SERVER_WORKERS=4 exec php -S 127.0.0.1:8377 -t "KGF Hleaf Server COPY/KGF Hleaf Server COPY"
