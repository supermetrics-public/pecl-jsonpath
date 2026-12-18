--TEST--
Test regex operator pattern operand types
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

$pattern = "/^x$/";

$data = [
    ["a" => "x", "p" => "/^x$/"],
    ["a" => "x", "p" => &$pattern],
    ["a" => "x"],
];

$jsonPath = new \JsonPath\JsonPath();

echo json_encode($jsonPath->find($data, '$[?(@.a =~ @.p)]')), "\n";

$cases = [
    [[["a" => "x"]], '$[?(@.a =~ true)]'],
    [[["a" => "x"]], '$[?(@.a =~ 5)]'],
    [[["a" => "x"]], '$[?(@.a =~ 1.5)]'],
    [[["a" => "x"]], '$[?(@.a =~ null)]'],
    [[["a" => "x"]], '$[?(@.a =~ (@.a == "x"))]'],
    [[["a" => "x"]], "\$[?(@.a =~ ['k1','k2'])]"],
    [[["a" => "x", "p" => 4096]], '$[?(@.a =~ @.p)]'],
    [[["a" => "x", "p" => ["aaaa", "b"]]], '$[?(@.a =~ @.p)]'],
    [[["a" => "x"]], '$[?(@.a == "x" && @.a =~ 5)]'],
    [[["a" => "x"]], '$[?(!(@.a =~ 5))]'],
    [["n" => [["a" => "x"]]], '$..[?(@.a =~ 5)]'],
];

foreach ($cases as [$caseData, $query]) {
    try {
        var_dump($jsonPath->find($caseData, $query));
    } catch (\JsonPath\JsonPathException $e) {
        echo $query, ": ", $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
[{"a":"x","p":"\/^x$\/"},{"a":"x","p":"\/^x$\/"}]
$[?(@.a =~ true)]: Regex pattern must be a string, bool given
$[?(@.a =~ 5)]: Regex pattern must be a string, int given
$[?(@.a =~ 1.5)]: Regex pattern must be a string, float given
$[?(@.a =~ null)]: Regex pattern must be a string, null given
$[?(@.a =~ (@.a == "x"))]: Regex pattern must be a string, bool given
$[?(@.a =~ ['k1','k2'])]: Regex pattern must be a string, array given
$[?(@.a =~ @.p)]: Regex pattern must be a string, int given
$[?(@.a =~ @.p)]: Regex pattern must be a string, array given
$[?(@.a == "x" && @.a =~ 5)]: Regex pattern must be a string, int given
$[?(!(@.a =~ 5))]: Regex pattern must be a string, int given
$..[?(@.a =~ 5)]: Regex pattern must be a string, int given
