<?php
declare(strict_types=1);
require_once 'engine.php';

function generateVector(int $dimension, float $value = 0.0): array {
    $vec = [];
    for ($i = 0; $i < $dimension; $i++) {
        $vec[] = $value + $i * 0.01;
    }
    return $vec;
}

// Unit tests
$dimension = 10;
$k1 = 8;
$k2 = 8;
$size = 1024;
$seed = 42;

$filter = new DoubleLSHBloomFilter($k1, $k2, $dimension, $size, $seed);

// Test insertion and query for known vectors
$vec1 = generateVector($dimension, 1.0);
$vec2 = generateVector($dimension, 2.0);
$vec3 = generateVector($dimension, 3.0);

$filter->insert($vec1);
$filter->insert($vec2);

// Query inserted vectors
assert($filter->query($vec1) === true, 'vec1 should be present');
assert($filter->query($vec2) === true, 'vec2 should be present');

// Query non-inserted vector
assert($filter->query($vec3) === false, 'vec3 should not be present');

// Edge case: vector dimension mismatch
try {
    $filter->insert([1.0, 2.0]); // wrong dimension
    assert(false, 'Expected exception for dimension mismatch');
} catch (InvalidArgumentException $e) {
    assert(true);
}

// Edge case: empty vector
try {
    $filter->insert([]);
    assert(false, 'Expected exception for empty vector');
} catch (InvalidArgumentException $e) {
    assert(true);
}

// Test false positive rate (small sample)
$falsePositives = 0;
$tests = 1000;
for ($i = 0; $i < $tests; $i++) {
    $vec = generateVector($dimension, $i + 10.0);
    if ($filter->query($vec)) {
        $falsePositives++;
    }
}
$fpRate = $falsePositives / $tests;
assert($fpRate < 0.05, 'False positive rate should be below 5%');

// Demo output
echo "All tests passed. False positive rate: {$fpRate}\n";
