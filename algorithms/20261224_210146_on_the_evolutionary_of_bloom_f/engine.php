<?php
declare(strict_types=1);

require_once __DIR__ . '/types.php';

/**
 * Production‑grade Bloom filter implementation.
 *
 * The filter uses a binary string as a bit array for memory efficiency.
 * Hash functions are derived from SHA‑256 with a simple salting scheme.
 */
final class BloomFilter implements BloomFilterInterface
{
    /** @var int Number of bits in the filter (m). */
    private int $size;

    /** @var int Number of hash functions (k). */
    private int $hashCount;

    /** @var string Bit array stored as a binary string. */
    private string $bits;

    /** @var int Number of inserted items (n). */
    private int $itemCount = 0;

    /**
     * Construct a Bloom filter.
     *
     * @param int   $expectedInsertions Expected number of items to be added (n).
     * @param float $falsePositiveRate  Desired false positive probability (p), 0 < p < 1.
     *
     * @throws InvalidArgumentException on invalid parameters.
     */
    public function __construct(int $expectedInsertions, float $falsePositiveRate)
    {
        if ($expectedInsertions <= 0) {
            throw new InvalidArgumentException('Expected insertions must be > 0.');
        }
        if ($falsePositiveRate <= 0.0 || $falsePositiveRate >= 1.0) {
            throw new InvalidArgumentException('False positive rate must be in (0,1).');
        }

        // Optimal size m = - (n * ln(p)) / (ln(2)^2)
        $ln2 = log(2);
        $this->size = (int)ceil((-$expectedInsertions * log($falsePositiveRate)) / ($ln2 * $ln2));

        // Optimal number of hash functions k = (m / n) * ln(2)
        $this->hashCount = (int)max(1, round(($this->size / $expectedInsertions) * $ln2));

        // Initialise bit array (binary string of length $size bits)
        $byteLength = (int)ceil($this->size / 8);
        $this->bits = str_repeat("\0", $byteLength);
    }

    /**
     * {@inheritdoc}
     */
    public function add(string $item): void
    {
        $hashes = $this->getHashes($item);
        foreach ($hashes as $position) {
            $this->setBit($position);
        }
        $this->itemCount++;
    }

    /**
     * {@inheritdoc}
     */
    public function contains(string $item): bool
    {
        $hashes = $this->getHashes($item);
        foreach ($hashes as $position) {
            if (!$this->getBit($position)) {
                return false;
            }
        }
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function getFalsePositiveProbability(): float
    {
        // Approximation: (1 - e^{-k * n / m})^k
        $k = $this->hashCount;
        $m = $this->size;
        $n = $this->itemCount;

        if ($m === 0) {
            return 1.0;
        }

        $exp = -($k * $n) / $m;
        $prob = pow(1 - exp($exp), $k);
        // Clamp due to floating point inaccuracies
        return min(max($prob, 0.0), 1.0);
    }

    /**
     * {@inheritdoc}
     */
    public function count(): int
    {
        return $this->itemCount;
    }

    /**
     * Compute k hash positions for a given item.
     *
     * @param string $item
     * @return array<int> Array of bit positions in the range [0, $size-1].
     */
    private function getHashes(string $item): array
    {
        $hashes = [];
        $salt = 0;
        while (count($hashes) < $this->hashCount) {
            // Concatenate salt to item to generate distinct hashes.
            $data = $item . chr($salt);
            $hash = hash('sha256', $data, true); // raw binary output
            // Split the 256‑bit hash into 4‑byte chunks and map to integers.
            for ($i = 0; $i < strlen($hash) && count($hashes) < $this->hashCount; $i += 4) {
                $chunk = substr($hash, $i, 4);
                // Convert 4‑byte chunk to unsigned int.
                $int = unpack('N', $chunk)[1];
                $position = $int % $this->size;
                $hashes[] = $position;
            }
            $salt++;
        }
        return $hashes;
    }

    /**
     * Set the bit at the given position to 1.
     *
     * @param int $pos Bit index.
     */
    private function setBit(int $pos): void
    {
        $byteIndex = intdiv($pos, 8);
        $bitMask   = 1 << ($pos % 8);
        $byte      = ord($this->bits[$byteIndex]);
        $byte      = $byte | $bitMask;
        $this->bits[$byteIndex] = chr($byte);
    }

    /**
     * Retrieve the bit at the given position.
     *
     * @param int $pos Bit index.
     * @return bool True if bit is 1, false otherwise.
     */
    private function getBit(int $pos): bool
    {
        $byteIndex = intdiv($pos, 8);
        $bitMask   = 1 << ($pos % 8);
        $byte      = ord($this->bits[$byteIndex]);
        return ($byte & $bitMask) !== 0;
    }
}
?>
