<?php
declare(strict_types=1);

require_once 'types.php';
require_once 'engine.php';

// Helper to reset critical count before each test
function resetCritical(): void {
    BakeryProcess::resetCriticalCount();
}

// Test with 3 processes
resetCritical();
$processCount = 3;
$state = new BakeryState($processCount);
$processes = [];
for ($i = 0; $i < $processCount; $i++) {
    $processes[] = new BakeryProcess($i, $state);
}
$scheduler = new Scheduler($processes);
$scheduler->run();
foreach ($processes as $p) {
    assert($p->isDone(), "Process {$p->getId()} not done");
}
assert(BakeryProcess::getCriticalCount() === 0, "Critical count not zero after completion");

// Edge case: single process
resetCritical();
$stateSingle = new BakeryState(1);
$singleProcess = new BakeryProcess(0, $stateSingle);
$singleScheduler = new Scheduler([$singleProcess]);
$singleScheduler->run();
assert($singleProcess->isDone(), "Single process not done");
assert(BakeryProcess::getCriticalCount() === 0, "Critical count not zero after single process");

// Edge case: two processes
resetCritical();
$stateTwo = new BakeryState(2);
$procA = new BakeryProcess(0, $stateTwo);
$procB = new BakeryProcess(1, $stateTwo);
$twoScheduler = new Scheduler([$procA, $procB]);
$twoScheduler->run();
assert($procA->isDone() && $procB->isDone(), "Two processes not done");
assert(BakeryProcess::getCriticalCount() === 0, "Critical count not zero after two processes");

echo "All tests passed.\n";
