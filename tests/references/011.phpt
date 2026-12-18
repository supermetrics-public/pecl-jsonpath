--TEST--
Test recursive descent throws instead of overflowing the stack on a deeply nested array
--SKIPIF--
<?php
if (!extension_loaded("jsonpath")) print "skip";
if (ini_get("zend.max_allowed_stack_size") === false) print "skip stack limit not supported";
?>
--INI--
; Fixed so the result doesn't depend on the machine's stack size; large enough for ASan's reserved stack
zend.max_allowed_stack_size=2M
--FILE--
<?php

$data = [];
for ($i = 0; $i < 100000; $i++) {
    $data = ["next" => $data];
}

$jsonPath = new \JsonPath\JsonPath();

try {
    $jsonPath->find($data, '$..x');
} catch (\JsonPath\JsonPathException $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECT--
Maximum nesting depth exceeded during recursive descent
