--TEST--
Test recursive descent terminates on an indirect reference cycle closed by a reference and returns each match once
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$data = [
    "x" => 1,
    "b" => [
        "x" => 2,
        "c" => [
            "x" => 3,
        ],
    ],
];
$data["b"]["c"]["back"] = &$data;

$jsonPath = new \JsonPath\JsonPath();

var_dump($jsonPath->find($data, '$..x'));
var_dump(count($jsonPath->find($data, '$..*')));
?>
--EXPECT--
array(3) {
  [0]=>
  int(1)
  [1]=>
  int(2)
  [2]=>
  int(3)
}
int(6)
