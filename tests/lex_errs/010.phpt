--TEST--
Ensure exception is thrown for quoted literal ending in an escaped quote
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => 1], '$[\'abc\\\']');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Missing closing quote in string literal at position 2 in %s
Stack trace:
%s
%s
%s
