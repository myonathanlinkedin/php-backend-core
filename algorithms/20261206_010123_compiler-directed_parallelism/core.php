<?php
declare(strict_types=1);

namespace ParallelScaling;

/**
 * Interface representing a computational task.
 */
interface TaskInterface
{
    /**
     * Returns the amount of work to be processed (abstract work units).
     */
    public function getWorkload(): float;
}

/**
 * Simple immutable task implementation.
 */
final class Task implements TaskInterface
{
    private float $workload;

    public function __construct(float $workload)
    {
        if ($workload <= 0.0) {
            throw new \InvalidArgumentException('Workload must be positive.');
        }
        $this->workload = $workload;
    }

    public function getWorkload(): float
    {
        return $this->workload;
    }
}

/**
 * Energy consumption model.
 *
 * Energy = workload * (1 + α / workers)
 * α is a constant that captures static power overhead.
 */
final class EnergyModel
{
    private const ALPHA = 0.5;

    public static function compute(int $workers, float $workload): float
    {
        if ($workers <= 0) {
            throw new \InvalidArgumentException('Workers must be positive.');
        }
        return $workload * (1.0 + self::ALPHA / $workers);
    }
}

/**
 * Performance (execution time) model.
 *
 * Time = workload / workers + β * log₂(workers)
 * β is a constant representing parallel overhead per worker.
 */
final class PerformanceModel
{
    private const BETA = 0.1;

    public static function compute(int $workers, float $workload): float
    {
        if ($workers <= 0) {
            throw new \InvalidArgumentException('Workers must be positive.');
        }
        $parallelTime = $workload / $workers;
        $overhead = self::BETA * \log($workers, 2);
        return $parallelTime + $overhead;
    }
}

/**
 * Scheduler that decides the number of parallel workers respecting
 * a deadline (maximum allowed execution time) and an energy budget.
 *
 * The algorithm searches the smallest worker count that satisfies both
 * constraints. If none exists within the allowed range, -1 is returned.
 */
final class Scheduler
{
    /** Maximum workers the scheduler will consider. */
    private const MAX_WORKERS = 64;

    /**
     * Finds the optimal worker count.
     *
     * @return int Number of workers (>=1) or -1 if infeasible.
     */
    public function findOptimalWorkers(
        TaskInterface $task,
        float $deadline,
        float $energyBudget
    ): int {
        if ($deadline <= 0.0) {
            throw new \InvalidArgumentException('Deadline must be positive.');
        }
        if ($energyBudget <= 0.0) {
            throw new \InvalidArgumentException('Energy budget must be positive.');
        }

        $workload = $task->getWorkload();

        // Iterate from 1 up to MAX_WORKERS, returning the first feasible count.
        for ($w = 1; $w <= self::MAX_WORKERS; $w++) {
            $time   = PerformanceModel::compute($w, $workload);
            $energy = EnergyModel::compute($w, $workload);

            if ($time <= $deadline && $energy <= $energyBudget) {
                return $w;
            }
        }

        // No feasible configuration found.
        return -1;
    }

    /**
     * Returns the pair (time, energy) for a given worker count.
     *
     * @return array{float,float} [time, energy]
     */
    public function evaluate(
        TaskInterface $task,
        int $workers
    ): array {
        $workload = $task->getWorkload();
        $time   = PerformanceModel::compute($workers, $workload);
        $energy = EnergyModel::compute($workers, $workload);
        return [$time, $energy];
    }
}

// End of core.php
