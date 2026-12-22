#include "interpreter.h"

#include "exceptions.h"
#include "ext/pcre/php_pcre.h"
#include "lexer.h"

#define BOOL_ERR -1
#define RETURN_NULL_IF_ERR(val) \
  if (val < 0) return NULL
#define BOOL_OR_ERR int

struct descent_frame {
  const HashTable* ht;
  const struct descent_frame* parent;
};

struct compare_state {
  HashTable pairs;
  bool initialized;
};

static bool consume_traversal_work(struct eval_budget* budget);
static BOOL_OR_ERR identical_values(zval* left, zval* right, struct eval_budget* budget);
static BOOL_OR_ERR identical_values_internal(zval* left, zval* right, struct eval_budget* budget,
                                             struct compare_state* state);
static BOOL_OR_ERR evaluate_binary(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_budget* budget);
static BOOL_OR_ERR evaluate_expression(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_budget* budget);
static BOOL_OR_ERR evaluate_unary(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_budget* budget);
static bool should_stop_iteration(const struct eval_context* ctx);
static BOOL_OR_ERR negate(BOOL_OR_ERR result);
static bool can_check_inequality(zval* lhs, zval* rhs);
static bool can_shortcut_binary_evaluation(const struct ast_node* operator, zval * operand);
static BOOL_OR_ERR compare_rgxp(zval* lh, zval* rh);
static int compare(zval* lh, zval* rh);
static void copy_result_or_continue(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx);
static void exec_expression(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx);
static void exec_index_filter(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx);
static void exec_node_filter(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx);
static void exec_recursive_descent(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx,
                                   const struct descent_frame* ancestors);
static bool is_ancestor(const HashTable* ht, const struct descent_frame* ancestors);
static bool is_stack_exhausted(void);
static void exec_selector(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx);
static void exec_slice(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx);
static void exec_wildcard(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx);
static zval* evaluate_primary(struct ast_node* src, zval* tmp_dest, zval* arr_head, zval* arr_cur,
                              struct eval_budget* budget);

void eval_ast(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx) {
  if (tok == NULL) {
    return;
  }

  ZVAL_DEREF(arr_cur);

  /* Userland callbacks (regex __toString) can replace reference-shared arrays. Keep this level's value alive and
   * detached from the caller's reference target for the whole traversal. */
  zval held;
  ZVAL_COPY_DEREF(&held, arr_cur);
  arr_cur = &held;

  switch (tok->type) {
    case AST_UNION_KEY:
      exec_node_filter(arr_head, arr_cur, tok, ctx);
      break;
    case AST_UNION_INDEX:
      exec_index_filter(arr_head, arr_cur, tok, ctx);
      break;
    case AST_UNION_SLICE:
      exec_slice(arr_head, arr_cur, tok, ctx);
      break;
    case AST_CUR_NODE:
    case AST_ROOT:
      copy_result_or_continue(arr_head, arr_cur, tok, ctx);
      break;
    case AST_RECURSE:
      tok = tok->next;
      exec_recursive_descent(arr_head, arr_cur, tok, ctx, NULL);
      break;
    case AST_SELECTOR:
      exec_selector(arr_head, arr_cur, tok, ctx);
      break;
    case AST_WILD_CARD:
      exec_wildcard(arr_head, arr_cur, tok, ctx);
      break;
    case AST_EXPR:
      exec_expression(arr_head, arr_cur, tok, ctx);
      break;
    default:
      assert(0);
      break;
  }

  zval_ptr_dtor(&held);
}

static void exec_selector(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx) {
  if (arr_cur == NULL || Z_TYPE_P(arr_cur) != IS_ARRAY) {
    return;
  }

  zend_ulong idx;

  if (ZEND_HANDLE_NUMERIC_STR(tok->data.d_selector.val, tok->data.d_selector.len, idx)) {
    /* look up numeric index */
    arr_cur = zend_hash_index_find(HASH_OF(arr_cur), idx);
  } else {
    /* look up string index */
    arr_cur = zend_hash_str_find(HASH_OF(arr_cur), tok->data.d_selector.val, tok->data.d_selector.len);
  }

  if (arr_cur != NULL) {
    copy_result_or_continue(arr_head, arr_cur, tok, ctx);
  }
}

