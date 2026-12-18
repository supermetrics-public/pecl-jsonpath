--TEST--
Test slice start at 32-bit int max is not treated as omitted
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
<?php if (PHP_INT_SIZE < 8) print "skip 64-bit only"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();
$data = [1, 2, 3];

var_dump($jsonPath->find($data, "$[2147483647:]"));
?>
--EXPECT--
bool(false)
