--TEST--
Test indexes and steps at the negative 64-bit int limit
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
<?php if (PHP_INT_SIZE < 8) print "skip 64-bit only"; ?>
--FILE--
<?php

$jsonPath = new \JsonPath\JsonPath();
$data = [1, 2, 3];

var_dump($jsonPath->find($data, '$[-9223372036854775807]'));
var_dump($jsonPath->find($data, '$[::-9223372036854775807]'));

foreach (['$[-9223372036854775808]', '$[::-9223372036854775808]'] as $query) {
    try {
        $jsonPath->find($data, $query);
    } catch (\JsonPath\JsonPathException $e) {
        echo $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
bool(false)
array(1) {
  [0]=>
  int(3)
}
Unable to parse filter index value
Unable to parse filter index value