static void exec_wildcard(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx) {
  if (arr_cur == NULL || Z_TYPE_P(arr_cur) != IS_ARRAY) {
    return;
  }

  zval* data;

  ZEND_HASH_FOREACH_VAL_IND(HASH_OF(arr_cur), data) {
    if (!consume_traversal_work(ctx->budget)) {
      break;
    }
    copy_result_or_continue(arr_head, data, tok, ctx);
    if (should_stop_iteration(ctx)) {
      break;
    }
  }
  ZEND_HASH_FOREACH_END();
}

static bool consume_traversal_work(struct eval_budget* budget) {
  if (budget == NULL) {
    return true;
  }
  if (budget->limit > 0 && budget->work >= budget->limit) {
    throw_jsonpath_exception("Traversal exceeded maximum work");
    return false;
  }
  budget->work++;
  return true;
}

static zend_string* compare_pair_key(const HashTable* left, const HashTable* right) {
  zend_ulong left_key = (zend_ulong)(uintptr_t)left;
  zend_ulong right_key = (zend_ulong)(uintptr_t)right;
  if (left_key > right_key) {
    zend_ulong tmp = left_key;
    left_key = right_key;
    right_key = tmp;
  }
  char key_data[2 * sizeof(zend_ulong)];
  memcpy(key_data, &left_key, sizeof(left_key));
  memcpy(key_data + sizeof(left_key), &right_key, sizeof(right_key));
  return zend_string_init(key_data, sizeof(key_data), 0);
}

static BOOL_OR_ERR identical_arrays(HashTable* left, HashTable* right, struct eval_budget* budget, bool via_reference,
                                    struct compare_state* state) {
  if (left == right) {
    return 1;
  }
  if (zend_hash_num_elements(left) != zend_hash_num_elements(right)) {
    return 0;
  }
  if (is_stack_exhausted()) {
    throw_jsonpath_exception("Maximum nesting depth exceeded while comparing arrays");
    return BOOL_ERR;
  }

  zend_string* pair_key = NULL;
  bool registered = false;
  if (via_reference) {
    if (!consume_traversal_work(budget)) {
      return BOOL_ERR;
    }
    if (!state->initialized) {
      zend_hash_init(&state->pairs, 8, NULL, NULL, 0);
      state->initialized = true;
    }
    pair_key = compare_pair_key(left, right);
    if (zend_hash_exists(&state->pairs, pair_key)) {
      zend_string_release(pair_key);
      throw_jsonpath_exception("Nesting level too deep while comparing arrays");
      return BOOL_ERR;
    }
    zend_hash_add_empty_element(&state->pairs, pair_key);
    registered = true;
  }

  int result = 1;
  HashPosition pos_left, pos_right;
  zend_hash_internal_pointer_reset_ex(left, &pos_left);
  zend_hash_internal_pointer_reset_ex(right, &pos_right);

  for (;;) {
    zval* val_left = zend_hash_get_current_data_ex(left, &pos_left);
    zval* val_right = zend_hash_get_current_data_ex(right, &pos_right);
    if (val_left == NULL || val_right == NULL) {
      result = val_left == NULL && val_right == NULL;
      break;
    }
    if (!consume_traversal_work(budget)) {
      result = BOOL_ERR;
      break;
    }

    zend_string *key_left = NULL, *key_right = NULL;
    zend_ulong idx_left = 0, idx_right = 0;
    int type_left = zend_hash_get_current_key_ex(left, &key_left, &idx_left, &pos_left);
    int type_right = zend_hash_get_current_key_ex(right, &key_right, &idx_right, &pos_right);
    if (type_left != type_right) {
      result = 0;
      break;
    }
    if (type_left == HASH_KEY_IS_STRING) {
      if (!zend_string_equals(key_left, key_right)) {
        result = 0;
        break;
      }
    } else if (type_left == HASH_KEY_IS_LONG) {
      if (idx_left != idx_right) {
        result = 0;
        break;
      }
    } else {
      result = 0;
      break;
    }

    int equal = identical_values_internal(val_left, val_right, budget, state);
    if (equal != 1) {
      result = equal;
      break;
    }

    zend_hash_move_forward_ex(left, &pos_left);
    zend_hash_move_forward_ex(right, &pos_right);
  }

  if (registered) {
    zend_hash_del(&state->pairs, pair_key);
    zend_string_release(pair_key);
  }
  return result;
}

