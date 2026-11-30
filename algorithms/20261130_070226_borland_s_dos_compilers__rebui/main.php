<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';

/**
 * Simple assertion helper that throws on mismatch.
 *
 * @param array<int,int> $expected
 * @param array<int,int> $actual
 * @param string $msg
 * @return void
 */
function assertEquals(array $expected, array $actual, string $msg = ''): void
{
    assert($expected === $actual, $msg ?: 'Assertion failed: expected ' . json_encode($expected) . ', got ' . json_encode($actual));
}

// Test 1: empty pattern matches every position (including end of string)
$text = "ABC";
$pattern = "";
$expected = [0, 1, 2, 3];
assertEquals($expected, KMPMatcher::search($text, $pattern), 'Empty pattern');

// Test 2: pattern not present
$text = "HELLO WORLD";
$pattern = "XYZ";
$expected = [];
assertEquals($expected, KMPMatcher::search($text, $pattern), 'Pattern not present');

// Test 3: single occurrence
$text = "THE QUICK BROWN FOX";
$pattern = "QUICK";
$expected = [4];
assertEquals($expected, KMPMatcher::search($text, $pattern), 'Single occurrence');

// Test 4: multiple non‑overlapping occurrences
$text = "ABABABAB";
$pattern = "ABAB";
$expected = [0, 2, 4];
assertEquals($expected, KMPMatcher::search($text, $pattern), 'Multiple non‑overlapping');

// Test 5: overlapping occurrences
$text = "AAAAA";
$pattern = "AAA";
$expected = [0, 1, 2];
assertEquals($expected, KMPMatcher::search($text, $pattern), 'Overlapping occurrences');

// Test 6: binary data with null bytes
$text = "\x00\x01\x00\x01\x00\x01\x00";
$pattern = "\x00\x01\x00";
$expected = [0, 2, 4];
assertEquals($expected, KMPMatcher::search($text, $pattern), 'Binary with null bytes');

// Test 7: pattern longer than text
$text = "AB";
$pattern = "ABC";
$expected = [];
assertEquals($expected, KMPMatcher::search($text, $pattern), 'Pattern longer than text');

// Test 8: full match
$text = "DATA";
$pattern = "DATA";
$expected = [0];
assertEquals($expected, KMPMatcher::search($text, $pattern), 'Full match');

// Test 9: internal repeats to verify LPS handling
$text = "ABCDABCDABCD";
$pattern = "ABCDAB";
$expected = [0, 4];
assertEquals($expected, KMPMatcher::search($text, $pattern), 'LPS internal repeats');

// Confirmation output
echo "All KMPMatcher tests passed.\n";
