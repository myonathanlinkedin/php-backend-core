<?php
declare(strict_types=1);
require_once 'core.php';

// Helper to create a simple CFG for:
// entry -> B1 -> B2 -> exit
//            |      ^
//            v      |
//           B3 -----
// B1: a = 1
// B2: if (c) goto B3 else goto exit
// B3: a = a + 1
function buildSampleCFG(): CFG
{
    $cfg = new CFG(1, 4);
    $cfg->addBlock(new BasicBlock(1, ['a = 1']));
    $cfg->addBlock(new BasicBlock(2, ['if c goto 3 else 4']));
    $cfg->addBlock(new BasicBlock(3, ['a = a + 1']));
    $cfg->addBlock(new BasicBlock(4, [])); // exit

    $cfg->addEdge(1, 2);
    $cfg->addEdge(2, 3);
    $cfg->addEdge(2, 4);
    $cfg->addEdge(3, 4);
    return $cfg;
}

// Unit test 1: Dominator computation
$cfg = buildSampleCFG();
$doms = DominatorTree::computeDominators($cfg, $cfg->entry);
assert($doms[1] === [1]);
assert($doms[2] === [1,2]);
assert($doms[3] === [1,2,3]);
assert($doms[4] === [1,4]);

// Unit test 2: Immediate dominators
$idom = DominatorTree::immediateDominators($doms);
assert($idom[1] === -1);
assert($idom[2] === 1);
assert($idom[3] === 2);
assert($idom[4] === 1);

// Unit test 3: Dominance frontier
$df = DominatorTree::dominanceFrontier($cfg, $idom);
assert($df[1] === []);
assert($df[2] === [4]);
assert($df[3] === [4]);
assert($df[4] === []);

// Unit test 4: SSA transformation
$ssaCfg = SSA::toSSA($cfg);
$bb2 = $ssaCfg->getBlock(2);
$hasIf = false;
foreach ($bb2->stmts as $s) {
    if (strpos($s, 'if') !== false) {
        $hasIf = true;
        break;
    }
}
assert($hasIf, 'Conditional statement should remain');

// Verify that phi for variable a is inserted in block 4 (the join point)
$bb4 = $ssaCfg->getBlock(4);
$phiFound = false;
foreach ($bb4->stmts as $s) {
    if (strpos($s, 'a = phi') !== false) {
        $phiFound = true;
        break;
    }
}
assert($phiFound, 'Phi function for a should be in block 4');

// Verify variable renaming: first definition a_0, second a_1
$defs = [];
foreach ($ssaCfg->blocks as $bb) {
    foreach ($bb->stmts as $s) {
        if (preg_match('/\b(a_[0-9]+)\b/', $s, $m)) {
            $defs[] = $m[1];
        }
    }
}
sort($defs);
assert($defs === ['a_0','a_1','a_2'], 'Expected three versions of a');

// Unit test 5: Control Dependence Graph
$cdg = CDG::build($cfg);
// In this CFG, block 2 (the conditional) controls block 3 and block 4
assert(in_array(3, $cdg[2]), 'Block 3 should be control dependent on 2');
assert(in_array(4, $cdg[2]), 'Block 4 should be control dependent on 2');
// No other control dependencies
foreach ($cdg as $src => $targets) {
    foreach ($targets as $t) {
        assert($src === 2, "Only block 2 should have outgoing control dependence edges");
    }
}

// Benchmark: simple timing of SSA on a larger synthetic CFG
function buildLinearCFG(int $n): CFG
{
    $cfg = new CFG(1, $n);
    for ($i = 1; $i <= $n; $i++) {
        $stmt = ($i % 2 === 0) ? "x = x + 1" : "y = y + 2";
        $cfg->addBlock(new BasicBlock($i, [$stmt]));
        if ($i < $n) {
            $cfg->addEdge($i, $i + 1);
        }
    }
    return $cfg;
}
$largeCfg = buildLinearCFG(50);
$start = microtime(true);
$ssaLarge = SSA::toSSA($largeCfg);
$elapsed = microtime(true) - $start;
assert($elapsed < 0.5, "SSA transformation should be fast (<0.5s)");

// Entry point (no output if all asserts pass)
echo "All tests passed.\n";
?>
