--TEST--
Test exception from __toString during regex matching propagates once
--SKIPIF--
<?php if (!extension_loaded("jsonpath")) print "skip"; ?>
--FILE--
<?php

class Throwing
{
    public function __toString(): string
    {
        throw new \RuntimeException("conversion failed");
    }
}

$data = ["test" => [["v" => new Throwing()], ["v" => new Throwing()]]];

$jsonPath = new \JsonPath\JsonPath();

try {
    $jsonPath->find($data, '$.test[?(@.v =~ /x/)]');
} catch (\Exception $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
    var_dump($e->getPrevious());
}
?>
--EXPECT--
RuntimeException: conversion failed
NULL
