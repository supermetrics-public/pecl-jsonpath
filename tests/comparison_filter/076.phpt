--TEST--
Test array equality traversal budget and cyclic comparisons
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();

function equal_graph(int $depth): array
{
    $value = ["target" => 1];
    for ($i = 0; $i < $depth; $i++) {
        $value = [$value, $value];
    }
    return $value;
}

$data = [["a" => ["x" => 1, "y" => [1, 2]], "b" => ["x" => 1, "y" => [1, 2]]]];
$result = $jsonPath->find($data, '$[?(@.a == @.b)]');
echo "array-eq: ", $result === false ? "false" : count($result), "\n";

$data = [["a" => ["a" => 1, "b" => 2], "b" => ["b" => 2, "a" => 1]]];
$result = $jsonPath->find($data, '$[?(@.a == @.b)]');
echo "array-eq-order: ", $result === false ? "false" : count($result), "\n";

$data = [["a" => equal_graph(25), "b" => equal_graph(25)]];
try {
    $jsonPath->find($data, '$[?(@.a == @.b)]');
    echo "array-eq-shared: no exception\n";
} catch (\JsonPath\JsonPathException $e) {
    echo "array-eq-shared: ", $e->getMessage(), "\n";
}

function ref_chain(int $depth): array
{
    $levels = [["end" => 1]];
    for ($i = 1; $i <= $depth; $i++) {
        $levels[$i] = ["next" => &$levels[$i - 1]];
    }
    return $levels[$depth];
}

$data = [["a" => ref_chain(5000), "b" => ref_chain(5000)]];
$result = $jsonPath->find($data, '$[?(@.a == @.b)]');
echo "array-eq-reference-chain: ", $result === false ? "false" : count($result), "\n";

function cycle_graph(int $length): array
{
    $nodes = [];
    for ($i = 0; $i < $length; $i++) {
        $nodes[$i] = [];
    }
    for ($i = 0; $i < $length; $i++) {
        $nodes[$i]["next"] = &$nodes[($i + 1) % $length];
    }
    return $nodes[0];
}

foreach ([[1, 2], [2, 3]] as [$leftPeriod, $rightPeriod]) {
    $leftCycle = cycle_graph($leftPeriod);
    $rightCycle = cycle_graph($rightPeriod);
    try {
        $jsonPath->find([["a" => $leftCycle, "b" => $rightCycle]], '$[?(@.a == @.b)]');
        echo "array-eq-cycle-$leftPeriod-$rightPeriod: no exception\n";
    } catch (\JsonPath\JsonPathException $e) {
        echo "array-eq-cycle-$leftPeriod-$rightPeriod: ", $e->getMessage(), "\n";
    }
}

$sameCycle = cycle_graph(1);
$result = $jsonPath->find([["a" => &$sameCycle, "b" => &$sameCycle]], '$[?(@.a == @.b)]');
echo "array-eq-self: ", $result === false ? "false" : count($result), "\n";

$result = $jsonPath->find([["a" => cycle_graph(1), "b" => ["x" => 1]]], '$[?(@.a == @.b)]');
echo "array-eq-different: ", $result === false ? "false" : count($result), "\n";

?>
--EXPECT--
array-eq: 1
array-eq-order: false
array-eq-shared: Traversal exceeded maximum work
array-eq-reference-chain: 1
array-eq-cycle-1-2: Nesting level too deep while comparing arrays
array-eq-cycle-2-3: Nesting level too deep while comparing arrays
array-eq-self: 1
array-eq-different: false
