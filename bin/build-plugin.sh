#!/usr/bin/env bash
set -euo pipefail

SLUG="subscribe-plus-for-mc4wp"
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ZIP_PATH="${ROOT_DIR}/${SLUG}.zip"

STAGE_ROOT="$(mktemp -d)"
trap 'rm -rf "${STAGE_ROOT}"' EXIT
STAGE_DIR="${STAGE_ROOT}/${SLUG}"
mkdir -p "${STAGE_DIR}"

cd "${ROOT_DIR}"

cp "${SLUG}.php" "${STAGE_DIR}/"
cp -R app "${STAGE_DIR}/app"

if [ -d assets/build ]; then
  mkdir -p "${STAGE_DIR}/assets"
  cp -R assets/build "${STAGE_DIR}/assets/build"
fi

[ -d languages ] && cp -R languages "${STAGE_DIR}/languages"

for f in readme.txt LICENSE LICENSE.md; do
  [ -f "$f" ] && cp "$f" "${STAGE_DIR}/"
done

cp composer.json "${STAGE_DIR}/"
[ -f composer.lock ] && cp composer.lock "${STAGE_DIR}/"

(
  cd "${STAGE_DIR}"
  composer install --no-dev --optimize-autoloader --no-interaction --quiet
  # composer.json stays: WordPress.org expects it next to vendor/.
  rm -f composer.lock
  rm -rf vendor/bin
)

find "${STAGE_DIR}" -type d -name '.git' -prune -exec rm -rf {} +
find "${STAGE_DIR}" -type f -name '.DS_Store' -delete

rm -f "${ZIP_PATH}"
(
  cd "${STAGE_ROOT}"
  zip -rq "${ZIP_PATH}" "${SLUG}"
)

SIZE=$(du -h "${ZIP_PATH}" | awk '{print $1}')
echo "Built ${ZIP_PATH} (${SIZE})"
