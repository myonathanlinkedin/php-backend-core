<?php
declare(strict_types=1);
require_once 'types.php';

/**
 * Compute dominator sets for each node using the iterative algorithm.
 *
 * @param CFG $cfg
 * @return array<int, int[]> map block id → set of dominators (as array of ids)
 */
function computeDominators(CFG $cfg): array
{
    $all = $cfg->getBlockIds();
    $dom = [];
    foreach ($all as $b) {
        $dom[$b] = $all; // start with universal set
    }
    $dom[$cfg->entry] = [$cfg->entry]; // entry dominates itself

    $changed = true;
    while ($changed) {
        $changed = false;
        foreach ($all as $b) {
            if ($b === $cfg->entry) {
                continue;
            }
            $preds = $cfg->blocks[$b]->pred;
            if (empty($preds)) {
                $new = [$b];
            } else {
                $new = $dom[$preds[0]];
                foreach (array_slice($preds, 1) as $p) {
                    $new = array_intersect($new, $dom[$p]);
                }
                $new[] = $b;
                $new = array_values(array_unique($new));
            }
            sort($new);
            sort($dom[$b]);
            if ($new !== $dom[$b]) {
                $dom[$b] = $new;
                $changed = true;
            }
        }
    }
    return $dom;
}

/**
 * Immediate dominator for each node (except entry).
 *
 * @param CFG $cfg
 * @param array<int, int[]> $dom
 * @return array<int, int> map block id → immediate dominator id
 */
function computeImmediateDominators(CFG $cfg, array $dom): array
{
    $idom = [];
    foreach ($cfg->getBlockIds() as $b) {
        if ($b === $cfg->entry) {
            continue;
        }
        $candidates = $dom[$b];
        // remove self
        $candidates = array_filter($candidates, fn($x) => $x !== $b);
        // immediate dominator is the candidate that does not dominate any other candidate
        $imm = null;
        foreach ($candidates as $d) {
            $isImm = true;
            foreach ($candidates as $other) {
                if ($other === $d) {
                    continue;
                }
                if (in_array($d, $dom[$other], true)) {
                    $isImm = false;
                    break;
                }
            }
            if ($isImm) {
                $imm = $d;
                break;
            }
        }
        if ($imm === null) {
            throw new RuntimeException("Immediate dominator not found for block $b");
        }
        $idom[$b] = $imm;
    }
    return $idom;
}

/**
 * Dominance frontier for each node.
 *
 * @param CFG $cfg
 * @param array<int, int> $idom
 * @return array<int, int[]> map block id → set of frontier nodes
 */
function computeDominanceFrontier(CFG $cfg, array $idom): array
{
    $df = [];
    foreach ($cfg->getBlockIds() as $b) {
        $df[$b] = [];
    }
    foreach ($cfg->blocks as $b) {
        if (count($b->pred) >= 2) {
            foreach ($b->pred as $p) {
                $runner = $p;
                while ($runner !== $idom[$b->id] ?? null) {
                    $df[$runner][] = $b->id;
                    $runner = $idom[$runner] ?? $cfg->entry;
                }
            }
        }
    }
    foreach ($df as &$set) {
        $set = array_values(array_unique($set));
    }
    return $df;
}

/**
 * Insert phi functions for variables that have multiple definitions.
 *
 * @param CFG $cfg
 * @param array<int, int[]> $df
 * @return void modifies $cfg blocks in‑place (adds phi placeholders)
 */
