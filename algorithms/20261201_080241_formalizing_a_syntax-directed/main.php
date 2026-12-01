<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';

/**
 * Helper to build a graph from a concise description.
 * $desc = [
 *   'nodes' => ['A','B','C'],
 *   'edges' => [
 *       ['A','B','e1'],
 *       ['B','C','e2'],
 *   ],
 * ];
 */
function buildGraph(array $desc): Graph
{
    $g = new Graph();
    $nameToId = [];
    foreach ($desc['nodes'] as $label) {
        $node = $g->addNode($label);
        $nameToId[$label] = $node->id;
    }
    foreach ($desc['edges'] as $e) {
        [$from, $to, $lbl] = $e;
        $g->addEdge($nameToId[$from], $nameToId[$to], $lbl);
    }
    return $g;
}

/* Unit Tests ----------------------------------------------------------- */

function assertGraphStructure(Graph $g, array $expectedNodes, array $expectedEdges): void
{
    $actualNodes = array_map(fn(Node $n) => $n->label, $g->getNodes());
    sort($actualNodes);
    sort($expectedNodes);
    assert($actualNodes === $expectedNodes, 'Node set mismatch');

    $actualEdges = [];
    foreach ($g->getAllEdges() as $e) {
        $src = $g->getNodes()[$e->from]->label;
        $dst = $g->getNodes()[$e->to]->label;
        $actualEdges[] = [$src, $dst, $e->label];
    }
    sort($actualEdges);
    sort($expectedEdges);
    assert($actualEdges === $expectedEdges, 'Edge set mismatch');
}

/* Test 1: Simple insertion rule A->B becomes A->X->B */
$hostDesc = [
    'nodes' => ['A','B'],
    'edges' => [['A','B','ab']],
];
$host = buildGraph($hostDesc);

$patternDesc = [
    'nodes' => ['A','B'],
    'edges' => [['A','B','ab']],
];
$pattern = buildGraph($patternDesc);

$replacementDesc = [
    'nodes' => ['A','X','B'],
    'edges' => [
        ['A','X','ax'],
        ['X','B','xb'],
    ],
];
$replacement = buildGraph($replacementDesc);

$rule = new RewriteRule($pattern, $replacement);
$rewriter = new GraphRewriter();
$applied = $rewriter->applyOnce($host, $rule);
assert($applied === true, 'Rule should apply');

assertGraphStructure(
    $host,
    ['A','X','B'],
    [
        ['A','X','ax'],
        ['X','B','xb'],
    ]
);

/* Test 2: Rule with interface node (preserve external connections) */
$hostDesc2 = [
    'nodes' => ['S','A','B','T'],
    'edges' => [
        ['S','A','sa'],
        ['A','B','ab'],
        ['B','T','bt'],
    ],
];
$host2 = buildGraph($hostDesc2);

/* Pattern: _A -> B (interface node _A) */
$patternDesc2 = [
    'nodes' => ['_A','B'],
    'edges' => [['_A','B','ab']],
];
$pattern2 = buildGraph($patternDesc2);

/* Replacement: _A -> X -> B */
$replacementDesc2 = [
    'nodes' => ['_A','X','B'],
    'edges' => [
        ['_A','X','ax'],
        ['X','B','xb'],
    ],
];
$replacement2 = buildGraph($replacementDesc2);

$rule2 = new RewriteRule($pattern2, $replacement2);
$applied2 = $rewriter->applyOnce($host2, $rule2);
assert($applied2 === true, 'Interface rule should apply');

assertGraphStructure(
    $host2,
    ['S','_A','X','B','T'],
    [
        ['S','_A','sa'],
        ['_A','X','ax'],
        ['X','B','xb'],
        ['B','T','bt'],
    ]
);

/* Test 3: No matching rule */
$host3 = buildGraph([
    'nodes' => ['A','B'],
    'edges' => [['A','B','different']],
]);
$applied3 = $rewriter->applyOnce($host3, $rule);
assert($applied3 === false, 'No match expected');
assertGraphStructure(
    $host3,
    ['A','B'],
    [['A','B','different']]
);

/* Test 4: Multiple applications (apply until fixed point) */
$host4 = buildGraph([
    'nodes' => ['A','B'],
    'edges' => [['A','B','ab']],
]);
while ($rewriter->applyOnce($host4, $rule)) {
    // repeat
}
assertGraphStructure(
    $host4,
    ['A','X','B'],
    [
        ['A','X','ax'],
        ['X','B','xb'],
    ]
);

/* Benchmark: apply rule 1000 times on a chain */
$chain = new Graph();
$prev = $chain->addNode('A')->id;
for ($i = 0; $i < 10; $i++) {
    $next = $chain->addNode('B')->id;
    $chain->addEdge($prev, $next, 'ab');
    $prev = $next;
}
$start = microtime(true);
for ($i = 0; $i < 1000; $i++) {
    $rewriter->applyOnce($chain, $rule);
}
$elapsed = microtime(true) - $start;
assert($elapsed < 5, 'Benchmark should finish quickly');

/* Entry point (no output, just assertions) */
?>
