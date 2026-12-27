<?php
declare(strict_types=1);

require_once __DIR__ . '/engine.php';

// Enable strict assertions.
assert_options(ASSERT_ACTIVE, 1);
assert_options(ASSERT_BAIL, 1);
assert_options(ASSERT_WARNING, 1);
assert_options(ASSERT_CALLBACK, function (int $file, int $line, string $code, string $desc = null) {
    throw new AssertionError("Assertion failed at $file:$line: $code");
});

/**
 * Helper to generate a random vector of given dimension.
 *
 * @param int $dimension
 * @param int $seed
 * @return array<float>
 */
function randomVector(int $dimension, int $seed): array
{
    mt_srand($seed);
    $vec = [];
    for ($i = 0; $i < $dimension; $i++) {
        $vec[] = (mt_rand() / mt_getrandmax()) * 2.0 - 1.0; // Uniform in [-1,1]
    }
    return $vec;
}

// Configuration (deterministic)
$dimension   = 16;   // Dimensionality of streaming data.
$planes1     = 8;    // Bits contributed by first LSH.
$planes2     = 8;    // Bits contributed by second LSH.
$filterSize  = 1024; // Bloom filter bits.

// Construct two independent LSH families with distinct seeds.
$lshA = new RandomHyperplaneLSH($dimension, $planes1, seed: 42);
$lshB = new RandomHyperplaneLSH($dimension, $planes2, seed: 1337);

// Bloom filter.
$bloom = new BitArrayBloomFilter($filterSize);

// Double LSH Bloom filter.
$dlshFilter = new DoubleLSHBloomFilter($lshA, $lshB, $bloom);

// ---------------------------------------------------------------------
// Unit Tests
// ---------------------------------------------------------------------

// 1. Insert a known set of vectors and verify they are reported as normal.
$normalVectors = [];
for ($i = 0; $i < 20; $i++) {
    $vec = randomVector($dimension, $i + 100);
    $normalVectors[] = $vec;
    $dlshFilter->insert($vec);
}

// All inserted vectors must be reported as present.
foreach ($normalVectors as $vec) {
    assert($dlshFilter->query($vec) === true, 'Inserted vector should be present');
}

// 2. Query vectors that were never inserted – expect mostly false.
// We allow a small false‑positive rate (≈ 5% for this configuration).
$falsePositives = 0;
$tests = 200;
for ($i = 0; $i < $tests; $i++) {
    $vec = randomVector($dimension, $i + 1000);
    // Ensure we are not accidentally re‑using an inserted vector.
    $isInserted = false;
    foreach ($normalVectors as $nv) {
        if ($vec === $nv) {
            $isInserted = true;
            break;
        }
    }
    if ($isInserted) {
        continue;
    }
    if ($dlshFilter->query($vec)) {
        $falsePositives++;
    }
}
$fpRate = $falsePositives / $tests;
assert($fpRate < 0.10, "False positive rate $fpRate exceeds 10%");

// 3. Edge case: zero‑length vector should raise an exception.
$exceptionCaught = false;
try {
    $dlshFilter->insert([]);
} catch (InvalidArgumentException $e) {
    $exceptionCaught = true;
}
assert($exceptionCaught === true, 'Zero‑length vector must raise exception');

// 4. Edge case: dimension mismatch between vector and LSH families.
$exceptionCaught = false;
try {
    $dlshFilter->insert([1.0, 2.0]); // Wrong dimension.
} catch (InvalidArgumentException $e) {
    $exceptionCaught = true;
}
assert($exceptionCaught === true, 'Dimension mismatch must raise exception');

// 5. Duplicate insertion should not affect query result.
$dupVec = randomVector($dimension, 5555);
$dlshFilter->insert($dupVec);
$firstQuery = $dlshFilter->query($dupVec);
$dlshFilter->insert($dupVec); // duplicate
$secondQuery = $dlshFilter->query($dupVec);
assert($firstQuery === true && $secondQuery === true, 'Duplicate insert must keep presence');

// ---------------------------------------------------------------------
// Demo output (purely for visual confirmation; not part of assertions)
echo "All unit tests passed.\n";
echo "Observed false‑positive rate: " . round($fpRate * 100, 2) . "%\n";

// End of main.php
?>
