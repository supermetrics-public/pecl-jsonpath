--TEST--
Ensure exception is thrown for filter expression truncated inside root sub-path
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => ['a' => 1]], '$[?(@.a == $.b');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Missing closing paren `)` in %s
Stack trace:
%s
%s
%s
