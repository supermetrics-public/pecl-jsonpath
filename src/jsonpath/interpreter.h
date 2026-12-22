#ifndef INTERPRETER_H
#define INTERPRETER_H 1

#include "parser.h"
#include "php.h"

struct eval_budget {
  zend_long work;
  zend_long limit;
};

struct eval_context {
  zval* results;
  bool first_only;
  bool stop;
  zval first_result;
  bool has_first_result;
  struct eval_budget* budget;
};

void eval_ast(zval* arr_head, zval* arr_cur, struct ast_node* tok, struct eval_context* ctx);

#endif /* INTERPRETER_H */
