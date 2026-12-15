<?php
declare(strict_types=1);

namespace SPPA;

/**
 * Simple undirected weighted graph.
 */
class Graph
{
    /** @var array<int, array<int, float>> adjacency list: node => [neighbor => weight, ...] */
    private array $adj = [];

    /** @var array<int, bool> set of nodes */
    private array $nodes = [];

    public function addEdge(int $u, int $v, float $weight): void
    {
        $this->adj[$u][$v] = $weight;
        $this->adj[$v][$u] = $weight;
        $this->nodes[$u] = true;
        $this->nodes[$v] = true;
    }

    /** @return array<int, array<int, float>> */
    public function getNeighbors(int $u): array
    {
        return $this->adj[$u] ?? [];
    }

    /** @return array<int, bool> */
    public function getAllNodes(): array
    {
        return $this->nodes;
    }
}

/**
 * Helper for trivial XOR‑based “encryption” used only for demonstration.
 */
class CryptoHelper
{
    private int $key;

    public function __construct(int $key)
    {
        $this->key = $key;
    }

    public function encryptNode(int $id): int
    {
        return $id ^ $this->key;
    }

    public function decryptNode(int $cipher): int
    {
        return $cipher ^ $this->key;
    }
}

/**
 * Graph wrapper that stores a random obfuscation mapping.
 * Real node IDs are mapped to internal sequential IDs; external callers use encrypted IDs.
 */
class ObfuscatedGraph extends Graph
{
    private array $realToObf = []; // real => obf
    private array $obfToReal = []; // obf => real
    private int $nextObf = 1;
    private CryptoHelper $crypto;

    public function __construct(CryptoHelper $crypto)
    {
        $this->crypto = $crypto;
    }

    public function registerNode(int $realId): int
    {
        if (!isset($this->realToObf[$realId])) {
            $obf = $this->nextObf++;
            $this->realToObf[$realId] = $obf;
            $this->obfToReal[$obf] = $realId;
        }
        return $this->realToObf[$realId];
    }

    public function addEdgeObfuscated(int $uObf, int $vObf, float $weight): void
    {
        $u = $this->obfToReal[$uObf];
        $v = $this->obfToReal[$vObf];
        parent::addEdge($u, $v, $weight);
    }

    public function encryptNode(int $realId): int
    {
        return $this->crypto->encryptNode($realId);
    }

    public function decryptNode(int $cipher): int
    {
        return $this->crypto->decryptNode($cipher);
    }
}

/**
 * Dijkstra's algorithm with a binary heap (SplPriorityQueue).
 */
class Dijkstra
{
    /**
     * Returns ['distance'=>float,'path'=>int[]] for the shortest path.
     * If no path exists, distance is INF and path is empty.
     */
    public static function shortestPath(Graph $g, int $source, int $target): array
    {
        $dist = [];
        $prev = [];

        foreach ($g->getAllNodes() as $node => $_) {
            $dist[$node] = INF;
        }
        $dist[$source] = 0.0;

        $pq = new \SplPriorityQueue();
        $pq->setExtractFlags(\SplPriorityQueue::EXTR_BOTH);
        $pq->insert($source, 0.0); // max‑heap, use negative distance later

        while (!$pq->isEmpty()) {
            $extracted = $pq->extract();
            $u = $extracted['data'];
            $currentDist = -$extracted['priority']; // stored as negative

            if ($u === $target) {
                break;
            }

            // Skip stale entries
            if ($currentDist > $dist[$u]) {
                continue;
            }

            foreach ($g->getNeighbors($u) as $v => $weight) {
                $alt = $dist[$u] + $weight;
                if ($alt < $dist[$v]) {
                    $dist[$v] = $alt;
                    $prev[$v] = $u;
                    $pq->insert($v, -$alt);
                }
            }
        }

        if (!isset($dist[$target]) || $dist[$target] === INF) {
            return ['distance' => INF, 'path' => []];
        }

        // Reconstruct path
        $path = [];
        for ($v = $target; isset($v); $v = $prev[$v] ?? null) {
            $path[] = $v;
            if ($v === $source) {
                break;
            }
        }
        $path = array_reverse($path);
        return ['distance' => $dist[$target], 'path' => $path];
    }
}

/**
 * Simulated parallel batch processing of shortest‑path queries.
 */
class ParallelShortestPath
{
    /**
     * @param Graph $g
     * @param array<int, array{src:int,dst:int}> $queries indexed by query id
     * @return array<int, array{distance:float,path:int[]}>
     */
    public static function batchShortestPaths(Graph $g, array $queries): array
    {
        $results = [];
        foreach ($queries as $qid => $q) {
            $results[$qid] = Dijkstra::shortestPath($g, $q['src'], $q['dst']);
        }
        return $results;
    }
}
