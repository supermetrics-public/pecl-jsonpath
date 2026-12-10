--TEST--
Test results do not share references with the source data
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$scalar = 1;
$list = ["x" => 2];

$data = [
    "scalar" => &$scalar,
    "list" => &$list,
];

$jsonPath = new \JsonPath\JsonPath();

$result = $jsonPath->find($data, "$['scalar','list']");
var_dump($result);

$result[0] = 10;
$result[1]["x"] = 20;

var_dump($scalar, $list);
?>
--EXPECT--
array(2) {
  [0]=>
  int(1)
  [1]=>
  array(1) {
    ["x"]=>
    int(2)
  }
}
int(1)
array(1) {
  ["x"]=>
  int(2)
}
