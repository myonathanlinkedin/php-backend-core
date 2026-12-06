<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

use ParallelScaling\Task;
use ParallelScaling\Scheduler;

// Configure assertions to abort on failure.
assert_options(ASSERT_BAIL, 1);
assert_options(ASSERT_WARNING, 0);
assert_options(ASSERT_CALLBACK, static function (int $file, int $line, string $code, string $desc = null) {
    throw new \AssertionError("Assertion failed at $file:$line - $code");
});

/**
 * Helper to run a single test case.
 */
function runTest(string $name, callable $fn): void
{
    try {
        $fn();
        echo "[PASS] $name\n";
    } catch (\Throwable $e) {
        echo "[FAIL] $name - " . $e->getMessage() . "\n";
        exit(1);
    }
}

/* ---------- Unit Tests ---------- */

runTest('Basic feasibility', function () {
    $task = new Task(100.0); // 100 work units
    $scheduler = new Scheduler();

    // Deadline generous, energy budget generous => 1 worker should work.
    $workers = $scheduler->findOptimalWorkers($task, 200.0, 200.0);
    assert($workers === 1);
});

runTest('Tight deadline forces parallelism', function () {
    $task = new Task(100.0);
    $scheduler = new Scheduler();

    // Deadline forces at least 4 workers (approx).
    $workers = $scheduler->findOptimalWorkers($task, 30.0, 200.0);
    assert($workers >= 4);
});

runTest('Energy budget limits parallelism', function () {
    $task = new Task(100.0);
    $scheduler = new Scheduler();

    // Very low energy budget forces minimal workers.
    $workers = $scheduler->findOptimalWorkers($task, 200.0, 80.0);
    // Energy with 1 worker = 100 * (1 + 0.5) = 150 > 80, so infeasible.
    // With many workers energy decreases, but we cap at MAX_WORKERS.
    // Compute manually: energy(64) = 100 * (1 + 0.5/64) ≈ 100.78 > 80, still infeasible.
    // Hence result should be -1.
    assert($workers === -1);
});

runTest('Impossible constraints return -1', function () {
    $task = new Task(10.0);
    $scheduler = new Scheduler();

    // Deadline too short, even with max workers cannot meet.
    $workers = $scheduler->findOptimalWorkers($task, 0.01, 1000.0);
    assert($workers === -1);
});

runTest('Monotonicity of time with workers', function () {
    $task = new Task(50.0);
    $scheduler = new Scheduler();

    $prevTime = INF;
    for ($w = 1; $w <= 32; $w++) {
        [$time, $energy] = $scheduler->evaluate($task, $w);
        assert($time <= $prevTime); // time should not increase with more workers
        $prevTime = $time;
    }
});

runTest('Energy decreases with more workers (asymptotically)', function () {
    $task = new Task(50.0);
    $scheduler = new Scheduler();

    $prevEnergy = INF;
    for ($w = 1; $w <= 32; $w++) {
        [$time, $energy] = $scheduler->evaluate($task, $w);
        assert($energy <= $prevEnergy);
        $prevEnergy = $energy;
    }
});

/* ---------- Simple Benchmark ---------- */
runTest('Benchmark: random tasks', function () {
    $scheduler = new Scheduler();
    $rng = mt_rand();

    for ($i = 0; $i < 1000; $i++) {
        $workload = mt_rand(1, 1000) / 10.0; // 0.1 .. 100.0
        $deadline = mt_rand(5, 500) / 10.0; // 0.5 .. 50.0
        $budget   = mt_rand(10, 2000) / 10.0; // 1.0 .. 200.0

        $task = new Task($workload);
        $workers = $scheduler->findOptimalWorkers($task, $deadline, $budget);
        // Verify that returned workers (if any) satisfy constraints.
        if ($workers !== -1) {
            [$time, $energy] = $scheduler->evaluate($task, $workers);
            assert($time <= $deadline + 1e-9);
            assert($energy <= $budget + 1e-9);
        } else {
            // Exhaustive check that no worker count up to MAX_WORKERS satisfies constraints.
            $feasible = false;
            for ($w = 1; $w <= Scheduler::MAX_WORKERS; $w++) {
                [$time, $energy] = $scheduler->evaluate($task, $w);
                if ($time <= $deadline && $energy <= $budget) {
                    $feasible = true;
                    break;
                }
            }
            assert($feasible === false);
        }
    }
});

echo "All tests passed.\n";

// End of main.php
