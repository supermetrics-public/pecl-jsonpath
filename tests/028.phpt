--TEST--
Test leading spaces in query are ignored
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$data = ['a' => 1];

$jsonPath = new \JsonPath\JsonPath();

var_dump($jsonPath->find($data, '  $.a'));
?>
--EXPECT--
array(1) {
  [0]=>
  int(1)
}
