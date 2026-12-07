<?php
declare(strict_types=1);

require_once __DIR__ . '/engine.php';

/**
 * Helper to compare floating point numbers within a tolerance.
 */
function approxEqual(float $a, float $b, float $epsilon = 1e-6): bool
{
    return abs($a - $b) <= $epsilon;
}

/**
 * Unit test runner. Uses PHP's built‑in assert() function.
 * Ensure that assert.exception is enabled for deterministic failures.
 */
ini_set('assert.exception', '1');

/**
 * Test 1: Perfect linear relationship y = 2x + 3
 */
$predictor1 = new LinearRegressionPredictor();
$predictor1->addSample(0.0, 3.0);
$predictor1->addSample(1.0, 5.0);
$predictor1->addSample(2.0, 7.0);
$predictor1->addSample(3.0, 9.0);
$predictor1->train();

assert(approxEqual($predictor1->getSlope(), 2.0), 'Slope should be 2.0');
assert(approxEqual($predictor1->getIntercept(), 3.0), 'Intercept should be 3.0');
assert(approxEqual($predictor1->predict(4.0), 11.0), 'Prediction at x=4 should be 11.0');

/**
 * Test 2: Constant function y = 5 (zero variance in x)
 */
$predictor2 = new LinearRegressionPredictor();
$predictor2->addSample(10.0, 5.0);
$predictor2->addSample(10.0, 5.0);
$predictor2->addSample(10.0, 5.0);
$predictor2->train();

assert(approxEqual($predictor2->getSlope(), 0.0), 'Slope should be 0 for constant x');
assert(approxEqual($predictor2->getIntercept(), 5.0), 'Intercept should equal constant y');
assert(approxEqual($predictor2->predict(100.0), 5.0), 'Prediction should always be 5.0');

/**
 * Test 3: Insufficient data should raise an exception.
 */
$predictor3 = new LinearRegressionPredictor();
$predictor3->addSample(1.0, 2.0);
$exceptionCaught = false;
try {
    $predictor3->train();
} catch (RuntimeException $e) {
    $exceptionCaught = true;
}
assert($exceptionCaught, 'Training with <2 samples must throw RuntimeException');

/**
 * Test 4: Predict without training should raise an exception.
 */
$predictor4 = new LinearRegressionPredictor();
$predictor4->addSample(0.0, 0.0);
$predictor4->addSample(1.0, 1.0);
$exceptionCaught = false;
try {
    $predictor4->predict(0.5);
} catch (RuntimeException $e) {
    $exceptionCaught = true;
}
assert($exceptionCaught, 'Predicting before training must throw RuntimeException');

/**
 * Test 5: Real‑world noisy data approximating y = -1.5x + 4
 */
$predictor5 = new LinearRegressionPredictor();
$predictor5->addSample(0.0, 4.0);
$predictor5->addSample(1.0, 2.4);
$predictor5->addSample(2.0, 0.9);
$predictor5->addSample(3.0, -0.6);
$predictor5->addSample(4.0, -2.1);
$predictor5->train();

assert(approxEqual($predictor5->getSlope(), -1.5, 1e-1), 'Slope should be close to -1.5');
assert(approxEqual($predictor5->getIntercept(), 4.0, 1e-1), 'Intercept should be close to 4.0');
assert(approxEqual($predictor5->predict(5.0), -3.5, 1e-1), 'Prediction at x=5 should be close to -3.5');

/**
 * Demo output (optional, not part of assertions)
 */
echo "All unit tests passed.\n";
echo "Demo: y = 2x + 3 predictor predicts y(10) = " . $predictor1->predict(10.0) . PHP_EOL;
?>
