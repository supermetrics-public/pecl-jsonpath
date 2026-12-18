--TEST--
Test slice with step at 64-bit int limits
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
<?php if (PHP_INT_SIZE < 8) print "skip 64-bit only"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();
$data = [1, 2, 3];

var_dump($jsonPath->find($data, "$[0:3:9223372036854775807]"));
var_dump($jsonPath->find($data, "$[2:-4:-9223372036854775807]"));
var_dump($jsonPath->find($data, "$[-9223372036854775807:9223372036854775807:2]"));
?>
--EXPECT--
array(1) {
  [0]=>
  int(1)
}
array(1) {
  [0]=>
  int(3)
}
array(2) {
  [0]=>
  int(1)
  [1]=>
  int(3)
}
