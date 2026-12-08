<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

/**
 * Helper to compute total Euclidean length of a point list.
 */
function pathLength(array $points): float
{
    $len = 0.0;
    for ($i = 1, $c = count($points); $i < $c; $i++) {
        $len += $points[$i - 1]->distance($points[$i]);
    }
    return $len;
}

/* ---------- Unit Test 1: Empty space ---------- */
$space1 = new Space(0.0, 0.0, 15.0, 15.0);
$rrt1   = new RRTStar($space1, stepSize: 1.0, maxIter: 800, goalSampleRate: 15);
$start1 = new Point(0.0, 0.0);
$goal1  = new Point(10.0, 10.0);
$path1  = $rrt1->plan($start1, $goal1);
assert(!empty($path1), 'Path should be found in empty space');
$direct = $start1->distance($goal1);
$len1   = pathLength($path1);
assert($len1 <= 2 * $direct, 'Path length should not exceed twice the straight line distance');

/* ---------- Unit Test 2: Single rectangular obstacle ---------- */
$obs   = new RectangleObstacle(4.0, 4.0, 8.0, 8.0);
$space2 = new Space(0.0, 0.0, 15.0, 15.0, [$obs]);
$rrt2   = new RRTStar($space2, stepSize: 1.0, maxIter: 1200, goalSampleRate: 15);
$start2 = new Point(2.0, 2.0);
$goal2  = new Point(12.0, 12.0);
$path2  = $rrt2->plan($start2, $goal2);
assert(!empty($path2), 'Path should be found despite obstacle');
foreach ($path2 as $pt) {
    assert(!$obs->contains($pt), 'Path must not intersect obstacle interior');
}
$len2 = pathLength($path2);
assert($len2 > $direct, 'Path should be longer than straight line due to obstacle');

/* ---------- Unit Test 3: Rewiring improves cost ---------- */
$space3 = new Space(0.0, 0.0, 20.0, 20.0);
$rrt3a  = new RRTStar($space3, stepSize: 1.0, maxIter: 400, goalSampleRate: 10);
$path3a = $rrt3a->plan(new Point(0.0, 0.0), new Point(18.0, 18.0));
$costA  = pathLength($path3a);
$rrt3b  = new RRTStar($space3, stepSize: 1.0, maxIter: 1200, goalSampleRate: 10);
$path3b = $rrt3b->plan(new Point(0.0, 0.0), new Point(18.0, 18.0));
$costB  = pathLength($path3b);
assert(!empty($path3b), 'Longer run must still produce a path');
assert($costB <= $costA + 1e-6, 'Additional iterations should not increase path cost');

/* ---------- Benchmark (optional, not counted in assertions) ---------- */
$benchSpace = new Space(0.0, 0.0, 30.0, 30.0, [
    new RectangleObstacle(10.0, 0.0, 12.0, 20.0),
    new RectangleObstacle(20.0, 10.0, 22.0, 30.0)
]);
$benchRRT = new RRTStar($benchSpace, stepSize: 1.0, maxIter: 2000, goalSampleRate: 15);
$benchPath = $benchRRT->plan(new Point(1.0, 1.0), new Point(28.0, 28.0));
assert(!empty($benchPath), 'Benchmark path must be found');

/* End of tests – if no assertion failed, the implementation is verified. */
