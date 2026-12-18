--TEST--
Ensure exception is thrown for filter expression followed by unexpected token instead of closing bracket
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => ['a' => 1]], '$[?(@.a == 1)(');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Missing filter end `]` in %s
Stack trace:
%s
%s
%s
