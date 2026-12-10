<?php
declare(strict_types=1);

/**
 * Basic block representation.
 */
final class BasicBlock
{
    public string $name;
    /** @var array<string, BasicBlock> */
    public array $succ = [];
    /** @var array<string, BasicBlock> */
    public array $pred = [];
    /** @var array<string, array<int, string>> variable -> list of statements (for test) */
    public array $statements = [];

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function addSuccessor(BasicBlock $b): void
    {
        $this->succ[$b->name] = $b;
        $b->pred[$this->name] = $this;
    }
}

/**
 * Control Flow Graph container.
 */
final class CFG
{
    /** @var array<string, BasicBlock> */
    public array $blocks = [];
    public BasicBlock $entry;

    public function __construct(string $entryName = 'entry')
    {
        $this->entry = $this->createBlock($entryName);
    }

    public function createBlock(string $name): BasicBlock
    {
        $b = new BasicBlock($name);
        $this->blocks[$name] = $b;
        return $b;
    }

    public function getBlock(string $name): BasicBlock
    {
        return $this->blocks[$name];
    }

    /** @return BasicBlock[] */
    public function getBlocks(): array
    {
        return array_values($this->blocks);
    }
}

/**
 * Dominator analysis (forward).
 */
final class DominatorTree
{
    /** @var CFG */
    private CFG $cfg;
    /** @var array<string, array<string>> node => set of dominators */
    public array $dom = [];
    /** @var array<string, string> immediate dominator */
    public array $idom = [];

    public function __construct(CFG $cfg)
    {
        $this->cfg = $cfg;
        $this->computeDominators();
        $this->computeImmediateDominators();
    }

    private function computeDominators(): void
    {
        $nodes = $this->cfg->getBlocks();
        $all = array_map(fn($b) => $b->name, $nodes);
        $allSet = array_flip($all);

        // initialise
        foreach ($nodes as $b) {
            $this->dom[$b->name] = $allSet; // all nodes
        }
        $this->dom[$this->cfg->entry->name] = [$this->cfg->entry->name => $this->cfg->entry->name];

        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($nodes as $b) {
                if ($b === $this->cfg->entry) {
                    continue;
                }
                // intersect dominators of predecessors
                $new = $allSet;
                foreach ($b->pred as $p) {
                    $new = $this->setIntersection($new, $this->dom[$p->name]);
                }
                $new[$b->name] = $b->name; // add self
                if ($new !== $this->dom[$b->name]) {
                    $this->dom[$b->name] = $new;
                    $changed = true;
                }
            }
        }
    }

    private function computeImmediateDominators(): void
    {
        foreach ($this->cfg->blocks as $name => $b) {
            if ($b === $this->cfg->entry) {
                $this->idom[$name] = $name; // entry dominates itself
                continue;
            }
            $doms = $this->dom[$name];
            // remove self
            unset($doms[$name]);
            // immediate dominator is the dominator that does not dominate any other dominator of the node
            $candidate = null;
            foreach ($doms as $d => $_) {
                $isIdom = true;
                foreach ($doms as $other => $_2) {
                    if ($other === $d) {
                        continue;
                    }
                    if (isset($this->dom[$other][$d])) {
                        $isIdom = false;
                        break;
                    }
                }
                if ($isIdom) {
                    $candidate = $d;
                    break;
                }
            }
            $this->idom[$name] = $candidate ?? $this->cfg->entry->name;
        }
    }

    /** @return array<string> */
    public function getDominators(string $node): array
    {
        return array_keys($this->dom[$node]);
    }

    public function getImmediateDominator(string $node): string
    {
        return $this->idom[$node];
    }

    /** @return array<string> */
    public function getChildren(string $node): array
    {
        $children = [];
        foreach ($this->idom as $n => $id) {
            if ($id === $node && $n !== $node) {
                $children[] = $n;
            }
        }
        return $children;
    }

    /** @return array<string> */
    public function getDominanceFrontier(string $node): array
    {
        $df = [];
        $b = $this->cfg->getBlock($node);
        // local contribution
        foreach ($b->succ as $s) {
            if ($this->getImmediateDominator($s->name) !== $node) {
                $df[$s->name] = $s->name;
            }
        }
        // upward contribution
        foreach ($this->getChildren($node) as $c) {
            foreach ($this->getDominanceFrontier($c) as $w) {
                if ($this->getImmediateDominator($w) !== $node) {
                    $df[$w] = $w;
                }
            }
        }
        return array_keys($df);
    }

    /** @return array<string, bool> */
    private function setIntersection(array $a, array $b): array
    {
        $res = [];
        foreach ($a as $k => $_) {
            if (isset($b[$k])) {
                $res[$k] = $k;
            }
        }
        return $res;
    }
}

