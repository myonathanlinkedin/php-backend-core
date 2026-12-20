<?php
declare(strict_types=1);

class Edge
{
    public int $u;
    public int $v;
    public float $weight;

    public function __construct(int $u, int $v, float $weight = 1.0)
    {
        if ($u === $v) {
            throw new InvalidArgumentException('Self‑loops are not allowed.');
        }
        $this->u = $u;
        $this->v = $v;
        $this->weight = $weight;
    }
}

class Graph
{
    /** @var int Number of vertices (0‑based indexing) */
    public int $vertexCount;

    /** @var Edge[] */
    public array $edges = [];

    /**
     * @param int $vertexCount Number of vertices, must be non‑negative.
     */
    public function __construct(int $vertexCount)
    {
        if ($vertexCount < 0) {
            throw new InvalidArgumentException('Vertex count cannot be negative.');
        }
        $this->vertexCount = $vertexCount;
    }

    /**
     * Adds an undirected edge.
     *
     * @param Edge $edge
     */
    public function addEdge(Edge $edge): void
    {
        if ($edge->u < 0 || $edge->u >= $this->vertexCount ||
            $edge->v < 0 || $edge->v >= $this->vertexCount) {
            throw new OutOfBoundsException('Edge vertices out of range.');
        }
        $this->edges[] = $edge;
    }
}

/**
 * Result of a cut computation.
 */
class CutResult
{
    /** @var bool[] Assignment of each vertex to side A (true) or side B (false) */
    public array $assignment;

    /** @var float Total weight of edges crossing the cut */
    public float $value;

    /**
     * @param bool[] $assignment
     * @param float $value
     */
    public function __construct(array $assignment, float $value)
    {
        $this->assignment = $assignment;
        $this->value = $value;
    }
}
