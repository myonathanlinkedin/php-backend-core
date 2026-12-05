<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

/**
 * Helper to compare two unordered integer arrays.
 */
function arraysEqualUnordered(array $a, array $b): bool
{
    sort($a);
    sort($b);
    return $a === $b;
}

/* ---------- Unit Tests ---------- */

function testPathGraph(): void
{
    // 0-1-2-3
    $g = new Graph(4, [[0,1],[1,2],[2,3]]);
    $sep = findBalancedSeparator($g);
    assert(count($sep) === 1, 'Path graph separator size should be 1');
    // Either vertex 1 or 2 is acceptable.
    assert(in_array($sep[0], [1,2], true), 'Path graph separator should be vertex 1 or 2');
}
testPathGraph();

function testStarGraph(): void
{
    // Center 0 connected to 1..4
    $g = new Graph(5, [[0,1],[0,2],[0,3],[0,4]]);
    $sep = findBalancedSeparator($g);
    assert(count($sep) === 1, 'Star graph separator size should be 1');
    assert($sep[0] === 0, 'Star graph separator must be the center vertex');
}
testStarGraph();

function testCompleteGraph(): void
{
    // Complete graph K4
    $edges = [];
    for ($i = 0; $i < 4; $i++) {
        for ($j = $i + 1; $j < 4; $j++) {
            $edges[] = [$i, $j];
        }
    }
    $g = new Graph(4, $edges);
    $sep = findBalancedSeparator($g);
    assert(count($sep) === 2, 'Complete graph K4 separator size should be 2');
    // Any two vertices are valid; just check size.
}
testCompleteGraph();

function testAlreadyBalanced(): void
{
    // No edges, 3 isolated vertices.
    $g = new Graph(3, []);
    $sep = findBalancedSeparator($g);
    assert(count($sep) === 0, 'Already balanced graph should have empty separator');
}
testAlreadyBalanced();

function testMixedBallSphereExample(): void
{
    // Example mixed graph:
    // 0--1--2
    // |  /
    // 3
    $edges = [[0,1],[1,2],[0,3],[1,3]];
    $g = new Graph(4, $edges);
    $sep = findBalancedSeparator($g);
    // Removing vertex 1 separates into {0,3} and {2}, each size ≤2.
    assert(count($sep) === 1, 'Mixed example separator size should be 1');
    assert($sep[0] === 1, 'Mixed example separator should be vertex 1');
}
testMixedBallSphereExample();

/* ---------- Simple Benchmark (optional) ---------- */
function benchmark(): void
{
    $n = 15;
    $edges = [];
    // Build a random sparse graph.
    for ($i = 0; $i < $n; $i++) {
        for ($j = $i + 1; $j < $n; $j++) {
            if (mt_rand(0, 4) === 0) { // ~20% density
                $edges[] = [$i, $j];
            }
        }
    }
    $g = new Graph($n, $edges);
    $start = microtime(true);
    $sep = findBalancedSeparator($g);
    $elapsed = microtime(true) - $start;
    echo "Benchmark (n=$n): separator size ".count($sep)." found in ".number_format($elapsed,4)." s\n";
}
benchmark();

echo "All tests passed.\n";
