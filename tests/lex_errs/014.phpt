--TEST--
Ensure exception is thrown for trailing tab, only spaces are skipped
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => 1], "\$.a\t");
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Unrecognized token `	` at position 3 in %s
Stack trace:
%s
%s
%s
