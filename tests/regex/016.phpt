--TEST--
Test regex callbacks cannot change matched values or leave evaluation running
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

class Replacing
{
    private Closure $onString;

    public function __construct(Closure $onString)
    {
        $this->onString = $onString;
    }

    public function __toString(): string
    {
        ($this->onString)();
        return "match";
    }
}

function check(string $label, string $query, string $replacement): void
{
    $item = null;
    $item = [
        "a" => new Replacing(function () use (&$item, $replacement) {
            $item = $replacement;
        }),
        "b" => 1,
    ];
    $result = (new \JsonPath\JsonPath())->find([&$item], $query);
    $first = $result[0] ?? null;
    echo $label, ": ", count($result), ":", is_array($first) ? $first["b"] : get_debug_type($first), "\n";
}

check("reference-element", '$[?(@.a =~ /match/)]', "replaced");
check("and", '$[?(@.a =~ /match/ && @.b == 1)]', "replaced");
check("or", '$[?(@.a =~ /match/ || @.b == 2)]', "replaced");
check("not", '$[?(!(@.a =~ /nomatch/))]', "replaced");

class Rehashing
{
    public function __toString(): string
    {
        global $rehash;
        $rehash[] = "extra";
        unset($rehash[0]);
        return "match";
    }
}

$rehash = [new Rehashing()];
$result = (new \JsonPath\JsonPath())->find(["a" => &$rehash], '$..[?(@ =~ /match/)]');
echo "rehash: ", count($result), ":", get_debug_type($result[0] ?? null), "\n";

$nested = [
    ["key" => [["x" => "match"], ["x" => "other"]]],
    ["key" => [["x" => "other"]]],
];
$result = (new \JsonPath\JsonPath())->find($nested, '$[?(@..x =~ /match/)]');
echo "early-stop: ", count($result), ":", $result[0]["key"][0]["x"] ?? "missing", "\n";

$rootPattern = "/match/";
$root = [
    "pattern" => &$rootPattern,
    "rows" => [
        ["a" => new Replacing(function () use (&$rootPattern) {
            $rootPattern = "/nomatch/";
        })],
    ],
];
$result = (new \JsonPath\JsonPath())->find($root, '$.rows[?(@.a =~ $.pattern)]');
echo "root: ", count($result), ":", $rootPattern, "\n";

class ThrowingDestructor
{
    public static int $destructed = 0;

    public function __toString(): string
    {
        global $throwObject;
        $throwObject = null;
        return "match";
    }

    public function __destruct()
    {
        self::$destructed++;
        throw new RuntimeException("destructor failed");
    }
}

$throwObject = new ThrowingDestructor();
$row = ["a" => &$throwObject];
try {
    (new \JsonPath\JsonPath())->find([&$row], '$[?(@.a =~ /match/)]');
    echo "destructor: no exception\n";
} catch (RuntimeException $e) {
    echo "destructor: ", $e->getMessage(), ":", ThrowingDestructor::$destructed, "\n";
}
?>
--EXPECT--
reference-element: 1:1
and: 1:1
or: 1:1
not: 1:1
rehash: 1:Rehashing
early-stop: 1:match
root: 1:/nomatch/
destructor: destructor failed:1
