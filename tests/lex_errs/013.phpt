--TEST--
Ensure exception is thrown for bare recursive descent operator
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => 1], '..');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Recursive descent operator `..` must be followed by a child selector, filter or wildcard at position 2 in %s
Stack trace:
%s
%s
%s
