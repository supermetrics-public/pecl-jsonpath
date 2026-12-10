--TEST--
Test invalid regex pattern inside a negation raises a single warning and exception
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$data = ["test" => [["v" => "a"], ["v" => "b"], ["v" => "c"]]];

$jsonPath = new \JsonPath\JsonPath();

try {
    $jsonPath->find($data, '$.test[?(!(@.v =~ "/invalid([a-]+/"))]');
} catch (\Exception $e) {
    echo $e->getMessage(), "\n";
    var_dump($e->getPrevious());
}
?>
--EXPECTF--
Warning: JsonPath\JsonPath::find(): Compilation failed: missing closing parenthesis at offset 13 in %s on line %d
Invalid regex pattern `/invalid([a-]+/`
NULL
