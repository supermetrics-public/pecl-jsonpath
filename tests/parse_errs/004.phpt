--TEST--
Ensure exception is thrown for filter expression truncated after comparison operator
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => ['a' => 1]], '$[?(@.a ==');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Unexpected end of filter expression in %s
Stack trace:
%s
%s
%s
