<?php
declare(strict_types=1);
require_once 'engine.php';

// Enable strict assertions
assert_options(ASSERT_ACTIVE, 1);
assert_options(ASSERT_BAIL, 1);
assert_options(ASSERT_WARNING, 1);

/**
 * Build a simple CFG representing:
 *
 *   entry
 *     |
 *     v
 *   B1 (if)
 *   /   \
 * B2     B3
 * |      |
 * \_____/
 *   |
 *  exit
 *
 * B2 defines x = 1
 * B3 defines x = 2
 */
$blocks = [];

// Block 0 : entry -> B1
$blocks[] = new BasicBlock(0, [1], []);

// Block 1 : conditional branch
$blocks[] = new BasicBlock(1, [2, 3], []);

// Block 2 : then branch, defines x
$blocks[] = new BasicBlock(2, [], ['x = 1']);

// Block 3 : else branch, defines x
$blocks[] = new BasicBlock(3, [], ['x = 2']);

$cfg = new CFG($blocks, 0);

// Run analysis
[$ssaResult, $cdgResult] = analyzeCFG($cfg);

// ---------- Assertions for SSA ----------
/* Expected:
 *   Block 1 (id=1) gets a phi for x
 *   Block 2 defines x_1
 *   Block 3 defines x_2
 *   Phi in Block 1 becomes x_3 = phi(x_1, x_2)
 */
$phiBlock1 = $ssaResult->getPhi(1);
assert(count($phiBlock1) === 1, 'Block 1 should contain exactly one phi');
assert(str_starts_with($phiBlock1[0], 'x_3 = phi('), 'Phi name should be x_3');

$instBlock2 = $ssaResult->blocks[2]->instructions[0];
assert($instBlock2 === 'x_1 = 1', 'Block 2 should rename x to x_1');

$instBlock3 = $ssaResult->blocks[3]->instructions[0];
assert($instBlock3 === 'x_2 = 2', 'Block 3 should rename x to x_2');

// ---------- Assertions for Control Dependence Graph ----------
/* Expected control dependencies:
 *   Block 1 controls Block 2 and Block 3
 *   No other dependencies (exit node is artificial and ignored)
 */
$depsFrom1 = $cdgResult->getDependents(1);
sort($depsFrom1);
assert($depsFrom1 === [2, 3], 'Block 1 should control blocks 2 and 3');

$depsFrom0 = $cdgResult->getDependents(0);
assert(empty($depsFrom0), 'Entry block should not control any other block directly');

$depsFrom2 = $cdgResult->getDependents(2);
assert(empty($depsFrom2), 'Block 2 should have no dependents');

$depsFrom3 = $cdgResult->getDependents(3);
assert(empty($depsFrom3), 'Block 3 should have no dependents');

// ---------- Demo output ----------
echo "SSA and Control Dependence Graph verified successfully.\n";
?>
);
