--TEST--
Test regex match failure inside a negation throws once
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--INI--
pcre.backtrack_limit=100
pcre.jit=0
--FILE--
<?php

$data = ["test" => [["v" => "aaaaaaaaaaaaaaaaaaaaaaaaab"], ["v" => "aaaaaaaaaaaaaaaaaaaaaaaaab"]]];

$jsonPath = new \JsonPath\JsonPath();

try {
    $jsonPath->find($data, '$.test[?(!(@.v =~ /^(a+)+$/))]');
} catch (\Exception $e) {
    echo $e->getMessage(), "\n";
    var_dump($e->getPrevious());
}
?>
--EXPECT--
Regex match failed for pattern `/^(a+)+$/`: Backtrack limit exhausted
NULL
