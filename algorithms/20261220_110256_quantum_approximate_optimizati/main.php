<?php
declare(strict_types=1);

require_once __DIR__ . '/types.php';
require_once __DIR__ . '/engine.php';

// Deterministic seed for reproducibility.
mt_srand(12345);

/**
 * Helper to build a simple unweighted graph from an edge list.
 *
 * @param int   $vertexCount
 * @param array $edgePairs   Each element is [int $u, int $v]
 *
 * @return Graph
 */
function buildGraph(int $vertexCount, array $edgePairs): Graph
{
    $g = new Graph($vertexCount);
    foreach ($edgePairs as $pair) {
        [$u, $v] = $pair;
        $g->addEdge(new Edge($u, $v));
    }
    return $g;
}

/**
 * Unit test runner – aborts on first failed assertion.
 */
function runTests(): void
{
    $engine = new QAOAEngine();

    // ---- Test 1: Triangle (3‑clique) ----
    // Max‑Cut weight = 2 (any bipartition cuts exactly two edges).
    $g1 = buildGraph(3, [[0,1],[1,2],[0,2]]);
    $result1 = $engine->run($g1, 5);
    assert($result1->value >= 2.0, 'Triangle graph should achieve cut value ≥ 2');
    // Verify that value never exceeds theoretical maximum.
    assert($result1->value <= 3.0, 'Triangle cut value cannot exceed total edge weight');

    // ---- Test 2: Square cycle (4 vertices) ----
    // Max‑Cut weight = 4 (alternating assignment cuts all edges).
    $g2 = buildGraph(4, [[0,1],[1,2],[2,3],[3,0]]);
    $result2 = $engine->run($g2, 5);
    assert(abs($result2->value - 4.0) < 1e-9, 'Square cycle should achieve optimal cut value 4');

    // ---- Test 3: Empty graph ----
    $g3 = new Graph(0);
    $result3 = $engine->run($g3, 3);
    assert($result3->value === 0.0, 'Empty graph must have cut value 0');
    assert(count($result3->assignment) === 0, 'Empty graph must have empty assignment');

    // ---- Test 4: Weighted line graph (3 vertices, weights 2 and 3) ----
    // Edge (0,1) weight 2, edge (1,2) weight 3.
    // Optimal cut puts vertex 1 opposite to both others → total weight 5.
    $g4 = new Graph(3);
    $g4->addEdge(new Edge(0,1,2.0));
    $g4->addEdge(new Edge(1,2,3.0));
    $result4 = $engine->run($g4, 10);
    assert(abs($result4->value - 5.0) < 1e-9, 'Weighted line graph should achieve optimal cut value 5');

    // ---- Test 5: Verify deterministic behaviour ----
    $g5 = buildGraph(5, [[0,1],[1,2],[2,3],[3,4],[4,0]]);
    $firstRun  = $engine->run($g5, 4);
    $secondRun = $engine->run($g5, 4);
    assert($firstRun->value === $secondRun->value, 'Deterministic seed must produce identical results');
    assert($firstRun->assignment === $secondRun->assignment, 'Assignments must be identical across runs');

    echo "All tests passed.\n";
}

// Execute the test suite.
runTests();

?>
