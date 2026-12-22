<?php
declare(strict_types=1);

require_once __DIR__ . '/types.php';

/**
 * DRAMCache implements a set‑associative cache with LRU replacement.
 * It tracks latency and power using simple constant models.
 */
final class DRAMCache implements CacheInterface
{
    /** @var int Number of sets in the cache. */
    private int $numSets;

    /** @var int Associativity (lines per set). */
    private int $associativity;

    /** @var CacheSet[] Indexed by set number. */
    private array $sets = [];

    // Statistics
    private int $hits = 0;
    private int $misses = 0;
    private int $evictions = 0;
    private int $accesses = 0;
    private float $totalLatency = 0.0;
    private float $totalPower = 0.0;

    // Simple latency/power model (units are arbitrary)
    private const HIT_LATENCY   = 1.0;
    private const MISS_LATENCY  = 10.0;
    private const HIT_POWER     = 0.5;
    private const MISS_POWER    = 5.0;

    /**
     * @param int $totalLines      Total number of cache lines.
     * @param int $associativity   Number of lines per set.
     *
     * @throws InvalidArgumentException if parameters are inconsistent.
     */
    public function __construct(int $totalLines, int $associativity)
    {
        if ($totalLines <= 0) {
            throw new InvalidArgumentException('totalLines must be positive');
        }
        if ($associativity <= 0) {
            throw new InvalidArgumentException('associativity must be positive');
        }
        if ($totalLines % $associativity !== 0) {
            throw new InvalidArgumentException('totalLines must be divisible by associativity');
        }

        $this->associativity = $associativity;
        $this->numSets       = intdiv($totalLines, $associativity);

        for ($i = 0; $i < $this->numSets; $i++) {
            $this->sets[$i] = new CacheSet($associativity);
        }
    }

    /**
     * Map an address to a set index using modulo hashing.
     *
     * @param int $address
     * @return int
     */
    private function mapToSet(int $address): int
    {
        // Ensure non‑negative index even for negative addresses.
        return (int)(abs($address) % $this->numSets);
    }

    /**
     * {@inheritDoc}
     */
    public function access(int $address, ?string $data = null): bool
    {
        $this->accesses++;
        $setIdx = $this->mapToSet($address);
        $set    = $this->sets[$setIdx];

        $line = $set->findLine($address);
        if ($line !== null) {
            // Cache hit.
            $this->hits++;
            $this->totalLatency += self::HIT_LATENCY;
            $this->totalPower   += self::HIT_POWER;
            $set->promoteLine($line);
            return true;
        }

        // Cache miss.
        $this->misses++;
        $this->totalLatency += self::MISS_LATENCY;
        $this->totalPower   += self::MISS_POWER;

        // Insert new line (use placeholder data if none supplied).
        $newData = $data ?? '';
        $newLine = new CacheLine($address, $newData);
        $evicted = $set->insertLine($newLine);
        if ($evicted !== null) {
            $this->evictions++;
        }
        return false;
    }

    /**
     * {@inheritDoc}
     */
    public function getStats(): array
    {
        return [
            'hits'      => $this->hits,
            'misses'    => $this->misses,
            'evictions' => $this->evictions,
            'accesses'  => $this->accesses,
            'latency'   => $this->totalLatency,
            'power'     => $this->totalPower,
        ];
    }
}
?>
