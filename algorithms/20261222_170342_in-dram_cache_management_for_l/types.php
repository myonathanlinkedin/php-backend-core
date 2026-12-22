<?php
declare(strict_types=1);

/**
 * Represents a single cache line stored in DRAM cache.
 */
final class CacheLine
{
    /** @var int */
    public int $address;

    /** @var string */
    public string $data;

    /**
     * @param int $address Memory address of the line.
     * @param string $data   Payload stored in the line.
     */
    public function __construct(int $address, string $data)
    {
        $this->address = $address;
        $this->data    = $data;
    }
}

/**
 * Represents a set in a set‑associative cache.
 */
final class CacheSet
{
    /** @var int Maximum number of lines the set can hold (associativity). */
    private int $capacity;

    /**
     * Ordered list of CacheLine objects.
     * Index 0 = most recently used, last index = least recently used.
     *
     * @var CacheLine[]
     */
    private array $lines = [];

    /**
     * @param int $capacity Associativity of the set.
     */
    public function __construct(int $capacity)
    {
        $this->capacity = $capacity;
    }

    /**
     * Find a line by address.
     *
     * @param int $address
     * @return CacheLine|null
     */
    public function findLine(int $address): ?CacheLine
    {
        foreach ($this->lines as $line) {
            if ($line->address === $address) {
                return $line;
            }
        }
        return null;
    }

    /**
     * Move the given line to the MRU position (index 0).
     *
     * @param CacheLine $line
     */
    public function promoteLine(CacheLine $line): void
    {
        // Remove existing occurrence.
        foreach ($this->lines as $idx => $existing) {
            if ($existing === $line) {
                unset($this->lines[$idx]);
                break;
            }
        }
        // Re‑index and prepend.
        $this->lines = array_values($this->lines);
        array_unshift($this->lines, $line);
    }

    /**
     * Insert a new line, evicting LRU if necessary.
     *
     * @param CacheLine $line
     * @return CacheLine|null Evicted line or null if no eviction.
     */
    public function insertLine(CacheLine $line): ?CacheLine
    {
        $evicted = null;
        if (count($this->lines) >= $this->capacity) {
            // Evict LRU (last element).
            $evicted = array_pop($this->lines);
        }
        // Insert as MRU.
        array_unshift($this->lines, $line);
        return $evicted;
    }

    /**
     * @return int Number of lines currently stored.
     */
    public function size(): int
    {
        return count($this->lines);
    }
}

/**
 * Minimal cache interface used by the engine.
 */
interface CacheInterface
{
    /**
     * Access the cache with a given address.
     *
     * @param int $address Memory address.
     * @param string|null $data Optional data for a miss insertion.
     * @return bool True on hit, false on miss.
     */
    public function access(int $address, ?string $data = null): bool;

    /**
     * Retrieve cumulative statistics.
     *
     * @return array{
     *   hits: int,
     *   misses: int,
     *   evictions: int,
     *   accesses: int,
     *   latency: float,
     *   power: float
     * }
     */
    public function getStats(): array;
}
?>
