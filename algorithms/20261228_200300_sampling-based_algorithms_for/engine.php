<?php

/**
 * Core implementation of the RRT* algorithm.
 */

require_once 'types.php';

final class RRTStar
{
    private Environment $env;
    private int $maxIterations;
    private float $stepSize;
    private float $goalSampleRate; // 0.0 to 1.0
    private float $searchRadius;
    /** @var NodeInterface[] */
    private array $nodes = [];

    public function __construct(
        Environment $env,
        int $maxIterations = 5000,
        float $stepSize = 1.0,
        float $goalSampleRate = 0.05,
        float $searchRadius = 2.0
    ) {
        if ($maxIterations <= 0) {
            throw new InvalidArgumentException('maxIterations must be positive.');
        }
        if ($stepSize <= 0) {
            throw new InvalidArgumentException('stepSize must be positive.');
        }
        if ($goalSampleRate < 0 || $goalSampleRate > 1) {
            throw new InvalidArgumentException('goalSampleRate must be between 0 and 1.');
        }
        if ($searchRadius <= 0) {
            throw new InvalidArgumentException('searchRadius must be positive.');
        }

        $this->env = $env;
        $this->maxIterations = $maxIterations;
        $this->stepSize = $stepSize;
        $this->goalSampleRate = $goalSampleRate;
        $this->searchRadius = $searchRadius;

        $this->nodes[] = $env->getStart();
    }

    /**
     * Executes the RRT* planning algorithm.
     *
     * @return NodeInterface[]|null Returns the path as an array of nodes from start to goal, or null if no path found.
     */
    public function plan(): ?array
    {
        for ($i = 0; $i < $this->maxIterations; $i++) {
            $sample = $this->sample();
            $nearest = $this->nearestNeighbor($sample);
            $newNode = $this->steer($nearest, $sample);

            if ($newNode === null) {
                continue;
            }

            $neighbors = $this->nearbyNodes($newNode);
            $bestParent = $nearest;
            $bestCost = $nearest->getCost() + $this->distance($nearest, $newNode);

            foreach ($neighbors as $neighbor) {
                if ($this->env->isCollisionFree($neighbor, $newNode)) {
                    $cost = $neighbor->getCost() + $this->distance($neighbor, $newNode);
                    if ($cost < $bestCost) {
                        $bestParent = $neighbor;
                        $bestCost = $cost;
                    }
                }
            }

            $newNode->setParent($bestParent);
            $newNode->setCost($bestCost);
            $this->nodes[] = $newNode;

            // Rewire
            foreach ($neighbors as $neighbor) {
                if ($neighbor === $bestParent) {
                    continue;
                }
                if ($this->env->isCollisionFree($newNode, $neighbor)) {
                    $costThroughNew = $newNode->getCost() + $this->distance($newNode, $neighbor);
                    if ($costThroughNew < $neighbor->getCost()) {
                        $neighbor->setParent($newNode);
                        $neighbor->setCost($costThroughNew);
                    }
                }
            }

            // Check if goal can be connected
            if ($this->distance($newNode, $this->env->getGoal()) <= $this->stepSize &&
                $this->env->isCollisionFree($newNode, $this->env->getGoal())) {
                $goalNode = new Node(
                    $this->env->getGoal()->getX(),
                    $this->env->getGoal()->getY()
                );
                $goalNode->setParent($newNode);
                $goalNode->setCost($newNode->getCost() + $this->distance($newNode, $goalNode));
                $this->nodes[] = $goalNode;
                return $this->extractPath($goalNode);
            }
        }

        // No path found
        return null;
    }

    private function sample(): NodeInterface
    {
        if (mt_rand() / mt_getrandmax() < $this->goalSampleRate) {
            return $this->env->getGoal();
        }

        $x = mt_rand() / mt_getrandmax() * $this->env->getWidth();
        $y = mt_rand() / mt_getrandmax() * $this->env->getHeight();
        return new Node($x, $y);
    }

    private function nearestNeighbor(NodeInterface $sample): NodeInterface
    {
        $nearest = $this->nodes[0];
        $minDist = $this->distance($nearest, $sample);

        foreach ($this->nodes as $node) {
            $dist = $this->distance($node, $sample);
            if ($dist < $minDist) {
                $minDist = $dist;
                $nearest = $node;
            }
        }

        return $nearest;
    }

    private function steer(NodeInterface $from, NodeInterface $to): ?NodeInterface
    {
        $dist = $this->distance($from, $to);
        if ($dist <= $this->stepSize) {
            if ($this->env->isCollisionFree($from, $to)) {
                return $to;
            }
            return null;
        }

        $theta = atan2($to->getY() - $from->getY(), $to->getX() - $from->getX());
        $newX = $from->getX() + $this->stepSize * cos($theta);
        $newY = $from->getY() + $this->stepSize * sin($theta);
        $newNode = new Node($newX, $newY);

        if ($this->env->isCollisionFree($from, $newNode)) {
            return $newNode;
        }

        return null;
    }

    private function nearbyNodes(NodeInterface $node): array
    {
        $neighbors = [];
        foreach ($this->nodes as $other) {
            if ($this->distance($node, $other) <= $this->searchRadius) {
                $neighbors[] = $other;
            }
        }
        return $neighbors;
    }

    private function extractPath(NodeInterface $goalNode): array
    {
        $path = [];
        $current = $goalNode;
        while ($current !== null) {
            $path[] = $current;
            $current = $current->getParent();
        }
        return array_reverse($path);
    }

    private function distance(NodeInterface $a, NodeInterface $b): float
    {
        $dx = $a->getX() - $b->getX();
        $dy = $a->getY() - $b->getY();
        return sqrt($dx * $dx + $dy * $dy);
    }
}
