--TEST--
Ensure exception is thrown for trailing closing paren after top-level path
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => 5], '$.a)');
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Unexpected token LEX_PAREN_CLOSE after end of JSONPath in %s
Stack trace:
%s
%s
%s
