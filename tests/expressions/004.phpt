--TEST--
Test negated selector as right operand of logical AND (existence, not falsiness)
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$data = [
    ["a" => 1],
    ["a" => 1, "b" => true],
    ["a" => 2],
    ["a" => 2, "b" => true],
    ["a" => 1, "b" => false],
];

$jsonPath = new \JsonPath\JsonPath();
$result = $jsonPath->find($data, '$[?(@.a == 1 && !@.b)]');

var_dump($result);
?>
--EXPECT--
array(1) {
  [0]=>
  array(1) {
    ["a"]=>
    int(1)
  }
}
