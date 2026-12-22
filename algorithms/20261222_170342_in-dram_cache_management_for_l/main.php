<?php
declare(strict_types=1);

require_once __DIR__ . '/engine.php';

// Helper for pretty assertions.
function assertEqual(mixed $expected, mixed $actual, string $message = ''): void
{
    assert($expected === $actual, $message ?: "Expected " . var_export($expected, true) . " but got " . var_export($actual, true));
}

// ---------------------------------------------------------------------
// Test 1: Basic hit/miss behavior
// ---------------------------------------------------------------------
$cache = new DRAMCache(totalLines: 8, associativity: 2); // 4 sets, 2‑way

// First access -> miss
assertEqual(false, $cache->access(0x1000), 'First access should be miss');
$stats = $cache->getStats();
assertEqual(0, $stats['hits']);
assertEqual(1, $stats['misses']);
assertEqual(0, $stats['evictions']);

// Second access same address -> hit
assertEqual(true, $cache->access(0x1000), 'Second access should be hit');
$stats = $cache->getStats();
assertEqual(1, $stats['hits']);
assertEqual(1, $stats['misses']);

// ---------------------------------------------------------------------
// Test 2: LRU eviction within a set
// ---------------------------------------------------------------------
$cache = new DRAMCache(totalLines: 4, associativity: 2); // 2 sets, 2‑way

// Fill set 0 (addresses 0, 2 map to set 0 because 0%2=0, 2%2=0)
assertEqual(false, $cache->access(0), 'Miss address 0');
assertEqual(false, $cache->access(2), 'Miss address 2');

// Access address 0 again to make it MRU
assertEqual(true, $cache->access(0), 'Hit address 0');

// Insert third line that also maps to set 0 -> should evict LRU (address 2)
assertEqual(false, $cache->access(4), 'Miss address 4 causing eviction');
$stats = $cache->getStats();
assertEqual(1, $stats['evictions'], 'One eviction should have occurred');

// Verify that address 2 was evicted (miss) and address 0 is still present (hit)
assertEqual(false, $cache->access(2), 'Address 2 should be miss after eviction');
assertEqual(true, $cache->access(0), 'Address 0 should still be hit');

// ---------------------------------------------------------------------
// Test 3: Full cache behavior across multiple sets
// ---------------------------------------------------------------------
$cache = new DRAMCache(totalLines: 6, associativity: 3); // 2 sets, 3‑way

$addresses = [0, 2, 4, 6, 8, 10]; // All map alternately to set 0 and set 1
foreach ($addresses as $addr) {
    assertEqual(false, $cache->access($addr), "Initial miss for address $addr");
}

// All sets are now full. Insert another address mapping to set 0 (e.g., 12)
assertEqual(false, $cache->access(12), 'Miss causing eviction in set 0');
$stats = $cache->getStats();
assertEqual(2, $stats['evictions'], 'Two evictions should have occurred (one per set)');

// Verify hit counts after repeated accesses
assertEqual(true, $cache->access(0), 'Address 0 should be hit if not evicted');
assertEqual(true, $cache->access(6), 'Address 6 should be hit if not evicted');

// ---------------------------------------------------------------------
// Test 4: Statistics sanity check
// ---------------------------------------------------------------------
$cache = new DRAMCache(totalLines: 4, associativity: 2);
$sequence = [1, 2, 1, 3, 2, 4, 1];
foreach ($sequence as $addr) {
    $cache->access($addr);
}
$stats = $cache->getStats();
assertEqual(3, $stats['hits'], 'Expected 3 hits in the sequence');
assertEqual(4, $stats['misses'], 'Expected 4 misses in the sequence');
assertEqual(1, $stats['evictions'], 'Expected 1 eviction in the sequence');
assertEqual(7, $stats['accesses'], 'Total accesses should be 7');
assertEqual(3 * DRAMCache::HIT_LATENCY + 4 * DRAMCache::MISS_LATENCY, $stats['latency'], 'Latency calculation mismatch');
assertEqual(3 * DRAMCache::HIT_POWER   + 4 * DRAMCache::MISS_POWER,   $stats['power'],   'Power calculation mismatch');

// ---------------------------------------------------------------------
// Demo output (optional, not part of assertions)
// ---------------------------------------------------------------------
echo "All unit tests passed.\n";
$demoCache = new DRAMCache(totalLines: 8, associativity: 4);
$demoCache->access(0xA0);
$demoCache->access(0xB0);
$demoCache->access(0xA0);
print_r($demoCache->getStats());
?>
