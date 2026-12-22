--TEST--
Test recursive descent cycle tracking preserves duplicate matches
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$nodes = [["x" => 0], ["x" => 1], ["x" => 2]];
$nodes[0]["k0"] = &$nodes[1];
$nodes[0]["k1"] = &$nodes[0];
$nodes[1]["k2"] = $nodes[0];

var_dump($jsonPath->find($nodes[0], '$..x'));

$b = [];
$a = ["x" => 1, "b" => &$b];
$ra = $a;
$b = ["x" => 2, "a" => $a, "r" => &$ra];

var_dump($jsonPath->find($a, '$..x'));
?>
--EXPECT--
array(3) {
  [0]=>
  int(0)
  [1]=>
  int(1)
  [2]=>
  int(0)
}
array(3) {
  [0]=>
  int(1)
  [1]=>
  int(2)
  [2]=>
  int(1)
}
