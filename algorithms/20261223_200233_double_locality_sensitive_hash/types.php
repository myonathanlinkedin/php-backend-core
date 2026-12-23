<?php

interface LSHHash {
    public function hash(array $vector): int;
}

interface BloomFilter {
    public function insert(array $vector): void;
    public function query(array $vector): bool;
}
