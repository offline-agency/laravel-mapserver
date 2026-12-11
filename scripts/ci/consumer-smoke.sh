#!/usr/bin/env bash
# Usage: consumer.sh <package-dir> <framework-constraint> <testbench-core-constraint>
set -euo pipefail
PKG="$1"; FW="$2"; TB="$3"
DIR="$(mktemp -d)/consumer"
mkdir -p "$DIR"
cat > "$DIR/composer.json" <<JSON
{
    "name": "smoke/consumer",
    "type": "project",
    "repositories": [{"type": "path", "url": "$PKG", "options": {"symlink": false, "versions": {"offline-agency/laravel-mapserver": "dev-smoke"}}}],
    "require": {
        "laravel/framework": "$FW",
        "orchestra/testbench-core": "$TB",
        "offline-agency/laravel-mapserver": "dev-smoke"
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}
JSON
composer update --working-dir="$DIR" --prefer-dist --no-interaction --no-progress --quiet
composer show --working-dir="$DIR" laravel/framework | grep -E '^versions'
composer show --working-dir="$DIR" orchestra/testbench-core | grep -E '^versions'
php "$PKG/scripts/ci/consumer-smoke.php" "$DIR" "$PKG"
