<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

// Enable strict assertions
assert_options(ASSERT_ACTIVE, 1);
assert_options(ASSERT_BAIL, 1);
assert_options(ASSERT_WARNING, 0);

// Build index with sample documents
$index = new SequenceInvertedIndex();
$index->addDocument(1, ['the', 'quick', 'brown', 'fox']);
$index->addDocument(2, ['the', 'lazy', 'dog']);
$index->addDocument(3, ['quick', 'brown', 'fox', 'jumps']);
$index->addDocument(4, ['the', 'quick', 'brown', 'fox', 'jumps', 'over', 'the', 'lazy', 'dog']);

$engine = new SeqlEngine($index);

// Helper for assertions
function assertResult(string $pattern, array $expected): void
{
    global $engine;
    $result = $engine->query($pattern);
    sort($expected, SORT_NUMERIC);
    assert($result === $expected, "Pattern '{$pattern}' expected " . json_encode($expected) . " got " . json_encode($result));
}

// Test cases
assertResult('quick brown', [1, 3, 4]);
assertResult('the * fox', [1, 4]);
assertResult('the ** dog', [2, 4]);
assertResult('**', [1, 2, 3, 4]);
assertResult('', [1, 2, 3, 4]); // empty pattern matches all
assertResult('lazy **', [2, 4]);
assertResult('fox jumps', [3, 4]);
assertResult('nonexistent', []); // literal not present
assertResult('the ** nonexistent', []); // impossible combination
assertResult('** fox **', [1, 3, 4]); // any doc containing 'fox'

// Additional edge cases
assertResult('** **', [1, 2, 3, 4]); // multiple '**' collapse to one
assertResult('* * * *', [1, 4]); // exactly four tokens
assertResult('the * * dog', [4]); // matches doc 4 only

echo "All unit tests passed.\n";