static BOOL_OR_ERR identical_values_internal(zval* left, zval* right, struct eval_budget* budget,
                                             struct compare_state* state) {
  bool via_reference = Z_ISREF_P(left) || Z_ISREF_P(right);
  ZVAL_DEREF(left);
  ZVAL_DEREF(right);
  if (Z_TYPE_P(left) != Z_TYPE_P(right)) {
    return 0;
  }
  if (Z_TYPE_P(left) == IS_ARRAY) {
    return identical_arrays(Z_ARRVAL_P(left), Z_ARRVAL_P(right), budget, via_reference, state);
  }
  return fast_is_identical_function(left, right);
}

static BOOL_OR_ERR identical_values(zval* left, zval* right, struct eval_budget* budget) {
  struct compare_state state = {0};
  int result = identical_values_internal(left, right, budget, &state);
  if (state.initialized) {
    zend_hash_destroy(&state.pairs);
  }
  return result;
}

static void exec_recursive_descent(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx,
                                   const struct descent_frame* ancestors) {
  if (arr_cur == NULL) {
    return;
  }

  bool via_reference = Z_ISREF_P(arr_cur);
  ZVAL_DEREF(arr_cur);

  if (Z_TYPE_P(arr_cur) != IS_ARRAY) {
    return;
  }

  if (is_stack_exhausted()) {
    throw_jsonpath_exception("Maximum nesting depth exceeded during recursive descent");
    return;
  }

  /* Retain the array so callbacks during eval_ast cannot replace or destroy the table being descended. */
  zval held;
  ZVAL_COPY_DEREF(&held, arr_cur);
  arr_cur = &held;

  const HashTable* ht = Z_ARRVAL_P(arr_cur);

  if (!consume_traversal_work(ctx->budget)) {
    zval_ptr_dtor(&held);
    return;
  }

  /* PHP arrays can only form cycles through references */
  if (via_reference && is_ancestor(ht, ancestors)) {
    zval_ptr_dtor(&held);
    return;
  }

  eval_ast(arr_head, arr_cur, tok, ctx);
  if (should_stop_iteration(ctx)) {
    zval_ptr_dtor(&held);
    return;
  }

  struct descent_frame frame = {ht, ancestors};
  zval* data;

  ZEND_HASH_FOREACH_VAL_IND(HASH_OF(arr_cur), data) {
    exec_recursive_descent(arr_head, data, tok, ctx, &frame);
    if (should_stop_iteration(ctx)) {
      break;
    }
  }
  ZEND_HASH_FOREACH_END();

  zval_ptr_dtor(&held);
}

/* Linear scan, run only on reference edges: a hash set would slow every descent to speed up long reference chains */
static bool is_ancestor(const HashTable* ht, const struct descent_frame* ancestors) {
  for (; ancestors != NULL; ancestors = ancestors->parent) {
    if (ancestors->ht == ht) {
      return true;
    }
  }
  return false;
}

static bool is_stack_exhausted(void) {
#ifdef ZEND_CHECK_STACK_LIMIT
  return zend_call_stack_overflowed(EG(stack_limit));
#else
  return false;
#endif
}

