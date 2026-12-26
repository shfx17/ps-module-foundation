#!/usr/bin/env bash
# Builds the example module the way the README tells module authors to release theirs, with a
# private copy of this package. Usage: tools/build-demo.sh <php-scoper.phar> <output directory>
set -euo pipefail

scoper="$(realpath "${1:?path to php-scoper.phar is required}")"
output="${2:?output directory is required}"
root="$(cd "$(dirname "$0")/.." && pwd)"

if [ -e "$output/demofoundation" ]; then
    echo "$output/demofoundation already exists." >&2
    exit 1
fi

mkdir -p "$output"
output="$(cd "$output" && pwd)"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

"$root/tools/assemble-demo.sh" "$work/demofoundation"
cd "$work/demofoundation"
php -d memory_limit=1G "$scoper" add-prefix --output-dir="$output/demofoundation" --no-interaction --quiet
composer dump-autoload --working-dir="$output/demofoundation" --classmap-authoritative --no-dev --quiet

if grep -rnE '^namespace Shfx17' "$output/demofoundation" --include='*.php'; then
    echo 'The package was not prefixed.' >&2
    exit 1
fi

grep -rqE '^namespace DemoFoundation\\Vendor\\Shfx17' "$output/demofoundation/vendor" --include='*.php'
echo "Built $output/demofoundation"
