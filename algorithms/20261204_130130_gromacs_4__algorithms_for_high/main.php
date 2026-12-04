<?php
declare(strict_types=1);
require_once 'core.php';

// Helper to create particles from coordinate arrays
function makeParticle(int $id, array $coords): Particle
{
    return new Particle($id, new Vector3D($coords[0], $coords[1], $coords[2]));
}

// Test 1: basic cell assignment
$boxSize = 10.0;
$cellsPerDim = 2; // cell size = 5.0
$cutoff = 2.5;
$dd = new DomainDecomposition($boxSize, $cellsPerDim, $cutoff);

$p0 = makeParticle(0, [1.0, 1.0, 1.0]);
$p1 = makeParticle(1, [1.5, 1.5, 1.5]); // within cutoff of p0
$p2 = makeParticle(2, [8.0, 8.0, 8.0]); // far away
$particles = [$p0, $p1, $p2];
$dd->assignParticles($particles);

// Verify cell IDs
$cell0 = $dd->getCells()[0]; // origin cell
$cell7 = $dd->getCells()[7]; // opposite corner in 2x2x2 grid
assert($cell0->particleCount() === 2, 'Cell 0 should contain two particles');
assert($cell7->particleCount() === 1, 'Cell 7 should contain one particle');
assert(isset($cell0->particles[0]) && isset($cell0->particles[1]), 'Particles 0 and 1 in cell 0');
assert(isset($cell7->particles[2]), 'Particle 2 in cell 7');

// Test 2: neighbor list correctness
$neighbors0 = $dd->getNeighborList($p0);
sort($neighbors0);
assert($neighbors0 === [1], 'Particle 0 should have particle 1 as neighbor');

$neighbors2 = $dd->getNeighborList($p2);
assert($neighbors2 === [], 'Particle 2 should have no neighbors');

// Test 3: load balancing
// Create overload in cell 0
$extra = [];
for ($i = 3; $i < 23; $i++) {
    $extra[] = makeParticle($i, [0.5, 0.5, 0.5]); // all in cell 0
}
$allParticles = array_merge($particles, $extra);
$dd->assignParticles($allParticles);
$lb = new LoadBalancer();
$lb->rebalance($dd);

// After rebalance, max load should be close to average
$loads = array_map(fn($c) => $c->particleCount(), $dd->getCells());
$maxLoad = max($loads);
$avgLoad = (int) floor(array_sum($loads) / count($loads));
assert($maxLoad <= $avgLoad + 1, 'Load balancer should not leave a cell overloaded');

// Test 4: edge case - particle on boundary
$pBoundary = makeParticle(100, [5.0, 5.0, 5.0]); // exactly on cell border, should belong to higher index cell
$dd->assignParticles([$pBoundary]);
$cellId = null;
foreach ($dd->getCells() as $c) {
    if (isset($c->particles[100])) {
        $cellId = $c->id;
        break;
    }
}
assert($cellId !== null, 'Boundary particle assigned to a cell');
$expectedId = 7; // in 2x2x2 grid, coordinates (5,5,5) belong to cell with indices (1,1,1)
assert($cellId === $expectedId, 'Boundary particle should be in cell 7');

// All tests passed
echo "All unit tests passed.\n";
