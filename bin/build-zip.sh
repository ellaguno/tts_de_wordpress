#!/usr/bin/env bash
# Build a clean distributable ZIP (for WordPress.org or manual install).
# Only production files are included: no .git, .claude, composer, docs or dev tooling.
set -euo pipefail
cd "$(dirname "$0")/.."
SLUG=tts-sesolibre
VERSION=$(grep -m1 -E '^\s*\*\s*Version:' wp-tts-plugin.php | awk '{print $NF}')
STABLE=$(grep -m1 -E '^Stable tag:' readme.txt | awk '{print $NF}')
if [ "$VERSION" != "$STABLE" ]; then
  echo "Version mismatch: plugin header $VERSION vs readme Stable tag $STABLE" >&2
  exit 1
fi
BUILD=$(mktemp -d)
trap 'rm -rf "$BUILD"' EXIT
mkdir -p "$BUILD/$SLUG" dist
cp -r wp-tts-plugin.php readme.txt src templates assets languages "$BUILD/$SLUG/"
find "$BUILD/$SLUG" -name '.*' -exec rm -rf {} +
rm -f "dist/$SLUG-$VERSION.zip"
(cd "$BUILD" && zip -qr9 - "$SLUG") > "dist/$SLUG-$VERSION.zip"
echo "dist/$SLUG-$VERSION.zip ($(du -h "dist/$SLUG-$VERSION.zip" | cut -f1))"
