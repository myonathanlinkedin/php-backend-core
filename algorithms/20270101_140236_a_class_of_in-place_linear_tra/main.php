<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

/**
 * Helper to compare two flat matrices for equality.
 *
 * @param array<int,mixed> $a
 * @param array<int,mixed> $b
 *
 * @return void
 */
function assertMatrixEquals(array $a, array $b): void
{
    assert(count($a) === count($b), 'Matrix sizes differ.');
    foreach ($a as $idx => $val) {
        assert($val === $b[$idx], "Matrix element mismatch at index $idx.");
    }
}

/* ---------- Unit Tests ---------- */

// Test 1: 3×3 square matrix
$rows = 3;
$cols = 3;
$data = [
    1, 2, 3,
    4, 5, 6,
    7, 8, 9,
];
$expected = [
    1, 4, 7,
    2, 5, 8,
    3, 6, 9,
];
CacheObliviousTranspose::transpose($data, $rows, $cols);
assertMatrixEquals($data, $expected);

// Test 2: 2×3 rectangular matrix
$rows = 2;
$cols = 3;
$data = [
    1, 2, 3,
    4, 5, 6,
];
$expected = [
    1, 4,
    2, 5,
    3, 6,
];
CacheObliviousTranspose::transpose($data, $rows, $cols);
assertMatrixEquals($data, $expected);

// Test 3: 3×2 rectangular matrix (transpose back to original)
$rows = 3;
$cols = 2;
$data = [
    1, 4,
    2, 5,
    3, 6,
];
$expected = [
    1, 2, 3,
    4, 5, 6,
];
CacheObliviousTranspose::transpose($data, $rows, $cols);
assertMatrixEquals($data, $expected);

// Test 4: 1×4 (row vector)
$rows = 1;
$cols = 4;
$data = [10, 20, 30, 40];
$expected = [
    10,
    20,
    30,
    40,
];
CacheObliviousTranspose::transpose($data, $rows, $cols);
assertMatrixEquals($data, $expected);

// Test 5: 4×1 (column vector)
$rows = 4;
$cols = 1;
$data = [10, 20, 30, 40];
$expected = [10, 20, 30, 40];
CacheObliviousTranspose::transpose($data, $rows, $cols);
assertMatrixEquals($data, $expected);

// Test 6: Empty matrix (0×0)
$rows = 0;
$cols = 0;
$data = [];
$expected = [];
CacheObliviousTranspose::transpose($data, $rows, $cols);
assertMatrixEquals($data, $expected);

// Test 7: Large square matrix (10×10) – sanity check for performance
$rows = 10;
$cols = 10;
$data = [];
$counter = 1;
for ($r = 0; $r < $rows; ++$r) {
    for ($c = 0; $c < $cols; ++$c) {
        $data[] = $counter++;
    }
}
$expected = [];
for ($c = 0; $c < $cols; ++$c) {
    for ($r = 0; $r < $rows; ++$r) {
        $expected[] = $c * $rows + $r + 1;
    }
}
CacheObliviousTranspose::transpose($data, $rows, $cols);
assertMatrixEquals($data, $expected);

// If execution reaches this point, all assertions passed.
echo "All cache‑oblivious transpose tests passed.\n";
