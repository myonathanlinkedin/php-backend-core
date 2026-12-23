<?php
declare(strict_types=1);

namespace KG;

/**
 * Simple immutable node representation.
 */
final class Node
{
    private string $id;
    /** @var array<string,mixed> */
    private array $data;

    public function __construct(string $id, array $data = [])
    {
        $this->id = $id;
        $this->data = $data;
    }

    public function getId(): string
    {
        return $this->id;
    }

    /** @return array<string,mixed> */
    public function getData(): array
    {
        return $this->data;
    }
}

/**
 * Simple immutable directed edge with optional label.
 */
final class Edge
{
    private string $source;
    private string $target;
    private string $label;

    public function __construct(string $source, string $target, string $label = '')
    {
        $this->source = $source;
        $this->target = $target;
        $this->label = $label;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getTarget(): string
    {
        return $this->target;
    }

    public function getLabel(): string
    {
        return $this->label;
    }
}

/**
 * Knowledge Graph implementation using adjacency lists.
 */
final class KnowledgeGraph
{
    /** @var array<string,Node> */
    private array $nodes = [];

    /** @var array<string,array<string,Edge>> adjacency list: source => target => Edge */
    private array $adjacency = [];

    /** @var array<string,array<string,Edge>> reverse adjacency for indegree calculations */
    private array $reverse = [];

    /**
     * Add a node. Duplicate ids are ignored.
     */
    public function addNode(string $id, array $data = []): void
    {
        if (!isset($this->nodes[$id])) {
            $this->nodes[$id] = new Node($id, $data);
            $this->adjacency[$id] = [];
            $this->reverse[$id] = [];
        }
    }

    /**
     * Add a directed edge. Throws if source or target does not exist.
     */
    public function addEdge(string $sourceId, string $targetId, string $label = ''): void
    {
        if (!isset($this->nodes[$sourceId])) {
            throw new \InvalidArgumentException("Source node '{$sourceId}' does not exist.");
        }
        if (!isset($this->nodes[$targetId])) {
            throw new \InvalidArgumentException("Target node '{$targetId}' does not exist.");
        }
        // Avoid duplicate edges with same label
        if (isset($this->adjacency[$sourceId][$targetId])) {
            return;
        }
        $edge = new Edge($sourceId, $targetId, $label);
        $this->adjacency[$sourceId][$targetId] = $edge;
        $this->reverse[$targetId][$sourceId] = $edge;
    }

    public function getNode(string $id): ?Node
    {
        return $this->nodes[$id] ?? null;
    }

    /**
     * @return Node[] list of neighbor nodes reachable from $id
     */
    public function getNeighbors(string $id): array
    {
        if (!isset($this->adjacency[$id])) {
            throw new \InvalidArgumentException("Node '{$id}' does not exist.");
        }
        $neighbors = [];
        foreach ($this->adjacency[$id] as $targetId => $edge) {
            $neighbors[] = $this->nodes[$targetId];
        }
        return $neighbors;
    }

    /**
     * Retrieve edges optionally filtered by source, target, and label.
     *
     * @return Edge[]
     */
    public function getEdges(?string $sourceId = null, ?string $targetId = null, ?string $label = null): array
    {
        $result = [];
        $sources = $sourceId !== null ? [$sourceId] : array_keys($this->adjacency);
        foreach ($sources as $src) {
            if (!isset($this->adjacency[$src])) {
                continue;
            }
            foreach ($this->adjacency[$src] as $tgt => $edge) {
                if ($targetId !== null && $tgt !== $targetId) {
                    continue;
                }
                if ($label !== null && $edge->getLabel() !== $label) {
                    continue;
                }
                $result[] = $edge;
            }
        }
        return $result;
    }

    /**
     * Breadth‑first search for shortest path (by edge count).
     *
     * @return string[] ordered list of node ids from start to end inclusive.
     *                 Empty array if no path exists.
     */
    public function shortestPath(string $startId, string $endId): array
    {
        if (!isset($this->nodes[$startId]) || !isset($this->nodes[$endId])) {
            return [];
        }
        $queue = new \SplQueue();
        $queue->enqueue([$startId]);
        $visited = [$startId => true];

        while (!$queue->isEmpty()) {
            /** @var string[] $path */
            $path = $queue->dequeue();
            $last = end($path);
            if ($last === $endId) {
                return $path;
            }
            foreach ($this->adjacency[$last] as $neighborId => $edge) {
                if (!isset($visited[$neighborId])) {
                    $visited[$neighborId] = true;
                    $newPath = $path;
                    $newPath[] = $neighborId;
                    $queue->enqueue($newPath);
                }
            }
        }
        return [];
    }

    public function hasPath(string $startId, string $endId): bool
    {
        return $this->shortestPath($startId, $endId) !== [];
    }

    /**
     * Topological sort using Kahn's algorithm.
     *
     * @return string[] ordered node ids.
     * @throws \RuntimeException if the graph contains a cycle.
     */
    public function topologicalSort(): array
    {
        // Compute indegrees
        $indegree = [];
        foreach ($this->nodes as $id => $node) {
            $indegree[$id] = count($this->reverse[$id]);
        }

        $queue = new \SplQueue();
        foreach ($indegree as $id => $deg) {
            if ($deg === 0) {
                $queue->enqueue($id);
            }
        }

        $sorted = [];
        while (!$queue->isEmpty()) {
            $id = $queue->dequeue();
            $sorted[] = $id;
            foreach ($this->adjacency[$id] as $neighborId => $edge) {
                $indegree[$neighborId]--;
                if ($indegree[$neighborId] === 0) {
                    $queue->enqueue($neighborId);
                }
            }
        }

        if (count($sorted) !== count($this->nodes)) {
            throw new \RuntimeException('Graph contains a cycle; topological sort not possible.');
        }
        return $sorted;
    }
}
