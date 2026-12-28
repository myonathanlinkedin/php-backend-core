<?php

/**
 * Verification driver and demo for RRT* implementation.
 */

require_once 'types.php';
require_once 'engine.php';

// Seed for deterministic behavior
mt_srand(0);

/**
 * Helper to compute path length.
 */
function pathLength(array $path): float
{
    $length = 0.0;
    for ($i = 1; $i < count($path); $i++) {
        $dx = $path[$i]->getX() - $path[$i - 1]->getX();
        $dy = $path[$i]->getY() - $path[$i - 1]->getY();
        $length += sqrt($dx * $dx + $dy * $dy);
    }
    return $length;
}

/**
 * Helper to verify collision-free path.
 */
function isPathCollisionFree(Environment $env, array $path): bool
{
    for ($i = 1; $i < count($path); $i++) {
        if (!$env->isCollisionFree($path[$i - 1], $path[$i])) {
            return false;
        }
    }
    return true;
}

/**
 * Test 1: Empty environment (no obstacles).
 */
$env1 = new Environment(
    100.0,
    100.0,
    [],
    new Node(10.0, 10.0),
    new Node(90.0, 90.0)
);
$rrt1 = new RRTStar($env1, 2000, 5.0, 0.1, 10.0);
$path1 = $rrt1->plan();
assert($path1 !== null, 'Test 1: Path should be found in empty environment.');
assert(isPathCollisionFree($env1, $path1), 'Test 1: Path must be collision-free.');
$len1 = pathLength($path1);
$direct = sqrt(pow(80.0, 2) + pow(80.0, 2));
assert($len1 <= $direct * 1.5, 'Test 1: Path length should be reasonable.');

/**
 * Test 2: Simple obstacle blocking direct path.
 */
$obstacle = new Obstacle(40.0, 40.0, 60.0, 60.0);
$env2 = new Environment(
    100.0,
    100.0,
    [$obstacle],
    new Node(10.0, 10.0),
    new Node(90.0, 90.0)
);
$rrt2 = new RRTStar($env2, 5000, 5.0, 0.05, 10.0);
$path2 = $rrt2->plan();
assert($path2 !== null, 'Test 2: Path should be found around obstacle.');
assert(isPathCollisionFree($env2, $path2), 'Test 2: Path must be collision-free.');
$len2 = pathLength($path2);
assert($len2 > $direct, 'Test 2: Path should be longer than direct line.');

/**
 * Test 3: Start inside obstacle (should throw).
 */
$obstacle2 = new Obstacle(0.0, 0.0, 20.0, 20.0);
$exceptionThrown = false;
try {
    new Environment(
        100.0,
        100.0,
        [$obstacle2],
        new Node(10.0, 10.0),
        new Node(90.0, 90.0)
    );
} catch (InvalidArgumentException $e) {
    $exceptionThrown = true;
}
assert($exceptionThrown, 'Test 3: Start inside obstacle should raise exception.');

/**
 * Test 4: No possible path (obstacle fully blocks).
 */
$obstacle3 = new Obstacle(0.0, 45.0, 100.0, 55.0); // horizontal barrier
$env4 = new Environment(
    100.0,
    100.0,
    [$obstacle3],
    new Node(10.0, 10.0),
    new Node(90.0, 90.0)
);
$rrt4 = new RRTStar($env4, 3000, 5.0, 0.05, 10.0);
$path4 = $rrt4->plan();
assert($path4 === null, 'Test 4: No path should be found when obstacle blocks.');

/**
 * Test 5: Start equals goal.
 */
$env5 = new Environment(
    100.0,
    100.0,
    [],
    new Node(50.0, 50.0),
    new Node(50.0, 50.0)
);
$rrt5 = new RRTStar($env5, 100, 5.0, 0.05, 10.0);
$path5 = $rrt5->plan();
assert($path5 !== null, 'Test 5: Path should be found when start equals goal.');
assert(count($path5) === 1, 'Test 5: Path should contain only start/goal node.');
assert($path5[0]->getX() === 50.0 && $path5[0]->getY() === 50.0, 'Test 5: Node coordinates match.');

/**
 * Demo: Print path length for a sample environment.
 */
$demoEnv = new Environment(
    200.0,
    200.0,
    [
        new Obstacle(80.0, 80.0, 120.0, 120.0),
        new Obstacle(30.0, 150.0, 70.0, 170.0),
        new Obstacle(150.0, 30.0, 170.0, 70.0),
    ],
    new Node(10.0, 10.0),
    new Node(190.0, 190.0)
);
$demoRRT = new RRTStar($demoEnv, 8000, 5.0, 0.05, 15.0);
$demoPath = $demoRRT->plan();
if ($demoPath !== null) {
    echo "Demo path found with length: " . pathLength($demoPath) . PHP_EOL;
} else {
    echo "Demo: No path found." . PHP_EOL;
}
?>
