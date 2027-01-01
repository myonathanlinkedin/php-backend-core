<?php
declare(strict_types=1);

class BasicBlock
{
    public int $id;
    /** @var string[] */
    public array $stmts = [];
    /** @var int[] */
    public array $succ = [];
    /** @var int[] */
    public array $pred = [];

    public function __construct(int $id, array $stmts = [])
    {
        $this->id = $id;
        $this->stmts = $stmts;
    }
}

class CFG
{
    /** @var BasicBlock[] */
    public array $blocks = [];
    public int $entry;
    public int $exit;

    public function __construct(int $entry, int $exit)
    {
        $this->entry = $entry;
        $this->exit = $exit;
    }

    public function addBlock(BasicBlock $bb): void
    {
        $this->blocks[$bb->id] = $bb;
    }

    public function addEdge(int $from, int $to): void
    {
        $this->blocks[$from]->succ[] = $to;
        $this->blocks[$to]->pred[] = $from;
    }

    /** @return BasicBlock */
    public function getBlock(int $id): BasicBlock
    {
        return $this->blocks[$id];
    }

    /** @return int[] */
    public function getBlockIds(): array
    {
        return array_keys($this->blocks);
    }
}

class DominatorTree
{
    /**
     * @return array<int, int[]>  map block id => set of dominators (as array of ids)
     */
    public static function computeDominators(CFG $cfg, int $start): array
    {
        $dom = [];
        $all = $cfg->getBlockIds();
        foreach ($all as $b) {
            $dom[$b] = $all; // start with universal set
        }
        $dom[$start] = [$start];

        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($all as $b) {
                if ($b === $start) {
                    continue;
                }
                $preds = $cfg->getBlock($b)->pred;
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
     * @param array<int, int[]> $dom
     * @return array<int, int> map block id => immediate dominator id (or -1 for entry)
     */
    public static function immediateDominators(array $dom): array
    {
        $idom = [];
        foreach ($dom as $b => $set) {
            if (count($set) <= 1) {
                $idom[$b] = -1;
                continue;
            }
            $candidates = $set;
            $candidates = array_diff($candidates, [$b]);
            $imm = -1;
            foreach ($candidates as $cand) {
                $isImmediate = true;
                foreach ($candidates as $other) {
                    if ($other === $cand) {
                        continue;
                    }
                    if (in_array($cand, $dom[$other], true)) {
                        $isImmediate = false;
                        break;
                    }
                }
                if ($isImmediate) {
                    $imm = $cand;
                    break;
                }
            }
            $idom[$b] = $imm;
        }
        return $idom;
    }

    /**
     * @param CFG $cfg
     * @param array<int, int> $idom
     * @return array<int, int[]> map block id => dominance frontier set
     */
    public static function dominanceFrontier(CFG $cfg, array $idom): array
    {
        $df = [];
        foreach ($cfg->getBlockIds() as $b) {
            $df[$b] = [];
        }
        foreach ($cfg->getBlockIds() as $b) {
            $preds = $cfg->getBlock($b)->pred;
            if (count($preds) >= 2) {
                foreach ($preds as $p) {
                    $runner = $p;
                    while ($runner !== -1 && $runner !== $idom[$b]) {
                        $df[$runner][] = $b;
                        $runner = $idom[$runner];
                    }
                }
            }
        }
        foreach ($df as &$set) {
            $set = array_values(array_unique($set));
        }
        return $df;
    }
}

class PostDominatorTree
{
    public static function computePostDominators(CFG $cfg, int $exit): array
    {
        $pdom = [];
        $all = $cfg->getBlockIds();
        foreach ($all as $b) {
            $pdom[$b] = $all;
        }
        $pdom[$exit] = [$exit];

        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($all as $b) {
                if ($b === $exit) {
                    continue;
                }
                $succs = $cfg->getBlock($b)->succ;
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

    public static function immediatePostDominators(array $pdom): array
    {
        $ipdom = [];
        foreach ($pdom as $b => $set) {
            if (count($set) <= 1) {
                $ipdom[$b] = -1;
                continue;
            }
            $candidates = $set;
            $candidates = array_diff($candidates, [$b]);
            $imm = -1;
            foreach ($candidates as $cand) {
                $isImmediate = true;
                foreach ($candidates as $other) {
                    if ($other === $cand) {
                        continue;
                    }
                    if (in_array($cand, $pdom[$other], true)) {
                        $isImmediate = false;
                        break;
                    }
                }
                if ($isImmediate) {
                    $imm = $cand;
                    break;
                }
            }
            $ipdom[$b] = $imm;
        }
        return $ipdom;
    }

    public static function postDominanceFrontier(CFG $cfg, array $ipdom): array
    {
        $pdf = [];
        foreach ($cfg->getBlockIds() as $b) {
            $pdf[$b] = [];
        }
        foreach ($cfg->getBlockIds() as $b) {
            $succs = $cfg->getBlock($b)->succ;
            foreach ($succs as $s) {
                $runner = $s;
                while ($runner !== -1 && $runner !== $ipdom[$b]) {
                    $pdf[$runner][] = $b;
                    $runner = $ipdom[$runner];
                }
            }
        }
        foreach ($pdf as &$set) {
            $set = array_values(array_unique($set));
        }
        return $pdf;
    }
}

class SSA
{
    /**
     * Transform the given CFG into SSA form.
     * Returns a new CFG where variable names are versioned and phi functions are inserted.
     */
    public static function toSSA(CFG $cfg): CFG
    {
        // 1. Compute dominators and dominance frontiers
        $doms = DominatorTree::computeDominators($cfg, $cfg->entry);
        $idom = DominatorTree::immediateDominators($doms);
        $df = DominatorTree::dominanceFrontier($cfg, $idom);

        // 2. Determine variables defined in the whole CFG
        $defBlocks = []; // var => set of block ids where defined
        foreach ($cfg->getBlockIds() as $bid) {
            $bb = $cfg->getBlock($bid);
            foreach ($bb->stmts as $stmt) {
                $def = self::defVar($stmt);
                if ($def !== null) {
                    $defBlocks[$def][] = $bid;
                }
            }
        }

        // 3. Insert phi functions
        $phiInserted = []; // block id => set of vars with phi
        foreach ($defBlocks as $var => $blocks) {
            $work = $blocks;
            $has = [];
            while (!empty($work)) {
                $n = array_pop($work);
                foreach ($df[$n] as $y) {
                    if (!isset($phiInserted[$y][$var])) {
                        // Insert phi at start of block y
                        $phiInserted[$y][$var] = true;
                        $has[$y] = true;
                        if (!in_array($y, $blocks, true)) {
                            $work[] = $y;
                        }
                    }
                }
            }
        }

        // 4. Rename variables (simple version)
        $counters = []; // var => next version int
        $stack = []; // var => array of versions (as strings)
        foreach (array_keys($defBlocks) as $v) {
            $counters[$v] = 0;
            $stack[$v] = [];
        }

        $newCfg = new CFG($cfg->entry, $cfg->exit);
        foreach ($cfg->getBlockIds() as $bid) {
            $newCfg->addBlock(new BasicBlock($bid));
        }
        foreach ($cfg->getBlockIds() as $bid) {
            foreach ($cfg->getBlock($bid)->succ as $s) {
                $newCfg->addEdge($bid, $s);
            }
        }

        // Recursive rename using dominance tree
        $children = [];
        foreach ($idom as $b => $i) {
            if ($i !== -1) {
                $children[$i][] = $b;
            }
        }

        $renameBlock = function (int $b) use (
            &$renameBlock,
            $newCfg,
            $cfg,
            $phiInserted,
            &$counters,
            &$stack
        ) {
            $bb = $newCfg->getBlock($b);
            // Insert phi functions at start
            if (isset($phiInserted[$b])) {
                foreach (array_keys($phiInserted[$b]) as $var) {
                    $ver = $counters[$var];
                    $counters[$var]++;
                    $newName = $var . '_' . $ver;
                    $stack[$var][] = $newName;
                    $bb->stmts[] = $var . ' = phi(' . $newName . ')';
                }
            }
            // Rename statements
            foreach ($cfg->getBlock($b)->stmts as $stmt) {
                $def = SSA::defVar($stmt);
                $uses = SSA::useVars($stmt);
                // rename uses
                foreach ($uses as $u) {
                    if (!empty($stack[$u])) {
                        $newU = end($stack[$u]);
                        $stmt = preg_replace('/\b' . $u . '\b/', $newU, $stmt);
                    }
                }
                // rename def
                if ($def !== null) {
                    $ver = $counters[$def];
                    $counters[$def]++;
                    $newDef = $def . '_' . $ver;
                    $stack[$def][] = $newDef;
                    $stmt = preg_replace('/\b' . $def . '\b/', $newDef, $stmt);
                }
                $bb->stmts[] = $stmt;
            }
            // Recurse to children
            global $children;
            if (isset($children[$b])) {
                foreach ($children[$b] as $c) {
                    $renameBlock($c);
                }
            }
            // Pop definitions after leaving block
            foreach ($cfg->getBlock($b)->stmts as $stmt) {
                $def = SSA::defVar($stmt);
                if ($def !== null) {
                    array_pop($stack[$def]);
                }
            }
            if (isset($phiInserted[$b])) {
                foreach (array_keys($phiInserted[$b]) as $var) {
                    array_pop($stack[$var]);
                }
            }
        };

        $renameBlock($cfg->entry);
        return $newCfg;
    }

    private static function defVar(string $stmt): ?string
    {
        // Very simple: match "<var> ="
        if (preg_match('/^\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*=/', $stmt, $m)) {
            return $m[1];
        }
        return null;
    }

    /** @return string[] */
    private static function useVars(string $stmt): array
    {
        // Very simple: all identifiers that are not the defined variable
        $def = self::defVar($stmt);
        preg_match_all('/\b([a-zA-Z_][a-zA-Z0-9_]*)\b/', $stmt, $matches);
        $vars = $matches[1];
        if ($def !== null) {
            $vars = array_filter($vars, fn($v) => $v !== $def);
        }
        return array_values(array_unique($vars));
    }
}

class CDG
{
    /**
     * Build control dependence graph.
     * Returns map block id => array of block ids that are control dependent on it.
     */
    public static function build(CFG $cfg): array
    {
        $pdom = PostDominatorTree::computePostDominators($cfg, $cfg->exit);
        $ipdom = PostDominatorTree::immediatePostDominators($pdom);
        $pdf = PostDominatorTree::postDominanceFrontier($cfg, $ipdom);

        $cdg = [];
        foreach ($cfg->getBlockIds() as $b) {
            $cdg[$b] = [];
        }
        foreach ($cfg->getBlockIds() as $a) {
            foreach ($cfg->getBlock($a)->succ as $s) {
                foreach ($pdf[$s] as $x) {
                    $cdg[$a][] = $x;
                }
            }
        }
        foreach ($cdg as &$set) {
            $set = array_values(array_unique($set));
        }
        return $cdg;
    }
}
?>
