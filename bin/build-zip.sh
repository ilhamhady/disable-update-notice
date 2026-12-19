#!/usr/bin/env bash
# Build installable plugin zips with a fixed top-level folder, so WordPress
# offers "Replace current with uploaded" when updating.
#
# Usage: bin/build-zip.sh [ref] [output-dir]
#   ref         git ref to package (default: HEAD)
#   output-dir  where to write the zips (default: parent of the repo)
#
# Produces:
#   disable-update-notice.zip
#   disable-update-notice-<version>.zip
# Both contain a single folder, disable-update-notice/, with only the files
# tracked in git. Hidden and git-related files are excluded.
set -euo pipefail

SLUG="disable-update-notice"
MAIN_FILE="disable-plugin-update-notices.php"

repo_root="$(git rev-parse --show-toplevel)"
cd "$repo_root"

ref="${1:-HEAD}"
out_dir="${2:-$(dirname "$repo_root")}"
mkdir -p "$out_dir"
out_dir="$(cd "$out_dir" && pwd)"

version="$(git show "$ref:$MAIN_FILE" | sed -n 's/^Version:[[:space:]]*//p' | tr -d '[:space:]')"
if [ -z "$version" ]; then
  echo "Could not read Version from $MAIN_FILE at $ref" >&2
  exit 1
fi

work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

# Export tracked files, honoring export-ignore from the working tree's .gitattributes
git archive --worktree-attributes --format=tar --prefix="$SLUG/" "$ref" | tar -x -C "$work"

# Belt and braces: drop any hidden file or folder that slipped through
find "$work/$SLUG" -name '.*' -exec rm -rf {} +

versioned="$out_dir/$SLUG-$version.zip"
plain="$out_dir/$SLUG.zip"
rm -f "$versioned" "$plain"
(cd "$work" && zip -qrX "$versioned" "$SLUG")
cp "$versioned" "$plain"

echo "Built $SLUG $version from $ref:"
echo "  $versioned"
echo "  $plain"
unzip -l "$versioned"
