<?php
declare(strict_types=1);

class Graph
{
    /** @var array<int, array<int, bool>> */
    private array $adj = [];

    public function __construct(array $nodes = [])
    {
        foreach ($nodes as $n) {
            $this->adj[$n] = [];
        }
    }

    public function addNode(int $v): void
    {
        if (!array_key_exists($v, $this->adj)) {
            $this->adj[$v] = [];
        }
    }

    public function addEdge(int $u, int $v): void
    {
        $this->addNode($u);
        $this->addNode($v);
        $this->adj[$u][$v] = true;
        $this->adj[$v][$u] = true;
    }

    /** @return array<int, int> distances from $source, PHP_INT_MAX for unreachable */
    public function bfs(int $source): array
    {
        $dist = [];
        foreach ($this->adj as $node => $_) {
            $dist[$node] = PHP_INT_MAX;
        }
        $queue = new SplQueue();
        $dist[$source] = 0;
        $queue->enqueue($source);
        while (!$queue->isEmpty()) {
            $u = $queue->dequeue();
            $du = $dist[$u];
            foreach ($this->adj[$u] as $v => $_) {
                if ($dist[$v] === PHP_INT_MAX) {
                    $dist[$v] = $du + 1;
                    $queue->enqueue($v);
                }
            }
        }
        return $dist;
    }

    /** @return array<int, int> eccentricities for each node (max finite distance) */
    public function eccentricitiesExact(): array
    {
        $ecc = [];
        foreach (array_keys($this->adj) as $v) {
            $dist = $this->bfs($v);
            $max = 0;
            foreach ($dist as $d) {
                if ($d === PHP_INT_MAX) {
                    // disconnected component; treat eccentricity as INF
                    $max = PHP_INT_MAX;
                    break;
                }
                if ($d > $max) {
                    $max = $d;
                }
            }
            $ecc[$v] = $max;
        }
        return $ecc;
    }

    public function diameterExact(): int
    {
        $ecc = $this->eccentricitiesExact();
        $diam = 0;
        foreach ($ecc as $e) {
            if ($e === PHP_INT_MAX) {
                // graph not fully connected; diameter undefined, return INF
                return PHP_INT_MAX;
            }
            if ($e > $diam) {
                $diam = $e;
            }
        }
        return $diam;
    }

    /** 2-approximation of diameter using double sweep */
    public function diameterApproximation(): int
    {
        $nodes = array_keys($this->adj);
        if (empty($nodes)) {
            return 0;
        }
        $start = $nodes[0];
        $dist1 = $this->bfs($start);
        $far = $start;
        $maxDist = -1;
        foreach ($dist1 as $v => $d) {
            if ($d > $maxDist && $d !== PHP_INT_MAX) {
                $maxDist = $d;
                $far = $v;
            }
        }
        $dist2 = $this->bfs($far);
        $diamApprox = 0;
        foreach ($dist2 as $d) {
            if ($d !== PHP_INT_MAX && $d > $diamApprox) {
                $diamApprox = $d;
            }
        }
        return $diamApprox;
    }

    /** 2-approximation of eccentricities using two landmarks (double sweep) */
    public function eccentricitiesApproximation(): array
    {
        $nodes = array_keys($this->adj);
        $n = count($nodes);
        $approx = array_fill_keys($nodes, 0);
        if ($n === 0) {
            return $approx;
        }
        // first sweep
        $start = $nodes[0];
        $distA = $this->bfs($start);
        $farA = $start;
        $maxDist = -1;
        foreach ($distA as $v => $d) {
            if ($d > $maxDist && $d !== PHP_INT_MAX) {
                $maxDist = $d;
                $farA = $v;
            }
        }
        // second sweep
        $distB = $this->bfs($farA);
        $farB = $farA;
        $maxDist = -1;
        foreach ($distB as $v => $d) {
            if ($d > $maxDist && $d !== PHP_INT_MAX) {
                $maxDist = $d;
                $farB = $v;
            }
        }
        $distC = $this->bfs($farB);
        // For each node, eccentricity approx = max(dist to farA, dist to farB)
        foreach ($nodes as $v) {
            $da = $distB[$v] ?? PHP_INT_MAX; // distance to farA
            $db = $distC[$v] ?? PHP_INT_MAX; // distance to farB
            $approx[$v] = max($da, $db);
        }
        return $approx;
    }
}
?>
