--TEST--
Test recursive descent terminates on a self-referencing array
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$data = ["x" => 1];
$data["self"] = &$data;

$jsonPath = new \JsonPath\JsonPath();

var_dump($jsonPath->find($data, '$..x'));
?>
--EXPECT--
array(1) {
  [0]=>
  int(1)
}
