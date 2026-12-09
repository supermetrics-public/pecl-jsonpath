--TEST--
Test recursive descent inside a filter sub-path while an outer recursive descent walks cyclic data
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$data = [
    "a" => ["x" => 1],
    "b" => ["y" => 1],
];
$data["self"] = &$data;

$jsonPath = new \JsonPath\JsonPath();

var_dump($jsonPath->find($data, '$..[?(@.x == $..y)]'));
?>
--EXPECT--
array(1) {
  [0]=>
  array(1) {
    ["x"]=>
    int(1)
  }
}