/**
 * Post-dominator analysis (reverse CFG).
 */
final class PostDominatorTree
{
    private CFG $cfg;
    /** @var array<string, array<string>> */
    public array $pdom = [];
    /** @var array<string, string> */
    public array $ipdom = [];

    public function __construct(CFG $cfg, BasicBlock $exit)
    {
        $this->cfg = $cfg;
        $this->computePostDominators($exit);
        $this->computeImmediatePostDominators();
    }

    private function computePostDominators(BasicBlock $exit): void
    {
        $nodes = $this->cfg->getBlocks();
        $all = array_flip(array_map(fn($b) => $b->name, $nodes));

        foreach ($nodes as $b) {
            $this->pdom[$b->name] = $all;
        }
        $this->pdom[$exit->name] = [$exit->name => $exit->name];

        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($nodes as $b) {
                if ($b === $exit) {
                    continue;
                }
                // intersect post-dominators of successors
                $new = $all;
                foreach ($b->succ as $s) {
                    $new = $this->setIntersection($new, $this->pdom[$s->name]);
                }
                $new[$b->name] = $b->name;
                if ($new !== $this->pdom[$b->name]) {
                    $this->pdom[$b->name] = $new;
                    $changed = true;
                }
            }
        }
    }

    private function computeImmediatePostDominators(): void
    {
        foreach ($this->cfg->blocks as $name => $b) {
            if (count($b->succ) === 0) {
                // exit node
                $this->ipdom[$name] = $name;
                continue;
            }
            $pdoms = $this->pdom[$name];
            unset($pdoms[$name]); // remove self
            $candidate = null;
            foreach ($pdoms as $p => $_) {
                $isIpdom = true;
                foreach ($pdoms as $other => $_2) {
                    if ($other === $p) {
                        continue;
                    }
                    if (isset($this->pdom[$other][$p])) {
                        $isIpdom = false;
                        break;
                    }
                }
                if ($isIpdom) {
                    $candidate = $p;
                    break;
                }
            }
            $this->ipdom[$name] = $candidate ?? $name;
        }
    }

    public function getImmediatePostDominator(string $node): string
    {
        return $this->ipdom[$node];
    }

    /** @return array<string> */
    private function setIntersection(array $a, array $b): array
    {
        $res = [];
        foreach ($a as $k => $_) {
            if (isset($b[$k])) {
                $res[$k] = $k;
            }
        }
        return $res;
    }
}

/**
 * SSA construction.
 */
final class SSAConstructor
{
    private CFG $cfg;
    private DominatorTree $domTree;
    /** @var array<string, array<string, bool>> block => var => hasPhi */
    private array $phiBlocks = [];

    public function __construct(CFG $cfg)
    {
        $this->cfg = $cfg;
        $this->domTree = new DominatorTree($cfg);
    }

    /**
     * Compute phi placement for given variable definitions.
     *
     * @param array<string, array<string>> $defBlocks variable => list of block names where defined
     */
    public function placePhiFunctions(array $defBlocks): void
    {
        foreach ($defBlocks as $var => $blocks) {
            $work = $blocks;
            $hasAlready = [];
            while (!empty($work)) {
                $n = array_pop($work);
                foreach ($this->domTree->getDominanceFrontier($n) as $y) {
                    if (!isset($this->phiBlocks[$y][$var])) {
                        $this->phiBlocks[$y][$var] = true;
                        if (!in_array($y, $defBlocks, true)) {
                            $work[] = $y;
                        }
                    }
                }
            }
        }
    }

