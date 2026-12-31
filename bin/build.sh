#!/usr/bin/env bash
# Builds the installable ZIP in dist/. The folder name inside it must never change:
# WordPress uses it to recognize the plugin when updating.
set -euo pipefail
cd "$(dirname "$0")/.."
folder=c2b-divi-projects
mkdir -p "dist/$folder"
cp -R c2b-divi-projects.php fields.php LICENSE "dist/$folder/"
cd dist
zip -qrX create2be-divi-dynamic-content.zip "$folder"
echo "dist/create2be-divi-dynamic-content.zip"
