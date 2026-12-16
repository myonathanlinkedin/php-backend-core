<?php
declare(strict_types=1);

class BasicBlock
{
    public int $id;
    /** @var int[] */
    public array $succ = [];
    /** @var int[] */
    public array $pred = [];
    /** @var string[] */
    public array $instructions = [];
    /** @var string[] phi functions stored as "x = phi(...)" */
    public array $phi = [];

    /**
     * @param int $id
     * @param int[] $succ
     * @param string[] $instructions
     */
    public function __construct(int $id, array $succ = [], array $instructions = [])
    {
        $this->id = $id;
        $this->succ = $succ;
        $this->instructions = $instructions;
    }

    /** @return string[] list of variables defined in this block (excluding phi) */
    public function getDefinedVariables(): array
    {
        $defs = [];
        foreach ($this->instructions as $inst) {
            $parts = explode('=', $inst, 2);
            if (count($parts) === 2) {
                $defs[] = trim($parts[0]);
            }
        }
        return $defs;
    }

    /** @return string[] list of variables used in this block (excluding phi) */
    public function getUsedVariables(): array
    {
        $uses = [];
        foreach ($this->instructions as $inst) {
            $parts = explode('=', $inst, 2);
            if (count($parts) === 2) {
                $rhs = $parts[1];
                // split by non‑alphanumeric characters
                $tokens = preg_split('/[^a-zA-Z0-9_]+/', $rhs);
                foreach ($tokens as $tok) {
                    if ($tok !== '' && !is_numeric($tok)) {
                        $uses[] = $tok;
                    }
                }
            }
        }
        return $uses;
    }
}

/**
 * Control Flow Graph
 */
class CFG
{
    /** @var BasicBlock[] indexed by block id */
    public array $blocks = [];
    public int $entry;
    public int $exit; // artificial exit node id

    /**
     * @param BasicBlock[] $blocks
     * @param int $entry
     */
    public function __construct(array $blocks, int $entry)
    {
        $this->blocks = [];
        foreach ($blocks as $b) {
            $this->blocks[$b->id] = $b;
        }
        $this->entry = $entry;
        $this->computePredecessors();
        $this->addArtificialExit();
    }

    /** Populate predecessor lists for all blocks */
    private function computePredecessors(): void
    {
        foreach ($this->blocks as $b) {
            foreach ($b->succ as $s) {
                if (isset($this->blocks[$s])) {
                    $this->blocks[$s]->pred[] = $b->id;
                }
            }
        }
    }

    /** Add a unique exit node that all blocks without successors point to */
    private function addArtificialExit(): void
    {
        $exitId = max(array_keys($this->blocks)) + 1;
        $exitBlock = new BasicBlock($exitId, [], []);
        foreach ($this->blocks as $b) {
            if (empty($b->succ)) {
                $b->succ[] = $exitId;
                $exitBlock->pred[] = $b->id;
            }
        }
        $this->blocks[$exitId] = $exitBlock;
        $this->exit = $exitId;
    }

    /** @return int[] list of all block ids */
    public function getBlockIds(): array
    {
        return array_keys($this->blocks);
    }
}

/**
 * Result of SSA transformation
 */
class SSAResult
{
    /** @var BasicBlock[] */
    public array $blocks = [];

    /** @param BasicBlock[] $blocks */
    public function __construct(array $blocks)
    {
        $this->blocks = $blocks;
    }

    /** Retrieve phi functions of a block */
    public function getPhi(int $blockId): array
    {
        return $this->blocks[$blockId]->phi ?? [];
    }
}

/**
 * Control Dependence Graph
 */
class CDGResult
{
    /** @var array<int, int[]> map from block id to list of dependent block ids */
    public array $deps = [];

    /** @param array<int, int[]> $deps */
    public function __construct(array $deps)
    {
        $this->deps = $deps;
    }

    /** @return int[] list of blocks that are control‑dependent on $blockId */
    public function getDependents(int $blockId): array
    {
        return $this->deps[$blockId] ?? [];
    }
}
?>
