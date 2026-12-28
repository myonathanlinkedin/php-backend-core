<?php

/**
 * Domain models for RRT* motion planning.
 */

interface NodeInterface
{
    public function getX(): float;
    public function getY(): float;
    public function getParent(): ?NodeInterface;
    public function getCost(): float;
    public function setParent(?NodeInterface $parent): void;
    public function setCost(float $cost): void;
}

final class Node implements NodeInterface
{
    private float $x;
    private float $y;
    private ?NodeInterface $parent = null;
    private float $cost = 0.0;

    public function __construct(float $x, float $y)
    {
        $this->x = $x;
        $this->y = $y;
    }

    public function getX(): float
    {
        return $this->x;
    }

    public function getY(): float
    {
        return $this->y;
    }

    public function getParent(): ?NodeInterface
    {
        return $this->parent;
    }

    public function getCost(): float
    {
        return $this->cost;
    }

    public function setParent(?NodeInterface $parent): void
    {
        $this->parent = $parent;
    }

    public function setCost(float $cost): void
    {
        $this->cost = $cost;
    }
}

final class Obstacle
{
    private float $minX;
    private float $minY;
    private float $maxX;
    private float $maxY;

    public function __construct(float $minX, float $minY, float $maxX, float $maxY)
    {
        if ($minX >= $maxX || $minY >= $maxY) {
            throw new InvalidArgumentException('Invalid obstacle coordinates.');
        }
        $this->minX = $minX;
        $this->minY = $minY;
        $this->maxX = $maxX;
        $this->maxY = $maxY;
    }

    public function contains(float $x, float $y): bool
    {
        return ($x >= $this->minX && $x <= $this->maxX &&
                $y >= $this->minY && $y <= $this->maxY);
    }

    public function intersectsSegment(float $x1, float $y1, float $x2, float $y2): bool
    {
        // If either endpoint is inside the rectangle, intersection occurs.
        if ($this->contains($x1, $y1) || $this->contains($x2, $y2)) {
            return true;
        }

        // Check intersection with each side of the rectangle.
        $rectLines = [
            [$this->minX, $this->minY, $this->maxX, $this->minY], // bottom
            [$this->maxX, $this->minY, $this->maxX, $this->maxY], // right
            [$this->maxX, $this->maxY, $this->minX, $this->maxY], // top
            [$this->minX, $this->maxY, $this->minX, $this->minY], // left
        ];

        foreach ($rectLines as [$rx1, $ry1, $rx2, $ry2]) {
            if (self::segmentsIntersect($x1, $y1, $x2, $y2, $rx1, $ry1, $rx2, $ry2)) {
                return true;
            }
        }

        return false;
    }

    private static function segmentsIntersect(
        float $x1, float $y1, float $x2, float $y2,
        float $x3, float $y3, float $x4, float $y4
    ): bool {
        // Helper function to compute orientation
        $orient = function (float $ax, float $ay, float $bx, float $by, float $cx, float $cy): float {
            return ($by - $ay) * ($cx - $bx) - ($bx - $ax) * ($cy - $by);
        };

        $o1 = $orient($x1, $y1, $x2, $y2, $x3, $y3);
        $o2 = $orient($x1, $y1, $x2, $y2, $x4, $y4);
        $o3 = $orient($x3, $y3, $x4, $y4, $x1, $y1);
        $o4 = $orient($x3, $y3, $x4, $y4, $x2, $y2);

        if (($o1 == 0 && self::onSegment($x1, $y1, $x3, $y3, $x2, $y2)) ||
            ($o2 == 0 && self::onSegment($x1, $y1, $x4, $y4, $x2, $y2)) ||
            ($o3 == 0 && self::onSegment($x3, $y3, $x1, $y1, $x4, $y4)) ||
            ($o4 == 0 && self::onSegment($x3, $y3, $x2, $y2, $x4, $y4))) {
            return true;
        }

        return ($o1 > 0) !== ($o2 > 0) && ($o3 > 0) !== ($o4 > 0);
    }

    private static function onSegment(float $x1, float $y1, float $x2, float $y2, float $x3, float $y3): bool
    {
        return ($x2 >= min($x1, $x3) && $x2 <= max($x1, $x3) &&
                $y2 >= min($y1, $y3) && $y2 <= max($y1, $y3));
    }
}

final class Environment
{
    private float $width;
    private float $height;
    /** @var Obstacle[] */
    private array $obstacles = [];
    private NodeInterface $start;
    private NodeInterface $goal;

    public function __construct(
        float $width,
        float $height,
        array $obstacles,
        NodeInterface $start,
        NodeInterface $goal
    ) {
        if ($width <= 0 || $height <= 0) {
            throw new InvalidArgumentException('Environment dimensions must be positive.');
        }
        $this->width = $width;
        $this->height = $height;
        $this->obstacles = $obstacles;
        $this->start = $start;
        $this->goal = $goal;

        if ($this->isInObstacle($start)) {
            throw new InvalidArgumentException('Start position is inside an obstacle.');
        }
        if ($this->isInObstacle($goal)) {
            throw new InvalidArgumentException('Goal position is inside an obstacle.');
        }
    }

    public function getWidth(): float
    {
        return $this->width;
    }

    public function getHeight(): float
    {
        return $this->height;
    }

    /** @return Obstacle[] */
    public function getObstacles(): array
    {
        return $this->obstacles;
    }

    public function getStart(): NodeInterface
    {
        return $this->start;
    }

    public function getGoal(): NodeInterface
    {
        return $this->goal;
    }

    public function isInObstacle(NodeInterface $node): bool
    {
        foreach ($this->obstacles as $obstacle) {
            if ($obstacle->contains($node->getX(), $node->getY())) {
                return true;
            }
        }
        return false;
    }

    public function isCollisionFree(NodeInterface $from, NodeInterface $to): bool
    {
        foreach ($this->obstacles as $obstacle) {
            if ($obstacle->intersectsSegment(
                $from->getX(),
                $from->getY(),
                $to->getX(),
                $to->getY()
            )) {
                return false;
            }
        }
        return true;
    }
}
