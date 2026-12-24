<?php
declare(strict_types=1);

/**
 * Interface defining the contract for a Bloom filter.
 */
interface BloomFilterInterface
{
    /**
     * Insert an element into the filter.
     *
     * @param string $item The element to add.
     */
    public function add(string $item): void;

    /**
     * Test whether an element is possibly in the filter.
     *
     * @param string $item The element to test.
     * @return bool True if the element may be in the set, false if it is definitely not.
     */
    public function contains(string $item): bool;

    /**
     * Return the theoretical false positive probability based on current state.
     *
     * @return float Probability in the range [0,1].
     */
    public function getFalsePositiveProbability(): float;

    /**
     * Return the number of items that have been added.
     *
     * @return int
     */
    public function count(): int;
}
?>
