<?php
declare(strict_types=1);

/**
 * Simple undirected graph representation using an adjacency matrix.
 */
final class Graph
{
    private int $n;
    /** @var bool[][] */
    private array $adj;

    /**
     * @param int   $n    Number of vertices (0 … $n-1)
     * @param int[][] $edges List of edges, each edge is [u, v]
     */
    public function __construct(int $n, array $edges)
    {
        $this->n = $n;
        $this->adj = array_fill(0, $n, array_fill(0, $n, false));
        foreach ($edges as $e) {
            [$u, $v] = $e;
            $this->adj[$u][$v] = true;
            $this->adj[$v][$u] = true;
        }
    }

    public function vertexCount(): int
    {
        return $this->n;
    }

    /**
     * @return int[] List of neighbor vertex indices.
     */
    public function neighbors(int $v): array
    {
        $list = [];
        for ($i = 0; $i < $this->n; $i++) {
            if ($this->adj[$v][$i]) {
                $list[] = $i;
            }
        }
        return $list;
    }

    /**
     * Compute the sizes of connected components after removing a set of vertices.
     *
     * @param int[] $removed List of vertex indices to delete.
     * @return int[] List of component sizes.
     */
    public function components(array $removed): array
    {
        $visited = array_fill(0, $this->n, false);
        foreach ($removed as $r) {
            $visited[$r] = true;
        }

        $components = [];
        for ($i = 0; $i < $this->n; $i++) {
            if ($visited[$i]) {
                continue;
            }
            $size = 0;
            $stack = [$i];
            $visited[$i] = true;
            while ($stack) {
                $v = array_pop($stack);
                $size++;
                foreach ($this->neighbors($v) as $nbr) {
                    if (!$visited[$nbr]) {
                        $visited[$nbr] = true;
                        $stack[] = $nbr;
                    }
                }
            }
            $components[] = $size;
        }
        return $components;
    }
}

/**
 * Verify whether a given vertex set is a balanced separator.
 *
 * @param Graph $g
 * @param int[] $sep
 * @return bool
 */
function isBalancedSeparator(Graph $g, array $sep): bool
{
    $n = $g->vertexCount();
    $limit = intdiv($n, 2);
    foreach ($g->components($sep) as $size) {
        if ($size > $limit) {
            return false;
        }
    }
    return true;
}

/**
 * Generate all k‑combinations of the set {0,…,$n‑1}.
 *
 * @param int $n
 * @param int $k
 * @return int[][] List of combinations, each a list of vertex indices.
 */
function generateCombinations(int $n, int $k): array
{
    $result = [];
    if ($k === 0) {
        $result[] = [];
        return $result;
    }
    $comb = range(0, $k - 1);
    while (true) {
        $result[] = $comb;
        // Find the rightmost element that can be increased.
        $i = $k - 1;
        while ($i >= 0 && $comb[$i] === $n - $k + $i) {
            $i--;
        }
        if ($i < 0) {
            break;
        }
        $comb[$i]++;
        for ($j = $i + 1; $j < $k; $j++) {
            $comb[$j] = $comb[$j - 1] + 1;
        }
    }
    return $result;
}

/**
 * Find a minimum‑size balanced separator for a given graph.
 * Exhaustive search is feasible for n ≤ 20 (2^n subsets).
 *
 * @param Graph $g
 * @return int[] List of vertex indices forming a minimal separator.
 */
function findBalancedSeparator(Graph $g): array
{
    $n = $g->vertexCount();
    // Enumerate subsets in increasing cardinality.
    for ($size = 0; $size <= $n; $size++) {
        foreach (generateCombinations($n, $size) as $subset) {
            if (isBalancedSeparator($g, $subset)) {
                return $subset; // First found is minimal.
            }
        }
    }
    // Fallback (should never be reached): whole vertex set.
    return range(0, $n - 1);
}
