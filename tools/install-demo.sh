#!/usr/bin/env bash
# Installs the example module in a shop. Usage: tools/install-demo.sh <shop directory> [module built by build-demo.sh]
set -euo pipefail

shop="$(cd "${1:?shop directory is required}" && pwd)"
root="$(cd "$(dirname "$0")/.." && pwd)"
module="$shop/modules/demofoundation"

if [ -n "${2:-}" ]; then
    rm -rf "$module"
    cp -r "$2" "$module"
else
    "$root/tools/assemble-demo.sh" "$module"
fi

php -d memory_limit=1G "$shop/bin/console" prestashop:module install demofoundation --no-interaction
