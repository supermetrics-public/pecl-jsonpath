--TEST--
Test invalid regex pattern raises a single warning and exception for multiple elements
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$data = [
    "test" => [
        ["val_str" => "a"],
        ["val_str" => "b"],
        ["val_str" => "c"],
    ],
];

$jsonPath = new \JsonPath\JsonPath();

try {
    $jsonPath->find($data, '$.test[?(@.val_str =~ "/invalid([a-]+/")]');
} catch (\JsonPath\JsonPathException $e) {
    echo $e->getMessage(), "\n";
    var_dump($e->getPrevious());
}
?>
--EXPECTF--
Warning: JsonPath\JsonPath::find(): Compilation failed: missing closing parenthesis at offset 13 in %s on line %d
Invalid regex pattern `/invalid([a-]+/`
NULL
