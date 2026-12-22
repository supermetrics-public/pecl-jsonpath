--TEST--
Test traversal work limit configuration
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();
$data = [1, 2, 3, 4, 5];

echo ini_get("jsonpath.max_traversal_work"), "\n";
echo count($jsonPath->find($data, '$.*')), "\n";

echo ini_set("jsonpath.max_traversal_work", "2"), "\n";
try {
    $jsonPath->find($data, '$.*');
    echo "no exception\n";
} catch (\JsonPath\JsonPathException $e) {
    echo $e->getMessage(), "\n";
}

echo ini_set("jsonpath.max_traversal_work", "0"), "\n";
echo count($jsonPath->find($data, '$.*')), "\n";

var_dump(ini_set("jsonpath.max_traversal_work", "-1"));
echo ini_get("jsonpath.max_traversal_work"), "\n";
?>
--EXPECT--
10000000
5
10000000
Traversal exceeded maximum work
2
5
bool(false)
0
