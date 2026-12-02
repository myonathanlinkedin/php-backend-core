<?php
declare(strict_types=1);

/**
 * Simple Bloom filter implementation using an array of bits.
 */
final class BloomFilter
{
    private int $size;      // Number of bits (m)
    private int $hashCount; // Number of hash functions (k)
    /** @var array<int, int> Bit array where each entry is 0 or 1 */
    private array $bits;

    /**
     * @param int $size Number of bits (must be > 0)
     * @param int $hashCount Number of hash functions (must be > 0)
     */
    public function __construct(int $size, int $hashCount)
    {
        if ($size <= 0) {
            throw new InvalidArgumentException('Size must be positive');
        }
        if ($hashCount <= 0) {
            throw new InvalidArgumentException('Hash count must be positive');
        }
        $this->size = $size;
        $this->hashCount = $hashCount;
        $this->bits = array_fill(0, $size, 0);
    }

    /**
     * Adds an element to the filter.
     *
     * @param string $item
     */
    public function add(string $item): void
    {
        foreach ($this->hashes($item) as $pos) {
            $this->bits[$pos] = 1;
        }
    }

    /**
     * Checks whether an element may be in the filter.
     *
     * @param string $item
     * @return bool True if possibly present, false if definitely not.
     */
    public function contains(string $item): bool
    {
        foreach ($this->hashes($item) as $pos) {
            if ($this->bits[$pos] === 0) {
                return false;
            }
        }
        return true;
    }

    /**
     * Returns the underlying bit array (read‑only copy).
     *
     * @return array<int, int>
     */
    public function getBits(): array
    {
        return $this->bits;
    }

    /**
     * Returns the size (m) of the filter.
     */
    public function getSize(): int
    {
        return $this->size;
    }

    /**
     * Returns the number of hash functions (k).
     */
    public function getHashCount(): int
    {
        return $this->hashCount;
    }

    /**
     * Computes the theoretical false positive probability.
     *
     * @param int $n Number of inserted elements.
     * @return float Probability in [0,1].
     */
    public function falsePositiveProbability(int $n): float
    {
        if ($n < 0) {
            throw new InvalidArgumentException('Number of elements cannot be negative');
        }
        $m = $this->size;
        $k = $this->hashCount;
        // (1 - e^{-kn/m})^k
        $exp = -($k * $n) / $m;
        $prob = pow(1 - exp($exp), $k);
        // Clamp due to floating point inaccuracies
        return max(0.0, min(1.0, $prob));
    }

    /**
     * Generates $hashCount positions in [0, $size-1] for a given item.
     *
     * @param string $item
     * @return array<int>
     */
    private function hashes(string $item): array
    {
        $hashes = [];
        // Use double hashing technique to generate k hashes from two base hashes.
        $hash1 = hexdec(substr(hash('sha256', $item), 0, 16));
        $hash2 = hexdec(substr(hash('sha256', $item), 16, 16));
        for ($i = 0; $i < $this->hashCount; $i++) {
            $combined = ($hash1 + $i * $hash2) & 0x7FFFFFFFFFFFFFFF; // keep positive
            $pos = $combined % $this->size;
            $hashes[] = $pos;
        }
        return $hashes;
    }

    /**
     * Creates a new BloomFilter that is the Hadamard (element‑wise) product of two filters.
     *
     * @param BloomFilter $a
     * @param BloomFilter $b
     * @return BloomFilter Resulting filter (bits = a.bits AND b.bits)
     */
    public static function hadamardProduct(BloomFilter $a, BloomFilter $b): BloomFilter
    {
        if ($a->size !== $b->size) {
            throw new InvalidArgumentException('Filters must have the same size for Hadamard product');
        }
        if ($a->hashCount !== $b->hashCount) {
            throw new InvalidArgumentException('Filters must have the same hash count for Hadamard product');
        }
        $result = new BloomFilter($a->size, $a->hashCount);
        $bitsA = $a->bits;
        $bitsB = $b->bits;
        $bitsR = [];
        for ($i = 0; $i < $a->size; $i++) {
            $bitsR[$i] = $bitsA[$i] & $bitsB[$i];
        }
        $result->bits = $bitsR;
        return $result;
    }
}

/**
 * Double Bloom filter consisting of two independent Bloom filters.
 * Often used for deletions (counting Bloom filter variant) or for set difference.
 */
final class DoubleBloomFilter
{
    private BloomFilter $filterA;
    private BloomFilter $filterB;

    public function __construct(BloomFilter $filterA, BloomFilter $filterB)
    {
        if ($filterA->getSize() !== $filterB->getSize()
            || $filterA->getHashCount() !== $filterB->getHashCount()) {
            throw new InvalidArgumentException('Both component filters must share size and hash count');
        }
        $this->filterA = $filterA;
        $this->filterB = $filterB;
    }

    /**
     * Adds an element to the first component filter.
     *
     * @param string $item
     */
    public function addToA(string $item): void
    {
        $this->filterA->add($item);
    }

    /**
     * Adds an element to the second component filter.
     *
     * @param string $item
     */
    public function addToB(string $item): void
    {
        $this->filterB->add($item);
    }

    /**
     * Checks membership against the Hadamard product of the two components.
     *
     * @param string $item
     * @return bool
     */
    public function contains(string $item): bool
    {
        $product = BloomFilter::hadamardProduct($this->filterA, $this->filterB);
        return $product->contains($item);
    }

    /**
     * Returns the Hadamard product filter (read‑only).
     *
     * @return BloomFilter
     */
    public function getProduct(): BloomFilter
    {
        return BloomFilter::hadamardProduct($this->filterA, $this->filterB);
    }

    /**
     * Returns component filters.
     *
     * @return array{BloomFilter,BloomFilter}
     */
    public function getComponents(): array
    {
        return [$this->filterA, $this->filterB];
    }
}