function insertPhiFunctions(CFG $cfg, array $df): void
{
    // map variable → blocks where it is defined
    $defBlocks = [];
    foreach ($cfg->blocks as $b) {
        foreach ($b->getDefinedVariables() as $var) {
            $defBlocks[$var][] = $b->id;
        }
    }

    foreach ($defBlocks as $var => $worklist) {
        $hasAlready = []; // block id => bool
        $queue = $worklist;
        while (!empty($queue)) {
            $n = array_pop($queue);
            foreach ($df[$n] as $y) {
                if (!isset($hasAlready[$y])) {
                    // insert phi placeholder
                    $cfg->blocks[$y]->phi[] = "$var = phi(" . implode(', ', array_fill(0, count($cfg->blocks[$y]->pred), $var . '_?')) . ")";
                    $hasAlready[$y] = true;
                    if (!in_array($y, $defBlocks[$var] ?? [], true)) {
                        $queue[] = $y;
                    }
                }
            }
        }
    }
}

/**
 * Rename variables to achieve SSA form.
 *
 * @param CFG $cfg
 * @param array<int, int> $idom
 * @return SSAResult
 */
function renameVariables(CFG $cfg, array $idom): SSAResult
{
    // Build dominator tree adjacency list
    $tree = [];
    foreach ($cfg->getBlockIds() as $b) {
        $tree[$b] = [];
    }
    foreach ($idom as $b => $imm) {
        $tree[$imm][] = $b;
    }

    $counters = []; // var => next version int
    $stacks = [];   // var => array of version strings

    $newBlocks = [];

    $visit = function (int $b) use (&$visit, $cfg, &$tree, &$counters, &$stacks, &$newBlocks) {
        $block = $cfg->blocks[$b];
        $newBlock = new BasicBlock($block->id, $block->succ, []);
        // Process phi functions first
        foreach ($block->phi as $phi) {
            // phi format: "x = phi(...)" – extract variable name before '='
            $var = trim(explode('=', $phi, 2)[0]);
            $ver = $counters[$var] ?? 1;
            $counters[$var] = $ver + 1;
            $newName = $var . '_' . $ver;
            $stacks[$var][] = $newName;
            $newBlock->phi[] = $newName . ' = phi(' . implode(', ', array_fill(0, count($block->pred), $newName)) . ')';
        }

        // Rename instructions
        foreach ($block->instructions as $inst) {
            $parts = explode('=', $inst, 2);
            if (count($parts) === 2) {
                $lhs = trim($parts[0]);
                $rhs = $parts[1];
                // rename RHS uses
                $rhsRenamed = preg_replace_callback(
                    '/\b([a-zA-Z_][a-zA-Z0-9_]*)\b/',
                    function ($m) use (&$stacks) {
                        $v = $m[1];
                        if (!empty($stacks[$v] ?? [])) {
                            return end($stacks[$v]);
                        }
                        return $v; // undefined variable stays as‑is
                    },
                    $rhs
                );
                // rename LHS definition
                $ver = $counters[$lhs] ?? 1;
                $counters[$lhs] = $ver + 1;
                $newName = $lhs . '_' . $ver;
                $stacks[$lhs][] = $newName;
                $newInst = $newName . ' = ' . $rhsRenamed;
                $newBlock->instructions[] = $newInst;
            } else {
                // no assignment – just rename uses
                $newInst = preg_replace_callback(
                    '/\b([a-zA-Z_][a-zA-Z0-9_]*)\b/',
                    function ($m) use (&$stacks) {
                        $v = $m[1];
                        if (!empty($stacks[$v] ?? [])) {
                            return end($stacks[$v]);
                        }
                        return $v;
                    },
                    $inst
                );
                $newBlock->instructions[] = $newInst;
            }
        }

        $newBlocks[$b] = $newBlock;

        // Recurse into children in dominator tree
        foreach ($tree[$b] as $child) {
            $visit($child);
        }

        // Pop definitions after leaving block
        foreach (array_reverse($block->phi) as $phi) {
            $var = trim(explode('=', $phi, 2)[0]);
            array_pop($stacks[$var]);
        }
        foreach (array_reverse($block->instructions) as $inst) {
            $parts = explode('=', $inst, 2);
            if (count($parts) === 2) {
                $lhs = trim($parts[0]);
                array_pop($stacks[$lhs]);
            }
        }
    };

    $visit($cfg->entry);
    return new SSAResult($newBlocks);
}

