<?php
declare(strict_types=1);

/**
 * Simple directed labeled graph implementation with rewrite capabilities.
 */
final class Node
{
    public int $id;
    public string $label;

    public function __construct(int $id, string $label)
    {
        $this->id = $id;
        $this->label = $label;
    }
}

final class Edge
{
    public int $from;
    public int $to;
    public string $label;

    public function __construct(int $from, int $to, string $label)
    {
        $this->from = $from;
        $this->to = $to;
        $this->label = $label;
    }
}

/**
 * Graph stores nodes and adjacency list.
 */
class Graph
{
    /** @var array<int, Node> */
    protected array $nodes = [];
    /** @var array<int, Edge[]> adjacency list keyed by source node id */
    protected array $adj = [];

    /** @var int next auto‑generated node identifier */
    protected int $nextId = 0;

    public function addNode(string $label, ?int $id = null): Node
    {
        $nodeId = $id ?? $this->nextId++;
        if (isset($this->nodes[$nodeId])) {
            throw new InvalidArgumentException("Node id $nodeId already exists.");
        }
        $node = new Node($nodeId, $label);
        $this->nodes[$nodeId] = $node;
        $this->adj[$nodeId] = [];
        return $node;
    }

    public function addEdge(int $from, int $to, string $label): Edge
    {
        if (!isset($this->nodes[$from]) || !isset($this->nodes[$to])) {
            throw new InvalidArgumentException("Both endpoints must exist.");
        }
        $edge = new Edge($from, $to, $label);
        $this->adj[$from][] = $edge;
        return $edge;
    }

    /** @return array<int, Node> */
    public function getNodes(): array
    {
        return $this->nodes;
    }

    /** @return Edge[] */
    public function getOutgoing(int $nodeId): array
    {
        return $this->adj[$nodeId] ?? [];
    }

    /** @return Edge[] */
    public function getAllEdges(): array
    {
        $edges = [];
        foreach ($this->adj as $list) {
            foreach ($list as $e) {
                $edges[] = $e;
            }
        }
        return $edges;
    }

    public function removeNode(int $nodeId): void
    {
        if (!isset($this->nodes[$nodeId])) {
            return;
        }
        // Remove incoming edges
        foreach ($this->adj as $src => $list) {
            $this->adj[$src] = array_values(array_filter(
                $list,
                fn(Edge $e) => $e->to !== $nodeId
            ));
        }
        // Remove outgoing edges and node entry
        unset($this->adj[$nodeId]);
        unset($this->nodes[$nodeId]);
    }

    public function clone(): Graph
    {
        $g = new self();
        foreach ($this->nodes as $n) {
            $g->addNode($n->label, $n->id);
        }
        foreach ($this->adj as $src => $list) {
            foreach ($list as $e) {
                $g->addEdge($e->from, $e->to, $e->label);
            }
        }
        $g->nextId = $this->nextId;
        return $g;
    }
}

/**
 * RewriteRule holds a pattern graph and a replacement graph.
 * Nodes whose label starts with '_' are considered interface nodes:
 * they are kept (not deleted) and serve as attachment points.
 */
final class RewriteRule
{
    public Graph $pattern;
    public Graph $replacement;

    public function __construct(Graph $pattern, Graph $replacement)
    {
        $this->pattern = $pattern;
        $this->replacement = $replacement;
    }

    /** @return bool true if pattern contains at least one interface node */
    public function hasInterface(): bool
    {
        foreach ($this->pattern->getNodes() as $n) {
            if (str_starts_with($n->label, '_')) {
                return true;
            }
        }
        return false;
    }
}

/**
 * GraphRewriter applies rewrite rules to a host graph.
 */
final class GraphRewriter
{
    /**
     * Attempt to apply a rule once. Returns true if a rewrite happened.
     */
    public function applyOnce(Graph $host, RewriteRule $rule): bool
    {
        $match = $this->findMatch($host, $rule->pattern);
        if ($match === null) {
            return false;
        }
        $this->applyMatch($host, $rule, $match);
        return true;
    }

    /**
     * Find a subgraph isomorphism from pattern to host.
     * Returns mapping patternNodeId => hostNodeId or null.
     */
    private function findMatch(Graph $host, Graph $pattern): ?array
    {
        $pNodes = array_values($pattern->getNodes());
        $hNodes = $host->getNodes();

        $mapping = [];
        $usedHost = [];

        $dfs = function (int $depth) use (&$dfs, $pNodes, $hNodes, &$mapping, &$usedHost, $pattern, $host): ?array {
            if ($depth === count($pNodes)) {
                // Verify edge consistency
                foreach ($pattern->getAllEdges() as $pe) {
                    $srcPat = $pe->from;
                    $dstPat = $pe->to;
                    $srcHost = $mapping[$srcPat];
                    $dstHost = $mapping[$dstPat];
                    $found = false;
                    foreach ($host->getOutgoing($srcHost) as $he) {
                        if ($he->to === $dstHost && $he->label === $pe->label) {
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) {
                        return null;
                    }
                }
                return $mapping;
            }

            $pNode = $pNodes[$depth];
            foreach ($hNodes as $hNode) {
                if (in_array($hNode->id, $usedHost, true)) {
                    continue;
                }
                // Labels must match unless pattern node is an interface (starts with '_')
                if (!str_starts_with($pNode->label, '_') && $pNode->label !== $hNode->label) {
                    continue;
                }
                $mapping[$pNode->id] = $hNode->id;
                $usedHost[] = $hNode->id;
                $result = $dfs($depth + 1);
                if ($result !== null) {
                    return $result;
                }
                array_pop($usedHost);
                unset($mapping[$pNode->id]);
            }
            return null;
        };

        return $dfs(0);
    }

    /**
     * Apply a successful match: delete non‑interface pattern nodes,
     * then insert replacement graph (renaming its non‑interface nodes).
     */
    private function applyMatch(Graph $host, RewriteRule $rule, array $match): void
    {
        // 1. Determine interface nodes (pattern nodes with '_' prefix)
        $interfaceMap = []; // patternId => hostId
        foreach ($rule->pattern->getNodes() as $pNode) {
            if (str_starts_with($pNode->label, '_')) {
                $interfaceMap[$pNode->id] = $match[$pNode->id];
            }
        }

        // 2. Remove all matched nodes that are NOT interface nodes
        foreach ($rule->pattern->getNodes() as $pNode) {
            if (!isset($interfaceMap[$pNode->id])) {
                $host->removeNode($match[$pNode->id]);
            }
        }

        // 3. Insert replacement nodes
        $newIdMap = []; // replacementNodeId => hostNodeId
        foreach ($rule->replacement->getNodes() as $rNode) {
            if (str_starts_with($rNode->label, '_')) {
                // Interface node: reuse existing host node
                // Find corresponding pattern interface node by label
                foreach ($rule->pattern->getNodes() as $pNode) {
                    if ($pNode->label === $rNode->label) {
                        $newIdMap[$rNode->id] = $interfaceMap[$pNode->id];
                        break;
                    }
                }
                continue;
            }
            $newNode = $host->addNode($rNode->label);
            $newIdMap[$rNode->id] = $newNode->id;
        }

        // 4. Insert replacement edges (translate ids)
        foreach ($rule->replacement->getAllEdges() as $rEdge) {
            $src = $newIdMap[$rEdge->from];
            $dst = $newIdMap[$rEdge->to];
            $host->addEdge($src, $dst, $rEdge->label);
        }
    }
}