static void exec_node_filter(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx) {
  if (arr_cur == NULL || Z_TYPE_P(arr_cur) != IS_ARRAY) {
    return;
  }

  zend_ulong idx;
  zval* data;

  ZEND_HASH_FOREACH_VAL(tok->data.d_list.ht, data) {
    if (!consume_traversal_work(ctx->budget)) {
      break;
    }
    if (ZEND_HANDLE_NUMERIC_STR(Z_STRVAL_P(data), Z_STRLEN_P(data), idx)) {
      /* look up numeric index */
      data = zend_hash_index_find(HASH_OF(arr_cur), idx);
    } else {
      /* look up string index */
      data = zend_hash_str_find(HASH_OF(arr_cur), Z_STRVAL_P(data), Z_STRLEN_P(data));
    }
    if (data != NULL) {
      copy_result_or_continue(arr_head, data, tok, ctx);
      if (should_stop_iteration(ctx)) {
        break;
      }
    }
  }
  ZEND_HASH_FOREACH_END();
}

static void exec_index_filter(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx) {
  if (arr_cur == NULL || Z_TYPE_P(arr_cur) != IS_ARRAY) {
    return;
  }

  zend_long data_length = zend_hash_num_elements(HASH_OF(arr_cur));
  zval* index_zv;

  ZEND_HASH_FOREACH_VAL(tok->data.d_list.ht, index_zv) {
    if (!consume_traversal_work(ctx->budget)) {
      break;
    }
    zend_long index = Z_LVAL_P(index_zv);
    if (index < 0) {
      index += data_length;
    }
    zval* data;
    if ((data = zend_hash_index_find(HASH_OF(arr_cur), index)) != NULL) {
      copy_result_or_continue(arr_head, data, tok, ctx);
      if (should_stop_iteration(ctx)) {
        break;
      }
    }
  }
  ZEND_HASH_FOREACH_END();
}

static zend_long clamp(zend_long value, zend_long min, zend_long max) {
  return value < min ? min : (value > max ? max : value);
}

/* RFC 9535 bounds: [0, length] for positive steps, [-1, length - 1] for negative ones */
static zend_long resolve_slice_bound(zend_long bound, zend_long data_length, zend_long step) {
  zend_long resolved = bound < 0 ? bound + data_length : bound;
  return step > 0 ? clamp(resolved, 0, data_length) : clamp(resolved, -1, data_length - 1);
}

static void exec_slice(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx) {
  if (arr_cur == NULL || Z_TYPE_P(arr_cur) != IS_ARRAY) {
    return;
  }

  zend_long step = tok->data.d_slice.step;
  if (step == 0) {
    return;
  }

  zend_long data_length = zend_hash_num_elements(HASH_OF(arr_cur));
  zend_long start = tok->data.d_slice.has_start ? resolve_slice_bound(tok->data.d_slice.start, data_length, step)
                                                : (step > 0 ? 0 : data_length - 1);
  zend_long end = tok->data.d_slice.has_end ? resolve_slice_bound(tok->data.d_slice.end, data_length, step)
                                            : (step > 0 ? data_length : -1);

  /* Bounds are clamped, so `end - i` is small; comparing it to step avoids overflowing `i + step` */
  for (zend_long i = start; step > 0 ? i < end : i > end;) {
    if (!consume_traversal_work(ctx->budget)) {
      break;
    }
    zval* data = zend_hash_index_find(HASH_OF(arr_cur), i);
    if (data != NULL) {
      copy_result_or_continue(arr_head, data, tok, ctx);
      if (should_stop_iteration(ctx)) {
        break;
      }
    }

    if (step > 0 ? step >= end - i : step <= end - i) {
      break;
    }
    i += step;
  }
}

