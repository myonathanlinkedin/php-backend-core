<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

use PBFT\Node;
use PBFT\GroupedMultilayerPBFT;

// Enable AssertionError exceptions
ini_set('assert.exception', '1');

/**
 * Helper to build a full node set.
 *
 * @param int $n total nodes
 * @param array<int> $faultyIds list of faulty node ids
 * @return array<int, Node>
 */
function buildNodes(int $n, array $faultyIds = []): array {
    $nodes = [];
    for ($i = 1; $i <= $n; $i++) {
        $nodes[$i] = new Node($i, in_array($i, $faultyIds, true));
    }
    return $nodes;
}

/**
 * Simple grouping: split sequentially into groups of size $g.
 *
 * @param array<int, Node> $nodes
 * @param int $g group size
 * @return array<int, array<int>> groups
 */
function makeGroups(array $nodes, int $g): array {
    $ids = array_keys($nodes);
    $groups = [];
    $gid = 0;
    for ($i = 0; $i < count($ids); $i += $g) {
        $groups[$gid] = array_slice($ids, $i, $g);
        $gid++;
    }
    return $groups;
}

/**
 * Build layers: each layer contains all groups (single‑layer case) or a subset.
 *
 * @param int $layerCount
 * @param array<int, array<int>> $groups
 * @return array<int, array<int>>
 */
function makeLayers(int $layerCount, array $groups): array {
    $layers = [];
    $groupIds = array_keys($groups);
    for ($l = 0; $l < $layerCount; $l++) {
        // For demonstration, each layer gets the same set of groups
        $layers[$l] = $groupIds;
    }
    return $layers;
}

/* ---------- Unit Tests ---------- */

// Test 1: Consensus with no faulty nodes (7 nodes, group size 3, 2 layers)
$nodes = buildNodes(7);
$groups = makeGroups($nodes, 3);
$layers = makeLayers(2, $groups);
$pbft = new GroupedMultilayerPBFT($nodes, $groups, $layers);
$decision = $pbft->run('valueA');
assert($decision === 'valueA', 'Test 1 failed: expected consensus on valueA');

// Test 2: Consensus with maximum tolerated faulty nodes (f = 2)
$nodes = buildNodes(7, [2, 5]); // two faulty nodes
$groups = makeGroups($nodes, 3);
$layers = makeLayers(2, $groups);
$pbft = new GroupedMultilayerPBFT($nodes, $groups, $layers);
$decision = $pbft->run('valueB');
assert($decision === 'valueB', 'Test 2 failed: consensus should succeed with 2 faults');

// Test 3: Exceeding fault tolerance (3 faulty nodes) should not decide
$nodes = buildNodes(7, [2, 5, 6]); // three faulty nodes > f
$groups = makeGroups($nodes, 3);
$layers = makeLayers(2, $groups);
$pbft = new GroupedMultilayerPBFT($nodes, $groups, $layers);
$decision = $pbft->run('valueC');
assert($decision === null, 'Test 3 failed: consensus must fail with >f faults');

// Test 4: Single layer, all correct, different proposal
$nodes = buildNodes(4);
$groups = makeGroups($nodes, 2);
$layers = makeLayers(1, $groups);
$pbft = new GroupedMultilayerPBFT($nodes, $groups, $layers);
$decision = $pbft->run('final');
assert($decision === 'final', 'Test 4 failed: single‑layer consensus');

// Test 5: Edge case – minimal system (4 nodes, f=1) with one faulty node
$nodes = buildNodes(4, [3]);
$groups = makeGroups($nodes, 2);
$layers = makeLayers(1, $groups);
$pbft = new GroupedMultilayerPBFT($nodes, $groups, $layers);
$decision = $pbft->run('edge');
assert($decision === 'edge', 'Test 5 failed: minimal system should reach consensus');

// If script reaches this point, all assertions passed.
echo "All PBFT unit tests passed.\n";

// End of main.php
?>
