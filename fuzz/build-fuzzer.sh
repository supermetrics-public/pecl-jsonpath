#!/bin/bash
#
# Build the libFuzzer harness against a PHP built by fuzz/build-php.sh.
# Usage: fuzz/build-fuzzer.sh <php-install-prefix>
# Output: fuzz/out/fuzz_find
# Set CC to override the default clang.

set -euo pipefail

err() {
  echo "[$(date +'%Y-%m-%dT%H:%M:%S%z')]: $*" >&2
}

main() {
  if (( $# != 1 )); then
    err "Usage: $0 <php-install-prefix>"
    exit 1
  fi

  local prefix="$1"
  local php_config="${prefix}/bin/php-config"
  local repo_root
  repo_root="$(cd "$(dirname "$0")/.." && pwd)"

  if [[ ! -x "${php_config}" ]]; then
    err "php-config not found at ${php_config}; run fuzz/build-php.sh first"
    exit 1
  fi

  local -a includes libs
  read -r -a includes <<< "$("${php_config}" --includes)"
  read -r -a libs <<< "$("${php_config}" --libs)"

  # shellcheck disable=SC2054 # commas belong to -fsanitize
  local -a cflags=(
    -D_GNU_SOURCE
    -g -O1 -fno-omit-frame-pointer
    -fsanitize=fuzzer,address,undefined
    -fno-sanitize-recover=undefined
  )

  mkdir -p "${repo_root}/fuzz/out"
  "${CC:-clang}" "${cflags[@]}" \
    "${includes[@]}" \
    -I"${prefix}/include/php/sapi/embed" \
    "${repo_root}/jsonpath.c" \
    "${repo_root}"/src/jsonpath/*.c \
    "${repo_root}/fuzz/fuzz_find.c" \
    "${prefix}/lib/libphp.a" \
    "${libs[@]}" \
    -o "${repo_root}/fuzz/out/fuzz_find"
}

main "$@"
