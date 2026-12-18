--TEST--
Test index beyond 32-bit int range is not truncated
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
<?php if (PHP_INT_SIZE < 8) print "skip 64-bit only"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();
$data = [1, 2, 3];

var_dump($jsonPath->find($data, "$[4294967296]"));
var_dump($jsonPath->find($data, "$[-4294967296]"));
var_dump($jsonPath->find([4294967296 => "x"], "$[4294967296]"));
?>
--EXPECT--
bool(false)
bool(false)
array(1) {
  [0]=>
  string(1) "x"
}
