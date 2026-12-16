<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

// Configure assertions to throw exceptions for easier testing.
ini_set('assert.exception', '1');
assert_options(ASSERT_ACTIVE, 1);
assert_options(ASSERT_BAIL, 1);

/**
 * Recursively validate B-Tree invariants.
 *
 * @param BTreeNode $node
 * @param int $t Minimum degree
 * @param bool $isRoot
 * @return void
 * @throws AssertionError
 */
function validateNode(BTreeNode $node, int $t, bool $isRoot = false): void
{
    $n = count($node->keys);
    // Keys count constraints
    if ($isRoot) {
        assert($n <= (2 * $t - 1), 'Root node exceeds maximum keys');
    } else {
        assert($n >= $t - 1, 'Non-root node has fewer than minimum keys');
        assert($n <= (2 * $t - 1), 'Node exceeds maximum keys');
    }

    // Keys must be sorted
    for ($i = 1; $i < $n; $i++) {
        assert($node->keys[$i - 1] < $node->keys[$i], 'Keys are not strictly increasing');
    }

    if ($node->leaf) {
        // Leaf must have no children
        assert(empty($node->children), 'Leaf node has children');
    } else {
        // Internal node: children count = keys + 1
        assert(count($node->children) === $n + 1, 'Children count mismatch');
        // Recursively validate children
        for ($i = 0; $i <= $n; $i++) {
            // Verify ordering between child max/min and surrounding keys
            $child = $node->children[$i];
            if ($i > 0) {
                // All keys in child[i] must be > node->keys[i-1]
                $max = maxKey($child);
                assert($max > $node->keys[$i - 1], 'Child max key not greater than left separator');
            }
            if ($i < $n) {
                $min = minKey($node->children[$i]);
                assert($min < $node->keys[$i], 'Child min key not less than right separator');
            }
            validateNode($child, $t, false);
        }
    }
}

/**
 * Return the minimum key stored in the subtree rooted at $node.
 *
 * @param BTreeNode $node
 * @return int
 */
function minKey(BTreeNode $node): int
{
    while (!$node->leaf) {
        $node = $node->children[0];
    }
    return $node->keys[0];
}

/**
 * Return the maximum key stored in the subtree rooted at $node.
 *
 * @param BTreeNode $node
 * @return int
 */
function maxKey(BTreeNode $node): int
{
    while (!$node->leaf) {
        $node = $node->children[count($node->children) - 1];
    }
    return $node->keys[count($node->keys) - 1];
}

/**
 * Unit tests for B-Tree implementation.
 */
function runTests(): void
{
    $t = 3; // Minimum degree
    $btree = new BTree($t);

    // Insert a known sequence of integers
    $values = [20, 5, 15, 25, 30, 10, 6, 12, 18, 22, 28, 35, 40, 2, 8];
    foreach ($values as $v) {
        $btree->insert($v);
    }

    // Validate structural invariants
    validateNode($btree->getRoot(), $t, true);

    // Test successful searches
    foreach ($values as $v) {
        $result = $btree->search($v);
        assert($result !== null, "Search failed for existing key $v");
        [$node, $idx] = $result;
        assert($node->keys[$idx] === $v, "Search returned wrong key for $v");
    }

    // Test unsuccessful searches
    $missing = [0, 3, 7, 13, 19, 27, 33, 50];
    foreach ($missing as $m) {
        $result = $btree->search($m);
        assert($result === null, "Search incorrectly found missing key $m");
    }

    // Insert additional keys to trigger multiple splits
    $more = range(41, 100);
    foreach ($more as $v) {
        $btree->insert($v);
    }

    // Re-validate after many insertions
    validateNode($btree->getRoot(), $t, true);

    // Spot‑check a few of the newly added keys
    foreach ([45, 60, 99] as $v) {
        $result = $btree->search($v);
        assert($result !== null && $result[0]->keys[$result[1]] === $v, "Failed to find newly inserted key $v");
    }

    // Edge case: insert duplicate keys (B-Tree typically allows duplicates; our implementation will store them)
    $btree->insert(20);
    $btree->insert(20);
    $found = 0;
    $node = $btree->getRoot();
    // Simple BFS to count occurrences of 20
    $queue = [$node];
    while ($queue) {
        $cur = array_shift($queue);
        foreach ($cur->keys as $k) {
            if ($k === 20) {
                $found++;
            }
        }
        foreach ($cur->children as $c) {
            $queue[] = $c;
        }
    }
    assert($found >= 3, 'Duplicate insertion count mismatch');
}

// Execute tests
runTests();

echo "All B-Tree tests passed.\n";
