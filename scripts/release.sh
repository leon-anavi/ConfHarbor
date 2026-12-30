#!/bin/sh
# AI-Generated: Uses OpenCode (Claude)
# Build dist/confharbor-<version>.zip, ready to upload with FTP or scp.
set -eu
cd "$(dirname "$0")/.."
UID_GID="$(id -u):$(id -g)"
VERSION=$(sed -n "s/.*'version' => '\([^']*\)'.*/\1/p" confharbor/config/confharbor.php)

docker compose build app
docker compose run --rm --user "$UID_GID" node sh -c 'npm ci && npm run typecheck && npm run build'

rm -rf dist
mkdir -p dist/stage/confharbor
# Copy the application without local state, secrets or development files.
tar -C confharbor --exclude=./.env --exclude=./vendor --exclude=./tests --exclude='./storage/logs/*.log' \
    --exclude='./storage/app/private/*' --exclude='./storage/app/install-token.txt' \
    --exclude='./storage/framework/cache/data/*' --exclude='./storage/framework/sessions/[!.]*' \
    --exclude='./storage/framework/views/*.php' --exclude='./bootstrap/cache/*.php' \
    --exclude=./phpunit.xml --exclude=./.phpunit.cache --exclude=./.phpunit.result.cache \
    -cf - . | tar -C dist/stage/confharbor -xf -
docker run --rm --user "$UID_GID" -e COMPOSER_HOME=/tmp/composer -v "$PWD/dist/stage/confharbor:/srv/confharbor" confharbor-dev \
    composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
tar -C public_html --exclude=./hot -cf - . | (mkdir -p dist/stage/public_html && tar -C dist/stage/public_html -xf -)
cp LICENSE README.md dist/stage/
docker run --rm --user "$UID_GID" -v "$PWD/dist:/dist" -w /dist/stage confharbor-dev zip -qr "../confharbor-$VERSION.zip" .
rm -rf dist/stage
echo "Created dist/confharbor-$VERSION.zip"
