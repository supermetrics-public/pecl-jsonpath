--TEST--
Test slice bounds beyond 32-bit int range
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
<?php if (PHP_INT_SIZE < 8) print "skip 64-bit only"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();
$data = [1, 2, 3];

var_dump($jsonPath->find($data, "$[2147483648:]"));
var_dump($jsonPath->find($data, "$[-2147483649:]"));
var_dump($jsonPath->find($data, "$[:2147483648]"));
var_dump($jsonPath->find($data, "$[:-2147483649]"));
?>
--EXPECT--
bool(false)
array(3) {
  [0]=>
  int(1)
  [1]=>
  int(2)
  [2]=>
  int(3)
}
array(3) {
  [0]=>
  int(1)
  [1]=>
  int(2)
  [2]=>
  int(3)
}
bool(false)