static void exec_expression(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx) {
  if (arr_cur == NULL || Z_TYPE_P(arr_cur) != IS_ARRAY) {
    return;
  }

  zval* data;

  ZEND_HASH_FOREACH_VAL_IND(HASH_OF(arr_cur), data) {
    if (!consume_traversal_work(ctx->budget)) {
      return;
    }
    zval snap;
    ZVAL_COPY_DEREF(&snap, data);

    int res = evaluate_expression(arr_head, &snap, tok->data.d_expression.head, ctx->budget);
    if (res == BOOL_ERR || EG(exception)) {
      zval_ptr_dtor(&snap);
      return;
    }
    if (res) {
      copy_result_or_continue(arr_head, &snap, tok, ctx);
    }
    zval_ptr_dtor(&snap);
    if (should_stop_iteration(ctx)) {
      if (EG(exception)) {
        return;
      }
      break;
    }
  }
  ZEND_HASH_FOREACH_END();
}

int compare(zval* lh, zval* rh) {
  zval result;
  ZVAL_NULL(&result);

  compare_function(&result, lh, rh);
  return (int)Z_LVAL(result);
}

static const char* pcre_error_message(php_pcre_error_code code) {
  switch (code) {
    case PHP_PCRE_BACKTRACK_LIMIT_ERROR:
      return "Backtrack limit exhausted";
    case PHP_PCRE_RECURSION_LIMIT_ERROR:
      return "Recursion limit exhausted";
    case PHP_PCRE_BAD_UTF8_ERROR:
      return "Malformed UTF-8 characters, possibly incorrectly encoded";
    case PHP_PCRE_BAD_UTF8_OFFSET_ERROR:
      return "The offset did not correspond to the beginning of a valid UTF-8 code point";
    case PHP_PCRE_JIT_STACKLIMIT_ERROR:
      return "JIT stack limit exhausted";
    case PHP_PCRE_NO_ERROR:
      return "Matching failed";
    default:
      return "Internal error";
  }
}

static BOOL_OR_ERR compare_rgxp(zval* lh, zval* rh) {
  pcre_cache_entry* pce;

  ZVAL_DEREF(rh);
  if (Z_TYPE_P(rh) != IS_STRING) {
    throw_jsonpath_exception("Regex pattern must be a string, %s given", zend_zval_type_name(rh));
    return BOOL_ERR;
  }

  if ((pce = pcre_get_compiled_regex_cache(Z_STR_P(rh))) == NULL) {
    throw_jsonpath_exception("Invalid regex pattern `%s`", Z_STRVAL_P(rh));
    return BOOL_ERR;
  }

  zend_string* zs_lh;
  if (Z_TYPE_P(lh) == IS_STRING) {
    zs_lh = zend_string_copy(Z_STR_P(lh));
  } else if (Z_TYPE_P(lh) == IS_ARRAY) {
    // Skip silently
    return false;
  } else if (Z_TYPE_P(lh) == IS_OBJECT) {
    if (!zend_hash_str_exists(&Z_OBJCE_P(lh)->function_table, "__tostring", sizeof("__tostring") - 1)) {
      // Object doesn't provide a __toString() method, skip silently
      return false;
    }

    zs_lh = zval_get_string(lh);
  } else if (Z_TYPE_P(lh) == IS_NULL) {
    zs_lh = zend_string_init("", 0, 0);
  } else if (Z_TYPE_P(lh) == IS_TRUE) {
    zs_lh = zend_string_init("true", 4, 0);
  } else if (Z_TYPE_P(lh) == IS_FALSE) {
    zs_lh = zend_string_init("false", 5, 0);
  } else {
    zs_lh = zval_get_string(lh);
  }

  if (EG(exception)) {
    zend_string_release_ex(zs_lh, 0);
    return BOOL_ERR;
  }

  zval retval;

  ZVAL_NULL(&retval);

  /* NULL subpats: the subpattern code paths can fail without setting PCRE_G(error_code) */
#if PHP_VERSION_ID >= 80400
  php_pcre_match_impl(pce, zs_lh, &retval, NULL, 0, 0, 0);
#else
  php_pcre_match_impl(pce, zs_lh, &retval, NULL, 0, 0, 0, 0);
#endif

  zend_string_release_ex(zs_lh, 0);

  if (Z_TYPE(retval) != IS_LONG) {
    throw_jsonpath_exception("Regex match failed for pattern `%s`: %s", Z_STRVAL_P(rh),
                             pcre_error_message(PCRE_G(error_code)));
    return BOOL_ERR;
  }

  return Z_LVAL(retval) > 0;
}

