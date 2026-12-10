--TEST--
Test regex filter throws when PCRE matching fails instead of returning an undefined result
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--INI--
pcre.backtrack_limit=100
pcre.jit=0
--FILE--
<?php

$data = [
    "test" => [
        ["val_str" => "aaaaaaaaaaaaaaaaaaaaaaaaab"],
        ["val_str" => "aaa"],
    ],
];

$jsonPath = new \JsonPath\JsonPath();

try {
    $jsonPath->find($data, '$.test[?(@.val_str =~ /^(a+)+$/)]');
} catch (\JsonPath\JsonPathException $e) {
    echo $e->getMessage(), "\n";
    var_dump($e->getPrevious());
    echo preg_last_error_msg(), "\n";
}
?>
--EXPECT--
Regex match failed for pattern `/^(a+)+$/`: Backtrack limit exhausted
NULL
Backtrack limit exhausted
