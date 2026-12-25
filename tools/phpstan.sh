#!/usr/bin/env bash
# Usage: tools/phpstan.sh <PrestaShop version>, for example: tools/phpstan.sh 9.0.0
# Different versions can be analysed at the same time.
set -euo pipefail

version="${1:?PrestaShop version is required}"
root="$(cd "$(dirname "$0")/.." && pwd)"
sources="$root/.cache/prestashop-$version"
config="$root/.cache/phpstan-$version.neon"

mkdir -p "$root/.cache"
[ -d "$sources" ] || git clone --quiet --depth 1 --branch "$version" https://github.com/PrestaShop/PrestaShop.git "$sources"

php "$root/tools/generate-prestashop-aliases.php" "$sources" "$root/.cache/aliases-$version.php"

cat > "$config" <<NEON
includes:
    - $root/phpstan.neon.dist
parameters:
    tmpDir: $root/.cache/phpstan-$version
    scanDirectories:
        - $sources/classes
        - $sources/src
    scanFiles:
        - $sources/config/alias.php
        - $root/.cache/aliases-$version.php
NEON

"$root/vendor/bin/phpstan" analyse --configuration "$config" --memory-limit 1G --no-progress
