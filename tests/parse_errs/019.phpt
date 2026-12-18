--TEST--
Ensure exception for key union with a boolean names the token as written
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$jsonPath->find(['a' => 1], "$['a',true]");
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Expected string literal, got `true` at position 6 in key union filter in %s
Stack trace:
%s
%s
%s
