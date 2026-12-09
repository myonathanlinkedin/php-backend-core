<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

// Ensure assertions throw exceptions for easier testing
assert_options(ASSERT_EXCEPTION, 1);
assert_options(ASSERT_ACTIVE, 1);

function runTests(): void
{
    $g = new DebateGraph();

    // 1. Adding topics
    $g->addTopic('A', 'Algorithmic bias');
    $g->addTopic('B', 'Transparency');
    $g->addTopic('C', 'Accountability');
    $g->addTopic('D', 'Privacy');

    // Duplicate node should raise exception
    try {
        $g->addTopic('A', 'Duplicate');
        assert(false, 'Duplicate node addition did not throw.');
    } catch (InvalidArgumentException $e) {
        assert(true);
    }

    // 2. Adding relations
    $g->addRelation('A', 'B', 1.0);
    $g->addRelation('B', 'C', 2.0);
    $g->addRelation('C', 'D', 1.0);
    $g->addRelation('A', 'D', 5.0);

    // Edge with non‑existent node should throw
    try {
        $g->addRelation('X', 'A', 1.0);
        assert(false, 'Edge with missing source did not throw.');
    } catch (InvalidArgumentException $e) {
        assert(true);
    }

    // Edge with non‑positive weight should throw
    try {
        $g->addRelation('A', 'B', 0.0);
        assert(false, 'Edge with zero weight did not throw.');
    } catch (InvalidArgumentException $e) {
        assert(true);
    }

    // 3. Neighbor retrieval
    $neighborsA = $g->getNeighbors('A');
    assert(count($neighborsA) === 2, 'A should have two outgoing edges.');
    $targets = array_map(fn($e) => $e->getTo(), $neighborsA);
    sort($targets);
    assert($targets === ['B', 'D'], 'A neighbors mismatch.');

    // 4. Path existence
    assert($g->hasPath('A', 'D') === true, 'Path A→D should exist.');
    assert($g->hasPath('D', 'A') === false, 'Path D→A should not exist.');

    // 5. Shortest path (Dijkstra)
    $shortest = $g->shortestPath('A', 'D');
    assert($shortest === ['A', 'B', 'C', 'D'], 'Shortest path A→D incorrect.');

    // 6. Degree centrality
    $centrality = $g->degreeCentrality();
    assert($centrality['A'] === 2, 'A degree should be 2 (out only).');
    assert($centrality['D'] === 2, 'D degree should be 2 (in from C and A).');

    // 7. Cycle detection (none yet)
    assert($g->detectCycles() === false, 'Graph should be acyclic.');

    // 8. Topological sort on acyclic graph
    $order = $g->topologicalSort();
    // Valid topological order must respect edges A→B, B→C, C→D, A→D
    $pos = array_flip($order);
    assert($pos['A'] < $pos['B'], 'A before B');
    assert($pos['B'] < $pos['C'], 'B before C');
    assert($pos['C'] < $pos['D'], 'C before D');

    // 9. Introduce a cycle D→A
    $g->addRelation('D', 'A', 1.0);
    assert($g->detectCycles() === true, 'Cycle should be detected after D→A.');

    // Topological sort must now fail
    try {
        $g->topologicalSort();
        assert(false, 'Topological sort should have thrown on cyclic graph.');
    } catch (RuntimeException $e) {
        assert(true);
    }

    // 10. Shortest path in cyclic graph still works (should avoid infinite loops)
    $shortestCyclic = $g->shortestPath('A', 'D');
    assert($shortestCyclic === ['A', 'D'], 'With direct edge weight 5, shortest path should be direct after cycle added.');

    // 11. Remove the cycle for final sanity (recreate graph)
    $g2 = new DebateGraph();
    $g2->addTopic('X', 'X');
    $g2->addTopic('Y', 'Y');
    $g2->addRelation('X', 'Y', 1.0);
    assert($g2->detectCycles() === false, 'Simple two‑node graph should be acyclic.');
    assert($g2->topologicalSort() === ['X', 'Y'], 'Topological order X before Y.');
}

runTests();

echo "All tests passed.\n";
?>
