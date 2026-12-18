--TEST--
Ensure exception is thrown for slice with consecutive integers
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find([1, 2, 3, 4, 5], '$[:1 2]');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Expected slice separator `:`, got LEX_LITERAL_NUMERIC in slice union filter in %s
Stack trace:
%s
%s
%s
