--TEST--
Test traversal budget handles shared data and amplified paths
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

$cow = ["target" => 1];
for ($i = 0; $i < 25; $i++) {
    $cow = [$cow, $cow];
}
try {
    $jsonPath->find($cow, '$..missing');
    echo "cow: no exception\n";
} catch (\JsonPath\JsonPathException $e) {
    echo "cow: ", $e->getMessage(), "\n";
}

$wide = ["target" => 1];
for ($i = 0; $i < 30; $i++) {
    $wide = [$wide, $wide];
}
try {
    $jsonPath->find($wide, '$' . str_repeat('.*', 28) . '.missing');
    echo "cow-wildcards: no exception\n";
} catch (\JsonPath\JsonPathException $e) {
    echo "cow-wildcards: ", $e->getMessage(), "\n";
}

$lookup = [];
for ($i = 0; $i < 1000; $i++) {
    $lookup[] = ["id" => $i];
}
$data = [];
for ($i = 0; $i < 1000; $i++) {
    $data[] = ["lookup" => $lookup];
}
$result = $jsonPath->find($data, '$..missing');
echo "shared-lookup: ", $result === false ? "false" : count($result), "\n";

$chain = ["leaf" => 1];
for ($i = 0; $i < 150; $i++) {
    $chain = ["next" => $chain];
}
$result = $jsonPath->find(array_fill(0, 10000, $chain), '$..leaf');
echo "shared-chain: ", count($result), "\n";

$data = [
    "items" => array_fill(0, 2000, ["v" => 1]),
];
$result = $jsonPath->find($data, '$.items[?(@.v == $..missing)]');
echo "nested-filter: ", $result === false ? "false" : count($result), "\n";
?>
--EXPECT--
cow: Traversal exceeded maximum work
cow-wildcards: Traversal exceeded maximum work
shared-lookup: false
shared-chain: 10000
nested-filter: false
