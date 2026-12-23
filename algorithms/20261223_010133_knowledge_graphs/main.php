<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

use KG\KnowledgeGraph;

// Ensure assertions throw exceptions for easier testing
assert_options(ASSERT_ACTIVE, 1);
assert_options(ASSERT_EXCEPTION, 1);

function test_basic_operations(): void
{
    $g = new KnowledgeGraph();
    $g->addNode('A');
    $g->addNode('B');
    $g->addNode('C');
    $g->addNode('D');

    $g->addEdge('A', 'B', 'rel1');
    $g->addEdge('B', 'C', 'rel2');
    $g->addEdge('A', 'D', 'rel3');
    $g->addEdge('D', 'C', 'rel4');

    // Neighbors of A
    $neighbors = $g->getNeighbors('A');
    $ids = array_map(fn($n) => $n->getId(), $neighbors);
    sort($ids);
    assert($ids === ['B', 'D']);

    // Shortest path A -> C should be A-B-C (length 2)
    $path = $g->shortestPath('A', 'C');
    assert($path === ['A', 'B', 'C']);

    // No path C -> A
    assert($g->hasPath('C', 'A') === false);
}

function test_topological_sort(): void
{
    $g = new KnowledgeGraph();
    foreach (['X', 'Y', 'Z'] as $id) {
        $g->addNode($id);
    }
    $g->addEdge('X', 'Y');
    $g->addEdge('Y', 'Z');

    $order = $g->topologicalSort();
    // Valid topological orders are X,Y,Z
    assert($order === ['X', 'Y', 'Z']);
}

function test_cycle_detection(): void
{
    $g = new KnowledgeGraph();
    foreach (['1', '2', '3'] as $id) {
        $g->addNode($id);
    }
    $g->addEdge('1', '2');
    $g->addEdge('2', '3');
    $g->addEdge('3', '1'); // creates a cycle

    $caught = false;
    try {
        $g->topologicalSort();
    } catch (\RuntimeException $e) {
        $caught = true;
        assert(str_contains($e->getMessage(), 'cycle'));
    }
    assert($caught === true);
}

function test_edge_filters(): void
{
    $g = new KnowledgeGraph();
    $g->addNode('A');
    $g->addNode('B');
    $g->addNode('C');
    $g->addEdge('A', 'B', 'likes');
    $g->addEdge('A', 'C', 'knows');
    $g->addEdge('B', 'C', 'likes');

    $likes = $g->getEdges(null, null, 'likes');
    $labels = array_map(fn($e) => $e->getLabel(), $likes);
    sort($labels);
    assert($labels === ['likes', 'likes']);

    $fromA = $g->getEdges('A');
    $targets = array_map(fn($e) => $e->getTarget(), $fromA);
    sort($targets);
    assert($targets === ['B', 'C']);
}

// Run tests
test_basic_operations();
test_topological_sort();
test_cycle_detection();
test_edge_filters();

echo "All tests passed.\n";
