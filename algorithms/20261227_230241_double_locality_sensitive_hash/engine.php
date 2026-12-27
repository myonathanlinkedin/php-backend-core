<?php
declare(strict_types=1);

require_once __DIR__ . '/types.php';

/**
 * Random hyperplane LSH for cosine similarity.
 *
 * Generates $numPlanes random hyperplanes in $dimension space.
 * The hash is the concatenation of sign(dot(v, plane_i)) bits.
 */
final class RandomHyperplaneLSH implements LSHFamily
{
    /** @var array<array<float>> $hyperplanes */
    private array $hyperplanes;
    private int $numPlanes;
    private int $dimension;

    /**
     * @param int $dimension Dimensionality of input vectors.
     * @param int $numPlanes Number of hyperplanes (i.e., bits of the hash).
     * @param int $seed Seed for deterministic random generation.
     */
    public function __construct(int $dimension, int $numPlanes, int $seed = 0)
    {
        if ($dimension <= 0) {
            throw new InvalidArgumentException('Dimension must be positive.');
        }
        if ($numPlanes <= 0) {
            throw new InvalidArgumentException('Number of planes must be positive.');
        }
        $this->dimension = $dimension;
        $this->numPlanes = $numPlanes;
        $this->hyperplanes = [];

        // Deterministic generation of hyperplanes.
        mt_srand($seed);
        for ($i = 0; $i < $numPlanes; $i++) {
            $plane = [];
            for ($d = 0; $d < $dimension; $d++) {
                // Uniform random float in [-1, 1]
                $plane[] = (mt_rand() / mt_getrandmax()) * 2.0 - 1.0;
            }
            $this->hyperplanes[] = $plane;
        }
    }

    /**
     * @inheritDoc
     */
    public function hash(array $vector): int
    {
        if (count($vector) !== $this->dimension) {
            throw new InvalidArgumentException('Vector dimension mismatch.');
        }

        $hash = 0;
        foreach ($this->hyperplanes as $plane) {
            $dot = $this->dotProduct($vector, $plane);
            $hash = ($hash << 1) | ($dot >= 0.0 ? 1 : 0);
        }
        return $hash;
    }

    /**
     * Compute dot product of two vectors of equal length.
     *
     * @param array<float> $a
     * @param array<float> $b
     * @return float
     */
    private function dotProduct(array $a, array $b): float
    {
        $sum = 0.0;
        $len = count($a);
        for ($i = 0; $i < $len; $i++) {
            $sum += $a[$i] * $b[$i];
        }
        return $sum;
    }
}

/**
 * Simple bit‑array based Bloom filter.
 */
final class BitArrayBloomFilter implements BloomFilter
{
    private int $size;               // Number of bits.
    /** @var array<int> $bits 0 or 1 */
    private array $bits;

    /**
     * @param int $size Number of bits (must be > 0).
     */
    public function __construct(int $size)
    {
        if ($size <= 0) {
            throw new InvalidArgumentException('Bloom filter size must be positive.');
        }
        $this->size = $size;
        $this->bits = array_fill(0, $size, 0);
    }

    public function add(int $hash): void
    {
        $index = $this->indexFromHash($hash);
        $this->bits[$index] = 1;
    }

    public function mightContain(int $hash): bool
    {
        $index = $this->indexFromHash($hash);
        return $this->bits[$index] === 1;
    }

    /**
     * Map an arbitrary integer hash to a valid bit index.
     *
     * @param int $hash
     * @return int
     */
    private function indexFromHash(int $hash): int
    {
        // Ensure non‑negative.
        $hash = $hash & PHP_INT_MAX;
        return $hash % $this->size;
    }

    /**
     * For testing purposes expose the raw bit array.
     *
     * @return array<int>
     */
    public function getBits(): array
    {
        return $this->bits;
    }
}

/**
 * Double LSH Bloom filter for streaming anomaly detection.
 *
 * Two independent LSH families are used; their hashes are combined
 * into a single Bloom filter index.
 */
final class DoubleLSHBloomFilter
{
    private LSHFamily $lsh1;
    private LSHFamily $lsh2;
    private BloomFilter $bloom;
    private int $prime1;
    private int $prime2;

    /**
     * @param LSHFamily $lsh1 First LSH family.
     * @param LSHFamily $lsh2 Second LSH family.
     * @param BloomFilter $bloom Underlying Bloom filter.
     * @param int $prime1 A prime number for mixing (default 1000003).
     * @param int $prime2 A second prime (default 1000033).
     */
    public function __construct(LSHFamily $lsh1, LSHFamily $lsh2, BloomFilter $bloom, int $prime1 = 1000003, int $prime2 = 1000033)
    {
        $this->lsh1 = $lsh1;
        $this->lsh2 = $lsh2;
        $this->bloom = $bloom;
        $this->prime1 = $prime1;
        $this->prime2 = $prime2;
    }

    /**
     * Insert a high‑dimensional vector into the filter.
     *
     * @param array<float> $vector
     */
    public function insert(array $vector): void
    {
        $h1 = $this->lsh1->hash($vector);
        $h2 = $this->lsh2->hash($vector);
        $combined = $this->combineHashes($h1, $h2);
        $this->bloom->add($combined);
    }

    /**
     * Query whether a vector is likely normal (present) or anomalous.
     *
     * @param array<float> $vector
     * @return bool True if the vector is likely normal, false if definitely anomalous.
     */
    public function query(array $vector): bool
    {
        $h1 = $this->lsh1->hash($vector);
        $h2 = $this->lsh2->hash($vector);
        $combined = $this->combineHashes($h1, $h2);
        return $this->bloom->mightContain($combined);
    }

    /**
     * Combine two integer hashes into a single index using a double‑mix.
     *
     * @param int $h1
     * @param int $h2
     * @return int
     */
    private function combineHashes(int $h1, int $h2): int
    {
        // Simple mixed linear combination; keep within 64‑bit signed range.
        $mixed = ($h1 * $this->prime1 + $h2 * $this->prime2) & PHP_INT_MAX;
        return $mixed;
    }
}

// End of engine.php
?>
