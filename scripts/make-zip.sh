#!/usr/bin/env bash
# Package SocietyCare as a clean ZIP for sharing.
# Usage: bash scripts/make-zip.sh [output-path]
# Default output: ../societycare.zip (next to the project folder).
set -euo pipefail

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PROJECT_NAME="$(basename "$PROJECT_DIR")"
OUTPUT="${1:-$(dirname "$PROJECT_DIR")/${PROJECT_NAME}.zip}"

if ! command -v zip >/dev/null 2>&1; then
    echo "The 'zip' command is required (apt install zip / brew install zip)." >&2
    exit 1
fi

case "$OUTPUT" in
    /*) ;;
    *) OUTPUT="$(pwd)/$OUTPUT" ;;
esac

rm -f "$OUTPUT"

cd "$(dirname "$PROJECT_DIR")"

zip -r -q "$OUTPUT" "$PROJECT_NAME" \
    -x "$PROJECT_NAME/vendor/*" \
    -x "$PROJECT_NAME/node_modules/*" \
    -x "$PROJECT_NAME/dist/*" \
    -x "$PROJECT_NAME/.env" \
    -x "$PROJECT_NAME/.env.backup" \
    -x "$PROJECT_NAME/.env.production" \
    -x "$PROJECT_NAME/.git/*" \
    -x "$PROJECT_NAME/.idea/*" \
    -x "$PROJECT_NAME/.vscode/*" \
    -x "$PROJECT_NAME/.phpunit.cache/*" \
    -x "$PROJECT_NAME/.phpunit.result.cache" \
    -x "$PROJECT_NAME/public/storage" \
    -x "$PROJECT_NAME/public/storage/*" \
    -x "$PROJECT_NAME/public/hot" \
    -x "$PROJECT_NAME/public/build/*" \
    -x "$PROJECT_NAME/storage/logs/*.log" \
    -x "$PROJECT_NAME/storage/framework/cache/data/*" \
    -x "$PROJECT_NAME/storage/framework/sessions/*" \
    -x "$PROJECT_NAME/storage/framework/views/*.php" \
    -x "$PROJECT_NAME/storage/framework/testing/*" \
    -x "$PROJECT_NAME/storage/app/public/complaints/*" \
    -x "$PROJECT_NAME/storage/app/private/*" \
    -x "$PROJECT_NAME/database/*.sqlite" \
    -x "*.DS_Store" \
    -x "*/Thumbs.db"

# Keep empty runtime folders (Laravel needs them to exist) via their .gitignore files.
zip -q "$OUTPUT" \
    "$PROJECT_NAME/storage/logs/.gitignore" \
    "$PROJECT_NAME/storage/framework/cache/data/.gitignore" \
    "$PROJECT_NAME/storage/framework/sessions/.gitignore" \
    "$PROJECT_NAME/storage/framework/views/.gitignore" 2>/dev/null || true

echo "Created $OUTPUT ($(du -h "$OUTPUT" | cut -f1))"
echo "Next: unzip, then run: composer install && cp .env.example .env && php artisan key:generate"
