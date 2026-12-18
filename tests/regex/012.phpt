--TEST--
Test regex match failure under recursive descent stops at the first failing subtree
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--INI--
pcre.backtrack_limit=100
pcre.jit=0
--FILE--
<?php

class Recorder
{
    public static array $seen = [];

    public function __construct(private string $value)
    {
    }

    public function __toString(): string
    {
        self::$seen[] = $this->value;
        return $this->value;
    }
}

$data = [
    "a" => ["v" => new Recorder("aaaaaaaaaaaaaaaaaaaaaaaaab")],
    "b" => ["v" => new Recorder("aaa")],
];

$jsonPath = new \JsonPath\JsonPath();

try {
    $jsonPath->find($data, '$..[?(@.v =~ /^(a+)+$/)]');
} catch (\JsonPath\JsonPathException $e) {
    echo $e->getMessage(), "\n";
    var_dump($e->getPrevious());
}

var_dump(Recorder::$seen);
?>
--EXPECT--
Regex match failed for pattern `/^(a+)+$/`: Backtrack limit exhausted
NULL
array(1) {
  [0]=>
  string(26) "aaaaaaaaaaaaaaaaaaaaaaaaab"
}
