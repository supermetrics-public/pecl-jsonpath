--TEST--
Ensure error messages quote tokens with selector punctuation as written, at their position
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$queries = [
    "$['a',.*]",
    "$['a',[*]]",
    "$['a',.[0]]",
    "$['a',[ ?(@.x)]]",
    "$['a',..b]",
];

foreach ($queries as $query) {
    try {
        $jsonPath->find(['a' => 1], $query);
    } catch (\JsonPath\JsonPathException $e) {
        echo $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
Expected string literal, got `.*` at position 6 in key union filter
Expected string literal, got `[*]` at position 6 in key union filter
Expected string literal, got `.[` at position 6 in key union filter
Expected string literal, got `[ ?` at position 6 in key union filter
Expected string literal, got `..` at position 6 in key union filter
