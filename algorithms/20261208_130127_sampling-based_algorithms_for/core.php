<?php
declare(strict_types=1);

/**
 * 2‑D point with Euclidean utilities.
 */
final class Point
{
    public float $x;
    public float $y;

    public function __construct(float $x, float $y)
    {
        $this->x = $x;
        $this->y = $y;
    }

    public function distance(Point $other): float
    {
        $dx = $this->x - $other->x;
        $dy = $this->y - $other->y;
        return sqrt($dx * $dx + $dy * $dy);
    }
}

/**
 * Tree node used by RRT*.
 */
final class Node
{
    public Point $point;
    public ?Node $parent;
    /** @var Node[] */
    public array $children = [];
    public float $cost; // cost from start to this node

    public function __construct(Point $point, ?Node $parent = null, float $cost = 0.0)
    {
        $this->point  = $point;
        $this->parent = $parent;
        $this->cost   = $cost;
    }
}

/**
 * Axis‑aligned rectangular obstacle.
 */
final class RectangleObstacle
{
    public float $xmin;
    public float $ymin;
    public float $xmax;
    public float $ymax;

    public function __construct(float $xmin, float $ymin, float $xmax, float $ymax)
    {
        $this->xmin = $xmin;
        $this->ymin = $ymin;
        $this->xmax = $xmax;
        $this->ymax = $ymax;
    }

    public function contains(Point $p): bool
    {
        return $p->x >= $this->xmin && $p->x <= $this->xmax &&
               $p->y >= $this->ymin && $p->y <= $this->ymax;
    }

    /**
     * Liang‑Barsky line clipping test – returns true if segment AB intersects the rectangle.
     */
    public function intersectsSegment(Point $a, Point $b): bool
    {
        $dx = $b->x - $a->x;
        $dy = $b->y - $a->y;
        $p = [-$dx, $dx, -$dy, $dy];
        $q = [$a->x - $this->xmin, $this->xmax - $a->x, $a->y - $this->ymin, $this->ymax - $a->y];
        $u1 = 0.0;
        $u2 = 1.0;
        for ($i = 0; $i < 4; $i++) {
            if ($p[$i] == 0.0) {
                if ($q[$i] < 0.0) {
                    return false;
                }
                continue;
            }
            $t = $q[$i] / $p[$i];
            if ($p[$i] < 0.0) {
                if ($t > $u2) {
                    return false;
                }
                if ($t > $u1) {
                    $u1 = $t;
                }
            } else {
                if ($t < $u1) {
                    return false;
                }
                if ($t < $u2) {
                    $u2 = $t;
                }
            }
        }
        return $u1 < $u2;
    }
}

/**
 * Configuration space with rectangular bounds and obstacles.
 */
final class Space
{
    public float $xmin;
    public float $ymin;
    public float $xmax;
    public float $ymax;
    /** @var RectangleObstacle[] */
    public array $obstacles = [];

    public function __construct(float $xmin, float $ymin, float $xmax, float $ymax, array $obstacles = [])
    {
        $this->xmin = $xmin;
        $this->ymin = $ymin;
        $this->xmax = $xmax;
        $this->ymax = $ymax;
        $this->obstacles = $obstacles;
    }

    public function isFree(Point $p): bool
    {
        if ($p->x < $this->xmin || $p->x > $this->xmax ||
            $p->y < $this->ymin || $p->y > $this->ymax) {
            return false;
        }
        foreach ($this->obstacles as $obs) {
            if ($obs->contains($p)) {
                return false;
            }
        }
        return true;
    }

    public function isSegmentFree(Point $a, Point $b): bool
    {
        foreach ($this->obstacles as $obs) {
            if ($obs->intersectsSegment($a, $b)) {
                return false;
            }
        }
        return true;
    }
}

/**
 * RRT* planner for 2‑D Euclidean spaces.
 */
final class RRTStar
{
    private Space $space;
    private float $stepSize;
    private int $maxIter;
    private int $goalSampleRate; // 0‑100 (%)
    /** @var Node[] */
    private array $nodes = [];

    public function __construct(Space $space, float $stepSize = 1.0, int $maxIter = 500, int $goalSampleRate = 10)
    {
        $this->space          = $space;
        $this->stepSize       = $stepSize;
        $this->maxIter        = $maxIter;
        $this->goalSampleRate = $goalSampleRate;
    }

