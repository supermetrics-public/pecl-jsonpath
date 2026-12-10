--TEST--
Ensure exception is thrown for query containing a NUL byte
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => 1], "\$.a\0garbage");
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Query contains a NUL byte at position 3 in %s
Stack trace:
%s
%s
%s