/**
 * Compute post‑dominators (reverse CFG) using the same algorithm as dominators.
 *
 * @param CFG $cfg
 * @return array<int, int[]> map block id → set of post‑dominators
 */
function computePostDominators(CFG $cfg): array
{
    $all = $cfg->getBlockIds();
    $pdom = [];
    foreach ($all as $b) {
        $pdom[$b] = $all;
    }
    $pdom[$cfg->exit] = [$cfg->exit];

    $changed = true;
    while ($changed) {
        $changed = false;
        foreach ($all as $b) {
            if ($b === $cfg->exit) {
                continue;
            }
            $succs = $cfg->blocks[$b]->succ;
            if (empty($succs)) {
                $new = [$b];
            } else {
                $new = $pdom[$succs[0]];
                foreach (array_slice($succs, 1) as $s) {
                    $new = array_intersect($new, $pdom[$s]);
                }
                $new[] = $b;
                $new = array_values(array_unique($new));
            }
            sort($new);
            sort($pdom[$b]);
            if ($new !== $pdom[$b]) {
                $pdom[$b] = $new;
                $changed = true;
            }
        }
    }
    return $pdom;
}

/**
 * Immediate post‑dominator for each node (except exit).
 *
 * @param CFG $cfg
 * @param array<int, int[]> $pdom
 * @return array<int, int> map block id → immediate post‑dominator id
 */
function computeImmediatePostDominators(CFG $cfg, array $pdom): array
{
    $ipdom = [];
    foreach ($cfg->getBlockIds() as $b) {
        if ($b === $cfg->exit) {
            continue;
        }
        $candidates = $pdom[$b];
        $candidates = array_filter($candidates, fn($x) => $x !== $b);
        $imm = null;
        foreach ($candidates as $d) {
            $isImm = true;
            foreach ($candidates as $other) {
                if ($other === $d) {
                    continue;
                }
                if (in_array($d, $pdom[$other], true)) {
                    $isImm = false;
                    break;
                }
            }
            if ($isImm) {
                $imm = $d;
                break;
            }
        }
        if ($imm === null) {
            throw new RuntimeException("Immediate post‑dominator not found for block $b");
        }
        $ipdom[$b] = $imm;
    }
    return $ipdom;
}

/**
 * Compute Control Dependence Graph.
 *
 * @param CFG $cfg
 * @param array<int, int> $ipdom immediate post‑dominators
 * @return CDGResult
 */
function computeControlDependenceGraph(CFG $cfg, array $ipdom): CDGResult
{
    $deps = [];
    foreach ($cfg->blocks as $a) {
        foreach ($a->succ as $b) {
            $runner = $b;
            while ($runner !== ($ipdom[$a->id] ?? $cfg->exit)) {
                $deps[$a->id][] = $runner;
                $runner = $ipdom[$runner] ?? $cfg->exit;
                if ($runner === $cfg->exit) {
                    break;
                }
            }
        }
    }
    // deduplicate
    foreach ($deps as &$list) {
        $list = array_values(array_unique($list));
    }
    return new CDGResult($deps);
}

/**
 * High‑level function that builds SSA and CDG for a given CFG.
 *
 * @param CFG $cfg
 * @return array{SSAResult, CDGResult}
 */
function analyzeCFG(CFG $cfg): array
{
    $dom = computeDominators($cfg);
    $idom = computeImmediateDominators($cfg, $dom);
    $df = computeDominanceFrontier($cfg, $idom);
    insertPhiFunctions($cfg, $df);
    $ssa = renameVariables($cfg, $idom);

    $pdom = computePostDominators($cfg);
    $ipdom = computeImmediatePostDominators($cfg, $pdom);
    $cdg = computeControlDependenceGraph($cfg, $ipdom);

    return [$ssa, $cdg];
}
?>
