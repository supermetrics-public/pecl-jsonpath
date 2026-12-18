--TEST--
Ensure exception is thrown for trailing comparison after top-level path
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => 5], '$.a > 100');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Unexpected `>` at position 4 after end of JSONPath in %s
Stack trace:
%s
%s
%s
