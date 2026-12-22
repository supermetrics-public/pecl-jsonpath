--TEST--
Test traversal budget bounds exponentially shared reference graphs
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

function shared_graph(int $depth): array
{
    $levels = [["target" => 1]];
    for ($i = 1; $i <= $depth; $i++) {
        $levels[$i] = [&$levels[$i - 1], &$levels[$i - 1]];
    }
    return $levels[$depth];
}

$jsonPath = new \JsonPath\JsonPath();

$result = $jsonPath->find(shared_graph(10), '$..target');
echo "depth10: ", count($result), "\n";

try {
    $jsonPath->find(shared_graph(25), '$..missing');
    echo "depth25: no exception\n";
} catch (\JsonPath\JsonPathException $e) {
    echo "depth25: ", $e->getMessage(), "\n";
}

$levels = [["end" => 1]];
for ($i = 1; $i <= 5000; $i++) {
    $levels[$i] = ["next" => &$levels[$i - 1]];
}
$result = $jsonPath->find($levels[5000], '$..end');
echo "reference-chain: ", count($result), "\n";
?>
--EXPECT--
depth10: 1024
depth25: Traversal exceeded maximum work
reference-chain: 1