static zval* evaluate_primary(struct ast_node* src, zval* tmp_dest, zval* arr_head, zval* arr_cur,
                              struct eval_budget* budget) {
  switch (src->type) {
    case AST_BOOL:
      ZVAL_BOOL(tmp_dest, src->data.d_literal.value_bool);
      return tmp_dest;
    case AST_DOUBLE:
      ZVAL_DOUBLE(tmp_dest, src->data.d_double.value);
      return tmp_dest;
    case AST_LITERAL:
      ZVAL_STR_COPY(tmp_dest, src->data.d_literal.str);
      return tmp_dest;
    case AST_LONG:
      ZVAL_LONG(tmp_dest, src->data.d_long.value);
      return tmp_dest;
    case AST_NULL:
      ZVAL_NULL(tmp_dest);
      return tmp_dest;
    case AST_ROOT:
    case AST_CUR_NODE:
    case AST_SELECTOR: {
      struct eval_context ctx = {.first_only = true, .budget = budget};
      eval_ast(arr_head, src->type == AST_ROOT ? arr_head : arr_cur, src, &ctx);
      if (EG(exception)) {
        if (ctx.has_first_result) {
          zval_ptr_dtor(&ctx.first_result);
        }
        return NULL;
      }

      if (ctx.has_first_result) {
        ZVAL_COPY_VALUE(tmp_dest, &ctx.first_result);
      } else {
        ZVAL_UNDEF(tmp_dest);
      }
      return tmp_dest;
    }
    case AST_UNION_KEY:
      ZVAL_ARR(tmp_dest, src->data.d_list.ht);
      GC_ADDREF(src->data.d_list.ht);
      return tmp_dest;
    default:
      throw_jsonpath_exception("Unsupported expression operand");
      return NULL;
  }
}

static bool should_stop_iteration(const struct eval_context* ctx) {
  return EG(exception) || ctx->stop;
}

static void copy_result_or_continue(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx) {
  if (tok->next == NULL) {
    if (ctx->first_only) {
      if (!ctx->has_first_result) {
        ZVAL_COPY_DEREF(&ctx->first_result, arr_cur);
        ctx->has_first_result = true;
      }
      ctx->stop = true;
    } else {
      zval tmp;
      ZVAL_COPY_DEREF(&tmp, arr_cur);
      add_next_index_zval(ctx->results, &tmp);
    }
  } else {
    eval_ast(arr_head, arr_cur, tok->next, ctx);
  }
}

static BOOL_OR_ERR evaluate_expression(zval* arr_head, zval* arr_cur, struct ast_node* tok,
                                       struct eval_budget* budget) {
  if (is_binary(tok->type)) {
    return evaluate_binary(arr_head, arr_cur, tok, budget);
  }

  if (is_unary(tok->type)) {
    return evaluate_unary(arr_head, arr_cur, tok, budget);
  }

  zval tmp;
  ZVAL_UNDEF(&tmp);

  if (tok->type == AST_SELECTOR || tok->type == AST_CUR_NODE) {
    zval* res = evaluate_primary(tok, &tmp, arr_head, arr_cur, budget);
    if (res == NULL) {
      zval_ptr_dtor(&tmp);
      return BOOL_ERR;
    }
    bool exists = Z_TYPE_P(res) != IS_UNDEF;
    zval_ptr_dtor(&tmp);
    return EG(exception) ? BOOL_ERR : exists;
  }

  zval* val = evaluate_primary(tok->data.d_unary.right, &tmp, arr_head, arr_cur, budget);
  if (val == NULL) {
    zval_ptr_dtor(&tmp);
    return BOOL_ERR;
  }

  bool result = Z_TYPE_P(val) == IS_FALSE;
  zval_ptr_dtor(&tmp);
  return EG(exception) ? BOOL_ERR : result;
}

