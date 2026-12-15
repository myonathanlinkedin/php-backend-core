<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

use SPPA\ObfuscatedGraph;
use SPPA\CryptoHelper;
use SPPA\ParallelShortestPath;

// ---------- Setup ----------
$secretKey = 0xA5A5A5A5;
$crypto = new CryptoHelper($secretKey);
$graph = new ObfuscatedGraph($crypto);

// Register real nodes 1..4
foreach (range(1, 4) as $realId) {
    $graph->registerNode($realId);
}

// Helper to fetch obfuscated IDs
$obf = function (int $real) use ($graph): int {
    $ref = new \ReflectionMethod($graph, 'registerNode');
    $ref->setAccessible(true);
    return $ref->invoke($graph, $real);
};

// Add edges using obfuscated IDs
$graph->addEdgeObfuscated($obf(1), $obf(2), 1.0);
$graph->addEdgeObfuscated($obf(2), $obf(3), 2.0);
$graph->addEdgeObfuscated($obf(1), $obf(3), 4.0);
$graph->addEdgeObfuscated($obf(3), $obf(4), 1.0);

// ---------- Prepare encrypted queries ----------
$queries = [
    0 => ['src' => $graph->encryptNode(1), 'dst' => $graph->encryptNode(4)],
    1 => ['src' => $graph->encryptNode(2), 'dst' => $graph->encryptNode(4)],
    2 => ['src' => $graph->encryptNode(4), 'dst' => $graph->encryptNode(1)], // reverse direction
    3 => ['src' => $graph->encryptNode(1), 'dst' => $graph->encryptNode(5)], // non‑existent node
];

// Decrypt queries before processing
$decrypted = [];
foreach ($queries as $qid => $q) {
    $src = $graph->decryptNode($q['src']);
    $dst = $graph->decryptNode($q['dst']);
    $decrypted[$qid] = ['src' => $src, 'dst' => $dst];
}

// ---------- Execute batch ----------
$results = ParallelShortestPath::batchShortestPaths($graph, $decrypted);

// ---------- Assertions ----------
assert(isset($results[0]), 'Result 0 exists');
assert(abs($results[0]['distance'] - 4.0) < 1e-9, 'Distance 1→4 is 4');
assert($results[0]['path'] === [1, 2, 3, 4], 'Path 1→4 correct');

assert(abs($results[1]['distance'] - 3.0) < 1e-9, 'Distance 2→4 is 3');
assert($results[1]['path'] === [2, 3, 4], 'Path 2→4 correct');

assert(abs($results[2]['distance'] - 4.0) < 1e-9, 'Distance 4→1 is 4 (undirected graph)');
assert($results[2]['path'] === [4, 3, 2, 1], 'Path 4→1 correct');

assert($results[3]['distance'] === INF, 'Unreachable query returns INF');
assert($results[3]['path'] === [], 'Unreachable query returns empty path');

echo "All unit tests passed.\n";
