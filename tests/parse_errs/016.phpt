--TEST--
Ensure exception is thrown for filter expression truncated after current node
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => 5], '$[?(@');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Missing closing paren `)` in %s
Stack trace:
%s
%s
%s