    /**
     * Rename variables to SSA form.
     *
     * @return array<string, array<string>> block => list of renamed statements (for test)
     */
    public function rename(): array
    {
        $counters = []; // var => int
        $stacks = [];   // var => array of version strings
        $result = [];

        $entry = $this->cfg->entry->name;
        $this->renameRecursive($entry, $counters, $stacks, $result);
        return $result;
    }

    private function renameRecursive(string $blockName, array &$counters, array &$stacks, array &$result): void
    {
        $block = $this->cfg->getBlock($blockName);
        $outStmts = [];

        // handle phi functions first
        if (isset($this->phiBlocks[$blockName])) {
            foreach (array_keys($this->phiBlocks[$blockName]) as $var) {
                $ver = $this->newVersion($var, $counters, $stacks);
                $outStmts[] = "phi {$var}_{$ver}";
            }
        }

        // rename statements (very simplified: each statement is "x = expr")
        foreach ($block->statements as $var => $stmts) {
            foreach ($stmts as $stmt) {
                // left-hand side
                $verDef = $this->newVersion($var, $counters, $stacks);
                // right-hand side: replace any variable occurrence with current top of stack
                $rhs = preg_replace_callback('/\b([a-zA-Z_]\w*)\b/', function ($m) use (&$stacks) {
                    $v = $m[1];
                    if (!empty($stacks[$v])) {
                        return $v . '_' . end($stacks[$v]);
                    }
                    return $v; // undefined stays as is
                }, $stmt);
                $outStmts[] = "{$var}_{$verDef} = {$rhs}";
            }
        }

        $result[$blockName] = $outStmts;

        // recurse into children in dominator tree
        foreach ($this->domTree->getChildren($blockName) as $child) {
            $this->renameRecursive($child, $counters, $stacks, $result);
        }

        // pop versions defined in this block
        foreach ($block->statements as $var => $_) {
            array_pop($stacks[$var]);
        }
        if (isset($this->phiBlocks[$blockName])) {
            foreach (array_keys($this->phiBlocks[$blockName]) as $var) {
                array_pop($stacks[$var]);
            }
        }
    }

    private function newVersion(string $var, array &$counters, array &$stacks): int
    {
        $counters[$var] = ($counters[$var] ?? 0) + 1;
        $ver = $counters[$var];
        $stacks[$var][] = $ver;
        return $ver;
    }

    public function getPhiBlocks(): array
    {
        return $this->phiBlocks;
    }
}

/**
 * Control Dependence Graph builder.
 */
final class CDGBuilder
{
    private CFG $cfg;
    private PostDominatorTree $pdomTree;
    /** @var array<string, array<string>> node => list of nodes it controls */
    public array $cdg = [];

    public function __construct(CFG $cfg, BasicBlock $exit)
    {
        $this->cfg = $cfg;
        $this->pdomTree = new PostDominatorTree($cfg, $exit);
        $this->build();
    }

    private function build(): void
    {
        foreach ($this->cfg->blocks as $b) {
            foreach ($b->succ as $s) {
                $runner = $s->name;
                $ipdom = $this->pdomTree->getImmediatePostDominator($b->name);
                while ($runner !== $ipdom && $runner !== $b->name) {
                    $this->cdg[$b->name][] = $runner;
                    $runner = $this->pdomTree->getImmediatePostDominator($runner);
                }
            }
        }
        // ensure each node appears in map
        foreach ($this->cfg->blocks as $b) {
            $this->cdg[$b->name] ??= [];
        }
    }

    /** @return array<string> */
    public function getDependents(string $node): array
    {
        return $this->cdg[$node];
    }
}
