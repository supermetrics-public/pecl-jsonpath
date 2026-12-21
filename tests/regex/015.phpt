--TEST--
Test __toString mutation during regex matching does not invalidate traversal
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

class Mutator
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

function describe($result): string
{
    if ($result === false) {
        return "false";
    }
    return count($result) . ":" . get_debug_type($result[0]);
}

function check(string $label, string $query, bool $list, bool $replaceWithArray): void
{
    $sub = null;
    $sub = [new Mutator(function () use (&$sub, $replaceWithArray) {
        $sub = $replaceWithArray ? [] : "replaced";
    })];
    $data = $list ? [&$sub] : ["a" => &$sub];

    $result = (new \JsonPath\JsonPath())->find($data, $query);
    echo $label, ": ", describe($result), "\n";
}

check("descent-array", '$..[?(@ =~ /match/)]', false, true);
check("descent-scalar", '$..[?(@ =~ /match/)]', false, false);
check("wildcard-array", '$[*][?(@ =~ /match/)]', false, true);
check("selector-scalar", '$.a[?(@ =~ /match/)]', false, false);
check("union-key-array", "$['a','missing'][?(@ =~ /match/)]", false, true);
check("union-index-scalar", '$[0,1][?(@ =~ /match/)]', true, false);
check("slice-array", '$[0:1][?(@ =~ /match/)]', true, true);
?>
--EXPECT--
descent-array: 1:Mutator
descent-scalar: 1:Mutator
wildcard-array: 1:Mutator
selector-scalar: 1:Mutator
union-key-array: 1:Mutator
union-index-scalar: 1:Mutator
slice-array: 1:Mutator
