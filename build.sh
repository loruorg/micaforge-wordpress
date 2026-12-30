#!/bin/sh
# Writes the package for WordPress: dist/micaforge.<version>.zip with the folder micaforge/ in it.
set -eu
cd "$(dirname "$0")"
version=$(sed -n 's/^ \* Version: *//p' micaforge/micaforge.php)
grep -q "^Stable tag: $version\$" micaforge/readme.txt || { echo "readme.txt has another version than $version" >&2; exit 1; }
grep -q "^const VERSION = '$version';" micaforge/micaforge.php || { echo "VERSION is not $version" >&2; exit 1; }
mkdir -p dist
rm -f "dist/micaforge.$version.zip"
zip -qrX "dist/micaforge.$version.zip" micaforge -x '*.DS_Store'
echo "$PWD/dist/micaforge.$version.zip"
