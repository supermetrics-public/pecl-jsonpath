--TEST--
Ensure exception is thrown for unterminated quoted literal in filter expression
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => 1], '$[?(@.a == "abc)]');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Missing closing quote in string literal at position 11 in %s
Stack trace:
%s
%s
%s
