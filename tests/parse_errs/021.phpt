--TEST--
Test boolean and null literals are validated exactly
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();
$data = [
    ["v" => true],
    ["v" => false],
    ["v" => null],
];

$queries = [
    '$[?(@.v == TRUE)]',
    '$[?(@.v == False)]',
    '$[?(@.v == NULL)]',
    '$[?(@.v == trueX)]',
    '$[?(@.v == falseZ)]',
    '$[?(@.v == t)]',
    '$[?(@.v == true-1)]',
    '$[?(@.v == nullfoo)]',
    '$[?(@.v == null_x)]',
    '$[?(@.v == nope)]',
];

foreach ($queries as $query) {
    try {
        $result = $jsonPath->find($data, $query);
        echo $query, ": ", $result === false ? "false" : count($result), "\n";
    } catch (\JsonPath\JsonPathException $e) {
        echo $query, ": ", $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
$[?(@.v == TRUE)]: 1
$[?(@.v == False)]: 1
$[?(@.v == NULL)]: 1
$[?(@.v == trueX)]: Expected `true` or `false`, got `trueX` at position 11
$[?(@.v == falseZ)]: Expected `true` or `false`, got `falseZ` at position 11
$[?(@.v == t)]: Expected `true` or `false`, got `t` at position 11
$[?(@.v == true-1)]: Expected `true` or `false`, got `true-1` at position 11
$[?(@.v == nullfoo)]: Expected `null`, got `nullfoo` at position 11
$[?(@.v == null_x)]: Expected `null`, got `null_x` at position 11
$[?(@.v == nope)]: Expected `null`, got `nope` at position 11
