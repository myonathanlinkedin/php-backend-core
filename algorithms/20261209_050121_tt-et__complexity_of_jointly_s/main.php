<?php
declare(strict_types=1);

require_once __DIR__ . '/engine.php';

// Helper to pretty‑print a schedule (used only for debugging, not in assertions).
function printSchedule(array $schedule): void
{
    foreach ($schedule as $slot => $jobId) {
        $display = $jobId === null ? '_' : (string)$jobId;
        echo sprintf("%2d:%s ", $slot, $display);
    }
    echo PHP_EOL;
}

// ---------------------------------------------------------------------
// Unit Tests
// ---------------------------------------------------------------------

$scheduler = new Scheduler();

/**
 * Test 1 – Simple feasible case.
 *
 * Horizon = 10
 * TT:  id=1, start=2, dur=3  -> occupies slots 2,3,4
 * ET:  id=2, release=0, deadline=5, dur=2  -> must use slots 0,1
 * ET:  id=3, release=5, deadline=10, dur=3 -> can use slots 5,6,7
 */
$ttJobs1 = [
    new TimeTriggeredJob(1, 2, 3),
];
$etJobs1 = [
    new EventTriggeredJob(2, 0, 5, 2),
    new EventTriggeredJob(3, 5, 10, 3),
];
$expected1 = [
    0 => 2, 1 => 2, 2 => 1, 3 => 1, 4 => 1,
    5 => 3, 6 => 3, 7 => 3, 8 => null, 9 => null,
];
$result1 = $scheduler->schedule($ttJobs1, $etJobs1, 10);
assert($result1 !== false, 'Test 1 should be feasible');
assert($result1 === $expected1, 'Test 1 schedule mismatch');

/**
 * Test 2 – Overlapping TT jobs (infeasible).
 */
$ttJobs2 = [
    new TimeTriggeredJob(1, 1, 4), // occupies 1‑4
    new TimeTriggeredJob(2, 3, 2), // overlaps at 3‑4
];
$etJobs2 = []; // none
$result2 = $scheduler->schedule($ttJobs2, $etJobs2, 10);
assert($result2 === false, 'Test 2 must be infeasible due to TT overlap');

/**
 * Test 3 – ET job cannot fit because TT jobs occupy all slots before deadline.
 */
$ttJobs3 = [
    new TimeTriggeredJob(1, 0, 5), // slots 0‑4
];
$etJobs3 = [
    new EventTriggeredJob(2, 0, 6, 2), // needs 2 slots in [0,6) but only slot 5 free
];
$result3 = $scheduler->schedule($ttJobs3, $etJobs3, 6);
assert($result3 === false, 'Test 3 must be infeasible due to insufficient free slots');

/**
 * Test 4 – Zero‑duration jobs are ignored and should not affect feasibility.
 */
$ttJobs4 = [
    new TimeTriggeredJob(1, 2, 0), // zero duration
];
$etJobs4 = [
    new EventTriggeredJob(2, 0, 3, 0), // zero duration
];
$result4 = $scheduler->schedule($ttJobs4, $etJobs4, 5);
assert(is_array($result4), 'Test 4 should be feasible');
assert(count(array_filter($result4, static fn($v) => $v !== null)) === 0, 'Test 4 schedule must be completely idle');

/**
 * Test 5 – Complex mix with tight deadlines.
 *
 * Horizon = 12
 * TT: id=1 start=3 dur=2  (3,4)
 * TT: id=2 start=8 dur=3  (8,9,10)
 * ET: id=3 release=0 deadline=5 dur=3  -> must use 0,1,2 (slot 3,4 occupied)
 * ET: id=4 release=5 deadline=12 dur=4 -> can use 5,6,7,11
 */
$ttJobs5 = [
    new TimeTriggeredJob(1, 3, 2),
    new TimeTriggeredJob(2, 8, 3),
];
$etJobs5 = [
    new EventTriggeredJob(3, 0, 5, 3),
    new EventTriggeredJob(4, 5, 12, 4),
];
$expected5 = [
    0 => 3, 1 => 3, 2 => 3,
    3 => 1, 4 => 1,
    5 => 4, 6 => 4, 7 => 4,
    8 => 2, 9 => 2, 10 => 2,
    11 => 4,
];
$result5 = $scheduler->schedule($ttJobs5, $etJobs5, 12);
assert($result5 !== false, 'Test 5 should be feasible');
assert($result5 === $expected5, 'Test 5 schedule mismatch');

/**
 * All tests passed message (only printed when assertions are enabled).
 */
echo "All unit tests passed.\n";

?>
