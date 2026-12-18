--TEST--
Ensure exception is thrown for filter expression truncated after question mark
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => ['a' => 1]], '$[?');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Missing opening paren `(` in %s
Stack trace:
%s
%s
%s
