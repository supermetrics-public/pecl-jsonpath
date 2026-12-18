--TEST--
Test out-of-range slice bounds are clamped per step direction
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();
$data = [1, 2, 3];

var_dump($jsonPath->find($data, '$[-10:3:2]'));
var_dump($jsonPath->find($data, '$[5:-10:-2]'));
?>
--EXPECT--
array(2) {
  [0]=>
  int(1)
  [1]=>
  int(3)
}
array(2) {
  [0]=>
  int(3)
  [1]=>
  int(1)
}
