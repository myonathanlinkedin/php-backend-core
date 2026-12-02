<?php
declare(strict_types=1);

require_once __DIR__ . '/engine.php';

// Helper for test assertions with messages.
function assertTrue(bool $condition, string $message = ''): void
{
    assert($condition, $message);
}

// 1. Valid Intervention creation and validation.
$validIntervention = new Intervention(
    id: 'INT-001',
    title: 'Increase Water Intake',
    description: 'Encourage participants to drink 2L of water daily.',
    steps: ['Provide reusable bottles', 'Send daily reminders', 'Track intake via app'],
    expectedOutcome: 'Improved hydration levels',
    replicationNotes: 'Can be adapted to other fluids.'
);
assertTrue($validIntervention->getId() === 'INT-001', 'ID mismatch');
assertTrue($validIntervention->getReplicationNotes() === 'Can be adapted to other fluids.', 'Replication notes mismatch');

// 2. Invalid Intervention (empty title) should throw ValidationException.
$exceptionCaught = false;
try {
    new Intervention(
        id: 'INT-002',
        title: '',
        description: 'Desc',
        steps: ['Step 1'],
        expectedOutcome: 'Outcome'
    );
} catch (ValidationException $e) {
    $exceptionCaught = true;
    assertTrue(str_contains($e->getMessage(), 'title'), 'Wrong validation message for empty title');
}
assertTrue($exceptionCaught, 'ValidationException not thrown for empty title');

// 3. JSON serialization round‑trip.
$json = $validIntervention->toJson();
$reconstructed = Intervention::fromJson($json);
assertTrue($reconstructed->toArray() === $validIntervention->toArray(), 'JSON round‑trip failed');

// 4. Registry operations.
$registry = new InterventionRegistry();
$registry->add($validIntervention);
assertTrue($registry->get('INT-001') !== null, 'Failed to retrieve added intervention');

$duplicateCaught = false;
try {
    $registry->add($validIntervention); // same ID again
} catch (ValidationException $e) {
    $duplicateCaught = true;
}
assertTrue($duplicateCaught, 'Duplicate ID not detected');

// Add a second distinct intervention.
$second = new Intervention(
    id: 'INT-003',
    title: 'Morning Stretch',
    description: 'Introduce a 5‑minute stretch routine.',
    steps: ['Warm‑up', 'Upper body stretch', 'Lower body stretch', 'Cool down'],
    expectedOutcome: 'Increased flexibility',
    replicationNotes: null
);
$registry->add($second);
assertTrue(count($registry->list()) === 2, 'Registry list count mismatch');

// 5. Keyword search.
$found = $registry->findByKeyword('stretch');
assertTrue(count($found) === 1 && $found[0]->getId() === 'INT-003', 'Keyword search failed');

// 6. Combined report generation contains both IDs.
$combinedReport = $registry->generateCombinedReport();
assertTrue(str_contains($combinedReport, 'INT-001'), 'Combined report missing first ID');
assertTrue(str_contains($combinedReport, 'INT-003'), 'Combined report missing second ID');

// 7. Edge case: steps containing non‑string should be rejected.
$invalidStepsCaught = false;
try {
    new Intervention(
        id: 'INT-004',
        title: 'Invalid Steps',
        description: 'Testing',
        steps: ['Valid step', 123],
        expectedOutcome: 'Outcome'
    );
} catch (ValidationException $e) {
    $invalidStepsCaught = true;
    assertTrue(str_contains($e->getMessage(), 'Step at index 1'), 'Incorrect step validation message');
}
assertTrue($invalidStepsCaught, 'Non‑string step not detected');

// Demo output (optional, not part of assertions)
echo "=== Sample Intervention Report ===" . PHP_EOL;
echo $validIntervention->generateReport() . PHP_EOL . PHP_EOL;
echo "=== Combined Registry Report ===" . PHP_EOL;
echo $combinedReport . PHP_EOL;
