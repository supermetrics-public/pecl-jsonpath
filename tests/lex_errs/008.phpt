--TEST--
Ensure exception is thrown for query consisting of a single dot
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => 1], '.');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Dot selector `.` must be followed by a node name or wildcard at position 0 in %s
Stack trace:
%s
%s
%s