    private function sample(Point $goal): Point
    {
        $rand = random_int(0, 99);
        if ($rand < $this->goalSampleRate) {
            return $goal;
        }
        $x = $this->space->xmin + mt_rand() / mt_getrandmax() * ($this->space->xmax - $this->space->xmin);
        $y = $this->space->ymin + mt_rand() / mt_getrandmax() * ($this->space->ymax - $this->space->ymin);
        return new Point($x, $y);
    }

    private function nearest(Point $p): Node
    {
        $bestNode = $this->nodes[0];
        $bestDist = $bestNode->point->distance($p);
        foreach ($this->nodes as $node) {
            $d = $node->point->distance($p);
            if ($d < $bestDist) {
                $bestDist = $d;
                $bestNode = $node;
            }
        }
        return $bestNode;
    }

    private function steer(Point $from, Point $to): Point
    {
        $dist = $from->distance($to);
        if ($dist <= $this->stepSize) {
            return $to;
        }
        $theta = atan2($to->y - $from->y, $to->x - $from->x);
        $newX = $from->x + $this->stepSize * cos($theta);
        $newY = $from->y + $this->stepSize * sin($theta);
        return new Point($newX, $newY);
    }

    /**
     * Returns nodes within a radius of the new node.
     */
    private function near(Node $newNode, float $radius): array
    {
        $near = [];
        foreach ($this->nodes as $node) {
            if ($node->point->distance($newNode->point) <= $radius) {
                $near[] = $node;
            }
        }
        return $near;
    }

    /**
     * Reconstructs the path from goal node to start.
     *
     * @return Point[]
     */
    private function reconstructPath(Node $goalNode): array
    {
        $path = [];
        $cur  = $goalNode;
        while ($cur !== null) {
            $path[] = $cur->point;
            $cur    = $cur->parent;
        }
        return array_reverse($path);
    }

    /**
     * Main planning routine.
     *
     * @return Point[] Empty array if no path found.
     */
    public function plan(Point $start, Point $goal): array
    {
        if (!$this->space->isFree($start) || !$this->space->isFree($goal)) {
            return [];
        }

        $this->nodes = [];
        $startNode   = new Node($start, null, 0.0);
        $this->nodes[] = $startNode;
        $goalNode    = null;

        $radius = $this->stepSize * 2.0; // simple fixed radius

        for ($i = 0; $i < $this->maxIter; $i++) {
            $randPoint = $this->sample($goal);
            $nearest   = $this->nearest($randPoint);
            $newPoint  = $this->steer($nearest->point, $randPoint);

            if (!$this->space->isFree($newPoint) ||
                !$this->space->isSegmentFree($nearest->point, $newPoint)) {
                continue;
            }

            $newNode = new Node($newPoint, $nearest, $nearest->cost + $nearest->point->distance($newPoint));
            $this->nodes[] = $newNode;
            $nearest->children[] = $newNode;

            // Rewire with nearby nodes
            $nearNodes = $this->near($newNode, $radius);
            foreach ($nearNodes as $nearNode) {
                if ($nearNode === $nearest) {
                    continue;
                }
                $potentialCost = $newNode->cost + $newNode->point->distance($nearNode->point);
                if ($potentialCost < $nearNode->cost &&
                    $this->space->isSegmentFree($newNode->point, $nearNode->point)) {
                    // Rewire
                    if ($nearNode->parent !== null) {
                        $idx = array_search($nearNode, $nearNode->parent->children, true);
                        if ($idx !== false) {
                            unset($nearNode->parent->children[$idx]);
                        }
                    }
                    $nearNode->parent = $newNode;
                    $nearNode->cost   = $potentialCost;
                    $newNode->children[] = $nearNode;
                }
            }

            // Attempt to connect to goal
            if ($newNode->point->distance($goal) <= $this->stepSize &&
                $this->space->isSegmentFree($newNode->point, $goal)) {
                $goalNode = new Node($goal, $newNode, $newNode->cost + $newNode->point->distance($goal));
                $this->nodes[] = $goalNode;
                $newNode->children[] = $goalNode;
                break; // early exit – a feasible path is found
            }
        }

        if ($goalNode === null) {
            return []; // failed to connect
        }
        return $this->reconstructPath($goalNode);
    }
}
