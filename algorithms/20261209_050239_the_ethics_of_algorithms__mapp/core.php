<?php
declare(strict_types=1);

class Node
{
    private string $id;
    private string $description;

    public function __construct(string $id, string $description)
    {
        $this->id = $id;
        $this->description = $description;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getDescription(): string
    {
        return $this->description;
    }
}

class Edge
{
    private string $from;
    private string $to;
    private float $weight;

    public function __construct(string $from, string $to, float $weight = 1.0)
    {
        if ($weight <= 0) {
            throw new InvalidArgumentException('Weight must be positive.');
        }
        $this->from = $from;
        $this->to = $to;
        $this->weight = $weight;
    }

    public function getFrom(): string
    {
        return $this->from;
    }

    public function getTo(): string
    {
        return $this->to;
    }

    public function getWeight(): float
    {
        return $this->weight;
    }
}

class DebateGraph
{
    /** @var array<string, Node> */
    private array $nodes = [];

    /** @var array<string, Edge[]> adjacency list */
    private array $adjacency = [];

    public function addTopic(string $id, string $description): void
    {
        if (isset($this->nodes[$id])) {
            throw new InvalidArgumentException("Node '{$id}' already exists.");
        }
        $this->nodes[$id] = new Node($id, $description);
        $this->adjacency[$id] = [];
    }

    public function addRelation(string $from, string $to, float $weight = 1.0): void
    {
        if (!isset($this->nodes[$from]) || !isset($this->nodes[$to])) {
            throw new InvalidArgumentException('Both nodes must exist before adding a relation.');
        }
        $edge = new Edge($from, $to, $weight);
        $this->adjacency[$from][] = $edge;
    }

    /** @return Edge[] */
    public function getNeighbors(string $id): array
    {
        if (!isset($this->adjacency[$id])) {
            throw new InvalidArgumentException("Node '{$id}' does not exist.");
        }
        return $this->adjacency[$id];
    }

    public function hasPath(string $start, string $end): bool
    {
        if (!isset($this->nodes[$start]) || !isset($this->nodes[$end])) {
            return false;
        }
        $visited = [];
        $queue = new SplQueue();
        $queue->enqueue($start);
        $visited[$start] = true;

        while (!$queue->isEmpty()) {
            $current = $queue->dequeue();
            if ($current === $end) {
                return true;
            }
            foreach ($this->adjacency[$current] as $edge) {
                $next = $edge->getTo();
                if (!isset($visited[$next])) {
                    $visited[$next] = true;
                    $queue->enqueue($next);
                }
            }
        }
        return false;
    }

    /** @return string[] ordered list of node ids */
    public function shortestPath(string $start, string $end): array
    {
        if (!isset($this->nodes[$start]) || !isset($this->nodes[$end])) {
            throw new InvalidArgumentException('Start or end node does not exist.');
        }
        $dist = [];
        $prev = [];
        foreach ($this->nodes as $id => $_) {
            $dist[$id] = INF;
            $prev[$id] = null;
        }
        $dist[$start] = 0.0;

        $pq = new SplPriorityQueue();
        $pq->setExtractFlags(SplPriorityQueue::EXTR_BOTH);
        $pq->insert($start, -0.0); // negative because SplPriorityQueue extracts max

        while (!$pq->isEmpty()) {
            $extracted = $pq->extract();
            $u = $extracted['data'];
            $currentDist = -$extracted['priority'];

            if ($u === $end) {
                break;
            }

            foreach ($this->adjacency[$u] as $edge) {
                $v = $edge->getTo();
                $alt = $currentDist + $edge->getWeight();
                if ($alt < $dist[$v]) {
                    $dist[$v] = $alt;
                    $prev[$v] = $u;
                    $pq->insert($v, -$alt);
                }
            }
        }

        if ($dist[$end] === INF) {
            return []; // no path
        }

        $path = [];
        for ($at = $end; $at !== null; $at = $prev[$at]) {
            array_unshift($path, $at);
        }
        return $path;
    }

    public function detectCycles(): bool
    {
        $visited = [];
        $recStack = [];

        foreach (array_keys($this->nodes) as $node) {
            if ($this->detectCyclesUtil($node, $visited, $recStack)) {
                return true;
            }
        }
        return false;
    }

    private function detectCyclesUtil(string $node, array &$visited, array &$recStack): bool
    {
        if (!isset($visited[$node])) {
            $visited[$node] = true;
            $recStack[$node] = true;

            foreach ($this->adjacency[$node] as $edge) {
                $neighbor = $edge->getTo();
                if (!isset($visited[$neighbor]) && $this->detectCyclesUtil($neighbor, $visited, $recStack)) {
                    return true;
                } elseif (isset($recStack[$neighbor])) {
                    return true;
                }
            }
        }
        $recStack[$node] = false;
        return false;
    }

    /** @return string[] topologically sorted node ids */
    public function topologicalSort(): array
    {
        if ($this->detectCycles()) {
            throw new RuntimeException('Graph contains cycles; topological sort impossible.');
        }

        $inDegree = array_fill_keys(array_keys($this->nodes), 0);
        foreach ($this->adjacency as $edges) {
            foreach ($edges as $edge) {
                $inDegree[$edge->getTo()]++;
            }
        }

        $queue = new SplQueue();
        foreach ($inDegree as $node => $deg) {
            if ($deg === 0) {
                $queue->enqueue($node);
            }
        }

        $sorted = [];
        while (!$queue->isEmpty()) {
            $u = $queue->dequeue();
            $sorted[] = $u;
            foreach ($this->adjacency[$u] as $edge) {
                $v = $edge->getTo();
                $inDegree[$v]--;
                if ($inDegree[$v] === 0) {
                    $queue->enqueue($v);
                }
            }
        }

        if (count($sorted) !== count($this->nodes)) {
            throw new RuntimeException('Topological sort failed due to unexpected cycle.');
        }
        return $sorted;
    }

    /** @return array<string, int> node id => degree (in+out) */
    public function degreeCentrality(): array
    {
        $centrality = array_fill_keys(array_keys($this->nodes), 0);
        foreach ($this->adjacency as $from => $edges) {
            $centrality[$from] += count($edges); // out-degree
            foreach ($edges as $edge) {
                $to = $edge->getTo();
                $centrality[$to]++; // in-degree
            }
        }
        return $centrality;
    }
}
?>
