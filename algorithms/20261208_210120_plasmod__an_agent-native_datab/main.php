<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

/**
 * Simple assertion wrapper that throws on failure.
 *
 * @param bool $condition
 * @param string $message
 */
function testAssert(bool $condition, string $message = ''): void
{
    if (!$condition) {
        $msg = $message !== '' ? $message : 'Assertion failed';
        throw new AssertionError($msg);
    }
}

/* ---------- Unit Tests ---------- */

$db = new PlasmodDB();

/* Test 1: Adding a single event */
$db->addEvent('agent1', 'init', ['health' => 100, 'mana' => 50], 1000);
$state = $db->getState('agent1');
testAssert($state['health'] === 100, 'Health should be 100 after init');
testAssert($state['mana'] === 50, 'Mana should be 50 after init');
$evidenceHealth = $db->getEvidence('agent1', 'health');
testAssert(count($evidenceHealth) === 1 && $evidenceHealth[0] === 1, 'Evidence for health should contain event 1');

/* Test 2: Updating state with later events (out‑of‑order insertion) */
$db->addEvent('agent1', 'damage', ['health' => 70], 900);   // earlier timestamp
$db->addEvent('agent1', 'regen', ['mana' => 80], 1100);    // later timestamp
$state = $db->getState('agent1');
testAssert($state['health'] === 100, 'Health should remain 100 (event 900 applied before init 1000)');
testAssert($state['mana'] === 80, 'Mana should be updated to 80 by later event');

$evidenceHealth = $db->getEvidence('agent1', 'health');
testAssert($evidenceHealth === [2, 1], 'Evidence order for health should be [damage, init]');

/* Test 3: Multiple agents isolation */
$db->addEvent('agent2', 'spawn', ['x' => 10, 'y' => 20], 1200);
$stateA = $db->getState('agent1');
$stateB = $db->getState('agent2');
testAssert(isset($stateB['x']) && $stateB['x'] === 10, 'Agent2 x coordinate should be 10');
testAssert(!isset($stateA['x']), 'Agent1 should not have x coordinate');

$evidenceX = $db->getEvidence('agent2', 'x');
testAssert($evidenceX === [5], 'Evidence for agent2 x should be event 5');

/* Test 4: Edge case – querying non‑existent agent */
$emptyState = $db->getState('ghost');
testAssert($emptyState === [], 'State for unknown agent must be empty');
$emptyEvidence = $db->getEvidence('ghost', 'any');
testAssert($emptyEvidence === [], 'Evidence for unknown agent must be empty');

/* Test 5: Event with empty payload does not affect state */
$db->addEvent('agent1', 'noop', [], 1300);
$state = $db->getState('agent1');
testAssert($state['health'] === 100 && $state['mana'] === 80, 'State unchanged after noop event');

/* Test 6: Verify chronological ordering of getEvents */
$events = $db->getEvents('agent1');
$timestamps = array_map(static fn(Event $e) => $e->getTimestamp(), $events);
testAssert($timestamps === [900, 1000, 1100, 1300], 'Events must be returned in chronological order');

/* ---------- Benchmark (lightweight) ---------- */
$start = microtime(true);
for ($i = 0; $i < 1000; $i++) {
    $db->addEvent('bench', 'tick', ['counter' => $i], 2000 + $i);
}
$elapsed = microtime(true) - $start;
testAssert($elapsed < 1.0, 'Benchmark should complete under 1 second for 1000 inserts');

/* ---------- Completion Message ---------- */
echo "All tests passed.\n";
