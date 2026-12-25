#!/usr/bin/env bash
# Builds the example module and installs it in a shop. Usage: tools/install-demo.sh <shop directory>
set -euo pipefail

shop="$(cd "${1:?shop directory is required}" && pwd)"
root="$(cd "$(dirname "$0")/.." && pwd)"
module="$shop/modules/demofoundation"

mkdir -p "$module"
cp -r "$root/examples/demofoundation/." "$module/"
rm -rf "$module/vendor" "$module/composer.lock"

# The package is copied from this working tree, without its own development files.
package="$(mktemp -d)"
trap 'rm -rf "$package"' EXIT
cp -r "$root/src" "$root/composer.json" "$package/"
composer config --working-dir="$module" repositories.0 \
    "{\"type\": \"path\", \"url\": \"$package\", \"options\": {\"symlink\": false, \"versions\": {\"shfx17/ps-module-foundation\": \"1.0.0\"}}}"
composer install --working-dir="$module" --no-dev --no-interaction --quiet

php -d memory_limit=1G "$shop/bin/console" prestashop:module install demofoundation --no-interaction
