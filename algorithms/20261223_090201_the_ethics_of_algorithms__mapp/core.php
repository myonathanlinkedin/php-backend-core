<?php
declare(strict_types=1);

/**
 * Represents a node in the ethical argument graph.
 */
final class EthicalNode
{
    private int $id;
    private string $title;
    private string $description;
    private string $category;

    public function __construct(int $id, string $title, string $description, string $category)
    {
        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->category = $category;
    }

    public function getId(): int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getCategory(): string { return $this->category; }
}

/**
 * Represents a directed edge between two nodes.
 */
final class EthicalEdge
{
    private int $from;
    private int $to;
    private string $type; // e.g., 'supports', 'opposes', 'conflicts'

    public function __construct(int $from, int $to, string $type)
    {
        $this->from = $from;
        $this->to = $to;
        $this->type = $type;
    }

    public function getFrom(): int { return $this->from; }
    public function getTo(): int { return $this->to; }
    public function getType(): string { return $this->type; }
}

/**
 * Core graph structure handling nodes and edges.
 */
final class EthicalGraph
{
    /** @var array<int, EthicalNode> */
    private array $nodes = [];

    /** @var array<int, array<int, EthicalEdge>> adjacency list: fromId => [toId => Edge] */
    private array $adjacency = [];

    /**
     * Adds a node; throws if id already exists.
     */
    public function addNode(EthicalNode $node): void
    {
        $id = $node->getId();
        if (isset($this->nodes[$id])) {
            throw new InvalidArgumentException("Node id $id already exists.");
        }
        $this->nodes[$id] = $node;
        $this->adjacency[$id] = [];
    }

    /**
     * Retrieves a node by id or null.
     */
    public function getNode(int $id): ?EthicalNode
    {
        return $this->nodes[$id] ?? null;
    }

    /**
     * Adds a directed edge; both nodes must exist.
     */
    public function addEdge(EthicalEdge $edge): void
    {
        $from = $edge->getFrom();
        $to   = $edge->getTo();

        if (!isset($this->nodes[$from]) || !isset($this->nodes[$to])) {
            throw new InvalidArgumentException("Both nodes must exist for edge $from -> $to.");
        }

        // Prevent duplicate edge of same type
        foreach ($this->adjacency[$from] as $existing) {
            if ($existing->getTo() === $to && $existing->getType() === $edge->getType()) {
                throw new InvalidArgumentException("Edge $from -> $to of type {$edge->getType()} already exists.");
            }
        }

        $this->adjacency[$from][$to] = $edge;
    }

    /**
     * Returns outgoing edges from a node.
     *
     * @return EthicalEdge[]
     */
    public function getOutgoingEdges(int $id): array
    {
        return $this->adjacency[$id] ?? [];
    }

    /**
     * Returns incoming edges to a node.
     *
     * @return EthicalEdge[]
     */
    public function getIncomingEdges(int $id): array
    {
        $incoming = [];
        foreach ($this->adjacency as $from => $edges) {
            foreach ($edges as $to => $edge) {
                if ($to === $id) {
                    $incoming[] = $edge;
                }
            }
        }
        return $incoming;
    }

    /**
     * Depth‑first search for all paths from $start to $end up to $maxDepth.
     *
     * @return array<int, int[]> each path is a list of node ids
     */
    public function findAllPaths(int $start, int $end, int $maxDepth = 10): array
    {
        if (!isset($this->nodes[$start]) || !isset($this->nodes[$end])) {
            throw new InvalidArgumentException("Start or end node does not exist.");
        }
        $paths = [];
        $this->dfsPaths($start, $end, $maxDepth, [], $paths);
        return $paths;
    }

    private function dfsPaths(int $current, int $end, int $depthLeft, array $visited, array &$paths): void
    {
        $visited[] = $current;
        if ($current === $end) {
            $paths[] = $visited;
            return;
        }
        if ($depthLeft <= 0) {
            return;
        }
        foreach ($this->adjacency[$current] as $edge) {
            $next = $edge->getTo();
            if (in_array($next, $visited, true)) {
                continue; // avoid cycles in a single path
            }
            $this->dfsPaths($next, $end, $depthLeft - 1, $visited, $paths);
        }
    }

    /**
     * Detects if the graph contains any cycle.
     */
    public function hasCycle(): bool
    {
        $visited = [];
        $recStack = [];

        foreach (array_keys($this->nodes) as $nodeId) {
            if ($this->detectCycleUtil($nodeId, $visited, $recStack)) {
                return true;
            }
        }
        return false;
    }

    private function detectCycleUtil(int $node, array &$visited, array &$recStack): bool
    {
        if (!isset($visited[$node])) {
            $visited[$node] = true;
            $recStack[$node] = true;

            foreach ($this->adjacency[$node] as $edge) {
                $neighbor = $edge->getTo();
                if (!isset($visited[$neighbor]) && $this->detectCycleUtil($neighbor, $visited, $recStack)) {
                    return true;
                } elseif (isset($recStack[$neighbor])) {
                    return true;
                }
            }
        }
        $recStack[$node] = false;
        return false;
    }

    /**
     * Returns a topological ordering of nodes.
     *
     * @return int[] ordered node ids
     * @throws RuntimeException if a cycle exists
     */
    public function topologicalSort(): array
    {
        if ($this->hasCycle()) {
            throw new RuntimeException('Graph contains a cycle; topological sort impossible.');
        }

        $inDegree = array_fill_keys(array_keys($this->nodes), 0);
        foreach ($this->adjacency as $edges) {
            foreach ($edges as $edge) {
                $inDegree[$edge->getTo()]++;
            }
        }

        $queue = [];
        foreach ($inDegree as $node => $deg) {
            if ($deg === 0) {
                $queue[] = $node;
            }
        }

        $order = [];
        while ($queue) {
            $n = array_shift($queue);
            $order[] = $n;
            foreach ($this->adjacency[$n] as $edge) {
                $m = $edge->getTo();
                $inDegree[$m]--;
                if ($inDegree[$m] === 0) {
                    $queue[] = $m;
                }
            }
        }

        return $order;
    }
}
