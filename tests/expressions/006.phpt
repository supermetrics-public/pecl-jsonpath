--TEST--
Test negated comparison as operand of logical OR
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$data = [
    ["a" => 1],
    ["a" => 1, "b" => true],
    ["a" => 2],
    ["a" => 2, "b" => true],
];

$jsonPath = new \JsonPath\JsonPath();
$result = $jsonPath->find($data, '$[?(@.b || !(@.a == 1))]');

var_dump($result);
?>
--EXPECT--
array(3) {
  [0]=>
  array(2) {
    ["a"]=>
    int(1)
    ["b"]=>
    bool(true)
  }
  [1]=>
  array(1) {
    ["a"]=>
    int(2)
  }
  [2]=>
  array(2) {
    ["a"]=>
    int(2)
    ["b"]=>
    bool(true)
  }
}
