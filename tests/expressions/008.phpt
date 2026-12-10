--TEST--
Test negated selector is rejected as operand of comparison operator
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$data = [
    ["a" => 1],
    ["a" => 2, "b" => true],
];

$jsonPath = new \JsonPath\JsonPath();
$result = $jsonPath->find($data, '$[?(!@.b == true)]');

var_dump($result);
?>
--EXPECTF--
Fatal error: Uncaught JsonPath\JsonPathException: Unsupported expression operand in %s
Stack trace:
%s
%s
%s
