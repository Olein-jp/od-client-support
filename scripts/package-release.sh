#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."
root=$PWD
slug=od-client-support
version=${1:-}
header_version=$(awk '$1 == "*" && $2 == "Version:" { print $3; exit }' "$slug.php")

if [[ ! "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ || "$version" != "$header_version" ]]; then
    echo "タグに x.y.z 形式でメイン PHP と同じ版を指定してください（現在: ${header_version}）。" >&2
    exit 1
fi

stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT
mkdir "$stage/$slug"
cp "$slug.php" uninstall.php LICENSE README.md CHANGELOG.md "$stage/$slug/"
mkdir "$stage/$slug/config" "$stage/$slug/assets"
cp config/support.php "$stage/$slug/config/"
cp assets/dashboard-widget.css assets/site-info.js "$stage/$slug/assets/"
if [[ -d assets/images ]]; then
    mkdir "$stage/$slug/assets/images"
    shopt -s nocasematch
    for image in assets/images/*; do
        filename=${image##*/}
        if [[ -f "$image" && ! -L "$image" && "$filename" =~ ^[a-z0-9][a-z0-9._-]*\.(png|jpe?g|gif|webp|avif)$ ]]; then
            cp "$image" "$stage/$slug/assets/images/"
        fi
    done
    shopt -u nocasematch
fi
bash scripts/build-runtime.sh "$stage/$slug"

# 配布 ZIP 単体で分離済みの依存を解決できることを確認する。
php -r '
    require $argv[1];
    exit(class_exists(OleinDesign\ClientSupport\Vendor\Inc2734\WP_GitHub_Plugin_Updater\Bootstrap::class)
        && class_exists(OleinDesign\ClientSupport\Vendor\Parsedown::class) ? 0 : 1);
' "$stage/$slug/vendor-scoped/autoload.php"

(
    cd "$stage"
    zip -q -r "$slug.zip" "$slug"
    unzip -tq "$slug.zip"
)
mkdir -p dist
mv "$stage/$slug.zip" "dist/$slug.zip"
echo "$root/dist/$slug.zip"
