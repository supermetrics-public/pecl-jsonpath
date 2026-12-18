# Fuzzing

`fuzz_find.c` is a libFuzzer harness that calls `JsonPath::find()` through a statically linked PHP embed SAPI, with
ASan and UBSan enabled.

Input format: the bytes before the first newline are the query, the rest is a JSON document (decoded with
`json_decode(..., true)`). Invalid or non-array documents fall back to a built-in sample document.

## Build

Requires clang (set `CC`/`CXX` to use e.g. `clang-20`).

```sh
# Once: instrumented PHP (version and tar.xz sha256 from php.net)
fuzz/build-php.sh 8.6.1 <sha256> ~/.cache/jsonpath-fuzz/php-8.6

fuzz/build-fuzzer.sh ~/.cache/jsonpath-fuzz/php-8.6
```

## Run

```sh
mkdir -p fuzz/out/corpus
fuzz/out/fuzz_find -dict=fuzz/jsonpath.dict -timeout=10 -rss_limit_mb=2048 fuzz/out/corpus fuzz/corpus
```

Replay inputs (no fuzzing): `fuzz/out/fuzz_find fuzz/corpus/*` or `fuzz/out/fuzz_find crash-<sha1>`.

## CI

`.github/workflows/fuzz.yml` replays `fuzz/corpus/` on pull requests and fuzzes nightly. Nightly output is never
printed: on a finding, the job uploads `fuzz-findings.tar.gz.age`, encrypted to `fuzz/age-recipient.txt`.

```sh
age -d -i <private-key-file> fuzz-findings.tar.gz.age | tar -xz
```

Findings may be security issues: handle them privately (GitHub security advisory), not in public issues or PRs.

After a fix, add the crashing input to `fuzz/corpus/` with a descriptive name, plus a `.phpt` regression test.
