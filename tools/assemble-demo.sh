#!/usr/bin/env bash
# Puts the example module and its dependencies in a directory. Usage: tools/assemble-demo.sh <module directory>
set -euo pipefail

module="${1:?module directory is required}"
root="$(cd "$(dirname "$0")/.." && pwd)"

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
