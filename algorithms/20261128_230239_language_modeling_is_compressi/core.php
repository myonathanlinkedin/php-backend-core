<?php

class FrequencyModel {
    private array $freq = [];
    private int $total = 0;

    public function __construct(string $text) {
        $this->build($text);
    }

    private function build(string $text): void {
        $len = strlen($text);
        for ($i = 0; $i < $len; $i++) {
            $c = $text[$i];
            if (!isset($this->freq[$c])) {
                $this->freq[$c] = 0;
            }
            $this->freq[$c]++;
            $this->total++;
        }
    }

    public function getProbabilities(): array {
        $probs = [];
        foreach ($this->freq as $char => $count) {
            $probs[$char] = $count / $this->total;
        }
        return $probs;
    }

    public function getFrequencies(): array {
        return $this->freq;
    }

    public function getTotal(): int {
        return $this->total;
    }
}

class HuffmanNode implements JsonSerializable {
    public ?string $char;
    public int $freq;
    public ?HuffmanNode $left;
    public ?HuffmanNode $right;

    public function __construct(?string $char, int $freq, ?HuffmanNode $left = null, ?HuffmanNode $right = null) {
        $this->char = $char;
        $this->freq = $freq;
        $this->left = $left;
        $this->right = $right;
    }

    public function isLeaf(): bool {
        return $this->left === null && $this->right === null;
    }

    public function jsonSerialize(): mixed {
        return [
            'char' => $this->char,
            'freq' => $this->freq,
            'left' => $this->left,
            'right' => $this->right,
        ];
    }
}

class HuffmanTree {
    private HuffmanNode $root;
    private array $codes = [];

    public function __construct(array $frequencies) {
        $this->root = $this->buildTree($frequencies);
        $this->generateCodes($this->root, '');
    }

    private function buildTree(array $frequencies): HuffmanNode {
        $nodes = [];
        foreach ($frequencies as $char => $freq) {
            $nodes[] = new HuffmanNode($char, $freq);
        }

        while (count($nodes) > 1) {
            usort($nodes, fn($a, $b) => $a->freq <=> $b->freq);
            $left = array_shift($nodes);
            $right = array_shift($nodes);
            $parent = new HuffmanNode(null, $left->freq + $right->freq, $left, $right);
            $nodes[] = $parent;
        }

        return $nodes[0];
    }

    private function generateCodes(?HuffmanNode $node, string $prefix): void {
        if ($node === null) {
            return;
        }
        if ($node->isLeaf()) {
            $this->codes[$node->char] = $prefix === '' ? '0' : $prefix;
            return;
        }
        $this->generateCodes($node->left, $prefix . '0');
        $this->generateCodes($node->right, $prefix . '1');
    }

    public function getCodes(): array {
        return $this->codes;
    }

    public function getRoot(): HuffmanNode {
        return $this->root;
    }
}

class HuffmanEncoder {
    private array $codes;

    public function __construct(array $codes) {
        $this->codes = $codes;
    }

    public function encode(string $text): string {
        $encoded = '';
        $len = strlen($text);
        for ($i = 0; $i < $len; $i++) {
            $c = $text[$i];
            if (!isset($this->codes[$c])) {
                throw new InvalidArgumentException("Character '{$c}' not in Huffman codes.");
            }
            $encoded .= $this->codes[$c];
        }
        return $encoded;
    }
}

class HuffmanDecoder {
    private HuffmanNode $root;

    public function __construct(HuffmanNode $root) {
        $this->root = $root;
    }

    public function decode(string $bits): string {
        $decoded = '';
        $node = $this->root;
        $len = strlen($bits);
        for ($i = 0; $i < $len; $i++) {
            $bit = $bits[$i];
            $node = $bit === '0' ? $node->left : $node->right;
            if ($node === null) {
                throw new RuntimeException("Invalid bit sequence.");
            }
            if ($node->isLeaf()) {
                $decoded .= $node->char;
                $node = $this->root;
            }
        }
        if ($node !== $this->root) {
            throw new RuntimeException("Incomplete bit sequence.");
        }
        return $decoded;
    }
}
