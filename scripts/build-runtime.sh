#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."
target=$(cd "${1:-.}" && pwd)
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT

cp composer.json composer.lock "$stage/"
COMPOSER_VENDOR_DIR="$stage/dependencies" composer --working-dir="$stage" install \
    --no-dev --no-scripts --no-plugins --no-interaction --prefer-dist

# 依存自体の名前空間を変換し、WordPress や他プラグインのクラスと分離する。
scoper="$PWD/vendor/bin/php-scoper"
config="$PWD/scripts/scoper.inc.php"
(
    cd "$stage/dependencies"
    "$scoper" scope --config="$config" --output-dir="$stage/runtime" --no-interaction \
        inc2734/wp-github-plugin-updater/src erusev/parsedown/Parsedown.php
    cp inc2734/wp-github-plugin-updater/LICENSE "$stage/runtime/inc2734/wp-github-plugin-updater/"
    cp erusev/parsedown/LICENSE.txt "$stage/runtime/erusev/parsedown/"
)

# 変換前の PSR-0/PSR-4 設定を使わず、変換後のクラスからローダーを生成する。
cat > "$stage/runtime/composer.json" <<'JSON'
{
  "autoload": {
    "classmap": ["inc2734/wp-github-plugin-updater/src/", "erusev/parsedown/Parsedown.php"]
  },
  "config": {
    "vendor-dir": ".",
    "autoloader-suffix": "ODClientSupportScoped",
    "prepend-autoloader": false
  }
}
JSON
composer --working-dir="$stage/runtime" dump-autoload --classmap-authoritative --no-interaction
rm "$stage/runtime/composer.json"

mkdir -p "$target/vendor-scoped"
rsync -a --delete "$stage/runtime/" "$target/vendor-scoped/"