static BOOL_OR_ERR negate(BOOL_OR_ERR result) {
  return result == BOOL_ERR ? BOOL_ERR : !result;
}

static BOOL_OR_ERR evaluate_unary(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_budget* budget) {
  zval tmp;
  ZVAL_UNDEF(&tmp);

  if (is_unary(tok->data.d_unary.right->type)) {
    return negate(evaluate_unary(arr_head, arr_cur, tok->data.d_unary.right, budget));
  } else if (is_binary(tok->data.d_unary.right->type)) {
    return negate(evaluate_binary(arr_head, arr_cur, tok->data.d_unary.right, budget));
  } else if (tok->data.d_unary.right->type == AST_SELECTOR || tok->data.d_unary.right->type == AST_CUR_NODE) {
    /* ?(!@.selector) */
    zval* res = evaluate_primary(tok->data.d_unary.right, &tmp, arr_head, arr_cur, budget);
    if (res == NULL) {
      zval_ptr_dtor(&tmp);
      return BOOL_ERR;
    }
    bool result = Z_TYPE_P(res) == IS_UNDEF;
    zval_ptr_dtor(&tmp);
    return EG(exception) ? BOOL_ERR : result;
  }

  zval* val = evaluate_primary(tok->data.d_unary.right, &tmp, arr_head, arr_cur, budget);
  if (val == NULL) {
    zval_ptr_dtor(&tmp);
    return BOOL_ERR;
  }

  bool result = Z_TYPE_P(val) == IS_FALSE;
  zval_ptr_dtor(&tmp);
  return EG(exception) ? BOOL_ERR : result;
}

static bool is_logical_node(const struct ast_node* tok) {
  return tok->type == AST_OR || tok->type == AST_AND;
}

static zval* evaluate_operand(zval* arr_head, zval* arr_cur, const struct ast_node* tok, struct ast_node* operand,
                              zval* tmp_val, struct eval_budget* budget) {
  if (is_binary(operand->type)) {
    int result = evaluate_binary(arr_head, arr_cur, operand, budget);
    RETURN_NULL_IF_ERR(result);
    ZVAL_BOOL(tmp_val, result);
    return tmp_val;
  } else if (is_unary(operand->type) && is_logical_node(tok)) {
    /* ?(!@.selector <or|and> [operand]) */
    int result = evaluate_unary(arr_head, arr_cur, operand, budget);
    RETURN_NULL_IF_ERR(result);
    ZVAL_BOOL(tmp_val, result);
    return tmp_val;
  } else if ((operand->type == AST_SELECTOR || operand->type == AST_CUR_NODE) && is_logical_node(tok)) {
    /* ?(@.selector <or|and> [operand]) */
    zval* tmp = evaluate_primary(operand, tmp_val, arr_head, arr_cur, budget);
    if (tmp == NULL) {
      return NULL;
    }
    bool exists = Z_TYPE_P(tmp) != IS_UNDEF;
    zval_ptr_dtor(tmp);
    ZVAL_UNDEF(tmp_val);
    if (EG(exception)) {
      return NULL;
    }
    ZVAL_BOOL(tmp_val, exists);
    return tmp_val;
  }

  return evaluate_primary(operand, tmp_val, arr_head, arr_cur, budget);
}

/* Only != operator can support undefined operand values (i.e. when a selector returns no result). This check is mostly
 * an optimization, but is necessary to prevent compare_rgxp() from segfaulting on undefined values. */
