--TEST--
Ensure exception is thrown for slice with more than three parts
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find([1, 2, 3, 4, 5], '$[1:2:3:4]');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Too many slice separators `:` at position 7 in slice union filter in %s
Stack trace:
%s
%s
%s
