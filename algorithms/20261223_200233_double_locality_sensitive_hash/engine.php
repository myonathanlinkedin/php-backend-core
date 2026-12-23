<?php
declare(strict_types=1);
require_once 'types.php';

class HyperplaneHash implements LSHHash {
    private array $hyperplanes;
    private int $k;
    private int $dimension;

    public function __construct(int $k, int $dimension, int $seed = 0) {
        $this->k = $k;
        $this->dimension = $dimension;
        $this->hyperplanes = [];
        mt_srand($seed);
        for ($i = 0; $i < $k; $i++) {
            $plane = [];
            for ($d = 0; $d < $dimension; $d++) {
                $plane[] = mt_rand() / mt_getrandmax() * 2 - 1;
            }
            $this->hyperplanes[] = $plane;
        }
    }

    public function hash(array $vector): int {
        if (count($vector) !== $this->dimension) {
            throw new InvalidArgumentException('Vector dimension mismatch.');
        }
        $code = 0;
        for ($i = 0; $i < $this->k; $i++) {
            $dot = 0.0;
            for ($d = 0; $d < $this->dimension; $d++) {
                $dot += $vector[$d] * $this->hyperplanes[$i][$d];
            }
            if ($dot >= 0) {
                $code |= (1 << $i);
            }
        }
        return $code;
    }

    public function getDimension(): int {
        return $this->dimension;
    }
}

class DoubleLSHBloomFilter implements BloomFilter {
    private HyperplaneHash $hash1;
    private HyperplaneHash $hash2;
    private int $size;
    private array $bits;

    public function __construct(int $k1, int $k2, int $dimension, int $size, int $seed = 0) {
        $this->hash1 = new HyperplaneHash($k1, $dimension, $seed);
        $this->hash2 = new HyperplaneHash($k2, $dimension, $seed + 1);
        $this->size = $size;
        $this->bits = array_fill(0, $size, 0);
    }

    private function index(int $hash): int {
        return $hash % $this->size;
    }

    public function insert(array $vector): void {
        $h1 = $this->index($this->hash1->hash($vector));
        $h2 = $this->index($this->hash2->hash($vector));
        $this->bits[$h1] = 1;
        $this->bits[$h2] = 1;
    }

    public function query(array $vector): bool {
        $h1 = $this->index($this->hash1->hash($vector));
        $h2 = $this->index($this->hash2->hash($vector));
        return $this->bits[$h1] === 1 && $this->bits[$h2] === 1;
    }
}
