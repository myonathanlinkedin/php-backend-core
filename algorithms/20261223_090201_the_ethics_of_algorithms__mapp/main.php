<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

// Enable strict assertions
assert_options(ASSERT_ACTIVE, 1);
assert_options(ASSERT_EXCEPTION, 1);
assert_options(ASSERT_WARNING, 0);

// Helper to assert exception throwing
function assertThrows(callable $fn, string $expectedMessage = ''): void
{
    $thrown = false;
    try {
        $fn();
    } catch (Throwable $e) {
        $thrown = true;
        if ($expectedMessage !== '' && $e->getMessage() !== $expectedMessage) {
            throw new AssertionError("Expected message '$expectedMessage', got '{$e->getMessage()}'");
        }
    }
    if (!$thrown) {
        throw new AssertionError('Expected exception was not thrown.');
    }
}

// Unit Tests
$graph = new EthicalGraph();

// Nodes
$n1 = new EthicalNode(1, 'Transparency', 'Algorithmic transparency', 'Transparency');
$n2 = new EthicalNode(2, 'Privacy', 'User privacy concerns', 'Privacy');
$n3 = new EthicalNode(3, 'Bias', 'Potential bias in outcomes', 'Fairness');
$n4 = new EthicalNode(4, 'Accountability', 'Responsibility for decisions', 'Accountability');

$graph->addNode($n1);
$graph->addNode($n2);
$graph->addNode($n3);
$graph->addNode($n4);

// Duplicate node should fail
assertThrows(fn() => $graph->addNode($n1), 'Node id 1 already exists.');

// Edges
$e12 = new EthicalEdge(1, 2, 'conflicts');
$e23 = new EthicalEdge(2, 3, 'supports');
$e34 = new EthicalEdge(3, 4, 'supports');

$graph->addEdge($e12);
$graph->addEdge($e23);
$graph->addEdge($e34);

// Duplicate edge should fail
assertThrows(fn() => $graph->addEdge(new EthicalEdge(1, 2, 'conflicts')), 'Edge 1 -> 2 of type conflicts already exists.');

// Retrieval checks
assert($graph->getNode(1)->getTitle() === 'Transparency');
assert(count($graph->getOutgoingEdges(2)) === 1);
assert($graph->getOutgoingEdges(2)[3]->getType() === 'supports');

// Path finding
$paths = $graph->findAllPaths(1, 4);
assert(count($paths) === 1);
assert($paths[0] === [1, 2, 3, 4]);

// No cycle initially
assert($graph->hasCycle() === false);

// Topological sort should succeed
$order = $graph->topologicalSort();
assert($order === [1, 2, 3, 4]);

// Introduce a cycle: 4 -> 1
$graph->addEdge(new EthicalEdge(4, 1, 'conflicts'));
assert($graph->hasCycle() === true);

// Topological sort now throws
assertThrows(fn() => $graph->topologicalSort(), 'Graph contains a cycle; topological sort impossible.');

// Path with cycle detection (depth limit prevents infinite recursion)
$pathsWithCycle = $graph->findAllPaths(1, 3, 5);
assert(count($pathsWithCycle) >= 1); // at least the original path exists

// Remove the problematic edge to restore acyclicity
// Since we have no removal method, recreate graph for clean state
$graph = new EthicalGraph();
foreach ([$n1,$n2,$n3,$n4] as $node) { $graph->addNode($node); }
foreach ([$e12,$e23,$e34] as $edge) { $graph->addEdge($edge); }
assert($graph->hasCycle() === false);
assert($graph->topologicalSort() === [1,2,3,4]);

// Edge cases: adding edge with non‑existent node
assertThrows(fn() => $graph->addEdge(new EthicalEdge(5, 1, 'supports')), 'Both nodes must exist for edge 5 -> 1.');

// Path depth limit test
$graph->addEdge(new EthicalEdge(4, 2, 'supports')); // creates longer path 1->2->3->4->2->3->4...
$deepPaths = $graph->findAllPaths(1, 4, 3); // depth 3 should not include the longer loop
foreach ($deepPaths as $p) {
    assert(count($p) <= 4); // start + maxDepth
}

// All assertions passed
echo "All tests passed.\n";
