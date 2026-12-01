#!/usr/bin/env bash
set -euo pipefail

# NativePHP's default PHP binaries omit pdo_mysql. Fetch a StaticPHP 8.5 CLI
# build that includes it and zip it in the layout NativePHP expects:
#   php-bin/bin/mac/<arch>/php-8.5.zip
#
# Set NATIVEPHP_PHP_BINARY_PATH=php-bin before `php artisan native:build`.

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DEST="${ROOT}/php-bin/bin"
TMP="${ROOT}/php-bin/tmp"
MINOR="8.5"
COMBINATION="common"
SAPI="cli"

mkdir -p "${TMP}" "${DEST}"

fetch_one() {
    local os="$1"
    local arch="$2"
    local native_os="$3"
    local native_arch="$4"
    local json url sha file zipdir

    json="$(curl -fsSL "https://staticphp.sh/fetch.php?combination=${COMBINATION}&version=${MINOR}&os=${os}&arch=${arch}&sapi=${SAPI}&format=json")"
    url="$(python3 -c 'import json,sys; print(json.load(sys.stdin)["url"])' <<<"${json}")"
    sha="$(python3 -c 'import json,sys; print(json.load(sys.stdin)["sha256"])' <<<"${json}")"
    file="$(python3 -c 'import json,sys; print(json.load(sys.stdin)["file"])' <<<"${json}")"

    echo "Downloading ${file}"
    curl -fL --retry 4 --retry-delay 4 -o "${TMP}/${file}" "${url}"
    echo "${sha}  ${TMP}/${file}" | shasum -a 256 -c -

    rm -rf "${TMP}/extract-${native_arch}"
    mkdir -p "${TMP}/extract-${native_arch}"
    tar -xzf "${TMP}/${file}" -C "${TMP}/extract-${native_arch}" php
    chmod +x "${TMP}/extract-${native_arch}/php"

    if ! "${TMP}/extract-${native_arch}/php" -r 'exit(extension_loaded("pdo_mysql") ? 0 : 1);'; then
        echo "error: downloaded PHP is missing pdo_mysql" >&2
        exit 1
    fi

    zipdir="${DEST}/${native_os}/${native_arch}"
    mkdir -p "${zipdir}"
    rm -f "${zipdir}/php-${MINOR}.zip"
    (cd "${TMP}/extract-${native_arch}" && zip -j "${zipdir}/php-${MINOR}.zip" php)
    echo "Wrote ${zipdir}/php-${MINOR}.zip"
}

fetch_one macos aarch64 mac arm64

# Intel macOS is not always published for this PHP line; skip if the resolver 404s.
if curl -fsSL "https://staticphp.sh/fetch.php?combination=${COMBINATION}&version=${MINOR}&os=macos&arch=x86_64&sapi=${SAPI}&format=json" >/dev/null 2>&1; then
    fetch_one macos x86_64 mac x64
else
    echo "No macos x86_64 ${MINOR} ${COMBINATION} build published; arm64 only."
fi

echo
echo "Set NATIVEPHP_PHP_BINARY_PATH=php-bin/ then run:"
echo "  php artisan native:build mac arm64"
