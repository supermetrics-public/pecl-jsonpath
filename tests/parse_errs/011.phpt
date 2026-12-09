--TEST--
Ensure exception is thrown for truncated index union
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => 5], '$[1,');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Missing filter end `]` in %s
Stack trace:
%s
%s
%s