static bool can_shortcut_binary_evaluation(const struct ast_node* operator, zval * operand) {
  return Z_TYPE_P(operand) == IS_UNDEF && operator->type != AST_NE;
}

static BOOL_OR_ERR evaluate_binary(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_budget* budget) {
  zval tmp_lh, tmp_rh;
  ZVAL_UNDEF(&tmp_lh);
  ZVAL_UNDEF(&tmp_rh);
  struct ast_node *lh_operand = tok->data.d_binary.left, *rh_operand = tok->data.d_binary.right;
  int result = BOOL_ERR;

  /* Each operand is an owned value, so evaluating the other side (which can run __toString()) cannot change it. */
  zval* val_lh = evaluate_operand(arr_head, arr_cur, tok, lh_operand, &tmp_lh, budget);
  if (val_lh == NULL) {
    goto cleanup;
  }

  if (can_shortcut_binary_evaluation(tok, val_lh)) {
    result = false;
    goto cleanup;
  }

  zval* val_rh = evaluate_operand(arr_head, arr_cur, tok, rh_operand, &tmp_rh, budget);
  if (val_rh == NULL) {
    goto cleanup;
  }

  if (can_shortcut_binary_evaluation(tok, val_rh)) {
    result = false;
    goto cleanup;
  }

  switch (tok->type) {
    case AST_EQ:
      result = identical_values(val_lh, val_rh, budget);
      break;
    case AST_NE: {
      int equal = identical_values(val_lh, val_rh, budget);
      result = equal < 0 ? BOOL_ERR : !equal;
      break;
    }
    case AST_LT:
      result = can_check_inequality(val_lh, val_rh) && compare(val_lh, val_rh) < 0;
      break;
    case AST_LTE:
      result = can_check_inequality(val_lh, val_rh) && compare(val_lh, val_rh) <= 0;
      break;
    case AST_OR:
      result = (Z_TYPE_P(val_lh) == IS_TRUE) || (Z_TYPE_P(val_rh) == IS_TRUE);
      break;
    case AST_AND:
      result = (Z_TYPE_P(val_lh) == IS_TRUE) && (Z_TYPE_P(val_rh) == IS_TRUE);
      break;
    case AST_GT:
      result = can_check_inequality(val_lh, val_rh) && compare(val_lh, val_rh) > 0;
      break;
    case AST_GTE:
      result = can_check_inequality(val_lh, val_rh) && compare(val_lh, val_rh) >= 0;
      break;
    case AST_RGXP:
      result = compare_rgxp(val_lh, val_rh);
      break;
    default:
      assert(0);
      result = false;
      break;
  }

cleanup:
  zval_ptr_dtor(&tmp_lh);
  zval_ptr_dtor(&tmp_rh);
  return EG(exception) ? BOOL_ERR : result;
}

/* Determine if two zvals can be checked for inequality (>, <, >=, <=) */
static bool can_check_inequality(zval* lhs, zval* rhs) {
  bool lhs_is_numeric =
      (Z_TYPE_P(lhs) == IS_LONG || Z_TYPE_P(lhs) == IS_DOUBLE ||
       (Z_TYPE_P(lhs) == IS_STRING && is_numeric_string(Z_STRVAL_P(lhs), Z_STRLEN_P(lhs), NULL, NULL, 0)));

  bool rhs_is_numeric =
      (Z_TYPE_P(rhs) == IS_LONG || Z_TYPE_P(rhs) == IS_DOUBLE ||
       (Z_TYPE_P(rhs) == IS_STRING && is_numeric_string(Z_STRVAL_P(rhs), Z_STRLEN_P(rhs), NULL, NULL, 0)));

  if (lhs_is_numeric && rhs_is_numeric) {
    return true;
  }

  bool lhs_is_string = Z_TYPE_P(lhs) == IS_STRING;
  bool rhs_is_string = Z_TYPE_P(rhs) == IS_STRING;

  return lhs_is_string && rhs_is_string;
}
