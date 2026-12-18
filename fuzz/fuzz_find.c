#include <stdint.h>
#include <stdlib.h>
#include <string.h>

/* php_json.h needs php.h first */
/* clang-format off */
#include "php.h"
#include "ext/json/php_json.h"
/* clang-format on */
#include "php_embed.h"
#include "zend_exceptions.h"

#define QUERY_DOC_SEPARATOR '\n'
#define JSON_MAX_DEPTH 64

/* Chained ".." is O(n^k); cap it so runs aren't flooded by known timeouts and OOMs. */
#define MAX_RECURSIVE_DESCENTS 2

static const char DEFAULT_DOC[] =
    "{\"a\":1,\"b\":\"x\",\"c\":[1,2.5,\"s\",true,false,null],"
    "\"d\":{\"a\":{\"a\":\"y\",\"e\":[{\"a\":3},{\"b\":[]}]}},\"\":{}}";

extern zend_module_entry jsonpath_module_entry;
extern zend_class_entry* jsonpath_ce;

/* zend_register_functions() keeps only a past-the-end pointer to return-type-only arg_info, which LSan can't see */
const char* __lsan_default_suppressions(void) {
  return "leak:zend_register_functions\n";
}

static int startup_with_jsonpath(sapi_module_struct* sapi_module) {
  return php_module_startup(sapi_module, &jsonpath_module_entry);
}

static void shutdown_php(void) {
  php_module_shutdown();
  sapi_shutdown();
}

int LLVMFuzzerInitialize(int* argc, char*** argv) {
  (void)argc;
  (void)argv;

  putenv("USE_ZEND_ALLOC=0");

  php_embed_module.startup = startup_with_jsonpath;
  if (php_embed_init(0, NULL) != SUCCESS) {
    abort();
  }
  php_request_shutdown(NULL);
  atexit(shutdown_php);

  return 0;
}

/* Upper bound: a run of k dots lexes as k - 1 descents; dots inside literals are counted too */
static size_t count_recursive_descents(const char* query, size_t len) {
  size_t count = 0;
  for (size_t i = 1; i < len; i++) {
    if (query[i - 1] == '.' && query[i] == '.') {
      count++;
    }
  }
  return count;
}

static void decode_doc(zval* doc, const char* json, size_t len) {
  /* The JSON scanner reads up to a terminating NUL, which fuzzer input lacks. */
  zend_string* terminated = zend_string_init(json, len, 0);
  php_json_decode_ex(doc, ZSTR_VAL(terminated), len, PHP_JSON_OBJECT_AS_ARRAY, JSON_MAX_DEPTH);
  zend_string_release(terminated);
  if (Z_TYPE_P(doc) == IS_ARRAY) {
    return;
  }

  zval_ptr_dtor(doc);
  php_json_decode_ex(doc, DEFAULT_DOC, sizeof(DEFAULT_DOC) - 1, PHP_JSON_OBJECT_AS_ARRAY, JSON_MAX_DEPTH);
}

static void set_global(const char* name, zval* value) {
  zend_hash_str_update(&EG(symbol_table), name, strlen(name), value);
}

/* A PHP frame is needed so JsonPathException is catchable instead of a fatal error. */
static const char FIND_SCRIPT[] =
    "try { (new \\JsonPath\\JsonPath())->find($doc, $query); } "
    "catch (\\JsonPath\\JsonPathException $e) {}";

static void run_find(const char* query, size_t query_len, const char* json, size_t json_len) {
  zval doc, expression;

  decode_doc(&doc, json, json_len);
  ZVAL_STRINGL(&expression, query, query_len);
  set_global("doc", &doc);
  set_global("query", &expression);

  zend_eval_stringl(FIND_SCRIPT, sizeof(FIND_SCRIPT) - 1, NULL, "fuzz_find");
}

static void start_request(void) {
  if (php_request_startup() == FAILURE) {
    abort();
  }
  SG(headers_sent) = 1;
  SG(request_info).no_headers = 1;
}

int LLVMFuzzerTestOneInput(const uint8_t* data, size_t size) {
  const char* input = (const char*)data;
  const char* separator = memchr(input, QUERY_DOC_SEPARATOR, size);
  size_t query_len = separator ? (size_t)(separator - input) : size;
  const char* json = separator ? separator + 1 : "";
  size_t json_len = separator ? size - query_len - 1 : 0;

  if (count_recursive_descents(input, query_len) > MAX_RECURSIVE_DESCENTS) {
    return -1;
  }

  start_request();

  bool bailed_out = false;
  zend_try {
    run_find(input, query_len, json, json_len);
  }
  zend_catch {
    bailed_out = true;
  }
  zend_end_try();

  /* Fatal errors (e.g. an uncaught non-JsonPath exception) are findings. */
  if (bailed_out) {
    abort();
  }

  php_request_shutdown(NULL);

  return 0;
}
