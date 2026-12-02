#!/usr/bin/env bash
set -euo pipefail

# NativePHP's default PHP binaries omit pdo_mysql. Fetch StaticPHP 8.5 CLI
# builds that include it and zip them in the layout NativePHP expects:
#   php-bin/bin/<os>/<arch>/php-8.5.zip
#
# Set NATIVEPHP_PHP_BINARY_PATH=php-bin/ before `php artisan native:build`.
# The trailing slash matters: NativePHP concatenates bin/ onto that value.

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DEST="${ROOT}/php-bin/bin"
TMP="${ROOT}/php-bin/tmp"
MINOR="8.5"
SAPI="cli"

mkdir -p "${TMP}" "${DEST}"

resolve() {
    local combination="$1"
    local os="$2"
    local arch="$3"

    curl -fsSL "https://staticphp.sh/fetch.php?combination=${combination}&version=${MINOR}&os=${os}&arch=${arch}&sapi=${SAPI}&format=json"
}

pack_binary() {
    local native_os="$1"
    local native_arch="$2"
    local binary_path="$3"
    local zipdir="${DEST}/${native_os}/${native_arch}"

    mkdir -p "${zipdir}"
    rm -f "${zipdir}/php-${MINOR}.zip"
    (cd "$(dirname "${binary_path}")" && zip -j "${zipdir}/php-${MINOR}.zip" "$(basename "${binary_path}")")
    echo "Wrote ${zipdir}/php-${MINOR}.zip"
}

fetch_unix() {
    local combination="$1"
    local os="$2"
    local arch="$3"
    local native_os="$4"
    local native_arch="$5"
    local json url sha file extract

    json="$(resolve "${combination}" "${os}" "${arch}")"
    url="$(python3 -c 'import json,sys; print(json.load(sys.stdin)["url"])' <<<"${json}")"
    sha="$(python3 -c 'import json,sys; print(json.load(sys.stdin)["sha256"])' <<<"${json}")"
    file="$(python3 -c 'import json,sys; print(json.load(sys.stdin)["file"])' <<<"${json}")"

    echo "Downloading ${file}"
    curl -fL --retry 4 --retry-delay 4 -o "${TMP}/${file}" "${url}"
    echo "${sha}  ${TMP}/${file}" | shasum -a 256 -c -

    extract="${TMP}/extract-${native_os}-${native_arch}"
    rm -rf "${extract}"
    mkdir -p "${extract}"
    tar -xzf "${TMP}/${file}" -C "${extract}" php
    chmod +x "${extract}/php"

    if [[ "${os}" == "macos" && "$(uname -m)" == "arm64" && "${arch}" == "aarch64" ]]; then
        if ! "${extract}/php" -r 'exit(extension_loaded("pdo_mysql") ? 0 : 1);'; then
            echo "error: downloaded PHP is missing pdo_mysql" >&2
            exit 1
        fi
    fi

    pack_binary "${native_os}" "${native_arch}" "${extract}/php"
}

fetch_windows() {
    local combination="$1"
    local json url sha file extract binary

    json="$(resolve "${combination}" windows x86_64)"
    url="$(python3 -c 'import json,sys; print(json.load(sys.stdin)["url"])' <<<"${json}")"
    sha="$(python3 -c 'import json,sys; print(json.load(sys.stdin)["sha256"])' <<<"${json}")"
    file="$(python3 -c 'import json,sys; print(json.load(sys.stdin)["file"])' <<<"${json}")"

    echo "Downloading ${file}"
    curl -fL --retry 4 --retry-delay 4 -o "${TMP}/${file}" "${url}"
    echo "${sha}  ${TMP}/${file}" | shasum -a 256 -c -

    extract="${TMP}/extract-win-x64"
    rm -rf "${extract}"
    mkdir -p "${extract}"
    unzip -qo "${TMP}/${file}" -d "${extract}"

    if [[ -f "${extract}/php.exe" ]]; then
        binary="${extract}/php.exe"
    else
        binary="$(find "${extract}" -name 'php.exe' -type f | head -n 1)"
    fi

    if [[ -z "${binary}" || ! -f "${binary}" ]]; then
        echo "error: windows zip did not contain php.exe" >&2
        exit 1
    fi

    pack_binary win x64 "${binary}"
}

fetch_unix common macos aarch64 mac arm64

# Intel macOS is not always published for this PHP line; skip if the resolver 404s.
if curl -fsSL "https://staticphp.sh/fetch.php?combination=common&version=${MINOR}&os=macos&arch=x86_64&sapi=${SAPI}&format=json" >/dev/null 2>&1; then
    fetch_unix common macos x86_64 mac x64
else
    echo "No macos x86_64 ${MINOR} common build published; arm64 only."
fi

fetch_unix common linux x86_64 linux x64
fetch_unix common linux aarch64 linux arm64

# Windows StaticPHP publishes spc-max / spc-min, not the unix "common" combo.
fetch_windows spc-max

echo
echo "Set NATIVEPHP_PHP_BINARY_PATH=php-bin/ then run:"
echo "  php artisan native:build mac arm64"
echo "  php artisan native:build win x64"
echo "  php artisan native:build linux x64"
