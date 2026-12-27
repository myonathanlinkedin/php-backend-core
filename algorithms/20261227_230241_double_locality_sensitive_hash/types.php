<?php
declare(strict_types=1);

/**
 * Interface for a locality-sensitive hashing (LSH) family.
 */
interface LSHFamily
{
    /**
     * Compute the hash value for a given vector.
     *
     * @param array<float> $vector High‑dimensional vector.
     * @return int Hash value represented as a non‑negative integer.
     */
    public function hash(array $vector): int;
}

/**
 * Interface for a Bloom filter.
 */
interface BloomFilter
{
    /**
     * Insert a hash value into the filter.
     *
     * @param int $hash
     */
    public function add(int $hash): void;

    /**
     * Test whether a hash value may be present.
     *
     * @param int $hash
     * @return bool True if the hash may be present, false if definitely not.
     */
    public function mightContain(int $hash): bool;
}

/**
 * Simple immutable vector type alias.
 *
 * @phpstan-type Vector = array<float>
 */
 
// End of types.php
?>
