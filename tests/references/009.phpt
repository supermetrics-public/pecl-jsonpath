--TEST--
Test recursive descent returns every occurrence of an array shared by reference between siblings
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$shared = ["x" => 1];

$data = [];
$data["a"] = &$shared;
$data["b"] = &$shared;

$jsonPath = new \JsonPath\JsonPath();

var_dump($jsonPath->find($data, '$..x'));
?>
--EXPECT--
array(2) {
  [0]=>
  int(1)
  [1]=>
  int(1)
}
