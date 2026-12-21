#!/bin/bash
#
# Build a static PHP embed SAPI instrumented for libFuzzer, ASan and UBSan.
# Usage: fuzz/build-php.sh <php-version> <tar.xz-sha256> <install-prefix>
# Set CC/CXX to override the default clang/clang++.

set -euo pipefail

readonly SANITIZER_CFLAGS='-fsanitize=fuzzer-no-link -g -O1 -fno-omit-frame-pointer'

err() {
  echo "[$(date +'%Y-%m-%dT%H:%M:%S%z')]: $*" >&2
}

main() {
  if (( $# != 3 )); then
    err "Usage: $0 <php-version> <tar.xz-sha256> <install-prefix>"
    exit 1
  fi

  local version="$1"
  local sha256="$2"
  local prefix="$3"
  local tarball="php-${version}.tar.xz"

  BUILD_DIR="$(mktemp -d)"
  trap 'rm -rf "${BUILD_DIR}"' EXIT
  local build_dir="${BUILD_DIR}"

  curl -fsSL -o "${build_dir}/${tarball}" \
    "https://www.php.net/distributions/${tarball}"
  if ! echo "${sha256}  ${build_dir}/${tarball}" | sha256sum -c --quiet; then
    err "Checksum mismatch for ${tarball}"
    exit 1
  fi

  tar -xJf "${build_dir}/${tarball}" -C "${build_dir}"
  cd "${build_dir}/php-${version}"

  ./configure \
    CC="${CC:-clang}" CXX="${CXX:-clang++}" \
    CFLAGS="${SANITIZER_CFLAGS}" CXXFLAGS="${SANITIZER_CFLAGS}" \
    --prefix="${prefix}" \
    --disable-all \
    --disable-cgi \
    --disable-phpdbg \
    --enable-embed=static \
    --without-pcre-jit \
    --enable-address-sanitizer \
    --enable-undefined-sanitizer \
    --enable-debug-assertions

  make -j"$(nproc)"
  make install
}

main "$@"
