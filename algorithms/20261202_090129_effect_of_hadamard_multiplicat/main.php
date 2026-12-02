<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

// Ensure assertions abort on failure.
assert_options(ASSERT_BAIL, 1);
assert_options(ASSERT_EXCEPTION, 1);

/**
 * Helper to compare two bit arrays for equality.
 *
 * @param array<int,int> $a
 * @param array<int,int> $b
 * @return bool
 */
function bitsEqual(array $a, array $b): bool
{
    if (count($a) !== count($b)) {
        return false;
    }
    foreach ($a as $i => $v) {
        if ($v !== $b[$i]) {
            return false;
        }
    }
    return true;
}

/* ---------- Unit Tests ---------- */

// Test parameters
$m = 128; // filter size
$k = 3;   // hash count

// 1. Basic Bloom filter insertion and query
$bf = new BloomFilter($m, $k);
assert($bf->contains('alpha') === false);
$bf->add('alpha');
assert($bf->contains('alpha') === true);
assert($bf->contains('beta') === false);

// 2. False positive probability sanity check
$n = 10; // inserted elements
$prob = $bf->falsePositiveProbability($n);
assert(is_float($prob));
assert($prob >= 0.0 && $prob <= 1.0);

// 3. Hadamard product reduces bits (AND)
$bf2 = new BloomFilter($m, $k);
$bf2->add('beta');
$product = BloomFilter::hadamardProduct($bf, $bf2);
$bitsA = $bf->getBits();
$bitsB = $bf2->getBits();
$bitsP = $product->getBits();
for ($i = 0; $i < $m; $i++) {
    assert($bitsP[$i] === ($bitsA[$i] & $bitsB[$i]));
}

// 4. Hadamard product of identical filters yields same filter
$identical = BloomFilter::hadamardProduct($bf, $bf);
assert(bitsEqual($identical->getBits(), $bf->getBits()));

// 5. Double Bloom filter behavior
$filterA = new BloomFilter($m, $k);
$filterB = new BloomFilter($m, $k);
$double = new DoubleBloomFilter($filterA, $filterB);
$double->addToA('gamma');
$double->addToB('gamma');
assert($double->contains('gamma') === true); // both sides set the same bits
$double->addToA('delta');
assert($double->contains('delta') === false); // missing in B, product clears bits

// 6. Edge case: empty product (no overlapping bits)
$filterC = new BloomFilter($m, $k);
$filterD = new BloomFilter($m, $k);
$filterC->add('epsilon');
$filterD->add('zeta');
$double2 = new DoubleBloomFilter($filterC, $filterD);
assert($double2->contains('epsilon') === false);
assert($double2->contains('zeta') === false);

// 7. Verify false positive probability monotonicity with n
$prob0 = $bf->falsePositiveProbability(0);
$prob5 = $bf->falsePositiveProbability(5);
$prob10 = $bf->falsePositiveProbability(10);
assert($prob0 <= $prob5 && $prob5 <= $prob10);

// 8. Ensure exception on mismatched sizes for Hadamard product
$bfSmall = new BloomFilter(64, $k);
$exceptionCaught = false;
try {
    BloomFilter::hadamardProduct($bf, $bfSmall);
} catch (InvalidArgumentException $e) {
    $exceptionCaught = true;
}
assert($exceptionCaught === true);

// 9. Ensure exception on mismatched hash counts for Hadamard product
$bfDiffK = new BloomFilter($m, $k + 1);
$exceptionCaught = false;
try {
    BloomFilter::hadamardProduct($bf, $bfDiffK);
} catch (InvalidArgumentException $e) {
    $exceptionCaught = true;
}
assert($exceptionCaught === true);

// 10. Verify DoubleBloomFilter rejects mismatched components at construction
$exceptionCaught = false;
try {
    new DoubleBloomFilter($bf, $bfSmall);
} catch (InvalidArgumentException $e) {
    $exceptionCaught = true;
}
assert($exceptionCaught === true);

// All tests passed
echo "All unit tests passed.\n";
