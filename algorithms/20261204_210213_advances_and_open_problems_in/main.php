<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

// Enable strict assertions.
assert_options(ASSERT_ACTIVE, 1);
assert_options(ASSERT_BAIL, 1);
assert_options(ASSERT_WARNING, 0);

/**
 * Helper to compare two numeric vectors within a tolerance.
 *
 * @param array<int, float> $a
 * @param array<int, float> $b
 * @param float $eps
 *
 * @return bool
 */
function vectorsEqual(array $a, array $b, float $eps = 1e-9): bool
{
    if (count($a) !== count($b)) {
        return false;
    }
    foreach ($a as $idx => $val) {
        if (!isset($b[$idx])) {
            return false;
        }
        if (abs($val - $b[$idx]) > $eps) {
            return false;
        }
    }
    return true;
}

/* ---------- Unit Test 1: Single Round Weighted Average ---------- */
{
    $initial = new Model([0.0, 0.0]);
    $clientA = new Client(10, [1.0, 0.0]); // delta pushes first param up.
    $clientB = new Client(30, [0.0, 2.0]); // delta pushes second param up.

    $server = new Server($initial, [$clientA, $clientB]);
    $server->runRound(localEpochs: 1, learningRate: 0.1);

    $expectedA = [0.0 - 0.1 * 1 * 1.0, 0.0]; // [-0.1, 0.0]
    $expectedB = [0.0, 0.0 - 0.1 * 1 * 2.0]; // [0.0, -0.2]

    // Weighted average: (10/40)*expectedA + (30/40)*expectedB
    $expectedGlobal = [
        (10 / 40) * $expectedA[0] + (30 / 40) * $expectedB[0],
        (10 / 40) * $expectedA[1] + (30 / 40) * $expectedB[1],
    ];

    $actual = $server->getGlobalModel()->getParameters();
    assert(vectorsEqual($actual, $expectedGlobal), 'Test 1 failed: single round aggregation incorrect.');
}

/* ---------- Unit Test 2: Multiple Rounds Convergence ---------- */
{
    $initial = new Model([5.0, -3.0]);
    $clientC = new Client(5, [0.5, -0.5]);
    $clientD = new Client(15, [-0.2, 0.2]);

    $server = new Server($initial, [$clientC, $clientD]);

    // Run 5 rounds with modest learning rate.
    for ($i = 0; $i < 5; $i++) {
        $server->runRound(localEpochs: 2, learningRate: 0.05);
    }

    // Compute expected result analytically:
    // Each round: w_new = weighted_average( w - lr*epochs*delta )
    // Because the update is linear, after k rounds:
    // w_k = w_0 - k * lr * epochs * weighted_average(delta)
    $weightedDelta = [
        (5 / 20) * 0.5 + (15 / 20) * (-0.2),   // first dimension
        (5 / 20) * (-0.5) + (15 / 20) * 0.2,  // second dimension
    ];
    $k = 5;
    $lr = 0.05;
    $epochs = 2;
    $expected = [
        5.0 - $k * $lr * $epochs * $weightedDelta[0],
        -3.0 - $k * $lr * $epochs * $weightedDelta[1],
    ];

    $actual = $server->getGlobalModel()->getParameters();
    assert(vectorsEqual($actual, $expected, 1e-8), 'Test 2 failed: multi‑round convergence incorrect.');
}

/* ---------- Unit Test 3: Edge Cases ---------- */
{
    // Case A: No clients.
    $initial = new Model([1.0, 2.0, 3.0]);
    $server = new Server($initial, []);
    $server->runRound(localEpochs: 1, learningRate: 0.1);
    $actual = $server->getGlobalModel()->getParameters();
    assert(vectorsEqual($actual, [1.0, 2.0, 3.0]), 'Test 3A failed: server with zero clients altered model.');

    // Case B: Clients with zero samples should be ignored.
    $clientZero = new Client(0, [10.0, 10.0]);
    $clientNormal = new Client(10, [1.0, -1.0]);
    $server = new Server(new Model([0.0, 0.0]), [$clientZero, $clientNormal]);
    $server->runRound(localEpochs: 1, learningRate: 0.2);
    $expected = [
        0.0 - 0.2 * 1 * 1.0, // -0.2
        0.0 - 0.2 * 1 * (-1.0), // +0.2
    ];
    $actual = $server->getGlobalModel()->getParameters();
    assert(vectorsEqual($actual, $expected), 'Test 3B failed: zero‑sample client affected aggregation.');
}

/* ---------- Benchmark (optional, not part of assertions) ---------- */
{
    $initial = new Model(array_fill(0, 100, 0.0));
    $clients = [];
    for ($i = 0; $i < 50; $i++) {
        // Random but deterministic deltas using a simple formula.
        $delta = [];
        for ($j = 0; $j < 100; $j++) {
            $delta[$j] = sin($i + $j);
        }
        $clients[] = new Client(100 + $i, $delta);
    }
    $server = new Server($initial, $clients);
    $start = microtime(true);
    $rounds = 10;
    for ($r = 0; $r < $rounds; $r++) {
        $server->runRound(localEpochs: 1, learningRate: 0.01);
    }
    $elapsed = microtime(true) - $start;
    // Simple sanity check: execution time must be reasonable (< 2 seconds).
    assert($elapsed < 2.0, 'Benchmark exceeded time limit.');
}

// If execution reaches this point, all tests passed.
echo "All federated learning unit tests passed.\n";
