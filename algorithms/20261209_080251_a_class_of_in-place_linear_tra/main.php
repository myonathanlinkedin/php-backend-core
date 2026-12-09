<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

/**
 * Simple deterministic pseudo‑random generator for reproducible tests.
 */
function pseudoRandomInt(int $seed, int $min, int $max): int
{
    $a = 1664525;
    $c = 1013904223;
    $m = 0x100000000; // 2^32
    $seed = ($a * $seed + $c) % $m;
    return $min + ($seed % ($max - $min + 1));
}

/**
 * Generates a square matrix of dimension $n with values 0..n²‑1 shuffled
 * using a deterministic seed.
 *
 * @param int $n Dimension.
 * @param int $seed Seed for shuffling.
 * @return array<int, int> Flat row‑major matrix.
 */
function generateMatrix(int $n, int $seed = 42): array
{
    $size = $n * $n;
    $data = range(0, $size - 1);
    // Fisher‑Yates shuffle with deterministic seed.
    for ($i = $size - 1; $i > 0; --$i) {
        $j = pseudoRandomInt($seed + $i, 0, $i);
        $tmp = $data[$i];
        $data[$i] = $data[$j];
        $data[$j] = $tmp;
    }
    return $data;
}

/**
 * Assertion helper that prints a concise message on failure.
 */
function assertEqual(array $a, array $b, string $msg = ''): void
{
    if ($a !== $b) {
        $display = $msg !== '' ? $msg . ': ' : '';
        $display .= 'Arrays differ.';
        // Using built‑in assert for compatibility with php -d zend.assertions=1
        assert(false, $display);
    }
}

/* ==========================
   Unit Test Suite
   ========================== */

function runTests(): void
{
    // Test dimensions: powers of two up to 64.
    $dimensions = [2, 4, 8, 16, 32, 64];

    foreach ($dimensions as $n) {
        $original = generateMatrix($n, $n * 123); // deterministic per size
        $expected = CacheObliviousTranspose::transposeOutOfPlace($original, $n);

        $inPlace = $original; // copy for in‑place operation
        CacheObliviousTranspose::transposeInPlace($inPlace, $n);

        assertEqual($inPlace, $expected, "In‑place transpose failed for n=$n");
    }

    // Edge case: 1×1 matrix (no change expected)
    $single = [42];
    $copy = $single;
    CacheObliviousTranspose::transposeInPlace($copy, 1);
    assertEqual($copy, $single, '1×1 matrix should remain unchanged');

    // Invalid dimension (non‑power of two) – expect exception.
    $invalid = generateMatrix(3);
    $exceptionCaught = false;
    try {
        CacheObliviousTranspose::transposeInPlace($invalid, 3);
    } catch (InvalidArgumentException $e) {
        $exceptionCaught = true;
    }
    assert($exceptionCaught, 'Exception not thrown for non‑power‑of‑two dimension');

    // Invalid data size – expect exception.
    $badSize = [0, 1, 2]; // length 3, cannot form 2×2 matrix
    $exceptionCaught = false;
    try {
        CacheObliviousTranspose::transposeInPlace($badSize, 2);
    } catch (InvalidArgumentException $e) {
        $exceptionCaught = true;
    }
    assert($exceptionCaught, 'Exception not thrown for mismatched data size');

    echo "All tests passed.\n";
}

/* ==========================
   Benchmark (optional)
   ========================== */
function benchmark(int $n): void
{
    $matrix = generateMatrix($n);
    $start = microtime(true);
    CacheObliviousTranspose::transposeInPlace($matrix, $n);
    $elapsed = microtime(true) - $start;
    printf("Cache‑oblivious in‑place transpose of %dx%d took %.6f seconds.\n", $n, $n, $elapsed);
}

/* ==========================
   Entry Point
   ========================== */
runTests();

// Example benchmark for 1024×1024 (requires power‑of‑two dimension)
benchmark(1024);
?>
