<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';

/* Helper to compare approximation bounds */
function assertDiameterApproxBound(Graph $g): void
{
    $exact = $g->diameterExact();
    $approx = $g->diameterApproximation();
    // If graph disconnected, exact is INF; skip bound check
    if ($exact === PHP_INT_MAX) {
        return;
    }
    assert($approx >= intdiv($exact, 2), "Approx $approx < diam/2 $exact");
    assert($approx <= $exact, "Approx $approx > exact $exact");
}

/* Helper to verify eccentricity approximation bound */
function assertEccentricitiesApproxBound(Graph $g): void
{
    $exact = $g->eccentricitiesExact();
    $approx = $g->eccentricitiesApproximation();
    foreach ($exact as $v => $e) {
        if ($e === PHP_INT_MAX) {
            continue; // ignore disconnected nodes
        }
        $a = $approx[$v];
        assert($a >= intdiv($e, 2), "Node $v approx $a < ecc/2 $e");
        assert($a <= $e, "Node $v approx $a > exact $e");
    }
}

/* Unit Test 1: Path graph of length 5 (6 nodes) */
$g1 = new Graph();
for ($i = 0; $i <= 5; $i++) {
    if ($i > 0) {
        $g1->addEdge($i - 1, $i);
    } else {
        $g1->addNode($i);
    }
}
assert($g1->diameterExact() === 5);
assert($g1->diameterApproximation() === 5);
assertDiameterApproxBound($g1);
assertEccentricitiesApproxBound($g1);

/* Unit Test 2: Star graph (center 0, leaves 1..4) */
$g2 = new Graph([0,1,2,3,4]);
$g2->addEdge(0,1);
$g2->addEdge(0,2);
$g2->addEdge(0,3);
$g2->addEdge(0,4);
assert($g2->diameterExact() === 2);
assert($g2->diameterApproximation() === 2);
assertDiameterApproxBound($g2);
assertEccentricitiesApproxBound($g2);

/* Unit Test 3: Cycle of 4 nodes */
$g3 = new Graph();
for ($i = 0; $i < 4; $i++) {
    $g3->addEdge($i, ($i + 1) % 4);
}
assert($g3->diameterExact() === 2);
assert($g3->diameterApproximation() === 2);
assertDiameterApproxBound($g3);
assertEccentricitiesApproxBound($g3);

/* Unit Test 4: Random connected graphs (small) */
function randomConnectedGraph(int $n, int $seed): Graph
{
    mt_srand($seed);
    $g = new Graph();
    // ensure connectivity via a random spanning tree
    $nodes = range(0, $n - 1);
    shuffle($nodes);
    for ($i = 1; $i < $n; $i++) {
        $u = $nodes[$i];
        $v = $nodes[mt_rand(0, $i - 1)];
        $g->addEdge($u, $v);
    }
    // add extra random edges
    $extra = mt_rand(0, $n);
    for ($i = 0; $i < $extra; $i++) {
        $u = mt_rand(0, $n - 1);
        $v = mt_rand(0, $n - 1);
        if ($u !== $v) {
            $g->addEdge($u, $v);
        }
    }
    return $g;
}
for ($seed = 1; $seed <= 10; $seed++) {
    $g = randomConnectedGraph(7, $seed);
    assertDiameterApproxBound($g);
    assertEccentricitiesApproxBound($g);
}

/* Unit Test 5: Single node */
$g5 = new Graph([42]);
assert($g5->diameterExact() === 0);
assert($g5->diameterApproximation() === 0);
assertDiameterApproxBound($g5);
assertEccentricitiesApproxBound($g5);

/* All tests passed */
echo "All tests passed.\n";
?>
