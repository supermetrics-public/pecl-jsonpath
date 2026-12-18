--TEST--
Test filter error under recursive descent is raised once
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$data = [
    [
        "a" => "x",
        "c" => ["a" => "x"],
    ],
];

$jsonPath = new \JsonPath\JsonPath();

try {
    $jsonPath->find($data, '$..[?(@.a =~ 5)]');
} catch (\JsonPath\JsonPathException $e) {
    echo $e->getMessage(), "\n";
    var_dump($e->getPrevious());
}
?>
--EXPECT--
Regex pattern must be a string, int given
NULL
