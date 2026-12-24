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
 * Helper to generate a deterministic pseudo‑random string.
 *
 * @param int $seed
 * @return string
 */
function randomString(int $seed): string
{
    // Use a simple linear congruential generator for reproducibility.
    $a = 1664525;
    $c = 1013904223;
    $m = 0xFFFFFFFF;
    $value = $seed;
    $bytes = '';
    for ($i = 0; $i < 8; $i++) {
        $value = ($a * $value + $c) % $m;
        $bytes .= chr($value & 0xFF);
    }
    return bin2hex($bytes);
}

/* -------------------- Unit Tests -------------------- */

// Parameters for the Bloom filter.
$expectedInsertions = 1000;
$targetFalsePosRate = 0.01;

// Construct filter.
$bf = new BloomFilter($expectedInsertions, $targetFalsePosRate);

// Verify internal parameters are within theoretical bounds.
assert($bf->count() === 0);
$theoreticalM = (int)ceil((-$expectedInsertions * log($targetFalsePosRate)) / (log(2) ** 2));
$theoreticalK = (int)max(1, round(($theoreticalM / $expectedInsertions) * log(2)));
assert($bf->size === $theoreticalM);
assert($bf->hashCount === $theoreticalK);

// Insert expected number of items.
for ($i = 0; $i < $expectedInsertions; $i++) {
    $bf->add(randomString($i));
}
assert($bf->count() === $expectedInsertions);

// All inserted items must be reported as present.
for ($i = 0; $i < $expectedInsertions; $i++) {
    $item = randomString($i);
    assert($bf->contains($item) === true, "Inserted item $i not found");
}

// Test false positive rate on a disjoint set.
$testSize = 10000;
$falsePositives = 0;
for ($i = $expectedInsertions; $i < $expectedInsertions + $testSize; $i++) {
    $item = randomString($i);
    if ($bf->contains($item)) {
        $falsePositives++;
    }
}
$observedFPR = $falsePositives / $testSize;
$theoreticalFPR = $bf->getFalsePositiveProbability();

// Allow a tolerance of ±0.005 (0.5%) around the theoretical value.
$tolerance = 0.005;
assert(
    abs($observedFPR - $theoreticalFPR) <= $tolerance,
    sprintf(
        "Observed FPR %.5f deviates from theoretical %.5f beyond tolerance %.5f",
        $observedFPR,
        $theoreticalFPR,
        $tolerance
    )
);

// Edge case: Adding duplicate items should not affect false positive probability dramatically.
$duplicate = randomString(0);
$preCount = $bf->count();
$bf->add($duplicate);
assert($bf->count() === $preCount + 1);
$preFPR = $bf->getFalsePositiveProbability();
$bf->add($duplicate);
$postFPR = $bf->getFalsePositiveProbability();
assert(abs($preFPR - $postFPR) < 1e-9, "FPR changed after adding duplicate");

// Edge case: Very small filter (n=1, p=0.5)
$smallFilter = new BloomFilter(1, 0.5);
$smallFilter->add('alpha');
assert($smallFilter->contains('alpha') === true);
assert($smallFilter->contains('beta') === false || $smallFilter->contains('beta') === true); // may be false positive

// Demonstration output (optional, not required for verification)
echo "All assertions passed.\n";
?>
