<?php

require_once 'core.php';

function testEmptyString(): void {
    $text = '';
    $model = new FrequencyModel($text);
    assert($model->getTotal() === 0);
    $freqs = $model->getFrequencies();
    assert(empty($freqs));
}

function testSingleCharacter(): void {
    $text = 'aaaa';
    $model = new FrequencyModel($text);
    assert($model->getTotal() === 4);
    $freqs = $model->getFrequencies();
    assert(isset($freqs['a']) && $freqs['a'] === 4);
    $tree = new HuffmanTree($freqs);
    $codes = $tree->getCodes();
    assert($codes['a'] === '0' || $codes['a'] === '1');
    $encoder = new HuffmanEncoder($codes);
    $encoded = $encoder->encode($text);
    assert($encoded === str_repeat($codes['a'], 4));
    $decoder = new HuffmanDecoder($tree->getRoot());
    $decoded = $decoder->decode($encoded);
    assert($decoded === $text);
}

function testGeneralCase(): void {
    $text = 'hello world';
    $model = new FrequencyModel($text);
    $freqs = $model->getFrequencies();
    $tree = new HuffmanTree($freqs);
    $codes = $tree->getCodes();
    $encoder = new HuffmanEncoder($codes);
    $encoded = $encoder->encode($text);
    $decoder = new HuffmanDecoder($tree->getRoot());
    $decoded = $decoder->decode($encoded);
    assert($decoded === $text);
    $originalBits = strlen($text) * 8;
    $compressedBits = strlen($encoded);
    assert($compressedBits <= $originalBits);
}

function testLargeText(): void {
    $text = str_repeat('abcde', 1000);
    $model = new FrequencyModel($text);
    $freqs = $model->getFrequencies();
    $tree = new HuffmanTree($freqs);
    $codes = $tree->getCodes();
    $encoder = new HuffmanEncoder($codes);
    $encoded = $encoder->encode($text);
    $decoder = new HuffmanDecoder($tree->getRoot());
    $decoded = $decoder->decode($encoded);
    assert($decoded === $text);
}

function runTests(): void {
    testEmptyString();
    testSingleCharacter();
    testGeneralCase();
    testLargeText();
    echo "All tests passed.\n";
}

runTests();
