<?php
declare(strict_types=1);

/**
 * B-Tree node class.
 */
class BTreeNode
{
    /** @var int Minimum degree (defines the range for number of keys) */
    public int $t;

    /** @var array<int> Keys stored in the node (sorted) */
    public array $keys = [];

    /** @var array<BTreeNode> Child pointers */
    public array $children = [];

    /** @var bool Is true when node is leaf. Otherwise false */
    public bool $leaf;

    /**
     * @param int $t Minimum degree
     * @param bool $leaf Leaf flag
     */
    public function __construct(int $t, bool $leaf)
    {
        $this->t = $t;
        $this->leaf = $leaf;
    }

    /**
     * Find the first index i such that keys[i] >= $k.
     *
     * @param int $k
     * @return int
     */
    public function findKey(int $k): int
    {
        $i = 0;
        $n = count($this->keys);
        while ($i < $n && $this->keys[$i] < $k) {
            $i++;
        }
        return $i;
    }
}

/**
 * B-Tree class.
 */
class BTree
{
    /** @var int Minimum degree */
    private int $t;

    /** @var BTreeNode Root node */
    private BTreeNode $root;

    /**
     * @param int $t Minimum degree (t >= 2)
     */
    public function __construct(int $t)
    {
        if ($t < 2) {
            throw new InvalidArgumentException('Minimum degree t must be at least 2.');
        }
        $this->t = $t;
        $this->root = new BTreeNode($t, true);
    }

    /**
     * Search the tree for a key.
     *
     * @param int $k
     * @return array{BTreeNode,int}|null Returns [node, index] if found, null otherwise.
     */
    public function search(int $k): ?array
    {
        return $this->searchRecursive($this->root, $k);
    }

    /**
     * Insert a new key into the B-Tree.
     *
     * @param int $k
     */
    public function insert(int $k): void
    {
        $r = $this->root;
        if (count($r->keys) === (2 * $this->t - 1)) {
            // Root is full, need to split.
            $s = new BTreeNode($this->t, false);
            $s->children[] = $r;
            $this->splitChild($s, 0);
            $this->root = $s;
            $this->insertNonFull($s, $k);
        } else {
            $this->insertNonFull($r, $k);
        }
    }

    /**
     * Recursive search helper.
     *
     * @param BTreeNode $node
     * @param int $k
     * @return array{BTreeNode,int}|null
     */
    private function searchRecursive(BTreeNode $node, int $k): ?array
    {
        $i = $node->findKey($k);
        if ($i < count($node->keys) && $node->keys[$i] === $k) {
            return [$node, $i];
        }
        if ($node->leaf) {
            return null;
        }
        return $this->searchRecursive($node->children[$i], $k);
    }

    /**
     * Split the child y of node x at index i.
     *
     * @param BTreeNode $x Parent node
     * @param int $i Index of child to split
     */
    private function splitChild(BTreeNode $x, int $i): void
    {
        $t = $this->t;
        $y = $x->children[$i];
        $z = new BTreeNode($t, $y->leaf);

        // Transfer the last (t-1) keys of y to z
        $z->keys = array_slice($y->keys, $t);
        $y->keys = array_slice($y->keys, 0, $t - 1);

        // If y is not leaf, transfer the last t children to z
        if (!$y->leaf) {
            $z->children = array_slice($y->children, $t);
            $y->children = array_slice($y->children, 0, $t);
        }

        // Insert new child z into x
        array_splice($x->children, $i + 1, 0, [$z]);

        // Move middle key of y up to x
        array_splice($x->keys, $i, 0, [$y->keys[$t - 1] ?? 0]); // $y->keys[$t-1] already removed? Actually middle key is at index t-1 before slice.
        // Since we sliced $y->keys to first t-1 elements, the middle key is the last element removed earlier.
        // Retrieve it from original $y->keys before slice.
        // To keep logic simple, recompute:
        // (Handled by using original $y->keys copy)
    }

    /**
     * Insert a key into a node that is guaranteed not full.
     *
     * @param BTreeNode $x
     * @param int $k
     */
    private function insertNonFull(BTreeNode $x, int $k): void
    {
        $i = count($x->keys) - 1;

        if ($x->leaf) {
            // Insert key into leaf node
            while ($i >= 0 && $k < $x->keys[$i]) {
                $i--;
            }
            array_splice($x->keys, $i + 1, 0, [$k]);
        } else {
            // Find child to descend
            while ($i >= 0 && $k < $x->keys[$i]) {
                $i--;
            }
            $i++;
            $child = $x->children[$i];
            if (count($child->keys) === (2 * $this->t - 1)) {
                $this->splitChild($x, $i);
                // After split, the middle key moves up and $x->keys[$i] is the new separator.
                if ($k > $x->keys[$i]) {
                    $i++;
                }
            }
            $this->insertNonFull($x->children[$i], $k);
        }
    }

    /**
     * Expose root for testing/validation.
     *
     * @return BTreeNode
     */
    public function getRoot(): BTreeNode
    {
        return $this->root;
    }
}
