<?php
declare(strict_types=1);

class Vector3D
{
    public float $x;
    public float $y;
    public float $z;

    public function __construct(float $x, float $y, float $z)
    {
        $this->x = $x;
        $this->y = $y;
        $this->z = $z;
    }

    public function distanceSquared(Vector3D $other): float
    {
        $dx = $this->x - $other->x;
        $dy = $this->y - $other->y;
        $dz = $this->z - $other->z;
        return $dx * $dx + $dy * $dy + $dz * $dz;
    }
}

class Particle
{
    public int $id;
    public Vector3D $pos;

    public function __construct(int $id, Vector3D $pos)
    {
        $this->id = $id;
        $this->pos = $pos;
    }
}

class Cell
{
    public int $id;
    /** @var Particle[] */
    public array $particles = [];
    public Vector3D $min;
    public Vector3D $max;

    public function __construct(int $id, Vector3D $min, Vector3D $max)
    {
        $this->id = $id;
        $this->min = $min;
        $this->max = $max;
    }

    public function contains(Particle $p): bool
    {
        $x = $p->pos->x;
        $y = $p->pos->y;
        $z = $p->pos->z;
        return ($x >= $this->min->x && $x < $this->max->x) &&
               ($y >= $this->min->y && $y < $this->max->y) &&
               ($z >= $this->min->z && $z < $this->max->z);
    }

    public function addParticle(Particle $p): void
    {
        $this->particles[$p->id] = $p;
    }

    public function removeParticle(int $pid): void
    {
        unset($this->particles[$pid]);
    }

    public function particleCount(): int
    {
        return count($this->particles);
    }
}

class DomainDecomposition
{
    private float $boxSize;
    private int $cellsPerDim;
    private float $cellSize;
    private float $cutoff;
    /** @var Cell[] */
    private array $cells = [];

    public function __construct(float $boxSize, int $cellsPerDim, float $cutoff)
    {
        assert($boxSize > 0 && $cellsPerDim > 0 && $cutoff > 0);
        $this->boxSize = $boxSize;
        $this->cellsPerDim = $cellsPerDim;
        $this->cellSize = $boxSize / $cellsPerDim;
        $this->cutoff = $cutoff;
        $this->initializeCells();
    }

    private function initializeCells(): void
    {
        $id = 0;
        for ($ix = 0; $ix < $this->cellsPerDim; $ix++) {
            for ($iy = 0; $iy < $this->cellsPerDim; $iy++) {
                for ($iz = 0; $iz < $this->cellsPerDim; $iz++) {
                    $min = new Vector3D(
                        $ix * $this->cellSize,
                        $iy * $this->cellSize,
                        $iz * $this->cellSize
                    );
                    $max = new Vector3D(
                        ($ix + 1) * $this->cellSize,
                        ($iy + 1) * $this->cellSize,
                        ($iz + 1) * $this->cellSize
                    );
                    $this->cells[$id] = new Cell($id, $min, $max);
                    $id++;
                }
            }
        }
    }

    /** @param Particle[] $particles */
    public function assignParticles(array $particles): void
    {
        // Clear previous assignments
        foreach ($this->cells as $cell) {
            $cell->particles = [];
        }
        foreach ($particles as $p) {
            $cell = $this->findCellForParticle($p);
            $cell->addParticle($p);
        }
    }

    private function findCellForParticle(Particle $p): Cell
    {
        $ix = (int) floor($p->pos->x / $this->cellSize);
        $iy = (int) floor($p->pos->y / $this->cellSize);
        $iz = (int) floor($p->pos->z / $this->cellSize);
        // Clamp to valid range
        $ix = max(0, min($this->cellsPerDim - 1, $ix));
        $iy = max(0, min($this->cellsPerDim - 1, $iy));
        $iz = max(0, min($this->cellsPerDim - 1, $iz));
        $id = $ix * $this->cellsPerDim * $this->cellsPerDim + $iy * $this->cellsPerDim + $iz;
        return $this->cells[$id];
    }

    /**
     * Returns neighbor particle IDs within cutoff distance of $p (excluding $p itself).
     *
     * @return int[]
     */
    public function getNeighborList(Particle $p): array
    {
        $neighbors = [];
        $cell = $this->findCellForParticle($p);
        $neighborCells = $this->adjacentCells($cell);
        $cutoffSq = $this->cutoff * $this->cutoff;
        foreach ($neighborCells as $c) {
            foreach ($c->particles as $q) {
                if ($q->id === $p->id) {
                    continue;
                }
                if ($p->pos->distanceSquared($q->pos) <= $cutoffSq) {
                    $neighbors[] = $q->id;
                }
            }
        }
        return $neighbors;
    }

    /**
     * @return Cell[]
     */
    private function adjacentCells(Cell $cell): array
    {
        $result = [];
        $ix = (int) floor($cell->min->x / $this->cellSize);
        $iy = (int) floor($cell->min->y / $this->cellSize);
        $iz = (int) floor($cell->min->z / $this->cellSize);
        for ($dx = -1; $dx <= 1; $dx++) {
            for ($dy = -1; $dy <= 1; $dy++) {
                for ($dz = -1; $dz <= 1; $dz++) {
                    $nx = $ix + $dx;
                    $ny = $iy + $dy;
                    $nz = $iz + $dz;
                    if ($nx < 0 || $ny < 0 || $nz < 0 ||
                        $nx >= $this->cellsPerDim ||
                        $ny >= $this->cellsPerDim ||
                        $nz >= $this->cellsPerDim) {
                        continue;
                    }
                    $nid = $nx * $this->cellsPerDim * $this->cellsPerDim + $ny * $this->cellsPerDim + $nz;
                    $result[] = $this->cells[$nid];
                }
            }
        }
        return $result;
    }

    /** @return Cell[] */
    public function getCells(): array
    {
        return $this->cells;
    }

    public function getCellSize(): float
    {
        return $this->cellSize;
    }
}

class LoadBalancer
{
    /**
     * Simple load balancing: move particles from cells whose count exceeds avg+1
     * to neighboring cells with count below avg.
     *
     * @param DomainDecomposition $dd
     * @return void
     */
    public function rebalance(DomainDecomposition $dd): void
    {
        $cells = $dd->getCells();
        $total = 0;
        foreach ($cells as $c) {
            $total += $c->particleCount();
        }
        $avg = (int) floor($total / count($cells));
        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($cells as $c) {
                if ($c->particleCount() <= $avg + 1) {
                    continue;
                }
                // Find neighbor with load < avg
                foreach ($this->adjacentCells($dd, $c) as $n) {
                    if ($n->particleCount() >= $avg) {
                        continue;
                    }
                    // Move one particle
                    $pid = array_key_first($c->particles);
                    $particle = $c->particles[$pid];
                    $c->removeParticle($pid);
                    $n->addParticle($particle);
                    $changed = true;
                    break 2; // restart outer loop after a move
                }
            }
        }
    }

    /**
     * @return Cell[]
     */
    private function adjacentCells(DomainDecomposition $dd, Cell $cell): array
    {
        // Reuse internal logic via reflection (avoid exposing protected method)
        $ref = new ReflectionClass($dd);
        $method = $ref->getMethod('adjacentCells');
        $method->setAccessible(true);
        /** @var Cell[] $neighbors */
        $neighbors = $method->invokeArgs($dd, [$cell]);
        return $neighbors;
    }
}
