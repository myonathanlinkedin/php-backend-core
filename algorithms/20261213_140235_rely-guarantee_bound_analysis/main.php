<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

/**
 * Helper to create a simple increment transition.
 *
 * @param string $source
 * @param string $target
 * @param string $var
 * @param int    $limit   Guard limit (counter < $limit). Use -1 for no limit.
 * @return Transition
 */
function makeIncrementTransition(string $source, string $target, string $var, int $limit = -1): Transition {
    $guard = function (array $mem) use ($var, $limit): bool {
        if ($limit < 0) {
            return true;
        }
        return ($mem[$var] ?? 0) < $limit;
    };
    $effect = function (array $mem) use ($var): array {
        $mem[$var] = ($mem[$var] ?? 0) + 1;
        return $mem;
    };
    return new Transition($source, $target, $guard, $effect);
}

/* Test 1: Two threads increment a counter up to 2.
   Each thread moves from 'start' to 'done' by incrementing if counter < 2.
   Expected minimal steps = 2 (each thread increments once). */
$states = ['start', 'done'];
$transitions = [
    makeIncrementTransition('start', 'done', 'counter', 2),
];
$automaton = new ThreadAutomaton($states, $transitions, 'start', ['done']);
$system = new RelyGuaranteeSystem($automaton, ['counter' => 0]);

$bound = $system->analyzeBound(2, 5);
assert($bound === 2, 'Test 1 failed: expected bound 2, got ' . var_export($bound, true));

/* Test 2: Three threads but counter limit still 2.
   All threads must reach 'done' but only two increments are allowed.
   Expected: unreachable (null). */
$bound2 = $system->analyzeBound(3, 6);
assert($bound2 === null, 'Test 2 failed: expected null, got ' . var_export($bound2, true));

/* Test 3: No guard limit, three threads increment freely.
   Expected minimal steps = 3. */
$transitionsNoLimit = [
    makeIncrementTransition('start', 'done', 'counter', -1),
];
$automatonNoLimit = new ThreadAutomaton($states, $transitionsNoLimit, 'start', ['done']);
$systemNoLimit = new RelyGuaranteeSystem($automatonNoLimit, ['counter' => 0]);

$bound3 = $systemNoLimit->analyzeBound(3, 5);
assert($bound3 === 3, 'Test 3 failed: expected bound 3, got ' . var_export($bound3, true));

/* Test 4: Zero threads (trivial case). Goal is vacuously satisfied at depth 0. */
$bound4 = $systemNoLimit->analyzeBound(0, 1);
assert($bound4 === 0, 'Test 4 failed: expected bound 0, got ' . var_export($bound4, true));

echo "All tests passed.\n";
